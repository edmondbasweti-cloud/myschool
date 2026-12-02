-- Demo teacher accounts and profiles. Safe to run more than once.
-- Sign-in password for all demo accounts: TeacherDemo123!
-- All email addresses use the reserved example.test domain.

DROP TEMPORARY TABLE IF EXISTS sample_demo_teachers;
CREATE TEMPORARY TABLE sample_demo_teachers (
    employee_number VARCHAR(50) NOT NULL PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    department VARCHAR(100) NOT NULL,
    specialization VARCHAR(100) NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    qualification VARCHAR(255) NOT NULL,
    experience_years INT UNSIGNED NOT NULL
) ENGINE=MEMORY;

INSERT INTO sample_demo_teachers VALUES
('DEMO-TCH-001','Amina','Njoroge','demo.teacher01@example.test','Languages','Kiswahili','0700000101','Bachelor of Education',8),
('DEMO-TCH-002','Daniel','Otieno','demo.teacher02@example.test','Languages','English','0700000102','Bachelor of Education',6),
('DEMO-TCH-003','Grace','Wanjiku','demo.teacher03@example.test','Mathematics','Mathematics','0700000103','Bachelor of Education',10),
('DEMO-TCH-004','Peter','Mwangi','demo.teacher04@example.test','Sciences','Integrated Science','0700000104','Bachelor of Science Education',7),
('DEMO-TCH-005','Lucy','Achieng','demo.teacher05@example.test','Humanities','Social Studies','0700000105','Bachelor of Education',5),
('DEMO-TCH-006','Samuel','Kiptoo','demo.teacher06@example.test','Creative Arts','Creative Arts','0700000106','Diploma in Education',4),
('DEMO-TCH-007','Faith','Muthoni','demo.teacher07@example.test','Pre-Primary','Early Childhood Education','0700000107','Diploma in ECDE',9),
('DEMO-TCH-008','Brian','Wekesa','demo.teacher08@example.test','Technical Studies','Pre-Technical Studies','0700000108','Bachelor of Technology Education',3),
('DEMO-TCH-009','Janet','Muli','demo.teacher09@example.test','Languages','English and Literature','0700000109','Bachelor of Education',12),
('DEMO-TCH-010','David','Kariuki','demo.teacher10@example.test','Mathematics','Mathematics and ICT','0700000110','Bachelor of Education',6);

-- Shared demonstration-only password hash for TeacherDemo123! (Argon2id).
INSERT INTO users (email, password_hash, first_name, last_name, role_id, is_active, deleted_at)
SELECT seed.email,
       '$argon2id$v=19$m=65536,t=4,p=1$QlhNWG5UYTFQZGp6aHE3cA$vxmMZhqJvW3BGEgc+4mf+H9LHZOQLnWPgvgcRbtZ1E4',
       seed.first_name, seed.last_name, r.id, 1, NULL
FROM sample_demo_teachers seed
JOIN roles r ON r.name='Teacher'
ON DUPLICATE KEY UPDATE first_name=VALUES(first_name), last_name=VALUES(last_name),
    role_id=VALUES(role_id), is_active=1, deleted_at=NULL;

UPDATE teachers t
JOIN users u ON u.id=t.user_id
JOIN sample_demo_teachers seed
  ON BINARY seed.email = BINARY u.email
SET t.employee_number=seed.employee_number, t.qualification=seed.qualification,
    t.specialization=seed.specialization, t.department=seed.department, t.phone_number=seed.phone_number,
    t.experience_years=seed.experience_years, t.is_active=1, t.deleted_at=NULL;

INSERT INTO teachers (user_id, employee_number, qualification, specialization, date_of_joining,
                      department, phone_number, experience_years, is_active, deleted_at)
SELECT u.id, seed.employee_number, seed.qualification, seed.specialization, '2022-01-10',
       seed.department, seed.phone_number, seed.experience_years, 1, NULL
FROM sample_demo_teachers seed
JOIN users u
  ON BINARY u.email = BINARY seed.email
WHERE NOT EXISTS (SELECT 1 FROM teachers existing WHERE existing.user_id=u.id)
  AND NOT EXISTS (SELECT 1 FROM teachers existing WHERE BINARY existing.employee_number=BINARY seed.employee_number);

SELECT COUNT(*) AS demo_teachers_added_or_reactivated
FROM teachers t
JOIN users u ON u.id=t.user_id
WHERE u.email LIKE 'demo.teacher%@example.test';

DROP TEMPORARY TABLE sample_demo_teachers;
