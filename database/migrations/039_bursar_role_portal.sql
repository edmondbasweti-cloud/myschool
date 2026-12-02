-- Provide an explicit Bursar role using the existing Accounts finance profile.
INSERT INTO roles (name,description) VALUES
    ('Bursar','School finance, fee collection, payment review, and budgeting')
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT IGNORE INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id
FROM roles r
JOIN permissions p ON p.permission_key IN (
    'system.view_dashboard','finance.view','finance.manage','finance.approve','finance.export',
    'finance.fees.manage','hr.payroll','audit.view'
)
WHERE LOWER(TRIM(r.name)) IN ('accounts','bursar');
