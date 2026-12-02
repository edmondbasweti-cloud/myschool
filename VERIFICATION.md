# e2060 SCHOOL Foundation - Verification Guide

## Pre-Installation Verification

### 1. Check PHP Version
```bash
php -v
```
Expected: PHP 8.5.0 or higher

### 2. Check Required Extensions
```bash
php -m | grep -E "pdo|json|mbstring|openssl|session"
```
All should be listed.

### 3. Check Composer
```bash
composer --version
```
Expected: Composer version 2.x

## Installation Steps

### 1. Install Dependencies
```bash
cd c:\xampp\htdocs\myschool
composer install
```

Expected output:
```
Installing dependencies from lock file
...
Generating optimized autoload files
```

### 2. Run Database Migrations
```bash
php database/migrate.php
```

Expected output:
```
Connected to database server.
Database 'e2060_school' ready.
Running migration: 001_create_initial_schema.sql...
✓ 001_create_initial_schema.sql completed successfully.

All migrations completed successfully!
Default login: admin@e2060.com / admin123
⚠ IMPORTANT: Change the default password immediately!
```

### 3. Verify Database Tables
Connect to MySQL and run:
```sql
USE e2060_school;
SHOW TABLES;
```

Expected tables:
- audit_logs
- permissions
- role_permissions
- roles
- users

### 4. Verify Default Data
```sql
SELECT COUNT(*) FROM roles;
```
Expected: 5 roles

```sql
SELECT COUNT(*) FROM permissions;
```
Expected: 9 permissions

```sql
SELECT COUNT(*) FROM users;
```
Expected: 1 user (admin@e2060.com)

## Application Verification

### 1. Start Development Server
```bash
cd c:\xampp\htdocs\myschool\public
php -S localhost:8000 index.php
```

### 2. Access Login Page
Open browser: http://localhost:8000/login

