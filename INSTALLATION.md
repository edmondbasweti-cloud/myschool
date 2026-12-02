# e2060 SCHOOL - Quick Installation Guide

## Prerequisites

- PHP 8.2 or higher
- MySQL 8.0 or MariaDB 10.5+
- Apache with mod_rewrite
- Composer
- cPanel hosting (or equivalent)

## Quick Install (5 Minutes)

### 1. Upload Files
Upload entire project to: `/home/username/myschool/`

### 2. Create Database
In cPanel → MySQL Databases:
- Create database: `username_e2060school`
- Create user: `username_e2060user`
- Add user to database with ALL PRIVILEGES

### 3. Configure Environment
```bash
cd /home/username/myschool
cp .env.example .env
nano .env
```

Update these lines:
```env
DB_DATABASE=username_e2060school
DB_USERNAME=username_e2060user
DB_PASSWORD=your-secure-password

APP_URL=https://newlife2025.co.ke
APP_ENV=production
APP_DEBUG=false
SESSION_SECURE=true
SESSION_HTTPONLY=true
SESSION_SAMESITE=Strict
```
Generate `APP_KEY` with `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`. Use dedicated non-root MySQL accounts with nonblank passwords for the school database, registry database, and each tenant database. Point the web document root at `public/`; production startup rejects unsafe configuration.
The deployment `.env` takes precedence over `config.php`; `config.php` is optional and is intentionally excluded from Git.

### 4. Install Dependencies
```bash
composer install --no-dev --optimize-autoloader
```

### 5. Set Permissions
```bash
find storage -type d -exec chmod 750 {} \;
find storage -type f -exec chmod 640 {} \;
find database -type d -exec chmod 750 {} \;
find database -type f -exec chmod 640 {} \;
chmod 600 .env
```

### 6. Run Migrations
```bash
php database/migrate.php
```

Expected output:
```
✓ All migrations completed successfully!
Default login: admin@e2060.com / admin123
```

### 7. Configure Domain

**Option A: Main Domain**
- In cPanel → Domains
- Set Document Root to: `/home/username/myschool/public`

**Option B: Subdomain**
- Create subdomain: `school.yourdomain.com`
- Set Document Root to: `/home/username/myschool/public`

**If cPanel locks the main domain to `public_html`:**
- Keep the main domain document root unchanged and leave the full repository outside it, for example at `/home/username/repositories/myschool`.
- Temporarily copy `deploy/cpanel-main-root-lock.htaccess` to `public_html/.htaccess` before changing the document-root files.
- Create `public_html/public` and copy only `assets/`, `css/`, `js/`, `manifest.json`, `robots.txt`, and `service-worker.js` from the repository's `public` directory. Add `uploads/` or `storage/uploads/teachers/` only when those existing application files need to be migrated; do not copy `index.php`, `.htaccess`, `test.php`, or other PHP files.
- Copy `deploy/cpanel-main-root.htaccess` to `public_html/.htaccess` and `deploy/cpanel-main-root-index.php` to `public_html/index.php`.
- The wrapper expects the private clone at `/home/username/repositories/myschool`; it serves the copied public files while application code, dependencies, and `.env` remain outside the document root.
- Keep the temporary lock active until the private clone, public files, production configuration, and database are ready. The final rewrite rules block direct access to private-repository paths.

### 8. Verify Installation

Visit: `https://yourschool.com/login`

Login with:
- **Email:** admin@e2060.com
- **Password:** admin123

⚠️ **IMPORTANT: Change password immediately!**

## Post-Installation

### Generate Secure APP_KEY
```bash
php -r "echo bin2hex(random_bytes(16)) . PHP_EOL;"
```
Copy output to `.env` as `APP_KEY`

### Enable HTTPS
In cPanel → SSL/TLS:
- Install SSL certificate (Let's Encrypt recommended)
- Update `.env`: `SESSION_SECURE=true`

### Verify Security
- Access `/storage/` in browser → Should show 403 Forbidden
- Access `/.env` in browser → Should show 403 Forbidden
- Test login with wrong password 6 times → Should be rate limited

## Default Users

After migration, one user exists:

| Role | Email | Password |
|------|-------|----------|
| Super Admin | admin@e2060.com | admin123 |

**Change this password immediately!**

## Default Roles & Permissions

### Super Admin
- Full system access
- All permissions

### Admin
- View dashboard
- View settings
- Manage users (view, create, edit)
- View audit logs

### Teacher
- View dashboard

### Student
- View dashboard

### Parent
- View dashboard

## Verification Checklist

- [ ] Can access login page
- [ ] Can login with default credentials
- [ ] Dashboard loads correctly
- [ ] Can logout successfully
- [ ] Changed default admin password
- [ ] `.env` is not accessible via browser
- [ ] `/storage/` is not accessible via browser
- [ ] HTTPS is working (production)
- [ ] Session cookies are secure, HttpOnly, and SameSite Strict or Lax
- [ ] School and registry databases use dedicated non-root accounts with nonblank passwords
- [ ] Teacher photos are served through authenticated routes; configure equivalent access rules if using Nginx
- [ ] Session works across page loads

## Common Issues

### "Database connection failed"
**Solution:** Verify database credentials in `.env`

### "Class not found"
**Solution:** Run `composer install`

### "404 Not Found" on all pages
**Solution:** 
- Verify `.htaccess` exists in `public/`
- Enable mod_rewrite in Apache
- Check Apache error logs

### "Permission denied" on sessions
**Solution:** 
```bash
chmod -R 755 storage
chown -R username:username storage
```

### Rate limiting triggers too early
**Solution:** Adjust in `.env`:
```env
RATE_LIMIT_LOGIN=10
RATE_LIMIT_API=120
```

## Testing the Installation

### Test 1: Authentication
1. Visit `/login`
2. Enter wrong password 3 times
3. Check `storage/logs/` for entries
4. Login with correct credentials
5. Should redirect to dashboard

### Test 2: Session Management
1. Login successfully
2. Close browser
3. Reopen and visit `/dashboard`
4. Should redirect to login

### Test 3: CSRF Protection
Try accessing POST endpoint without CSRF token:
```bash
curl -X POST https://yourschool.com/login
```
Should return: `CSRF token validation failed`

### Test 4: Audit Logging
1. Login successfully
2. Query database:
```sql
SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 5;
```
Should show login event

## Need Help?

1. Check `storage/logs/app-YYYY-MM-DD.log`
2. Check Apache error logs in cPanel
3. Review `README.md` for detailed documentation
4. Verify all prerequisites are met

## Next Steps

Foundation is now installed and ready for module development!

Proceed to:
1. Change default admin password
2. Create additional admin users
3. Review permissions
4. Customize branding (optional)
5. Approve Student Management module development

---

© 2024 e2060 Technologies
