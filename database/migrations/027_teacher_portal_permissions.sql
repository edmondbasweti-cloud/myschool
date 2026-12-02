INSERT INTO permissions (permission_key,name,description,category) VALUES
('students.class_view','View Class Students','View only students in the teacher’s class-teacher stream','Students'),
('students.class_create','Add Class Students','Add students to the teacher’s class-teacher stream','Students'),
('students.class_edit','Edit Class Students','Edit only students in the teacher’s class-teacher stream','Students'),
('students.class_delete','Remove Class Students','Soft-delete only students in the teacher’s class-teacher stream','Students'),
('students.promote','Promote Students','Manage student promotions and exits','Students'),
('finance.class_view','View Class Fee Balances','View fee accounts for the teacher’s class-teacher stream','Finance'),
('library.books.view','View Book Catalogue','View the library catalogue','Library'),
('library.books.manage','Record Books','Add titles to the library catalogue','Library')
ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description),category=VALUES(category);

INSERT IGNORE INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.name='Teacher' AND p.permission_key IN (
 'students.class_view','students.class_create','students.class_edit','students.class_delete',
 'finance.class_view','library.books.view','library.books.manage','discipline.view','discipline.manage');

INSERT IGNORE INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.name='Admin' AND p.permission_key='students.promote';
