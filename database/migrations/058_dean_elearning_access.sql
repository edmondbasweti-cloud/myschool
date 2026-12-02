INSERT INTO permissions (permission_key,name,description,category)
VALUES
    ('elearning.view','View eLearning','Access courses and learning dashboard for permitted classes','eLearning'),
    ('elearning.manage_all','Manage all eLearning','Manage courses and lessons across the school','eLearning')
ON DUPLICATE KEY UPDATE
    name=VALUES(name),
    description=VALUES(description),
    category=VALUES(category);

INSERT IGNORE INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id
FROM roles r
JOIN permissions p ON p.permission_key IN ('elearning.view','elearning.manage_all')
WHERE LOWER(TRIM(r.name)) IN ('dean','dean of studies');
