INSERT INTO permissions (permission_key, name, description, category) VALUES
('transcripts.manage','Manage Report Cards','Edit and finalize report cards','Transcripts')
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), category = VALUES(category);

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'Dean of Studies' AND p.permission_key = 'transcripts.manage';
