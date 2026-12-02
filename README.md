# e2060 SCHOOL - Foundation

Premium CBC/CBE School Management System for Kenyan Schools

**Version:** 1.0.0 Foundation  
**Company:** e2060 Technologies  
**PHP Version:** 8.5+

## 🚀 Foundation Features

This foundation includes:

✅ **Modern MVC Architecture**
- Modular monolithic structure
- Dependency injection container
- Custom PHP router with middleware support
- Repository pattern for data access

✅ **Security Features**
- Secure authentication with Argon2id password hashing
- CSRF protection on all state-changing requests
- Rate limiting to prevent brute force attacks
- Security headers (XSS, MIME-sniffing, Clickjacking protection)
- Prepared statements for SQL injection prevention
- Session management with automatic regeneration

✅ **Access Control**
- Role-based access control (RBAC)
- Granular permission system
- 5 default roles: Super Admin, Admin, Teacher, Student, Parent
- Permission checking at service level

✅ **Audit & Logging**
- Complete audit trail of user actions
- Application logging with multiple severity levels
- Failed login attempt tracking
- IP address and user agent logging

✅ **Professional UI**
- Mobile-first responsive design
- Tailwind CSS styling
- Brand colors (#087A48 primary green)
- PWA-ready with manifest.json

## 📁 Project Structure

```
myschool/
├── public/              # Web root (point Apache here)
│   ├── index.php        # Application entry point
│   ├── .htaccess        # Apache rewrite rules
│   └── manifest.json    # PWA manifest
├── src/
│   ├── Core/            # Framework components
│   │   ├── Application.php
│   │   ├── Container.php
│   │   ├── Router.php
│   │   ├── Database.php
│   │   ├── Session.php
│   │   ├── Config.php
│   │   └── Logger.php
│   ├── Controllers/     # Request handlers
│   │   ├── Controller.php (base)
│   │   ├── AuthController.php
│   │   └── DashboardController.php
│   ├── Services/        # Business logic
│   │   ├── AuthService.php
│   │   └── PermissionService.php
│   ├── Repositories/    # Data access
│   │   ├── UserRepository.php
│   │   ├── PermissionRepository.php
│   │   └── AuditLogRepository.php
│   ├── Validators/      # Input validation
│   │   ├── Validator.php (base)
│   │   └── LoginValidator.php
│   └── Middleware/      # Request processing
│       ├── AuthMiddleware.php
│       ├── CsrfMiddleware.php
│       ├── RateLimitMiddleware.php
│       └── SecurityHeadersMiddleware.php
├── views/               # Templates
│   ├── layout/app.php
│   ├── auth/login.php
│   ├── dashboard/index.php
│   └── errors/404.php
├── database/
│   ├── migrations/      # SQL migrations
│   └── migrate.php      # Migration runner
├── routes/
│   └── web.php          # Route definitions
├── storage/
│   ├── logs/            # Application logs
│   ├── sessions/        # Session files
│   ├── cache/           # Cache files
│   └── uploads/         # User uploads
├── tests/               # PHPUnit tests
├── bootstrap/
│   └── app.php          # Application bootstrap
├── composer.json
├── .env.example
└── README.md
```

## 🔧 Installation on cPanel

### Step 1: Upload Files

1. Upload all files to your cPanel account (e.g., `/home/username/myschool/`)
2. The `public` folder should be your document root or create a subdomain pointing to it

### Step 2: Configure Database

1. In cPanel, create a MySQL database and user
2. Note the database name, username, and password

### Step 3: Environment Configuration

1. Copy `.env.example` to `.env`
```bash
cp .env.example .env
```

2. Edit `.env` with your database credentials:
```env
APP_NAME="e2060 SCHOOL"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourschool.com
APP_TIMEZONE=Africa/Nairobi

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_database_user
DB_PASSWORD=your_database_password

REGISTRY_DB_USERNAME=your_registry_database_user
REGISTRY_DB_PASSWORD=your_registry_database_password
SESSION_SECURE=true
SESSION_HTTPONLY=true
SESSION_SAMESITE=Strict
```

Generate a random key with `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"` and set it as `APP_KEY`. Use dedicated, non-root MySQL accounts with nonblank passwords for both databases and each tenant database. Production startup rejects debug mode, non-HTTPS URLs, insecure session cookies, placeholder keys, and root/blank database credentials.

### Step 4: Install Dependencies

SSH into your server and run:
```bash
cd /home/username/myschool
composer install --no-dev --optimize-autoloader
```

### Step 5: Set Permissions

```bash
find storage -type d -exec chmod 750 {} \;
find storage -type f -exec chmod 640 {} \;
find database -type d -exec chmod 750 {} \;
find database -type f -exec chmod 640 {} \;
chmod 600 .env
```

### Step 6: Run Migrations

```bash
php database/migrate.php
```

You should see:
```
Connected to database server.
Database 'your_database_name' ready.
Running migration: 001_create_initial_schema.sql...
✓ 001_create_initial_schema.sql completed successfully.

All migrations completed successfully!
Default login: admin@e2060.com / admin123
⚠ IMPORTANT: Change the default password immediately!
```

### Step 7: Configure Apache

Ensure your `.htaccess` is in the `public` folder and `mod_rewrite` is enabled.

For subdomain or addon domain in cPanel:
- Document Root should point to: `/home/username/myschool/public`

### Step 8: Access Application

Visit: `https://yourschool.com/login`

**Default Credentials:**
- Email: `admin@e2060.com`
- Password: `admin123`

⚠️ **CHANGE THIS PASSWORD IMMEDIATELY AFTER FIRST LOGIN**

## 🧪 Testing

Run the test suite:
```bash
./vendor/bin/phpunit
```

## 🔐 Security Checklist

Before going to production:

- [ ] Change default admin password
- [ ] Set `APP_DEBUG=false` in `.env`
- [ ] Generate strong `APP_KEY` in `.env`
- [ ] Enable HTTPS and set `SESSION_SECURE=true`, `SESSION_HTTPONLY=true`, and `SESSION_SAMESITE=Strict` (or `Lax`)
- [ ] Use dedicated non-root database accounts with nonblank passwords for the school and registry databases
- [ ] Point the web document root at `public/`; keep private uploads outside it
- [ ] Teacher photos are stored in `storage/private/` and served through an authenticated route; Apache rewrites legacy photo URLs through the app. If using Nginx, configure the equivalent route and deny direct access to legacy files.
- [ ] Review and adjust rate limits
- [ ] Set up regular database backups
- [ ] Restrict storage, database, and `.env` permissions to the application owner/group
- [ ] Keep `/.env` and `/vendor` outside web root or protected
- [ ] Review security headers in `.htaccess`

## 📊 Database Schema

The foundation includes these tables:

- **users** - User accounts
- **roles** - User roles (Super Admin, Admin, Teacher, Student, Parent)
- **permissions** - Granular permissions
- **role_permissions** - Role-permission mapping
- **audit_logs** - Complete audit trail

## Transport Management

The transport module covers vehicle, staff, route, student allocation, trip
attendance, maintenance, school-trip approval, and finance-integrated transport
charges. Setup instructions, permissions, and SMS/GPS integration status are
documented in [Transport Management](./docs/transport-management.md).

## 🎨 Branding

- **Primary Green:** `#087A48`
- **Secondary Green:** `#059669`
- **Background:** `#F7FAF8`
- **White:** `#FFFFFF`
- **Text:** `#1F2937`

## 🔄 Next Steps

The foundation is complete and ready for module development:

1. ✅ Foundation (Complete)
2. ⏳ Student Management (Pending approval)
3. ⏳ Teacher Management (Pending)
4. ⏳ Academic Management (Pending)
5. ⏳ Finance Management (Pending)
6. ⏳ Communication (Pending)
7. ⏳ Reports & Analytics (Pending)

## 📝 Technology Stack

- **Backend:** Pure PHP 8.5 (no Laravel)
- **Database:** MySQL 8 / MariaDB with PDO
- **Frontend:** Vue 3 (future modules)
- **Styling:** Tailwind CSS
- **Icons:** Lucide (future)
- **Server:** Apache/LiteSpeed on cPanel

## 🐛 Troubleshooting

### Database Connection Error
- Verify credentials in `.env`
- Check if database exists
- Ensure MySQL service is running

### 500 Internal Server Error
- Check Apache error logs
- Verify `.htaccess` is present
- Ensure `mod_rewrite` is enabled
- Check file permissions

### Session Issues
- Verify `storage/sessions` directory exists and is writable
- Check session configuration in `.env`

### Routing Not Working
- Ensure `.htaccess` is in `public` folder
- Verify Apache `AllowOverride All` is set
- Check if `mod_rewrite` is enabled

## 📞 Support

**Company:** e2060 Technologies  
**Product:** e2060 SCHOOL  
**Version:** 1.0.0 Foundation

---

© 2024 e2060 Technologies. All rights reserved.
