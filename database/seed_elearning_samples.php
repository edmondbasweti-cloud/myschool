<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;
use E2060\Core\Database;
use E2060\Repositories\ElearningRepository;

Dotenv::createImmutable(dirname(__DIR__))->load();
$db = new Database([
    'connection' => $_ENV['DB_CONNECTION'],
    'host' => $_ENV['DB_HOST'],
    'port' => (int)$_ENV['DB_PORT'],
    'database' => $_ENV['DB_DATABASE'],
    'username' => $_ENV['DB_USERNAME'],
    'password' => $_ENV['DB_PASSWORD'],
    'charset' => $_ENV['DB_CHARSET'],
]);

$emptyCourses = $db->query(
    'SELECT ec.id,ec.title,ec.created_by,s.name AS subject_name
     FROM elearning_courses ec
     JOIN classes c ON c.id=ec.class_id
     JOIN subjects s ON s.id=c.subject_id
     WHERE NOT EXISTS (
         SELECT 1 FROM elearning_sections es
         JOIN elearning_lessons el ON el.section_id=es.id
         WHERE es.course_id=ec.id
     )
     ORDER BY ec.id'
);

if (!$emptyCourses) {
    echo "No empty eLearning courses found; no records were changed.\n";
    exit(0);
}

$repository = new ElearningRepository($db);
foreach ($emptyCourses as $course) {
    $count = $repository->addSampleLessons(
        (int)$course['id'],
        (string)$course['subject_name'],
        (int)$course['created_by']
    );
    echo 'Added ' . $count . ' sample lessons to course #' . (int)$course['id'] . ': ' . $course['title'] . "\n";
}
