# e2060 SCHOOL - Quick Start (3 Steps)

## Step 1: Install Dependencies
```bash
composer install
```

## Step 2: Run Database Setup
```bash
php database/migrate.php
```

## Step 3: Start Server
```bash
cd public
php -S localhost:8000 index.php
```

## Access Application
```
http://localhost:8000/login
```

## Default Login
- **Email:** admin@e2060.com
- **Password:** admin123

⚠️ Change password after first login!

---

Done! Your school management system is ready.
