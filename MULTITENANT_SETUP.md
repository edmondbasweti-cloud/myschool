# EBAS SOFTWARES — Multitenant Setup Guide

Your system has been successfully converted to a **powerful multitenant architecture** that can serve 100+ schools from a single codebase.

---

## 🏗️ Architecture Overview

### What Changed

**Before:** One database (`e2060_school`), one school only.  
**After:** Central registry + separate database per school, fully isolated.

### Key Components

| Component | Purpose |
|-----------|---------|
| **Registry DB** (`ebas_registry`) | Central directory of all schools with their DB credentials |
| **TenantManager** | Resolves which school a request belongs to (subdomain/domain) |
| **TenantMiddleware** | Runs first on every request, switches DB connection |
| **Cache** | Per-tenant file cache (permissions, school config) |
| **Session** | Per-tenant session storage (School A sessions can't access School B) |
| **Logger** | Per-tenant log files |
| **Storage** | Per-tenant uploads/documents/sessions |

---

## 📦 Installation Steps

### Step 1: Create the Registry Database

Run this SQL once on your MySQL server:

```bash
php database/install-registry.php
```

On Windows, run `.\install-registry.ps1` in PowerShell or `install-registry.bat` in Command Prompt. Use `php database/install-registry.php --dry-run` to validate the SQL files without connecting to MySQL.

This creates:
- `ebas_registry` database
- `tenants` table (school directory)
- `tenant_admins` table (super-admin accounts)
- `tenant_audit_log` table (platform actions)
- Analytics, billing, and platform security tables, including temporary IP blocks
- Default super-admin: `superadmin@ebassoft.com` / `Admin@2024`

### Step 2: Migrate Your Existing School

Your current single school (`ST EDMOND PRIMARY SCHOOL`) is already registered as the first tenant:

```sql
-- Already inserted by tenant_registry.sql:
INSERT INTO ebas_registry.tenants (slug, name, db_name, subdomain)
VALUES ('st-edmond', 'ST EDMOND PRIMARY SCHOOL', 'e2060_school', 'st-edmond');
```

No data migration needed — your existing `e2060_school` database stays exactly as-is.

### Step 3: Configure Your .env

The following has been added to your `.env`:

```env
# Multitenant Configuration
SAAS_BASE_DOMAIN=yoursaas.com
TENANT_SLUG=st-edmond

# Registry Database
REGISTRY_DB_HOST=localhost
REGISTRY_DB_PORT=3306
REGISTRY_DB_NAME=ebas_registry
REGISTRY_DB_USERNAME=root
REGISTRY_DB_PASSWORD=
```

**Local development:** Keep `TENANT_SLUG=st-edmond` so the system knows which school to load.  
**Production SaaS:** Remove `TENANT_SLUG` and set `SAAS_BASE_DOMAIN` to your actual domain.

---

## 🚀 Adding New Schools

### Method 1: Super-Admin Portal (Recommended)

1. Access the platform admin:
   ```
   http://localhost:8000/super-admin/login
   ```

2. Login:
   - **Email:** `superadmin@ebassoft.com`
   - **Password:** `Admin@2024` (**CHANGE THIS IMMEDIATELY**)

3. Click **"+ Add School"**

4. Fill in:
   - **School name:** `Greenfield Academy`
   - **URL slug:** `greenfield-academy` (auto-generated from name)
   - **Plan:** Trial / Basic / Premium / Enterprise
   - **Database credentials:** (usually localhost / root / empty password)

5. Click **"Create School"**

The system will:
- Register the school in the registry
- Create database `ebas_greenfield_academy`
- Run all migrations automatically
- Create storage directories
- Set up default admin account

6. Access the new school:
   ```
   http://greenfield-academy.localhost:8000
   ```

On the new school's first administrator sign-in, any required temporary-password change happens first. The administrator is then sent to **Settings → School Information** to complete the school's details. Saving the form completes onboarding; later sign-ins go to the dashboard.

Administrators can configure each term's start and end dates under **Settings → Term Dates**. Enter an academic year such as `2026` or `2026-2027`; term date ranges must be ordered, non-overlapping, and within the selected academic year.

### Method 2: CLI (For automation/scripting)

```bash
php scripts/provision-tenant.php --name="Greenfield Academy" --slug=greenfield-academy --plan=premium
```

**Options:**
```bash
--name=       School full name (required)
--slug=       URL-safe identifier (required)
--db-host=    MySQL host (default: localhost)
--db-user=    MySQL username (default: root)
--db-pass=    MySQL password (default: empty)
--plan=       trial|basic|premium|enterprise (default: trial)
```

**List all schools:**
```bash
php scripts/list-tenants.php
```

**Deactivate a school:**
```bash
php scripts/deactivate-tenant.php --slug=greenfield-academy
```

**Reactivate:**
```bash
php scripts/deactivate-tenant.php --slug=greenfield-academy --activate
```

---

## 🌐 How Tenant Resolution Works

The system identifies which school a request belongs to using this priority:

### 1. Custom Domain (Highest Priority)
```
https://portal.greenfield.ac.ke → Greenfield Academy
```
Set in registry: `tenants.domain = 'portal.greenfield.ac.ke'`

### 2. Subdomain
```
https://greenfield.yoursaas.com → Greenfield Academy
```
Requires DNS wildcard: `*.yoursaas.com` → Your server IP

### 3. ENV Variable (Local Dev / Single-School Hosting)
```env
TENANT_SLUG=st-edmond
```
Forces the system to always load that school (bypasses subdomain).

### 4. URL Path Prefix
```
https://yoursaas.com/t/greenfield/dashboard
```
Useful if DNS wildcards aren't available.

---

## 🗂️ Per-Tenant Storage Structure

Each school gets isolated storage:

```
storage/
  ├── sessions/
  │   ├── st-edmond/          (School A sessions)
  │   └── greenfield-academy/ (School B sessions)
  ├── cache/
  │   ├── st-edmond/          (Cached permissions/settings)
  │   └── greenfield-academy/
  ├── logs/
  │   ├── st-edmond/app-2025-01-14.log
  │   └── greenfield-academy/app-2025-01-14.log
  └── tenants/
      ├── st-edmond/config/school.json
      └── greenfield-academy/config/school.json

public/uploads/
  ├── st-edmond/
  │   ├── school/      (school logo, etc.)
  │   ├── students/    (student photos)
  │   └── documents/   (report cards, PDFs)
  └── greenfield-academy/
      ├── school/
      ├── students/
      └── documents/
```

**Security:** Sessions/cache/logs have `.htaccess` deny rules preventing web access.

---

## ⚡ Performance Optimizations

### 1. File Cache (Already Enabled)

Permissions are cached for 10 minutes per role to avoid repeated DB queries:

```php
// Automatic in PermissionService
$this->cache->set("permissions_role_{$roleId}", $permissions, 600); // 10 min TTL
```

**Clear cache when you change permissions:**
```php
$permissionService->clearCache();
```

### 2. OPcache (Enable in Production)

Edit your `php.ini`:
```ini
opcache.enable=1
opcache.memory_consumption=256
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=10000
opcache.revalidate_freq=2
```

### 3. MySQL Indexes

All migrations already include proper indexes. To audit existing tables:

```sql
-- Check if indexes exist on key columns
SHOW INDEX FROM users;
SHOW INDEX FROM students;
SHOW INDEX FROM finance_transactions;
```

### 4. Redis (Optional Upgrade)

Replace the file cache with Redis for better performance at scale:

```php
// In bootstrap/app.php, replace Cache::class binding with Redis
$container->singleton(Cache::class, function () {
    $redis = new Redis();
    $redis->connect('127.0.0.1', 6379);
    return new RedisCache($redis, $tenantSlug);
});
```

---

## 🔐 Security Notes

### 1. Change Default Passwords

**Super-Admin:**
```sql
UPDATE ebas_registry.tenant_admins 
SET password_hash = '$argon2id$v=19$m=65536,t=4,p=1$NEW_HASH' 
WHERE email = 'superadmin@ebassoft.com';
```

Generate hash:
```php
password_hash('YourNewPassword', PASSWORD_ARGON2ID);
```

**School Admin Accounts:**
Each school's default admin is in its own database:
```sql
USE ebas_st_edmond;
UPDATE users SET password_hash = '$argon2id$...' WHERE email = 'admin@e2060.com';
```

### 2. Database Isolation

Each school's data lives in a separate database:
- `ebas_st_edmond` → ST EDMOND PRIMARY SCHOOL
- `ebas_greenfield_academy` → Greenfield Academy

**A bug in one school's data cannot corrupt another school's data.**

### 3. Session Isolation

Sessions are stored in separate directories:
- `storage/sessions/st-edmond/`
- `storage/sessions/greenfield-academy/`

**A session from School A cannot be used to access School B.**

### 4. Rate Limiting

`RateLimitMiddleware` stores shared counters under `storage/rate_limits`, keyed by the client IP and route category; User-Agent changes do not create new buckets. In addition to login protection, high-volume endpoints are capped per IP:

- Search and suggestion endpoints: 120 requests per minute across the search routes.
- PDF, spreadsheet, CSV, and marks-export endpoints: 30 requests per minute across export routes.
- Student and grading import actions: 10 requests per minute across import routes.

Exceeding a limit returns HTTP 429. Users behind the same public IP share these category limits. The application uses `REMOTE_ADDR`; configure a trusted proxy policy before relying on forwarded client-IP headers.

---

## 🧪 Testing the Setup

### 1. Test Tenant Resolution (Local)

**Edit your `hosts` file:**

**Windows:** `C:\Windows\System32\drivers\etc\hosts`  
**Linux/Mac:** `/etc/hosts`

Add:
```
127.0.0.1  st-edmond.localhost
127.0.0.1  greenfield.localhost
```

**Start PHP server:**
```bash
php -S localhost:8000 -t public
```

**Access schools:**
- `http://st-edmond.localhost:8000/login` → ST EDMOND
- `http://greenfield.localhost:8000/login` → Greenfield

### 2. Test Super-Admin Portal

```
http://localhost:8000/super-admin/login
```

Login and verify:
- You can see the schools list
- You can create a new school
- Activation/deactivation toggle works

### 3. Test Data Isolation

1. Login to School A
2. Create a student
3. Login to School B
4. Verify the student from School A is NOT visible

### 4. Test Session Isolation

1. Login to School A as `admin@e2060.com`
2. Copy the `PHPSESSID` cookie value
3. Try to access School B with the same cookie → Should redirect to login

---

## 🌍 Production Deployment

### DNS Setup

**Wildcard subdomain:**
```
*.yoursaas.com  →  A Record  →  Your Server IP (e.g. 123.45.67.89)
```

**Verify:**
```bash
nslookup st-edmond.yoursaas.com
# Should resolve to your server IP
```

### SSL Certificate (Wildcard)

Use **Let's Encrypt** with Certbot:

```bash
sudo certbot certonly --manual --preferred-challenges=dns \
  -d yoursaas.com -d *.yoursaas.com
```

**Apache VirtualHost:**
```apache
<VirtualHost *:443>
    ServerName yoursaas.com
    ServerAlias *.yoursaas.com
    DocumentRoot /var/www/myschool/public

    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/yoursaas.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/yoursaas.com/privkey.pem

    <Directory /var/www/myschool/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

For per-school custom domains, configure `CERTBOT_EMAIL`, `SSL_WEBROOT`, and `SSL_CERTIFICATE_DIR` in `.env`, then assign each hostname under **Super Admin → Domains & SSL**. Point the hostname's DNS to this server and run:

```bash
php scripts/provision-tenant-ssl.php greenfield-academy
```

Certbot validates and renews the certificate; your web server still needs a matching virtual host and TLS certificate paths. Keep Certbot's renewal timer enabled.

### Environment Variables (Production)

Update `.env`:
```env
APP_ENV=production
APP_DEBUG=false
SESSION_SECURE=true
SAAS_BASE_DOMAIN=yoursaas.com
TENANT_SLUG=     # Leave blank for multi-school
```

### File Permissions

```bash
chown -R www-data:www-data /var/www/myschool/storage
chown -R www-data:www-data /var/www/myschool/public/uploads
chmod -R 755 /var/www/myschool/storage
chmod -R 755 /var/www/myschool/public/uploads
```

---

## 📊 Monitoring & Maintenance

### Database Backups (Per School)

**Manual backup:**
```bash
mysqldump -u root -p ebas_st_edmond > backups/st-edmond-$(date +%Y%m%d).sql
```

**Automated (daily):**
```bash
#!/bin/bash
# /var/scripts/backup-tenants.sh

SCHOOLS=$(mysql -u root -p'PASSWORD' -e "SELECT db_name FROM ebas_registry.tenants WHERE is_active=1" -sN)

for DB in $SCHOOLS; do
  mysqldump -u root -p'PASSWORD' $DB > /backups/${DB}-$(date +%Y%m%d).sql
  gzip /backups/${DB}-$(date +%Y%m%d).sql
done

# Delete backups older than 30 days
find /backups -name "*.sql.gz" -mtime +30 -delete
```

Add to cron:
```bash
0 2 * * * /var/scripts/backup-tenants.sh
```

### Log Rotation

Each school logs to `storage/logs/{slug}/app-YYYY-MM-DD.log`. Rotate them:

```bash
#!/bin/bash
# Delete logs older than 90 days
find /var/www/myschool/storage/logs -name "app-*.log" -mtime +90 -delete
```

### Teacher Duty Roster Email Reminders

The duty roster reminder job checks active schools daily. It sends a reminder two days before a Monday duty week (and retries the following day if needed), followed by a good-duty email on Monday. It runs in the configured `APP_TIMEZONE`, defaulting to `Africa/Nairobi`.

Configure working SMTP details in `.env` (`MAIL_ENABLED=true`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_FROM_ADDRESS`, and any required `MAIL_USERNAME`, `MAIL_PASSWORD`, and `MAIL_ENCRYPTION`) before expecting email delivery. Run a read-only check with:

