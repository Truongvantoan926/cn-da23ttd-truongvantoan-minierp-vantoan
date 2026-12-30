<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use PDOException;
use RuntimeException;

final class UserController extends Controller
{
    public function __construct()
    {
        AuthMiddleware::checkPermission('auth.manage_users');
    }

    public function index(): void
    {
        $userModel = new User();
        $roles = $userModel->getAssignableRoles();
        if ($roles === []) {
            throw new RuntimeException('Không tìm thấy vai trò để quản lý tài khoản.');
        }

        $search = $_GET['q'] ?? '';
        $search = is_string($search) ? trim($search) : '';
        $roleValue = $_GET['role_id'] ?? '';
        $roleValue = is_string($roleValue) ? $roleValue : '';
        $roleFilter = null;
        if ($roleValue !== '') {
            $parsedRoleId = filter_var(
                $roleValue,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            foreach ($roles as $role) {
                if ($parsedRoleId !== false && (int) $role['id'] === $parsedRoleId) {
                    $roleFilter = $parsedRoleId;
                    break;
                }
            }
        }

        $error = $_SESSION['user_management_error'] ?? null;
        $success = $_SESSION['user_management_success'] ?? null;
        unset($_SESSION['user_management_error'], $_SESSION['user_management_success']);
        if ($roleValue !== '' && $roleFilter === null && (!is_string($error) || $error === '')) {
            $error = 'Vai trò lọc không hợp lệ.';
        }

        $this->render('users/index', [
            'csrfToken' => $this->csrfToken(),
            'error' => is_string($error) ? $error : null,
            'roles' => $roles,
            'search' => $search,
            'selectedRoleId' => $roleFilter,
            'success' => is_string($success) ? $success : null,
            'users' => $userModel->getAccountsWithRoles($search, $roleFilter),
            'pageTitle' => 'Quản lý tài khoản - Công ty TNHH Văn Toàn',
        ]);
    }

    public function create(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $this->redirectWithError('Yêu cầu không hợp lệ hoặc phiên đã hết hạn.');
        }

        $username = trim($this->postString('username'));
        $fullName = trim($this->postString('full_name'));
        $emailValue = trim($this->postString('email'));
        $password = $this->postString('password');
        $roleId = filter_var(
            $_POST['role_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (!preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.-]{2,79}\z/', $username)) {
            $this->redirectWithError('Tên đăng nhập phải có 3–80 ký tự, bắt đầu bằng chữ hoặc số.');
        }
        if (preg_match('/\A[^\r\n]{1,150}\z/u', $fullName) !== 1) {
            $this->redirectWithError('Họ tên là bắt buộc và không được vượt quá 150 ký tự.');
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            $this->redirectWithError('Mật khẩu phải có từ 8 đến 72 ký tự.');
        }
        if (
            $emailValue !== ''
            && (
                strlen($emailValue) > 150
                || filter_var($emailValue, FILTER_VALIDATE_EMAIL) === false
            )
        ) {
            $this->redirectWithError('Địa chỉ email không hợp lệ hoặc vượt quá 150 ký tự.');
        }
        if ($roleId === false) {
            $this->redirectWithError('Vai trò được chọn không hợp lệ.');
        }

        $userModel = new User();
        $selectedRole = null;
        foreach ($userModel->getAssignableRoles() as $role) {
            if ((int) $role['id'] === $roleId) {
                $selectedRole = $role;
                break;
            }
        }
        if ($selectedRole === null) {
            $this->redirectWithError('Vai trò được chọn không tồn tại.');
        }
        if ($userModel->findByUsername($username) !== false) {
            $this->redirectWithError('Tên đăng nhập đã được sử dụng.');
        }

        try {
            $userModel->createAccount(
                $username,
                password_hash($password, PASSWORD_DEFAULT),
                $fullName,
                null,
                $emailValue !== '' ? $emailValue : null,
                $roleId
            );
        } catch (PDOException $exception) {
            if (
                $exception->getCode() === '23000'
                && isset($exception->errorInfo[1])
                && (int) $exception->errorInfo[1] === 1062
            ) {
                $this->redirectWithError('Tên đăng nhập đã được sử dụng.');
            }

            throw $exception;
        }

        (new ActivityLog())->log(
            'user.created',
            sprintf('Tạo tài khoản %s với vai trò %s.', $username, (string) $selectedRole['name'])
        );

        $_SESSION['user_management_success'] = 'Đã tạo tài khoản.';
        $this->redirect('/user/index');
    }

