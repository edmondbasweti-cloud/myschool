# E2060 School - Database Setup Guide

This guide will help you set up all the databases for the E2060 School Management System.

## Prerequisites

- XAMPP (or MySQL Server) installed and running
- PHP installed (usually comes with XAMPP)
- Composer dependencies installed (`composer install`)

## Quick Start

### For Windows Users

1. **Create the database** in MySQL and grant the configured database user access to it.

2. **Navigate to project directory:**
   ```
   cd c:\xampp\htdocs\myschool
   ```

3. **Run the migration script:**
   ```
   migrate.bat
   ```

   Or directly with PHP:
   ```
   php database/migrate.php
   ```

### For Linux/Mac Users

1. **Create the database** in MySQL and grant the configured database user access to it.

2. **Navigate to project directory:**
   ```
   cd /path/to/myschool
   ```

3. **Make the script executable:**
   ```
   chmod +x migrate.sh
   ```

4. **Run the migration script:**
   ```
   ./migrate.sh
   ```

   Or directly with PHP:
   ```
   php database/migrate.php
   ```

## What Gets Created

The migration script will automatically create the following tables:

### Core System Tables
- `roles` - User roles (Admin, Teacher, Student, etc.)
- `users` - System users
- `permissions` - Access permissions
- `role_permissions` - Role-permission mappings
- `audit_logs` - System audit trail

### Student Management
- `grades` - Grade levels (Grade 1-6, Form 1-4)
- `streams` - Class streams (A, B, C, etc.)
- `students` - Student records
- `student_records` - Academic records
- `conversations` - User-to-user conversations
- `messages` - Messages exchanged between users

### Academics
- `subjects` - Subject courses
- `teachers` - Teacher profiles
- `subject_teachers` - Teacher-subject assignments
- `classes` - Class sections
- `class_enrollments` - Student enrollments
- `attendance` - Class attendance records

### Timetable
- `timetable_periods` - Class periods (1st-8th)
- `school_days` - School calendar
- `class_timetables` - Class schedules
- `teacher_availability` - Teacher availability
- `room_bookings` - Room reservations

### Grading & Assessments
- `grading_scales` - Grading systems (A-E, numeric, etc.)
- `grading_scale_ranges` - Grade ranges and points
- `assessment_types` - Assessment categories
- `assessments` - Individual assessments/exams
- `student_marks` - Student scores
- `term_grades` - Consolidated term grades
- `student_performance` - Performance tracking

### Transcripts & Reports
- `academic_transcripts` - Student transcripts
- `transcript_details` - Transcript subject details
- `report_cards` - Report cards
- `report_card_subjects` - Report card lines
- `student_activities` - Co-curricular activities
- `behavioral_records` - Conduct records
- `discipline_cases` - Disciplinary records
- `academic_achievements` - Awards and honors
- `student_progress_tracking` - Progress over time

## Total: 40+ Tables

## Database Configuration

The script uses configuration from your `.env` file. `DB_USERNAME`, `DB_PASSWORD`, and `DB_DATABASE` are preferred; `DB_USER`, `DB_PASS`, and `DB_NAME` remain supported for existing installations.

```

To apply only a missing migration without re-running earlier schema files, pass its filename:

```
php database/migrate.php --only=009_create_messages.sql
```
DB_HOST=localhost
DB_PORT=3306
DB_USERNAME=root
DB_PASSWORD=
DB_DATABASE=e2060_school
```

If these values are not in your `.env`, the script will use defaults.

## Development demo accounts

For local development only, create clickable demo accounts for each school role and a platform administrator with:

```powershell
php database\sample_data\seed_demo_accounts.php
```

The script requires `APP_ENV=development` and the sample student `TEST-SEED-2026-001` from `database/sample_data/seed_20_test_students.sql`. All demo accounts use `Demo@1234`; the login page displays them only in development mode. Never use these accounts in production.

## Verification

After running the migration script, you should see:

✓ Connected to MySQL
✓ Database 'e2060_school' selected
✓ All migration files applied

Plus a complete list of all created tables.

## Troubleshooting

### "PHP is not installed or not in PATH"
- Install PHP or add it to your system PATH environment variable
- On Windows with XAMPP: `C:\xampp\php` should be in PATH

### "Database connection failed"
- Ensure MySQL/XAMPP is running
- Check DB credentials in `.env` file
- Default is: host=localhost, user=root, pass=(empty)

### "Table already exists" warnings
- This is normal if running migrations twice
- The script will skip existing tables

### "Access denied for user 'root'@'localhost'"
- Check your `.env` file DB credentials
- Verify MySQL is running with the correct user/password

## Manual Database Setup

If the script doesn't work, you can manually run migrations:

```bash
# Connect to MySQL
mysql -u root -p

# Create database
CREATE DATABASE e2060_school;

# Select database
USE e2060_school;

# Then run each SQL file in order:
SOURCE database/migrations/001_create_initial_schema.sql;
SOURCE database/migrations/002_create_students_schema.sql;
SOURCE database/migrations/003_create_finance_schema.sql;
SOURCE database/migrations/004_create_academics_schema.sql;
SOURCE database/migrations/005_create_timetable_schema.sql;
SOURCE database/migrations/006_create_grading_schema.sql;
SOURCE database/migrations/007_create_transcripts_schema.sql;
```

## Default User

After migration, the system will have a default admin user:

- **Email:** admin@e2060.com
- **Password:** admin123
- **Role:** Super Admin

⚠️ **IMPORTANT:** Change this password immediately in production!

## Next Steps

1. Run migrations using the script
2. Verify all tables were created
3. Log in with default credentials
4. Create additional teachers and students
5. Set up your school's grades and subjects

## Need Help?

Check the logs:
- Application logs: `storage/logs/app-YYYY-MM-DD.log`
- Check specific table structure: `DESCRIBE table_name;`

---

For more information, see `README.md` and `QUICK_START.md`
