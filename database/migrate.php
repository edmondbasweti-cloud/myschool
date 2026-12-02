<?php

/**
 * Database Migration Script
 * 
 * Run this script to apply all database migrations:
 * php database/migrate.php
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

// Load environment variables
$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

// Get database configuration
$host = $_ENV['DB_HOST'] ?? 'localhost';
$port = (int)($_ENV['DB_PORT'] ?? 3306);
$user = $_ENV['DB_USERNAME'] ?? $_ENV['DB_USER'] ?? 'root';
$password = $_ENV['DB_PASSWORD'] ?? $_ENV['DB_PASS'] ?? '';
$database = $_ENV['DB_DATABASE'] ?? $_ENV['DB_NAME'] ?? 'e2060_school';
$charset = $_ENV['DB_CHARSET'] ?? 'utf8mb4';

// Create connection
try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset={$charset}",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    echo "✓ Connected to MySQL\n";

    echo "✓ Database '{$database}' selected\n\n";

    // List of migrations to run in order
    $migrations = [
        '001_create_initial_schema.sql',
        '002_create_students_schema.sql',
        '003_create_finance_schema.sql',
        '004_create_academics_schema.sql',
        '005_create_timetable_schema.sql',
        '006_create_grading_schema.sql',
        '007_create_transcripts_schema.sql',
        '008_create_sms_logs.sql',
        '009_create_messages.sql',
        '009_document_exchange_permissions.sql',
        '011_seed_kenyan_grades.sql',
        '012_create_library_schema.sql',
        '013_seed_junior_school_grading_scale.sql',
        '014_enhance_assessment_workflow.sql',
        '015_enhance_finance_management.sql',
        '016_finance_approver_admin_role.sql',
        '017_finance_expenses_budgets_voteheads_scholarships.sql',
        '018_general_ledger.sql',
        '019_finance_payment_edits.sql',
        '020_transport_management.sql',
        '021_role_based_access_control_upgrade.sql',
        '022_parent_fee_access.sql',
        '023_transcript_management_permission.sql',
        '024_teacher_mark_permissions.sql',
        '025_student_portal_link.sql',
        '026_teacher_user_profiles.sql',
        '027_teacher_portal_permissions.sql',
        '028_teacher_profile_photos.sql',
        '029_portal_announcements.sql',
        '030_elearning_phase1.sql',
        '031_elearning_lesson_materials.sql',
        '032_scholarship_edits_reversals.sql',
        '033_elearning_online_exams.sql',
        '034_deputy_headteacher_portal.sql',
        '036_hr_leave_management.sql',
        '037_deputy_fee_structure_access.sql',
        '038_deputy_assessment_workflow.sql',
        '039_bursar_role_portal.sql',
        '040_role_portal_menu_access.sql',
        '041_deputy_fee_payment_read_access.sql',
        '042_school_governance_members.sql',
        '043_hr_payroll.sql',
        '044_finance_bulk_cheque_payments.sql',
        '045_fix_default_timetable_afternoon_times.sql',
        '046_departments.sql',
        '047_password_reset_tokens.sql',
        '048_user_payroll_inclusion.sql',
        '049_tenant_admin_first_login_password.sql',
        '050_users_photo_path.sql',
        '054_mpesa_transactions.sql',
        '055_school_mpesa_settings.sql',
        '057_seed_cbc_learning_areas.sql',
        '058_dean_elearning_access.sql',
    ];

    $onlyMigration = null;
    foreach (array_slice($argv ?? [], 1) as $argument) {
        if (str_starts_with($argument, '--only=')) {
            $onlyMigration = substr($argument, strlen('--only='));
            break;
        }
    }
    if ($onlyMigration !== null) {
        if (!in_array($onlyMigration, $migrations, true)) {
            throw new InvalidArgumentException('Unknown migration: ' . $onlyMigration);
        }
        $migrations = [$onlyMigration];
    }

    $migrationsDir = __DIR__ . '/migrations';
    $appliedCount = 0;
    $skippedCount = 0;

    echo "Running migrations...\n";
    echo str_repeat('=', 60) . "\n";

    foreach ($migrations as $migration) {
        $migrationPath = $migrationsDir . '/' . $migration;

        if (!file_exists($migrationPath)) {
            echo "⚠ Skipped: {$migration} (file not found)\n";
            $skippedCount++;
            continue;
        }

        try {
            $sql = file_get_contents($migrationPath);
            if ($sql === false) {
                throw new RuntimeException("Unable to read migration: {$migration}");
            }
            $sql = preg_replace('/^[ \t]*--[^\r\n]*(?:\r?\n|$)/m', '', $sql) ?? $sql;
            
            // Better SQL parsing: split by CREATE TABLE or INSERT
            $statements = [];
            $current = '';
            $in_string = false;
            $string_char = '';
            
            for ($i = 0; $i < strlen($sql); $i++) {
                $char = $sql[$i];
                $prev_char = $i > 0 ? $sql[$i - 1] : '';
                
                // Handle string escaping
                if (($char === '"' || $char === "'") && $prev_char !== '\\') {
                    if (!$in_string) {
                        $in_string = true;
                        $string_char = $char;
                    } else if ($char === $string_char) {
                        $in_string = false;
                    }
                }
                
                $current .= $char;
                
                // Check for statement end
                if (!$in_string && $char === ';') {
                    $stmt = trim($current);
                    // Remove the trailing semicolon
                    $stmt = trim(substr($stmt, 0, -1));
                    
                    // Filter out comments and empty statements
                    if (!empty($stmt) && !str_starts_with($stmt, '--')) {
                        $statements[] = $stmt;
                    }
                    $current = '';
                }
            }
            
            // Execute each statement
            foreach ($statements as $statement) {
                if (!empty($statement)) {
                    $pdo->exec($statement);
                }
            }

            echo "✓ Applied: {$migration}\n";
            $appliedCount++;

        } catch (PDOException $e) {
            // Check if it's just a "table already exists" warning
            if (strpos($e->getMessage(), 'already exists') !== false) {
                echo "⊘ Already exists: {$migration}\n";
                $skippedCount++;
            } else {
                echo "✗ Error in {$migration}: " . $e->getMessage() . "\n";
                if ($onlyMigration !== null) {
                    throw $e;
                }
            }
        }
    }

    echo str_repeat('=', 60) . "\n\n";

    // Summary
    echo "Migration Summary:\n";
    echo "  Applied: {$appliedCount}\n";
    echo "  Skipped: {$skippedCount}\n";
    echo "  Total:   " . count($migrations) . "\n\n";

    // Verify tables were created
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

    echo "Created Tables (" . count($tables) . "):\n";
    foreach ($tables as $table) {
        echo "  • {$table}\n";
    }

    echo "\n✓ Migration completed successfully!\n";

} catch (PDOException $e) {
    echo "✗ Database Error: " . $e->getMessage() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
