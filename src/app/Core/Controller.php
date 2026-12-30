<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;
use PDO;
use RuntimeException;

abstract class Controller
{
    protected const ITEMS_PER_PAGE = 10;

    private static ?bool $userStatusColumnExists = null;

    public static function requireInternalAuth(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = filter_var(
            $_SESSION['user_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($userId === false) {
            unset(
                $_SESSION['user_id'],
                $_SESSION['username'],
                $_SESSION['role_id'],
                $_SESSION['role_level']
            );
            $_SESSION['auth_error'] = 'Vui lòng đăng nhập tài khoản nội bộ để tiếp tục.';
            self::redirectToInternalLogin();
        }

        $hasStatusColumn = self::hasUserStatusColumn();
        $selectedColumn = $hasStatusColumn ? 'status' : 'id';
        $statement = Database::getInstance()->getConnection()->prepare(
            'SELECT ' . $selectedColumn . ' FROM users WHERE id = :user_id LIMIT 1'
        );
        $statement->execute(['user_id' => $userId]);
        $account = $statement->fetch(PDO::FETCH_ASSOC);

        if ($account === false) {
            self::endInternalSession('Phiên đăng nhập không còn hợp lệ. Vui lòng đăng nhập lại.');
        }

        if (
            $hasStatusColumn
            && self::isExplicitlyLockedAccountStatus($account['status'] ?? null)
        ) {
            self::endInternalSession(
                'Tài khoản nội bộ đã bị khóa hoặc vô hiệu hóa. Vui lòng liên hệ quản trị viên.'
            );
        }
    }

    protected static function isExplicitlyLockedAccountStatus(mixed $status): bool
    {
        if (is_bool($status)) {
            return !$status;
        }

        if (!is_string($status) && !is_int($status) && !is_float($status)) {
            return false;
        }

        return in_array(
            strtolower(trim((string) $status)),
            ['0', 'locked', 'inactive', 'disabled'],
            true
        );
    }

    private static function hasUserStatusColumn(): bool
    {
        if (self::$userStatusColumnExists === null) {
            self::$userStatusColumnExists = Database::getInstance()
                ->getConnection()
                ->query("SHOW COLUMNS FROM users LIKE 'status'")
                ->fetch(PDO::FETCH_ASSOC) !== false;
        }

        return self::$userStatusColumnExists;
    }

    private static function endInternalSession(string $message): void
    {
        $_SESSION = [];
        session_destroy();
        session_start();
        session_regenerate_id(true);
        $_SESSION['auth_error'] = $message;
        self::redirectToInternalLogin();
    }

    private static function redirectToInternalLogin(): void
    {
        $baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
        header('Location: ' . $baseUrl . '/auth/index', true, 302);
        exit;
    }

    public function render(string $view, array $data = []): void
    {
        $this->renderViewWithLayout($view, $data, ['header', 'sidebar'], 'footer');
    }

    protected function renderShop(string $view, array $data = []): void
    {
        $this->renderViewWithLayout($view, $data, ['shop_header'], 'shop_footer');
    }

    private function renderViewWithLayout(
        string $view,
        array $data,
        array $beforeViewLayouts,
        string $afterViewLayout
    ): void {
        if (!preg_match('/\A[a-zA-Z0-9_-]+(?:\/[a-zA-Z0-9_-]+)*\z/', $view)) {
            throw new InvalidArgumentException('Tên view không hợp lệ.');
        }

        $viewsDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views';
        $viewPath = $viewsDirectory
            . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $view)
            . '.php';
        $paginationViewPath = $viewsDirectory
            . DIRECTORY_SEPARATOR . 'layouts'
            . DIRECTORY_SEPARATOR . 'pagination.php';

        if (!is_file($viewPath)) {
            throw new RuntimeException('Không tìm thấy view được yêu cầu.');
        }

        extract($data, EXTR_SKIP);

        foreach ($beforeViewLayouts as $layout) {
            $layoutPath = $viewsDirectory
                . DIRECTORY_SEPARATOR . 'layouts'
                . DIRECTORY_SEPARATOR . $layout . '.php';

            if (is_file($layoutPath)) {
                require $layoutPath;
            }
        }

        require $viewPath;

        $footerPath = $viewsDirectory
            . DIRECTORY_SEPARATOR . 'layouts'
            . DIRECTORY_SEPARATOR . $afterViewLayout . '.php';

        if (is_file($footerPath)) {
            require $footerPath;
        }
    }

    protected function requestedPage(): int
    {
        $page = filter_var(
            $_GET['page'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        return $page === false ? 1 : $page;
    }

    public function redirect(string $url): void
    {
        if (preg_match('/[\r\n]/', $url)) {
            throw new InvalidArgumentException('URL chuyển hướng không hợp lệ.');
        }

        $parts = parse_url($url);
        if (
            $url === ''
            || $parts === false
            || isset($parts['scheme'])
            || isset($parts['host'])
            || str_starts_with($url, '//')
            || str_contains($url, '\\')
        ) {
            throw new InvalidArgumentException('Chỉ hỗ trợ chuyển hướng nội bộ.');
        }

        $baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
        if (
            $baseUrl !== ''
            && $url !== $baseUrl
            && !str_starts_with($url, $baseUrl . '/')
        ) {
            $url = $baseUrl . '/' . ltrim($url, '/');
        }

        header('Location: ' . $url, true, 302);
        exit;
    }
}
