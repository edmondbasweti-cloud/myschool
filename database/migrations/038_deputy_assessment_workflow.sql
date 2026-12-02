-- Let the Deputy Headteacher manage the complete assessment workflow, matching
-- the assessment tools available to an administrator.
INSERT INTO permissions (permission_key,name,description,category) VALUES
    ('assessments.view','View Assessments','View assessments','Assessments'),
    ('assessments.manage','Manage Assessments','Create and manage assessments','Assessments'),
    ('marks.enter','Enter Marks','Enter and submit assessment marks','Grading'),
    ('results.approve','Approve Results','Review and approve assessment results','Grading')
ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description),category=VALUES(category);

INSERT IGNORE INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id
FROM roles r
JOIN permissions p ON p.permission_key IN ('assessments.view','assessments.manage','marks.enter','results.approve')
WHERE LOWER(TRIM(r.name)) IN ('admin','deputy headteacher');
