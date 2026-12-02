INSERT INTO permissions (permission_key, name, description, category) VALUES
('students.export', 'Export Students', 'Export authorized student roster data', 'Students'),
('students.import', 'Import Students', 'Preview and import validated student workbooks', 'Students'),
('finance.export', 'Export Finance', 'Export authorized invoices, payments, and expense reports', 'Finance')
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    category = VALUES(category);

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name IN ('Super Admin', 'Admin')
  AND p.permission_key IN ('students.export', 'students.import', 'finance.export')
ON DUPLICATE KEY UPDATE role_id = role_id;
