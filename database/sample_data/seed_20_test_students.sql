-- Sample student records for testing. Safe to run more than once.
-- Uses the first active Grade 1 stream; change the grade name below if needed.
-- This inserts database records directly. It does not send messages or create invoices.

DROP TEMPORARY TABLE IF EXISTS sample_test_students;
CREATE TEMPORARY TABLE sample_test_students (
    sequence_no TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100) NULL,
    last_name VARCHAR(100) NOT NULL,
    gender ENUM('Male','Female','Other') NOT NULL,
    date_of_birth DATE NOT NULL,
    guardian_name VARCHAR(100) NOT NULL,
    guardian_phone VARCHAR(20) NOT NULL,
    guardian_email VARCHAR(100) NOT NULL
) ENGINE=MEMORY;

INSERT INTO sample_test_students
    (sequence_no, first_name, middle_name, last_name, gender, date_of_birth, guardian_name, guardian_phone, guardian_email)
VALUES
    (1, 'Test Amani', NULL, 'Kamau', 'Male', '2018-01-12', 'Sample Parent 01', '0000000001', 'seed.parent01@example.test'),
    (2, 'Test Wanjiku', NULL, 'Otieno', 'Female', '2018-02-23', 'Sample Parent 02', '0000000002', 'seed.parent02@example.test'),
    (3, 'Test Baraka', NULL, 'Mwangi', 'Male', '2018-03-05', 'Sample Parent 03', '0000000003', 'seed.parent03@example.test'),
    (4, 'Test Zuri', NULL, 'Njoroge', 'Female', '2018-04-17', 'Sample Parent 04', '0000000004', 'seed.parent04@example.test'),
    (5, 'Test Jabari', NULL, 'Wekesa', 'Male', '2018-05-29', 'Sample Parent 05', '0000000005', 'seed.parent05@example.test'),
    (6, 'Test Akinyi', NULL, 'Omondi', 'Female', '2018-06-08', 'Sample Parent 06', '0000000006', 'seed.parent06@example.test'),
    (7, 'Test Taji', NULL, 'Kiptoo', 'Male', '2018-07-14', 'Sample Parent 07', '0000000007', 'seed.parent07@example.test'),
    (8, 'Test Neema', NULL, 'Muthoni', 'Female', '2018-08-21', 'Sample Parent 08', '0000000008', 'seed.parent08@example.test'),
    (9, 'Test Kito', NULL, 'Mutua', 'Male', '2018-09-03', 'Sample Parent 09', '0000000009', 'seed.parent09@example.test'),
    (10, 'Test Nyambura', NULL, 'Ochieng', 'Female', '2018-10-11', 'Sample Parent 10', '0000000010', 'seed.parent10@example.test'),
    (11, 'Test Imani', NULL, 'Maina', 'Female', '2018-11-26', 'Sample Parent 11', '0000000011', 'seed.parent11@example.test'),
    (12, 'Test Omari', NULL, 'Kariuki', 'Male', '2018-12-09', 'Sample Parent 12', '0000000012', 'seed.parent12@example.test'),
    (13, 'Test Malaika', NULL, 'Wambui', 'Female', '2018-01-30', 'Sample Parent 13', '0000000013', 'seed.parent13@example.test'),
    (14, 'Test Charo', NULL, 'Mwachiro', 'Male', '2018-02-14', 'Sample Parent 14', '0000000014', 'seed.parent14@example.test'),
    (15, 'Test Atieno', NULL, 'Odhiambo', 'Female', '2018-03-22', 'Sample Parent 15', '0000000015', 'seed.parent15@example.test'),
    (16, 'Test Nuru', NULL, 'Kilonzo', 'Male', '2018-04-06', 'Sample Parent 16', '0000000016', 'seed.parent16@example.test'),
    (17, 'Test Pendo', NULL, 'Wanjala', 'Female', '2018-05-18', 'Sample Parent 17', '0000000017', 'seed.parent17@example.test'),
    (18, 'Test Simba', NULL, 'Kipchoge', 'Male', '2018-06-27', 'Sample Parent 18', '0000000018', 'seed.parent18@example.test'),
    (19, 'Test Asha', NULL, 'Muli', 'Female', '2018-07-09', 'Sample Parent 19', '0000000019', 'seed.parent19@example.test'),
    (20, 'Test Kamau', NULL, 'Barasa', 'Male', '2018-08-16', 'Sample Parent 20', '0000000020', 'seed.parent20@example.test');

SET @sample_grade_id := (SELECT id FROM grades WHERE name = 'Grade 1' AND is_active = 1 ORDER BY id LIMIT 1);
SET @sample_stream_id := (SELECT id FROM streams WHERE grade_id = @sample_grade_id AND is_active = 1 ORDER BY id LIMIT 1);

INSERT INTO students (
    admission_number, first_name, middle_name, last_name, gender, date_of_birth,
    nationality, grade_id, stream_id, admission_date, status,
    home_address, city, county,
    guardian_name, guardian_phone, guardian_email, guardian_relationship,
    emergency_contact_name, emergency_contact_phone, emergency_contact_relationship,
    is_active, created_at
)
SELECT
    CONCAT('TEST-SEED-2026-', LPAD(seed.sequence_no, 3, '0')),
    seed.first_name, seed.middle_name, seed.last_name, seed.gender, seed.date_of_birth,
    'Kenyan', grade.id, stream.id, '2026-01-05', 'Active',
    CONCAT('Sample Test Address ', LPAD(seed.sequence_no, 2, '0')),
    'Nairobi', 'Nairobi',
    seed.guardian_name, seed.guardian_phone, seed.guardian_email, 'Parent',
    seed.guardian_name, seed.guardian_phone, 'Parent',
    1, NOW()
FROM sample_test_students seed
JOIN grades grade ON grade.id = @sample_grade_id
JOIN streams stream ON stream.id = @sample_stream_id AND stream.grade_id = grade.id
WHERE NOT EXISTS (
    SELECT 1 FROM students existing
    WHERE existing.admission_number = CONCAT('TEST-SEED-2026-', LPAD(seed.sequence_no, 3, '0'))
);

-- If classes already exist for this grade and stream in academic year 2026,
-- enroll the test students in those classes so assessment and attendance can be tested.
INSERT IGNORE INTO class_enrollments (class_id, student_id, enrollment_date, status)
SELECT c.id, student.id, '2026-01-05', 'Enrolled'
FROM classes c
JOIN students student ON student.grade_id = c.grade_id AND student.stream_id = c.stream_id
WHERE c.grade_id = @sample_grade_id
  AND c.stream_id = @sample_stream_id
  AND c.academic_year = '2026'
  AND student.admission_number LIKE 'TEST-SEED-2026-%';

SELECT COUNT(*) AS test_students_added_or_already_present
FROM students
WHERE admission_number LIKE 'TEST-SEED-2026-%';

SELECT COUNT(*) AS test_class_enrollments
FROM class_enrollments enrollment
JOIN students student ON student.id = enrollment.student_id
WHERE student.admission_number LIKE 'TEST-SEED-2026-%'
  AND enrollment.status = 'Enrolled';

DROP TEMPORARY TABLE sample_test_students;
