SET @inventory_receipts_created_by_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'inventory_receipts'
      AND COLUMN_NAME = 'created_by'
);

SET @inventory_receipts_created_by_migration = IF(
    @inventory_receipts_created_by_exists = 0,
    'ALTER TABLE inventory_receipts ADD COLUMN created_by BIGINT UNSIGNED NULL AFTER employee_id, ADD KEY idx_inventory_receipts_created_by (created_by), ADD CONSTRAINT fk_inventory_receipts_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL',
    'SELECT 1'
);

PREPARE inventory_receipts_created_by_statement FROM @inventory_receipts_created_by_migration;
EXECUTE inventory_receipts_created_by_statement;
DEALLOCATE PREPARE inventory_receipts_created_by_statement;
