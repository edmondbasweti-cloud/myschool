-- The Admin role is the Deputy Headteacher operations role, not unrestricted Superadmin.
-- Ensure the permission keys required by the deputy menu exist on fresh installs.
INSERT INTO permissions (permission_key,name,description,category) VALUES
    ('students.view','View Students','View student records','Students'),
    ('students.create','Create Students','Create student records','Students'),
    ('students.edit','Edit Students','Edit student records','Students'),
    ('students.delete','Delete Students','Delete student records','Students'),
    ('students.manage','Manage Students','Create and update student records','Students'),
    ('students.import','Import Students','Import student data','Students'),
    ('students.export','Export Students','Export student data','Students'),
    ('students.promote','Promote Students','Manage student promotions and exits','Students'),
    ('teachers.view','View Teachers','View teacher records','Teachers'),
    ('teachers.create','Create Teachers','Create teacher records','Teachers'),
    ('teachers.edit','Edit Teachers','Edit teacher records','Teachers'),
    ('teachers.delete','Delete Teachers','Delete teacher records','Teachers'),
    ('teachers.manage','Manage Teachers','Create and update teacher records','Teachers'),
    ('academics.view','View Academics','View classes and subjects','Academics'),
    ('academics.manage','Manage Academics','Manage classes and subjects','Academics'),
    ('attendance.view','View Attendance','View attendance records','Attendance'),
    ('attendance.manage','Manage Attendance','Record and manage attendance','Attendance'),
    ('discipline.view','View Discipline','View student discipline records','Discipline'),
    ('discipline.manage','Manage Discipline','Record and manage discipline cases','Discipline'),
    ('transport.view','View Transport','View school transport operations','Transport'),
    ('transport.manage','Manage Transport','Manage school transport operations','Transport'),
    ('timetable.view','View Timetable','View class timetables','Timetable'),
    ('timetable.manage','Manage Timetable','Manage class timetables','Timetable'),
    ('reports.view','View Reports','View school reports','Reports'),
    ('reports.manage','Manage Reports','Manage school reports','Reports'),
    ('reports.academic','View Academic Reports','View school academic performance reports','Reports'),
    ('hr.view','View HR','View staff and leave records','HR'),
    ('resources.view','View Resources','View school resources','Resources'),
    ('communication.view','View Communication','View school messages and announcements','Communication'),
    ('communication.manage','Manage Communication','Send school communication','Communication'),
    ('assessments.view','View Assessments','View assessments','Assessments'),
    ('grading.view','View Grades','View student grades','Grading'),
    ('transcripts.view','View Transcripts','View student transcripts','Transcripts'),
    ('library.view','View Library','View library catalogue and loans','Library'),
    ('library.books.view','View Book Catalogue','View the library catalogue','Library'),
    ('elearning.view','View eLearning','Access courses and learning dashboard for permitted classes','eLearning')
ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description),category=VALUES(category);

-- Give the Deputy Headteacher the operational and academic oversight menu. Finance,
-- payroll, account administration, settings, and role management remain excluded.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r CROSS JOIN permissions p
WHERE LOWER(TRIM(r.name))='admin' AND p.permission_key IN (
    'students.view','students.create','students.edit','students.delete','students.manage','students.import','students.export','students.promote',
    'teachers.view','teachers.create','teachers.edit','teachers.delete','teachers.manage',
    'academics.view','academics.manage','attendance.view','attendance.manage','discipline.view','discipline.manage',
    'transport.view','transport.manage','timetable.view','timetable.manage','reports.view','reports.manage','reports.academic',
    'hr.view','resources.view','communication.view','communication.manage','assessments.view','grading.view','transcripts.view',
    'library.view','library.books.view','elearning.view'
);
