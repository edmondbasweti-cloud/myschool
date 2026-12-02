ALTER TABLE grading_scales ADD COLUMN IF NOT EXISTS grade_level INT UNSIGNED AFTER scale_type;
ALTER TABLE grading_scales ADD COLUMN IF NOT EXISTS assessment_type VARCHAR(100) AFTER grade_level;
ALTER TABLE grading_scales ADD COLUMN IF NOT EXISTS academic_year VARCHAR(10) AFTER assessment_type;

INSERT INTO grading_scales (name, description, scale_type, grade_level, assessment_type, academic_year, is_active) VALUES
('Junior School - CBC 8 Level', 'Junior School achievement scale EE1 to BE2, aligned with KNEC KJSEA reporting', 'CBC', 7, 'KJSEA', '2026', 1)
ON DUPLICATE KEY UPDATE description=VALUES(description), scale_type=VALUES(scale_type), is_active=1;

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, description, color_code, points)
SELECT id, 'EE1', 'Exceeding Expectation 1', 90, 100, 'Exceeding Expectation', '#047857', 8 FROM grading_scales WHERE name='Junior School - CBC 8 Level' AND academic_year='2026'
ON DUPLICATE KEY UPDATE grade_code=VALUES(grade_code), grade_name=VALUES(grade_name), description=VALUES(description), color_code=VALUES(color_code), points=VALUES(points);

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, description, color_code, points)
SELECT id, 'EE2', 'Exceeding Expectation 2', 75, 89.99, 'Exceeding Expectation', '#059669', 7 FROM grading_scales WHERE name='Junior School - CBC 8 Level' AND academic_year='2026'
ON DUPLICATE KEY UPDATE grade_code=VALUES(grade_code), grade_name=VALUES(grade_name), description=VALUES(description), color_code=VALUES(color_code), points=VALUES(points);

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, description, color_code, points)
SELECT id, 'ME1', 'Meeting Expectation 1', 58, 74.99, 'Meeting Expectation', '#0f766e', 6 FROM grading_scales WHERE name='Junior School - CBC 8 Level' AND academic_year='2026'
ON DUPLICATE KEY UPDATE grade_code=VALUES(grade_code), grade_name=VALUES(grade_name), description=VALUES(description), color_code=VALUES(color_code), points=VALUES(points);

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, description, color_code, points)
SELECT id, 'ME2', 'Meeting Expectation 2', 41, 57.99, 'Meeting Expectation', '#0891b2', 5 FROM grading_scales WHERE name='Junior School - CBC 8 Level' AND academic_year='2026'
ON DUPLICATE KEY UPDATE grade_code=VALUES(grade_code), grade_name=VALUES(grade_name), description=VALUES(description), color_code=VALUES(color_code), points=VALUES(points);

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, description, color_code, points)
SELECT id, 'AE1', 'Approaching Expectation 1', 31, 40.99, 'Approaching Expectation', '#d97706', 4 FROM grading_scales WHERE name='Junior School - CBC 8 Level' AND academic_year='2026'
ON DUPLICATE KEY UPDATE grade_code=VALUES(grade_code), grade_name=VALUES(grade_name), description=VALUES(description), color_code=VALUES(color_code), points=VALUES(points);

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, description, color_code, points)
SELECT id, 'AE2', 'Approaching Expectation 2', 21, 30.99, 'Approaching Expectation', '#ea580c', 3 FROM grading_scales WHERE name='Junior School - CBC 8 Level' AND academic_year='2026'
ON DUPLICATE KEY UPDATE grade_code=VALUES(grade_code), grade_name=VALUES(grade_name), description=VALUES(description), color_code=VALUES(color_code), points=VALUES(points);

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, description, color_code, points)
SELECT id, 'BE1', 'Below Expectation 1', 11, 20.99, 'Below Expectation', '#dc2626', 2 FROM grading_scales WHERE name='Junior School - CBC 8 Level' AND academic_year='2026'
ON DUPLICATE KEY UPDATE grade_code=VALUES(grade_code), grade_name=VALUES(grade_name), description=VALUES(description), color_code=VALUES(color_code), points=VALUES(points);

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, description, color_code, points)
SELECT id, 'BE2', 'Below Expectation 2', 0, 10.99, 'Below Expectation', '#991b1b', 1 FROM grading_scales WHERE name='Junior School - CBC 8 Level' AND academic_year='2026'
ON DUPLICATE KEY UPDATE grade_code=VALUES(grade_code), grade_name=VALUES(grade_name), description=VALUES(description), color_code=VALUES(color_code), points=VALUES(points);
