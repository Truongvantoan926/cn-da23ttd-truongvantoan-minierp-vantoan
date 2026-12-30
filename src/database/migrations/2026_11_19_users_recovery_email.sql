SET @users_email_column_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'email'
);

SET @users_email_migration = IF(
    @users_email_column_exists = 0,
    'ALTER TABLE users ADD COLUMN email VARCHAR(150) NULL AFTER phone',
    'SELECT 1'
);

PREPARE users_email_migration_statement FROM @users_email_migration;
EXECUTE users_email_migration_statement;
DEALLOCATE PREPARE users_email_migration_statement;
