SET @receipt_cancelled_payment_status_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'inventory_receipts'
      AND COLUMN_NAME = 'payment_status'
      AND LOCATE('cancelled', COLUMN_TYPE) > 0
);

SET @receipt_cancelled_payment_status_migration = IF(
    @receipt_cancelled_payment_status_exists = 0,
    'ALTER TABLE inventory_receipts MODIFY COLUMN payment_status ENUM(''pending'', ''paid'', ''cancelled'') NOT NULL DEFAULT ''pending''',
    'SELECT 1'
);

PREPARE receipt_cancelled_payment_status_statement FROM @receipt_cancelled_payment_status_migration;
EXECUTE receipt_cancelled_payment_status_statement;
DEALLOCATE PREPARE receipt_cancelled_payment_status_statement;
