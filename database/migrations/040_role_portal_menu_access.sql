-- Permissions needed by the role-specific portal shortcuts and work queues.
INSERT IGNORE INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id
FROM roles r
JOIN permissions p ON p.permission_key IN ('attendance.view')
WHERE LOWER(TRIM(r.name)) IN ('dean','dean of studies');

INSERT IGNORE INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id
FROM roles r
JOIN permissions p ON p.permission_key IN ('library.books.view')
WHERE LOWER(TRIM(r.name))='librarian';
