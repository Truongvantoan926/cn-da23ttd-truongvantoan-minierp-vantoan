<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . DIRECTORY_SEPARATOR . 'src'
    . DIRECTORY_SEPARATOR . 'config'
    . DIRECTORY_SEPARATOR . 'config.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = __DIR__
        . DIRECTORY_SEPARATOR . 'src'
        . DIRECTORY_SEPARATOR . 'app'
        . DIRECTORY_SEPARATOR
        . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass)
        . '.php';

    if (is_file($file)) {
        require $file;
    }
});

$updates = [
    '10012020' => [
        'phone' => '0912345671',
        'email' => 'tminh1@gmail.com',
    ],
    '10012029' => [
        'phone' => '0912345672',
        'email' => 'nga.th@gmail.com',
    ],
    '10012025' => [
        'name' => 'Tạ Hằng Vy',
        'phone' => '0912345673',
        'email' => 'vy.th@gmail.com',
    ],
    '10012026' => [
        'phone' => '0912345674',
        'email' => 'lan.nt@gmail.com',
    ],
    'KH-30A611FDA41F0456' => [
        'phone' => '0912345675',
        'email' => 'minh.tv@gmail.com',
    ],
    '1191373' => [
        'email' => 'tranvanba@gmail.com',
    ],
    '100043' => [
        'email' => 'nva12345@gmail.com',
    ],
];

$pdo = App\Core\Database::getInstance()->getConnection();
$updatedRows = [];

try {
    $pdo->beginTransaction();

    foreach ($updates as $code => $fields) {
        $assignments = [];
        $parameters = [':code' => $code];

        foreach ($fields as $column => $value) {
            $assignments[] = '`' . $column . '` = :' . $column;
            $parameters[':' . $column] = $value;
        }

        $statement = $pdo->prepare(
            'UPDATE `customers` SET ' . implode(', ', $assignments) . ' WHERE `code` = :code'
        );
        $statement->execute($parameters);
        $updatedRows[$code] = $statement->rowCount();
    }

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    throw $exception;
}

foreach ($updatedRows as $code => $count) {
    printf("%s: %d dòng cập nhật thành công.\n", $code, $count);
}
