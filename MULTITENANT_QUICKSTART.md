# 🚀 Multitenant Quick Start

Your system has been converted to multitenant. Follow these steps in order:

---

## ☑️ Step 1: Create the Registry Database (5 minutes)

Open your MySQL client or command line:

```bash
php database/install-registry.php
```

On Windows, run `.\install-registry.ps1` in PowerShell or `install-registry.bat` in Command Prompt. Preview without connecting to the database with `php database/install-registry.php --dry-run`.
You can also open `http://localhost:8000/login` and use **Install multitenant platform tables**, or go directly to `http://localhost:8000/setup/registry`. The web installer is restricted to local development requests and requires an explicit confirmation.

**What this does:**
- Creates `ebas_registry` database
- Creates tenant management tables
- Creates tenant analytics and billing tables
- Creates platform security event and temporary IP-block tables
- Registers your existing school as the first tenant
- Creates default super-admin account

**Verify:**
```sql
USE ebas_registry;
SELECT * FROM tenants;
-- Should show 1 row: st-edmond
```

---

## ☑️ Step 2: Update Your Environment (2 minutes)

Your `.env` file has been updated with these new lines:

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

**Local development:** Keep `TENANT_SLUG=st-edmond`  
**Production SaaS:** Remove `TENANT_SLUG` and use subdomains

**No changes needed right now** — the defaults are correct.

---

## ☑️ Step 3: Test Your Existing School (3 minutes)

Restart your development server:

```bash
php -S localhost:8000 -t public
```

**Access your school:**
```
http://localhost:8000/login
```

**Login with your existing credentials:**
- Email: `admin@e2060.com`
- Password: `admin123` (or whatever you changed it to)

**Verify:**
- Dashboard loads ✓
- Students list loads ✓
- Permissions work ✓

**Your existing school should work exactly as before.**

---

## ☑️ Step 4: Access Super-Admin Portal (2 minutes)

```
http://localhost:8000/super-admin/login
```

**Default credentials:**
- Email: `superadmin@ebassoft.com`
- Password: `Admin@2024`

**⚠️ CHANGE THIS PASSWORD IMMEDIATELY**

**You should see:**
- Schools list (1 school: ST EDMOND PRIMARY SCHOOL)
- "Add School" button

---

## ☑️ Step 5: Add a Test School (5 minutes)

In the super-admin portal:

1. Click **"+ Add School"**

2. Fill in:
   - **School name:** `Test Academy`
   - **URL slug:** `test-academy` (auto-filled)
   - **Plan:** Trial
   - **Database:** localhost / root / (blank password)

3. Click **"Create School"**

**Wait 10-30 seconds** while it:
- Creates database `ebas_test_academy`
- Runs all migrations
- Sets up storage directories

**Success message:**
```
School 'Test Academy' created successfully.
Access: test-academy.yoursaas.com
```

---

## ☑️ Step 6: Access the New School (3 minutes)

**For local testing, edit your hosts file:**

**Windows:**
```
C:\Windows\System32\drivers\etc\hosts
```

**Add this line:**
```
127.0.0.1  test-academy.localhost
```

**Save and close.**

**Access the new school:**
```
http://test-academy.localhost:8000/login
```

**Login:**
- Email: `admin@e2060.com`
- Password: `admin123`

**Verify:**
- It's a completely fresh school
- No students from your original school
- Different database (`ebas_test_academy`)

---

## ☑️ Step 7: Test Data Isolation (5 minutes)

### Add a student to School A

1. Access `http://localhost:8000/login` (original school)
2. Login as admin
3. Go to Students → Add Student
4. Create: `John Doe`

### Check School B

1. Access `http://test-academy.localhost:8000/login`
2. Login as admin
3. Go to Students
4. **Verify: John Doe is NOT there** ✓

**Data is fully isolated between schools.**

---

## ☑️ Step 8: CLI Tools (Optional, 2 minutes)

**List all schools:**
```bash
php scripts/list-tenants.php
```

**Add a school via CLI:**
```bash
php scripts/provision-tenant.php --name="Another School" --slug=another-school
```

**Deactivate a school:**
```bash
php scripts/deactivate-tenant.php --slug=test-academy
```

**Reactivate:**
```bash
php scripts/deactivate-tenant.php --slug=test-academy --activate
```

---

## ☑️ You're Done! 🎉

Your system is now fully multitenant. Here's what you can do:

