<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

$host = $_ENV['DB_HOST'] ?? 'localhost';
$user = $_ENV['DB_USER'] ?? 'root';
$password = $_ENV['DB_PASS'] ?? '';
$database = $_ENV['DB_NAME'] ?? 'e2060_school';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$database}",
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $tables = [
        'academic_achievements',
        'behavioral_records',
        'discipline_cases',
        'student_activities',
        'report_card_subjects',
        'report_cards',
        'transcript_details',
        'academic_transcripts',
        'student_progress_tracking',
        'student_performance',
        'term_grades',
        'student_marks',
        'assessments',
        'assessment_types',
        'grading_scale_ranges',
        'grading_scales',
        'room_bookings',
        'teacher_availability',
        'class_timetables',
        'school_days',
        'timetable_periods',
        'attendance',
        'class_enrollments',
        'classes',
        'subject_teachers',
        'teachers',
        'subjects',
    ];

    foreach ($tables as $table) {
        $pdo->exec("DROP TABLE IF EXISTS {$table}");
        echo "Dropped: {$table}\n";
    }

    echo "\n✓ All tables dropped successfully\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
