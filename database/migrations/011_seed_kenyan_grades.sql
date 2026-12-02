-- Align the default grade list with the Kenyan CBC levels requested by the school.
-- Preserve existing student and stream links by renaming legacy Form 1-3 records.
UPDATE grades SET name='Grade 7', level=10, description='CBC Junior School Grade 7', is_active=1 WHERE name='Form 1';
UPDATE grades SET name='Grade 8', level=11, description='CBC Junior School Grade 8', is_active=1 WHERE name='Form 2';
UPDATE grades SET name='Grade 9', level=12, description='CBC Junior School Grade 9', is_active=1 WHERE name='Form 3';
UPDATE grades SET is_active=0 WHERE name='Form 4';

INSERT INTO grades (name, level, description, is_active) VALUES
('Play Group', 1, 'Early Years Education - Play Group', 1),
('PP1', 2, 'Pre-Primary 1', 1),
('PP2', 3, 'Pre-Primary 2', 1),
('Grade 1', 4, 'CBC Primary Grade 1', 1),
('Grade 2', 5, 'CBC Primary Grade 2', 1),
('Grade 3', 6, 'CBC Primary Grade 3', 1),
('Grade 4', 7, 'CBC Primary Grade 4', 1),
('Grade 5', 8, 'CBC Primary Grade 5', 1),
('Grade 6', 9, 'CBC Primary Grade 6', 1),
('Grade 7', 10, 'CBC Junior School Grade 7', 1),
('Grade 8', 11, 'CBC Junior School Grade 8', 1),
('Grade 9', 12, 'CBC Junior School Grade 9', 1)
ON DUPLICATE KEY UPDATE level=VALUES(level), description=VALUES(description), is_active=1;

-- Ensure each requested grade has at least one stream for student enrollment.
INSERT INTO streams (grade_id, name, class_code, capacity, is_active)
SELECT g.id, 'Stream A', CONCAT(REPLACE(g.name, ' ', ''), 'A'), 50, 1
FROM grades g
LEFT JOIN streams s ON s.grade_id=g.id
WHERE g.name IN ('Play Group','PP1','PP2','Grade 1','Grade 2','Grade 3','Grade 4','Grade 5','Grade 6','Grade 7','Grade 8','Grade 9')
  AND s.id IS NULL;
