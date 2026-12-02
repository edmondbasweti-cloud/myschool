USE ebas_registry;

ALTER TABLE school_registration_requests
    ADD COLUMN IF NOT EXISTS student_count INT UNSIGNED NULL AFTER admin_email,
    ADD COLUMN IF NOT EXISTS teacher_count INT UNSIGNED NULL AFTER student_count,
    ADD COLUMN IF NOT EXISTS school_location VARCHAR(255) NULL AFTER teacher_count,
    ADD COLUMN IF NOT EXISTS contact_person VARCHAR(200) NULL AFTER school_location;
