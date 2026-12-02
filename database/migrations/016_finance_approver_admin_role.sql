INSERT INTO permissions (permission_key, name, description, category)
VALUES ('finance.export', 'Export Finance', 'Export authorized invoices, payments, and expense reports', 'Finance')
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    category = VALUES(category);

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name IN ('Admin', 'Super Admin')
  AND p.permission_key IN ('finance.approve', 'finance.export')
ON DUPLICATE KEY UPDATE role_id = role_id;
