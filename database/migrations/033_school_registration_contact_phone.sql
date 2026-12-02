USE ebas_registry;

ALTER TABLE school_registration_requests
    ADD COLUMN IF NOT EXISTS contact_phone VARCHAR(30) NULL AFTER contact_person;
