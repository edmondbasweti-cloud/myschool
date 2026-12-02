-- Allow the Deputy Headteacher to configure fee schedules without granting access
-- to invoices, payments, financial reports, or other Finance surfaces.
INSERT INTO permissions (permission_key,name,description,category) VALUES
('finance.fees.manage','Manage Fee Structures','Create fee schedules and bill matching students without access to other Finance areas','Finance')
ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description),category=VALUES(category);

INSERT IGNORE INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id
FROM roles r JOIN permissions p ON p.permission_key='finance.fees.manage'
WHERE BINARY LOWER(TRIM(r.name))=BINARY 'admin';