    public function update(string $id): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $this->redirectWithError('Yêu cầu không hợp lệ hoặc phiên đã hết hạn.');
        }

        $userId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $roleId = filter_var(
            $_POST['role_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $emailValue = $_POST['email'] ?? '';
        if ($userId === false || $roleId === false || !is_string($emailValue)) {
            $this->redirectWithError('Tài khoản hoặc vai trò không hợp lệ.');
        }
        $emailValue = trim($emailValue);
        if (
            $emailValue !== ''
            && (
                strlen($emailValue) > 150
                || filter_var($emailValue, FILTER_VALIDATE_EMAIL) === false
            )
        ) {
            $this->redirectWithError('Địa chỉ email không hợp lệ hoặc vượt quá 150 ký tự.');
        }
        $email = $emailValue !== '' ? $emailValue : null;

        $userModel = new User();
        $account = $userModel->findAccountWithRoleById($userId);
        if ($account === null) {
            $this->redirectWithError('Không tìm thấy tài khoản cần cập nhật.');
        }

        $selectedRole = null;
        foreach ($userModel->getAssignableRoles() as $role) {
            if ((int) $role['id'] === $roleId) {
                $selectedRole = $role;
                break;
            }
        }
        if ($selectedRole === null) {
            $this->redirectWithError('Vai trò được chọn không tồn tại.');
        }

        $currentUserId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if (
            $currentUserId !== false
            && $userId === $currentUserId
            && $roleId !== (int) $account['role_id']
        ) {
            $this->redirectWithError('Không thể thay đổi vai trò của tài khoản đang đăng nhập.');
        }

        $adminRoleId = null;
        foreach ($userModel->getAssignableRoles() as $role) {
            if ($role['name'] === 'admin') {
                $adminRoleId = (int) $role['id'];
                break;
            }
        }
        if (
            $adminRoleId !== null
            && (int) $account['role_id'] === $adminRoleId
            && $roleId !== $adminRoleId
            && $userModel->countUsersWithRoleId($adminRoleId) <= 1
        ) {
            $this->redirectWithError('Không thể hạ quyền quản trị viên cuối cùng.');
        }

        $currentEmail = trim((string) ($account['email'] ?? ''));
        if (
            $roleId === (int) $account['role_id']
            && strcasecmp($emailValue, $currentEmail) === 0
        ) {
            $_SESSION['user_management_success'] = 'Thông tin tài khoản không thay đổi.';
            $this->redirect('/user/index');
        }

        if ($userModel->updateRoleAndRecoveryEmail($userId, $roleId, $email) !== 1) {
            $this->redirectWithError('Không thể cập nhật tài khoản. Vui lòng tải lại trang.');
        }

        (new ActivityLog())->log(
            $roleId !== (int) $account['role_id'] ? 'user.role_updated' : 'user.email_updated',
            sprintf(
                'Cập nhật tài khoản %s: vai trò %s, email %s.',
                (string) $account['username'],
                (string) $selectedRole['name'],
                $email ?? 'đã xóa'
            )
        );

        $_SESSION['user_management_success'] = 'Đã cập nhật tài khoản.';
        $this->redirect('/user/index');
    }

    public function resetPassword(string $id): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $this->redirectWithError('Yêu cầu không hợp lệ hoặc phiên đã hết hạn.');
        }

        $userId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $password = $this->postString('password');
        if ($userId === false) {
            $this->redirectWithError('Tài khoản cần đặt lại mật khẩu không hợp lệ.');
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            $this->redirectWithError('Mật khẩu phải có từ 8 đến 72 ký tự.');
        }

        $userModel = new User();
        $account = $userModel->findAccountWithRoleById($userId);
        if ($account === null) {
            $this->redirectWithError('Không tìm thấy tài khoản cần đặt lại mật khẩu.');
        }
        if ($userModel->updatePasswordHash($userId, password_hash($password, PASSWORD_DEFAULT)) !== 1) {
            $this->redirectWithError('Không thể đặt lại mật khẩu. Vui lòng tải lại trang.');
        }

        (new ActivityLog())->log(
            'user.password_reset',
            sprintf('Đặt lại mật khẩu cho tài khoản %s.', (string) $account['username'])
        );

        $_SESSION['user_management_success'] = 'Đã đặt lại mật khẩu tài khoản.';
        $this->redirect('/user/index');
    }

    public function delete(string $id): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $this->redirectWithError('Yêu cầu không hợp lệ hoặc phiên đã hết hạn.');
        }

        $userId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($userId === false) {
            $this->redirectWithError('Tài khoản cần xóa không hợp lệ.');
        }

        $userModel = new User();
        $account = $userModel->findAccountWithRoleById($userId);
        if ($account === null) {
            $this->redirectWithError('Không tìm thấy tài khoản cần xóa.');
        }

        $currentUserId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($currentUserId !== false && $userId === $currentUserId) {
            $this->redirectWithError('Không thể xóa tài khoản đang đăng nhập.');
        }

        foreach ($userModel->getAssignableRoles() as $role) {
            if (
                $role['name'] === 'admin'
                && (int) $account['role_id'] === (int) $role['id']
                && $userModel->countUsersWithRoleId((int) $role['id']) <= 1
            ) {
                $this->redirectWithError('Không thể xóa quản trị viên cuối cùng.');
            }
        }

        if ($userModel->deleteAccount($userId) !== 1) {
            $this->redirectWithError('Không thể xóa tài khoản. Vui lòng tải lại trang.');
        }

        (new ActivityLog())->log(
            'user.deleted',
            sprintf('Xóa tài khoản %s.', (string) $account['username'])
        );

        $_SESSION['user_management_success'] = 'Đã xóa tài khoản.';
        $this->redirect('/user/index');
    }

    private function redirectWithError(string $message): void
    {
        $_SESSION['user_management_error'] = $message;
        $this->redirect('/user/index');
    }

    private function hasValidCsrfToken(): bool
    {
        $sessionToken = $_SESSION['csrf_token'] ?? null;
        $submittedToken = $_POST['csrf_token'] ?? null;

        return is_string($sessionToken)
            && is_string($submittedToken)
            && $sessionToken !== ''
            && hash_equals($sessionToken, $submittedToken);
    }

    private function csrfToken(): string
    {
        $token = $_SESSION['csrf_token'] ?? null;
        if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            $token = bin2hex(random_bytes(32));
            $_SESSION['csrf_token'] = $token;
        }

        return $token;
    }

    private function postString(string $field): string
    {
        $value = $_POST[$field] ?? '';

        return is_string($value) ? $value : '';
    }
}