### For Testing/Development
- Keep `TENANT_SLUG=st-edmond` in `.env`
- Access via `http://localhost:8000`
- Use hosts file for additional test schools

### For Production (100 schools)
1. Remove `TENANT_SLUG` from `.env`
2. Set up DNS wildcard: `*.yoursaas.com` → Your server IP
3. Set `SAAS_BASE_DOMAIN=yoursaas.com`
4. Get SSL certificate (Let's Encrypt wildcard)
5. Each school gets: `https://schoolname.yoursaas.com`

---

## 🔑 Important Default Passwords

**Change these immediately in production:**

**Super-Admin:**
```sql
-- Generate new hash:
-- php -r "echo password_hash('YourNewPassword', PASSWORD_ARGON2ID);"

UPDATE ebas_registry.tenant_admins 
SET password_hash = '$argon2id$v=19$m=65536,t=4,p=1$NEW_HASH_HERE' 
WHERE email = 'superadmin@ebassoft.com';
```

**School Admin (per school):**
```sql
USE ebas_st_edmond;
UPDATE users 
SET password_hash = '$argon2id$v=19$m=65536,t=4,p=1$NEW_HASH_HERE' 
WHERE email = 'admin@e2060.com';
```

---

## 📂 File Structure Overview

```
database/
  └── tenant_registry.sql          ← Registry schema (run once)

src/
  ├── Core/
  │   ├── TenantManager.php        ← Resolves which school
  │   ├── TenantNotFoundException.php
  │   ├── Cache.php                ← File-based cache
  │   ├── Database.php             ← Now supports tenant switching
  │   └── Session.php              ← Per-tenant sessions
  ├── Middleware/
  │   └── TenantMiddleware.php     ← Runs first on every request
  ├── Controllers/
  │   └── SuperAdminController.php ← Platform admin
  └── Services/
      ├── TenantProvisioningService.php ← Creates schools
      └── PermissionService.php    ← Now cached (10 min)

scripts/
  ├── provision-tenant.php         ← CLI: add school
  ├── list-tenants.php             ← CLI: list schools
  └── deactivate-tenant.php        ← CLI: deactivate school

views/
  └── super-admin/
      ├── login.php                ← Platform login
      ├── tenants.php              ← Schools list
      └── create-tenant.php        ← Add school form

storage/
  ├── sessions/
  │   ├── st-edmond/               ← School A sessions
  │   └── test-academy/            ← School B sessions
  ├── cache/
  │   ├── st-edmond/               ← Cached permissions
  │   └── test-academy/
  ├── logs/
  │   ├── st-edmond/
  │   └── test-academy/
  └── tenants/
      ├── st-edmond/config/school.json
      └── test-academy/config/school.json
```

---

## 🆘 Troubleshooting

### "Tenant not found" error

**Cause:** Subdomain/slug doesn't exist in registry

**Fix:**
```sql
SELECT * FROM ebas_registry.tenants WHERE slug = 'your-slug';
-- Check if it exists and is_active = 1
```

### "Database connection failed"

**Cause:** Wrong credentials in registry

**Fix:**
```sql
UPDATE ebas_registry.tenants 
SET db_host='localhost', db_username='root', db_password='' 
WHERE slug='st-edmond';
```

### Super-admin portal shows blank/404

**Cause:** Routes not loaded or middleware order wrong

**Fix:** Check `routes/web.php` has the super-admin block at the bottom

### Sessions not working across page loads

**Cause:** Session directory doesn't exist

**Fix:**
```bash
mkdir -p storage/sessions/st-edmond
chmod 755 storage/sessions/st-edmond
```

---

## 📖 Full Documentation

For detailed information, see:
- **MULTITENANT_SETUP.md** — Complete guide (architecture, production deployment, monitoring)

---

## ✅ Verification Checklist

Before going to production, verify:

- [ ] Registry database created
- [ ] Existing school still works
- [ ] Super-admin portal accessible
- [ ] Can create a new school
- [ ] Data isolation verified (students in School A not visible in School B)
- [ ] Session isolation verified (School A session can't access School B)
- [ ] Super-admin password changed
- [ ] School admin passwords changed
- [ ] DNS wildcard configured (production only)
- [ ] SSL certificate installed (production only)
- [ ] OPcache enabled (production only)
- [ ] Backups configured (production only)

---

**Your multitenant system is ready. Add schools, test isolation, and deploy to production when ready! 🚀**
