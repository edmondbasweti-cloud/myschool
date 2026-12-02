USE ebas_registry;

ALTER TABLE billing_payments
    MODIFY payment_method ENUM('mpesa_till','mpesa_paybill','bank_transfer','manual','mpesa_manual','cheque') NOT NULL,
    ADD COLUMN IF NOT EXISTS cheque_number VARCHAR(100) NULL AFTER mpesa_message,
    ADD COLUMN IF NOT EXISTS sender_name VARCHAR(200) NULL AFTER cheque_number,
    ADD COLUMN IF NOT EXISTS notes VARCHAR(500) NULL AFTER sender_name;

INSERT IGNORE INTO registry_migrations (version) VALUES ('034_billing_manual_payment_fields');
