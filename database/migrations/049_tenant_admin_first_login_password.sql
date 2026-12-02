ALTER TABLE users
    ADD COLUMN IF NOT EXISTS must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active;

UPDATE users
SET is_active = 0
WHERE email = 'admin@e2060.com';
