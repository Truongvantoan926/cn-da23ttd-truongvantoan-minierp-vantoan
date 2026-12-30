<?php

declare(strict_types=1);

// InfinityFree: use the MySQL host, database name, username, and password from its control panel.
// Local XAMPP defaults apply only outside production; production must define all DB settings.
$databaseHost = getenv('DB_HOST');
$databaseName = getenv('DB_NAME');
$databaseUser = getenv('DB_USER');
$databasePassword = getenv('DB_PASS');
$useLocalDefaults = !defined('APP_ENV') || APP_ENV !== 'production';

defined('DB_HOST') || define(
    'DB_HOST',
    is_string($databaseHost) && $databaseHost !== ''
        ? $databaseHost
        : ($useLocalDefaults ? '127.0.0.1' : '')
);
defined('DB_NAME') || define(
    'DB_NAME',
    is_string($databaseName) && $databaseName !== ''
        ? $databaseName
        : ($useLocalDefaults ? 'mini_erp' : '')
);
defined('DB_USER') || define(
    'DB_USER',
    is_string($databaseUser) && $databaseUser !== ''
        ? $databaseUser
        : ($useLocalDefaults ? 'root' : '')
);
defined('DB_PASS') || define(
    'DB_PASS',
    is_string($databasePassword) ? $databasePassword : ''
);
defined('DB_CHARSET') || define('DB_CHARSET', 'utf8mb4');