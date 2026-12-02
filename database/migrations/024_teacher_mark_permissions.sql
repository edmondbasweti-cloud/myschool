-- Teachers can enter/submit marks but cannot create assessments or administer grading.
DELETE rp FROM role_permissions rp
JOIN roles r ON r.id=rp.role_id
JOIN permissions p ON p.id=rp.permission_id
WHERE r.name='Teacher' AND p.permission_key IN ('assessments.manage','grading.manage');
