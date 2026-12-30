<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

final class Database
{
    private static ?self $instance = null;

    private PDO $connection;

    private function __construct()
    {
        require_once dirname(__DIR__, 2)
            . DIRECTORY_SEPARATOR . 'config'
            . DIRECTORY_SEPARATOR . 'database.php';
        if (
            trim((string) DB_HOST) === ''
            || trim((string) DB_NAME) === ''
            || trim((string) DB_USER) === ''
        ) {
            $this->renderConfigurationError();
        }

        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_NAME,
            DB_CHARSET
        );

        try {
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $exception) {
            if ($this->isConnectionFailure($exception)) {
                $this->renderConnectionError();
            }

            throw $exception;
        }
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }

    private function isConnectionFailure(PDOException $exception): bool
    {
        $driverCode = $exception->errorInfo[1] ?? null;
        $sqlState = (string) $exception->getCode();

        return in_array((int) $driverCode, [2002, 2003, 2005, 2006, 2013], true)
            || str_starts_with($sqlState, '08');
    }

    private function renderConfigurationError(): void
    {
        http_response_code(503);
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        if (str_contains($accept, 'application/json')) {
            header('Content-Type: application/json; charset=UTF-8');
            echo '{"error":"Cấu hình kết nối cơ sở dữ liệu chưa hoàn chỉnh."}';
            exit;
        }

        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Cấu hình kết nối cơ sở dữ liệu chưa hoàn chỉnh.';
        exit;
    }

    private function renderConnectionError(): void
    {
        http_response_code(503);
        header('Content-Type: text/html; charset=UTF-8');
        $isLocalDatabase = in_array(
            strtolower(trim((string) DB_HOST)),
            ['localhost', '127.0.0.1'],
            true
        );
        ?>
        <!doctype html>
        <html lang="vi">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Kết nối cơ sở dữ liệu</title>
            <style>
                body {
                    min-height: 100vh;
                    margin: 0;
                    display: grid;
                    place-items: center;
                    padding: 24px;
                    box-sizing: border-box;
                    background: #FAF8F2;
                    color: #374151;
                    font: 16px/1.6 Arial, sans-serif;
                }
                .notice {
                    width: min(100%, 520px);
                    padding: 32px;
                    box-sizing: border-box;
                    border-radius: 12px;
                    background: #fff;
                    box-shadow: 0 8px 28px rgba(15, 76, 69, .1);
                    text-align: center;
                }
                h1 {
                    margin: 0 0 16px;
                    color: #0F4C45;
                    font-size: 24px;
                }
                p { margin: 0 0 16px; }
                button {
                    border: 0;
                    border-radius: 8px;
                    padding: 11px 18px;
                    background: #0F4C45;
                    color: #fff;
                    cursor: pointer;
                    font: inherit;
                }
                button:hover { background: #0b3d37; }
            </style>
        </head>
        <body>
            <main class="notice">
                <h1>Không thể kết nối cơ sở dữ liệu</h1>
                <p>Hệ thống tạm thời chưa kết nối được với Cơ sở dữ liệu (MySQL).</p>
                <?php if ($isLocalDatabase): ?>
                    <p>Vui lòng mở XAMPP Control Panel và bấm Start tại mục MySQL, sau đó thử tải lại trang.</p>
                <?php endif; ?>
                <button type="button" onclick="window.location.reload()">Thử tải lại trang</button>
            </main>
        </body>
        </html>
        <?php
        exit;
    }
}
