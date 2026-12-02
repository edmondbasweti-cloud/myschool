INSERT INTO permissions (permission_key, name, description, category) VALUES
('finance.parent_view','View Linked Student Fees','View linked children invoices, statements and receipts','Finance')
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), category = VALUES(category);

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name IN ('Parent','Accounts') AND p.permission_key = 'finance.parent_view';
