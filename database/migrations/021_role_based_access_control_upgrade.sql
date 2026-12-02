-- Upgrade existing role records and permission profiles without touching user records.
UPDATE roles SET name = 'Superadmin', description = 'Unrestricted system administrator' WHERE name = 'Super Admin';
INSERT INTO roles (name, description) VALUES
('Dean of Studies', 'Academic assessment and examination leadership'),
('Accounts', 'School finance and accounting'),
('Librarian', 'Library operations')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT INTO permissions (permission_key, name, description, category) VALUES
('students.manage','Manage Students','Create and update student records','Students'),
('teachers.manage','Manage Teachers','Create and update teacher records','Teachers'),
('attendance.view','View Attendance','View attendance records','Attendance'),
('attendance.manage','Manage Attendance','Record and manage attendance','Attendance'),
('discipline.view','View Discipline','View student discipline records','Discipline'),
('discipline.manage','Manage Discipline','Record and manage discipline cases','Discipline'),
('transport.view','View Transport','View school transport operations','Transport'),
('transport.manage','Manage Transport','Manage school transport operations','Transport'),
('library.view','View Library','View library catalogue and loans','Library'),
('library.manage','Manage Library','Manage library operations','Library'),
('marks.enter','Enter Marks','Enter and submit assessment marks','Grading'),
('results.approve','Approve Results','Review and approve assessment results','Grading'),
('reports.academic','View Academic Reports','View school academic performance reports','Reports'),
('finance.approve','Approve Finance','Approve financial transactions','Finance'),
('hr.view','View HR','View staff and leave records','HR'),
('hr.manage','Manage HR','Manage staff and leave records','HR'),
('hr.payroll','Manage Payroll','View and manage payroll','HR'),
('resources.view','View Resources','View school resources','Resources'),
('communication.view','View Communication','View school messages and announcements','Communication'),
('communication.manage','Manage Communication','Send school communication','Communication')
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), category = VALUES(category);

-- Replace role mappings with the approved default profiles. Existing users retain their role IDs.
DELETE rp FROM role_permissions rp JOIN roles r ON r.id = rp.role_id
WHERE r.name IN ('Superadmin','Admin','Dean of Studies','Accounts','Librarian','Teacher','Parent','Student');

-- Superadmin receives every permission, including permissions added in later migrations.
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p WHERE r.name = 'Superadmin';

-- Deputy Headteacher: school operations and academic oversight, explicitly no Finance or Payroll grants.
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'Admin' AND p.permission_key IN (
 'system.view_dashboard','students.view','students.create','students.edit','students.delete','students.manage','students.import','students.export',
 'teachers.view','teachers.create','teachers.edit','teachers.delete','teachers.manage','academics.view','academics.manage',
 'attendance.view','attendance.manage','discipline.view','discipline.manage','transport.view','transport.manage',
 'timetable.view','timetable.manage','reports.view','reports.manage','reports.academic','hr.view',
 'communication.view','communication.manage','resources.view');

-- Dean: academic workflow leadership, including independent result approval.
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'Dean of Studies' AND p.permission_key IN (
 'system.view_dashboard','academics.view','academics.manage','assessments.view','assessments.manage',
 'grading.view','grading.manage','marks.enter','results.approve','transcripts.view','transcripts.generate',
 'reports.view','reports.manage','reports.academic','timetable.view','students.view');

-- Accounts: financial operations and accounting, payroll access belongs to Accounts, not Admin.
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'Accounts' AND p.permission_key IN (
 'system.view_dashboard','finance.view','finance.manage','finance.export','finance.approve','hr.payroll','audit.view');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'Librarian' AND p.permission_key IN ('system.view_dashboard','library.view','library.manage','students.view');

-- Teachers can enter marks but have no result approval permission.
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'Teacher' AND p.permission_key IN (
 'system.view_dashboard','students.view','academics.view','timetable.view','attendance.view','attendance.manage',
 'grading.view','grading.manage','marks.enter','assessments.view','assessments.manage','transcripts.view','reports.view');

-- Parent and Student receive only dashboard permissions until record-level ownership routes exist.
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name IN ('Parent','Student') AND p.permission_key = 'system.view_dashboard';
