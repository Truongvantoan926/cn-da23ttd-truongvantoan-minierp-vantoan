SET @database_name = DATABASE();

SET @gallery_image_1_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = @database_name AND TABLE_NAME = 'products' AND COLUMN_NAME = 'image_1') = 0,
    'ALTER TABLE products ADD COLUMN image_1 VARCHAR(255) NULL',
    'DO 0'
);
PREPARE gallery_image_1_statement FROM @gallery_image_1_sql;
EXECUTE gallery_image_1_statement;
DEALLOCATE PREPARE gallery_image_1_statement;

SET @gallery_image_2_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = @database_name AND TABLE_NAME = 'products' AND COLUMN_NAME = 'image_2') = 0,
    'ALTER TABLE products ADD COLUMN image_2 VARCHAR(255) NULL',
    'DO 0'
);
PREPARE gallery_image_2_statement FROM @gallery_image_2_sql;
EXECUTE gallery_image_2_statement;
DEALLOCATE PREPARE gallery_image_2_statement;

SET @gallery_image_3_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = @database_name AND TABLE_NAME = 'products' AND COLUMN_NAME = 'image_3') = 0,
    'ALTER TABLE products ADD COLUMN image_3 VARCHAR(255) NULL',
    'DO 0'
);
PREPARE gallery_image_3_statement FROM @gallery_image_3_sql;
EXECUTE gallery_image_3_statement;
DEALLOCATE PREPARE gallery_image_3_statement;

SET @gallery_image_4_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = @database_name AND TABLE_NAME = 'products' AND COLUMN_NAME = 'image_4') = 0,
    'ALTER TABLE products ADD COLUMN image_4 VARCHAR(255) NULL',
    'DO 0'
);
PREPARE gallery_image_4_statement FROM @gallery_image_4_sql;
EXECUTE gallery_image_4_statement;
DEALLOCATE PREPARE gallery_image_4_statement;
