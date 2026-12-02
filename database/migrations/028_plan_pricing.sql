USE ebas_registry;

CREATE TABLE IF NOT EXISTS registry_migrations (
    version     VARCHAR(100) PRIMARY KEY,
    applied_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE billing_plans
    ADD COLUMN IF NOT EXISTS setup_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER price_annually;

INSERT INTO billing_plans (name, description, price_monthly, price_annually, setup_fee, max_students, max_users, max_storage_gb, features)
VALUES
    ('Free Trial', 'Free 30-day trial', 0.00,    0.00,     0.00,    100,   10,  1,   JSON_ARRAY('Basic features', '30 days free')),
    ('Starter',    'Small schools',     1000.00,  10000.00, 5999.00, 500,   20,  5,   JSON_ARRAY('All core features', 'Email support')),
    ('Standard',   'Growing schools',   1800.00,  18000.00, 7999.00, 2000,  50,  20,  JSON_ARRAY('All core features', 'Priority support', 'Custom branding')),
    ('Premium',    'Large schools',     2900.00,  29000.00, 9999.00, 10000, 200, 100, JSON_ARRAY('All features', 'Dedicated support', 'Custom domain', 'SLA guarantee'))
ON DUPLICATE KEY UPDATE
    description    = VALUES(description),
    price_monthly  = VALUES(price_monthly),
    price_annually = VALUES(price_annually),
    setup_fee      = VALUES(setup_fee),
    max_students   = VALUES(max_students),
    max_users      = VALUES(max_users),
    max_storage_gb = VALUES(max_storage_gb),
    features       = VALUES(features);

UPDATE billing_plans
SET name = 'Legacy Trial', is_active = 0
WHERE name = 'Trial'
  AND NOT EXISTS (SELECT 1 FROM registry_migrations WHERE version = '028_plan_pricing');

UPDATE billing_plans
SET name = 'Legacy Basic', is_active = 0
WHERE name = 'Basic'
  AND NOT EXISTS (SELECT 1 FROM registry_migrations WHERE version = '028_plan_pricing');

UPDATE billing_plans
SET name = 'Legacy Enterprise', is_active = 0
WHERE name = 'Enterprise'
  AND NOT EXISTS (SELECT 1 FROM registry_migrations WHERE version = '028_plan_pricing');

UPDATE tenants
SET plan = CASE LOWER(plan)
    WHEN 'trial' THEN 'free_trial'
    WHEN 'basic' THEN 'starter'
    ELSE plan
END
WHERE LOWER(plan) IN ('trial', 'basic')
  AND NOT EXISTS (SELECT 1 FROM registry_migrations WHERE version = '028_plan_pricing');

INSERT IGNORE INTO registry_migrations (version) VALUES ('028_plan_pricing');
