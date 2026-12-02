-- Keep online exam scores in eLearning attempt records, separate from academic marks.
ALTER TABLE elearning_online_exams
    ADD COLUMN IF NOT EXISTS term TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER course_id,
    ADD COLUMN IF NOT EXISTS max_points SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER term;

-- Retain the old assessment link only for historical records, and copy the metadata
-- needed by existing exams before new exams stop creating assessment rows.
UPDATE elearning_online_exams e
JOIN assessments a ON a.id=e.assessment_id
SET e.term=a.term,e.max_points=GREATEST(COALESCE(a.max_score,0),0);

-- Their authoritative scores remain in elearning_online_attempts.
DELETE sm
FROM student_marks sm
JOIN elearning_online_exams e ON e.assessment_id=sm.assessment_id
WHERE sm.teacher_comment='Auto-marked online exam';

DELETE h
FROM assessment_mark_history h
JOIN elearning_online_exams e ON e.assessment_id=h.assessment_id
WHERE h.action='online_exam_auto_mark';

ALTER TABLE elearning_online_exams
    DROP FOREIGN KEY IF EXISTS fk_elearning_online_exam_assessment,
    MODIFY COLUMN assessment_id INT UNSIGNED NULL;