Expected:
- ✓ Page loads without errors
- ✓ e2060 SCHOOL logo and branding visible
- ✓ Email and password fields present
- ✓ Green color scheme (#087A48)

### 3. Test Authentication

**Test Invalid Login:**
- Email: test@test.com
- Password: wrongpassword
- Expected: Error message "Invalid credentials"

**Test Valid Login:**
- Email: admin@e2060.com
- Password: admin123
- Expected: Redirect to /dashboard

### 4. Verify Dashboard
After login, you should see:
- ✓ Welcome message with user name
- ✓ Stats cards (Students, Teachers, Classes, Subjects)
- ✓ Quick Actions section
- ✓ System Status showing all green checkmarks
- ✓ Logout button in header

### 5. Test Session Management
- Click Logout
- Expected: Redirect to /login
- Try to access /dashboard directly
- Expected: Redirect to /login (protected route)

### 6. Test CSRF Protection
Open browser console and run:
```javascript
fetch('/login', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'email=test@test.com&password=test'
});
```
Expected: Error "CSRF token validation failed"

### 7. Test Rate Limiting
Try logging in with wrong password 6 times rapidly.
Expected: After 5 attempts, "Too many requests" error

### 8. Verify Audit Logging
After successful login, check database:
```sql
SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 5;
```
Expected: See login events with IP address and user agent

### 9. Check Application Logs
```bash
dir storage\logs
type storage\logs\app-*.log
```
Expected: Log file exists with application events

## Security Verification

### 1. Verify Protected Directories
Try accessing in browser:
- http://localhost:8000/../.env → Should fail
- http://localhost:8000/../storage/sessions → Should fail
- http://localhost:8000/../database → Should fail

### 2. Verify Headers
In browser DevTools → Network → Select any request → Headers

Should include:
- X-Content-Type-Options: nosniff
- X-Frame-Options: SAMEORIGIN
- X-XSS-Protection: 1; mode=block

### 3. Test Password Hashing
```sql
SELECT password_hash FROM users WHERE email = 'admin@e2060.com';
```
Expected: Argon2id hash starting with `$argon2id$`

### 4. Verify Session Security
Check session cookie in DevTools → Application → Cookies

Should have:
- HttpOnly: ✓
- SameSite: Strict
- Secure: ✓ (only if using HTTPS)

## Permission System Verification

### 1. Check Super Admin Permissions
Login as admin@e2060.com

Execute in browser console:
```javascript
console.log('User permissions loaded');
```

### 2. Verify Permission Checking
The admin should have access to:
- ✓ Dashboard
- ✓ All system features

### 3. Test Role Restrictions
Create a test user with "Student" role (future feature).
Expected: Limited permissions compared to admin.

## Performance Verification

### 1. Check Page Load Time
In browser DevTools → Network:
- Login page: < 500ms
- Dashboard page: < 1000ms

### 2. Check Database Query Performance
Enable slow query log and verify no queries > 1 second

### 3. Check Memory Usage
```bash
php -r "echo memory_get_usage() . PHP_EOL;"
```
Expected: Reasonable memory footprint

## PWA Verification

### 1. Check Manifest
Visit: http://localhost:8000/manifest.json

Expected: Valid JSON with app details

### 2. Service Worker Registration
In browser DevTools → Application → Service Workers
Expected: service-worker.js registered

### 3. Installability
Look for "Install" icon in browser address bar
Expected: App is installable

## Automated Tests

### Run PHPUnit Tests
```bash
.\vendor\bin\phpunit
```

Expected output:
```
PHPUnit 11.x

...

OK (X tests, Y assertions)
```

### Expected Tests to Pass:
- ✓ Authentication service tests
- ✓ Validator tests
- ✓ All unit tests

## Final Checklist

Foundation is complete when all these are ✓:

**Core Functionality:**
- [ ] PHP 8.5+ confirmed
- [ ] All dependencies installed
- [ ] Database migrated successfully
- [ ] 5 roles created
- [ ] 9 permissions created
- [ ] Default admin user created

**Security:**
- [ ] CSRF protection working
- [ ] Rate limiting working
- [ ] Session management secure
- [ ] Passwords using Argon2id
- [ ] Security headers present
- [ ] Protected directories not accessible

**Authentication:**
- [ ] Login page loads
- [ ] Valid login succeeds
- [ ] Invalid login fails
- [ ] Logout works
- [ ] Protected routes require auth
- [ ] Audit logging works

**User Interface:**
- [ ] Branding correct (#087A48 green)
- [ ] Dashboard displays properly
- [ ] Responsive design works
- [ ] No console errors
- [ ] PWA manifest present

**Testing:**
- [ ] PHPUnit tests pass
- [ ] Manual authentication tests pass
- [ ] Security tests pass

**Documentation:**
- [ ] README.md complete
- [ ] INSTALLATION.md clear
- [ ] Code comments present

## Troubleshooting

### Issue: Composer install fails
**Solution:** Ensure PHP 8.5+ and internet connection

### Issue: Migration fails with "Access denied"
**Solution:** Check DB credentials in .env

### Issue: 404 on all routes
**Solution:** 
- Ensure .htaccess in public folder
- Verify mod_rewrite enabled
- Check Apache config

### Issue: CSRF token errors
**Solution:**
- Clear browser cookies
- Check session.save_path writable
- Verify storage/sessions directory exists

### Issue: Rate limiting not working
**Solution:**
- Verify storage/rate_limits directory writable
- Check system time is correct

## Success Criteria

✅ **Foundation is APPROVED when:**

1. All verification steps pass
2. Login/logout cycle works flawlessly
3. Security features confirmed active
4. Dashboard displays correctly
5. Audit logging captures events
6. Tests pass
7. No PHP errors in logs
8. Performance is acceptable
9. Code follows SOLID principles
10. Documentation is complete

---

**IMPORTANT:** Do not proceed to Student Management module until this foundation is fully verified and approved.

---

© 2024 e2060 Technologies
