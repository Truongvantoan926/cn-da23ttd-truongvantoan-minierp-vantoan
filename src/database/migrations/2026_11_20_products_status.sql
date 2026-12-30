SET @products_status_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'products'
      AND COLUMN_NAME = 'status'
);

SET @products_status_migration = IF(
    @products_status_exists = 0,
    'ALTER TABLE products ADD COLUMN status ENUM(''active'', ''inactive'') NOT NULL DEFAULT ''active'' AFTER stock_qty',
    'DO 0'
);

PREPARE products_status_statement FROM @products_status_migration;
EXECUTE products_status_statement;
DEALLOCATE PREPARE products_status_statement;