```powershell
php scripts/send-teacher-duty-reminders.php --dry-run
```

On Windows, register `scripts/send-teacher-duty-reminders.php` in Task Scheduler to run daily at 08:00, with **Run task as soon as possible after a scheduled start is missed** enabled. Use `php.exe` as the program, the script path as the argument, and the project root as the **Start in** directory. On Linux, add this cron entry:

```cron
0 8 * * * cd /path/to/myschool && php scripts/send-teacher-duty-reminders.php
```

### Monitor Disk Usage

```bash
du -sh /var/www/myschool/public/uploads/*
```

### Registry Database

**List all schools:**
```sql
SELECT slug, name, is_active, created_at FROM ebas_registry.tenants ORDER BY created_at DESC;
```

**Check inactive schools:**
```sql
SELECT slug, name FROM ebas_registry.tenants WHERE is_active = 0;
```

---

## 🐛 Troubleshooting

### "Tenant not found"

**Cause:** Subdomain or slug doesn't match any record in `ebas_registry.tenants`.

**Fix:**
```sql
SELECT * FROM ebas_registry.tenants WHERE slug = 'your-slug';
-- If missing, insert or fix the slug/subdomain
```

### Database connection failed

**Cause:** Wrong DB credentials in the registry for that tenant.

**Fix:**
```sql
UPDATE ebas_registry.tenants 
SET db_host='localhost', db_username='root', db_password='' 
WHERE slug='st-edmond';
```

