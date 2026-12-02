-- Every Teacher login should have a staff profile so it appears in Teachers and can be assigned.
INSERT INTO teachers (user_id, employee_number, is_active)
SELECT u.id, CONCAT('TCH-', LPAD(u.id, 6, '0')), u.is_active
FROM users u
JOIN roles r ON r.id=u.role_id
LEFT JOIN teachers t ON t.user_id=u.id
WHERE LOWER(r.name)='teacher' AND u.deleted_at IS NULL AND t.id IS NULL;
