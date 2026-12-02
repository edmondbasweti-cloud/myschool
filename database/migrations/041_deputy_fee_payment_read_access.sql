-- Let the Deputy Headteacher review all fee payment history and print documents
-- without granting finance management, approval, expense, or reporting access.
INSERT INTO permissions (permission_key,name,description,category) VALUES
    ('finance.payments.view','View Fee Payment History','View all fee payments, linked invoices, and printable receipts','Finance')
ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description),category=VALUES(category);

INSERT IGNORE INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id
FROM roles r
JOIN permissions p ON p.permission_key IN ('finance.payments.view','finance.parent_view','finance.class_view')
WHERE LOWER(TRIM(r.name)) IN ('admin','accounts','bursar');