### Session not persisting

**Cause:** Session directory doesn't exist or isn't writable.

**Fix:**
```bash
mkdir -p storage/sessions/st-edmond
chmod 755 storage/sessions/st-edmond
chown www-data:www-data storage/sessions/st-edmond
```

### Permissions always denying access

**Cause:** Cached permissions are stale after a role/permission change.

**Fix:** Clear cache manually:
```php
$cache = new \E2060\Core\Cache(BASE_PATH . '/storage/cache', 'st-edmond');
$cache->flush();
```

Or via CLI:
```bash
rm -rf storage/cache/st-edmond/*
```

---

## 🎯 Capacity Planning

### Server Sizing

| Schools | RAM | CPU | Storage |
|---------|-----|-----|---------|
| 1–10    | 4GB | 2 cores | 50GB SSD |
| 10–50   | 8GB | 4 cores | 100GB SSD |
| 50–100  | 16GB | 8 cores | 250GB SSD |
| 100+    | 32GB+ | 16 cores | 500GB SSD + load balancer |

### Database Sizing

Average per school:
- 500 students: ~50MB
- 1,000 students: ~100MB
- 5,000 students: ~500MB

**100 schools × 100MB = 10GB total** (very manageable).

---

## ✅ What You Now Have

✓ **Separate database per school** (strongest data isolation)  
✓ **Tenant resolution** via subdomain, custom domain, or ENV  
✓ **Super-admin portal** to manage schools  
✓ **CLI provisioning scripts** for automation  
✓ **Per-tenant sessions** (no cross-school session leaks)  
✓ **Per-tenant storage** (uploads, logs, cache)  
✓ **File-based cache** (10-min TTL on permissions)  
✓ **Fully backward-compatible** (existing single school keeps working)  
✓ **Production-ready** (security, rate-limiting, session isolation intact)

---

## 🚦 Next Steps

1. **Change super-admin password** (`superadmin@ebassoft.com`)
2. **Test locally** with hosts file + subdomains
3. **Add a second school** via the super-admin portal
4. **Configure DNS wildcard** for production
5. **Set up SSL certificate** (Let's Encrypt wildcard)
6. **Enable OPcache** in `php.ini`
7. **Set up automated backups** (daily mysqldump per school)
8. **Monitor disk usage** (`du -sh public/uploads/*`)

---

## 📞 Support

For questions or issues:
- Check logs: `storage/logs/{slug}/app-YYYY-MM-DD.log`
- Review this document
- Inspect registry: `SELECT * FROM ebas_registry.tenants;`

**You now have a production-grade multitenant school management system capable of serving 100+ schools. 🎉**
