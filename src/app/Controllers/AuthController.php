<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\MailService;
use RuntimeException;

final class AuthController extends Controller
{
    private const PASSWORD_RESET_NEUTRAL_MESSAGE =
        'Nếu email thuộc hệ thống nội bộ, mã xác nhận đã được gửi tới hộp thư của bạn.';

    private ?User $userModel = null;

    public function index(): void
    {
        $this->initializeLoginAttempts();

        if (isset($_SESSION['user_id'])) {
            $this->redirect('/dashboard/index');
        }

        $this->showLoginWithFlash();
    }

    public function register(): void
    {
        $_SESSION['shop_notice'] = [
            'success' => false,
            'message' => 'Chức năng tự đăng ký đã khóa. Vui lòng liên hệ Quản trị viên để được cấp tài khoản.',
        ];
        $this->redirect('/shop/index');
    }

    public function login(): void
    {
        $this->initializeLoginAttempts();

        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($requestMethod === 'GET') {
            if (isset($_SESSION['user_id'])) {
                $this->redirect('/dashboard/index');
            }

            $this->showLoginWithFlash();
            return;
        }

        if ($requestMethod !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            $this->showLoginForm('Phương thức gửi yêu cầu không hợp lệ.');
            return;
        }

        if (time() < $_SESSION['login_lock_until']) {
            $this->showLoginForm($this->loginLockMessage());
            return;
        }

        $sessionToken = $_SESSION['csrf_token'] ?? null;
        $submittedToken = $_POST['csrf_token'] ?? null;
        unset($_SESSION['csrf_token']);

        if (
            !is_string($sessionToken)
            || !is_string($submittedToken)
            || $sessionToken === ''
            || !hash_equals($sessionToken, $submittedToken)
        ) {
            $this->showLoginForm('Phiên đăng nhập đã hết hạn. Vui lòng thử lại.');
            return;
        }

        $username = $_POST['username'] ?? null;
        $password = $_POST['password'] ?? null;

        if (
            !is_string($username)
            || !is_string($password)
            || trim($username) === ''
            || $password === ''
        ) {
            $this->showLoginForm('Vui lòng nhập tên đăng nhập và mật khẩu.');
            return;
        }

        $username = trim($username);
        $this->userModel = $this->userModel ?? new User();
        $user = $this->userModel->findByUsername($username);

        if (!$user) {
            $this->recordFailedLogin();
            return;
        }

        $passwordHash = $user['password_hash'] ?? null;
        if (!is_string($passwordHash) || !password_verify($password, $passwordHash)) {
            $this->recordFailedLogin();
            return;
        }

        if (self::isExplicitlyLockedAccountStatus($user['status'] ?? null)) {
            $_SESSION['auth_error'] = 'Tài khoản nội bộ đã bị khóa hoặc vô hiệu hóa. Vui lòng liên hệ quản trị viên.';
            $this->redirect('/auth/index');
        }

        if (!isset($user['id'])) {
            throw new \RuntimeException('Bản ghi tài khoản không có ID.');
        }

        $roleId = isset($user['role_id']) ? (int) $user['role_id'] : null;
        $roleLevel = $roleId === null
            ? null
            : $this->userModel->findRoleLevelById($roleId);
        if ($roleLevel === null) {
            throw new \RuntimeException('Không tìm thấy vai trò của tài khoản.');
        }

        session_regenerate_id(true);
        $_SESSION['login_attempts'] = 0;
        $_SESSION['login_lock_until'] = 0;
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = (string) ($user['username'] ?? $username);
        $_SESSION['role_id'] = $roleId;
        $_SESSION['role_level'] = $roleLevel;
        $this->clearPasswordResetSession();
        unset($_SESSION['csrf_token'], $_SESSION['auth_error']);

        (new ActivityLog())->log('auth.login', 'Đăng nhập hệ thống thành công.');
        $this->redirect('/dashboard/index');
    }

    public function forgotPassword(): void
    {
        if (isset($_SESSION['user_id'])) {
            $this->redirect('/dashboard/index');
        }

        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($requestMethod === 'GET') {
            $error = null;
            if ($this->hasPasswordResetSession() && (int) $_SESSION['reset_otp_expires'] <= time()) {
                $this->clearPasswordResetSession();
                $error = 'Mã xác minh đã hết hạn. Vui lòng nhập lại tài khoản để nhận mã mới.';
            }
            $success = $_SESSION['forgot_password_success'] ?? null;
            unset($_SESSION['forgot_password_success']);
            $this->showForgotPassword(
                $error,
                is_string($success) ? $success : null
            );
            return;
        }

        if ($requestMethod !== 'POST') {
            header('Allow: GET, POST');
            http_response_code(405);
            $this->showForgotPassword('Phương thức gửi yêu cầu không hợp lệ.');
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $this->showForgotPassword(
                'Yêu cầu không hợp lệ hoặc phiên đã hết hạn.',
                null,
                [],
                $this->hasPasswordResetSession()
            );
            return;
        }

        $action = $this->postString('reset_action');
        if ($action === 'restart') {
            $this->clearPasswordResetSession();
            $this->showForgotPassword();
            return;
        }

        if ($action === 'reset') {
            $this->verifyPasswordReset();
            return;
        }

        $this->requestPasswordReset();
    }

    public function logout(): void
    {
        if (isset($_SESSION['user_id'])) {
            (new ActivityLog())->log('auth.logout', 'Đăng xuất khỏi hệ thống.');
        }

        session_unset();

        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $cookie['path'],
                'domain' => $cookie['domain'],
                'secure' => $cookie['secure'],
                'httponly' => $cookie['httponly'],
                'samesite' => $cookie['samesite'] ?? 'Lax',
            ]);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        $this->redirect('/auth/index');
    }

    private function showLoginForm(?string $error = null, ?string $success = null): void
    {
        $this->render('auth/login', [
            'csrfToken' => $this->csrfToken(),
            'error' => $error,
            'success' => $success,
            'pageTitle' => 'Đăng nhập nội bộ - Công ty TNHH Văn Toàn',
        ]);
    }

    private function showLoginWithFlash(): void
    {
        if (time() < $_SESSION['login_lock_until']) {
            unset($_SESSION['auth_error']);
            $this->showLoginForm($this->loginLockMessage());
            return;
        }

        $error = $_SESSION['auth_error'] ?? null;
        $success = $_SESSION['auth_success'] ?? null;
        unset($_SESSION['auth_error'], $_SESSION['auth_success']);
        $this->showLoginForm(
            is_string($error) ? $error : null,
            is_string($success) ? $success : null
        );
    }

    private function initializeLoginAttempts(): void
    {
        $_SESSION['login_attempts'] = max(0, (int) ($_SESSION['login_attempts'] ?? 0));
        $_SESSION['login_lock_until'] = max(0, (int) ($_SESSION['login_lock_until'] ?? 0));
    }

    private function recordFailedLogin(): void
    {
        $_SESSION['login_attempts']++;

        if ($_SESSION['login_attempts'] >= 5) {
            $_SESSION['login_lock_until'] = time() + 60;
            unset($_SESSION['auth_error']);
        } else {
            $_SESSION['auth_error'] = 'Tên đăng nhập hoặc mật khẩu không đúng.';
        }

        $this->redirect('/auth/index');
    }

    private function loginLockMessage(): string
    {
        $remainingSeconds = max(1, $_SESSION['login_lock_until'] - time());

        return sprintf(
            'Bạn đã nhập sai quá 5 lần. Vui lòng thử lại sau %d giây.',
            $remainingSeconds
        );
    }

    private function requestPasswordReset(): void
    {
        $email = trim($this->postString('email'));
        $values = ['email' => $email];

        if ($email === '') {
            $this->showForgotPassword('Vui lòng nhập email công việc.', null, $values);
            return;
        }
        if (
            strlen($email) > 150
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            $this->showForgotPassword('Địa chỉ email không hợp lệ.', null, $values);
            return;
        }

        $this->userModel = $this->userModel ?? new User();
        $user = $this->userModel->findByEmail($email);
        if (
            $user === false
            || self::isExplicitlyLockedAccountStatus($user['status'] ?? null)
        ) {
            $this->clearPasswordResetSession();
            $this->showForgotPassword(
                null,
                self::PASSWORD_RESET_NEUTRAL_MESSAGE,
                $values,
                false
            );
            return;
        }
        if (!isset($user['id'])) {
            throw new RuntimeException('Bản ghi tài khoản không có ID.');
        }

        $savedEmail = trim((string) ($user['email'] ?? ''));
        if ($savedEmail === '' || filter_var($savedEmail, FILTER_VALIDATE_EMAIL) === false) {
            $this->clearPasswordResetSession();
            $this->showForgotPassword(
                null,
                self::PASSWORD_RESET_NEUTRAL_MESSAGE,
                $values,
                false
            );
            return;
        }

        $otp = (string) random_int(100000, 999999);
        $recipientName = trim((string) ($user['full_name'] ?? ''));
        $recipientName = $recipientName !== '' ? $recipientName : $savedEmail;
        $escapedName = htmlspecialchars($recipientName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $htmlContent = '<!doctype html><html lang="vi"><head><meta charset="utf-8"></head>'
            . '<body style="margin:0;padding:24px;background:#FAF8F2;font-family:Arial,sans-serif;">'
            . '<div style="max-width:560px;margin:auto;padding:28px;background:#fff;border-radius:10px;">'
            . '<h1 style="color:#0F4C45;font-size:22px;">Đặt lại mật khẩu - Công ty TNHH Văn Toàn</h1>'
            . '<p>Xin chào ' . $escapedName . ',</p>'
            . '<p>Mã xác minh đặt lại mật khẩu của bạn là:</p>'
            . '<p style="padding:16px;background:#f1f5f4;text-align:center;'
            . 'font-size:30px;font-weight:bold;letter-spacing:8px;color:#0F4C45;">'
            . $otp . '</p>'
            . '<p>Mã có hiệu lực trong 10 phút. Nếu bạn không yêu cầu đặt lại mật khẩu, '
            . 'hãy bỏ qua email này.</p></div></body></html>';

        $result = (new MailService())->sendEmail(
            $savedEmail,
            $recipientName,
            'Mã OTP đặt lại mật khẩu - Công ty TNHH Văn Toàn',
            $htmlContent
        );

        if ($result['success'] !== true) {
            $this->clearPasswordResetSession();
            $this->showForgotPassword($result['message'], null, $values);
            return;
        }

        $this->clearPasswordResetSession();
        $_SESSION['reset_user_id'] = (int) $user['id'];
        $_SESSION['reset_user_email'] = $savedEmail;
        $_SESSION['reset_otp'] = $otp;
        $_SESSION['reset_otp_expires'] = time() + 600;
        $_SESSION['reset_otp_attempts'] = 0;
        $_SESSION['forgot_password_success'] = self::PASSWORD_RESET_NEUTRAL_MESSAGE;
        $this->redirect('/auth/forgotPassword');
    }

    private function verifyPasswordReset(): void
    {
        if (!$this->hasPasswordResetSession()) {
            $this->clearPasswordResetSession();
            $this->showForgotPassword('Phiên xác minh không còn hợp lệ. Vui lòng yêu cầu mã mới.');
            return;
        }

        if ((int) $_SESSION['reset_otp_expires'] <= time()) {
            $this->clearPasswordResetSession();
            $this->showForgotPassword('Mã xác minh đã hết hạn. Vui lòng yêu cầu mã mới.');
            return;
        }

        $otp = trim($this->postString('otp'));
        if (
            preg_match('/\A[0-9]{6}\z/', $otp) !== 1
            || !hash_equals((string) $_SESSION['reset_otp'], $otp)
        ) {
            $attempts = (int) ($_SESSION['reset_otp_attempts'] ?? 0) + 1;
            if ($attempts >= 5) {
                $this->clearPasswordResetSession();
                $this->showForgotPassword('Bạn đã nhập sai mã quá nhiều lần. Vui lòng yêu cầu mã mới.');
                return;
            }
            $_SESSION['reset_otp_attempts'] = $attempts;
            $this->showForgotPassword('Mã xác minh không chính xác.', null, [], true);
            return;
        }

        $newPassword = $this->postString('new_password');
        $confirmPassword = $this->postString('confirm_password');
        if (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
            $this->showForgotPassword('Mật khẩu mới phải dài từ 8 đến 72 byte.', null, [], true);
            return;
        }
        if (!hash_equals($newPassword, $confirmPassword)) {
            $this->showForgotPassword('Mật khẩu xác nhận không khớp.', null, [], true);
            return;
        }

        $userId = (int) $_SESSION['reset_user_id'];
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        if (!is_string($passwordHash)) {
            throw new RuntimeException('Không thể mã hóa mật khẩu mới.');
        }
        $this->userModel = $this->userModel ?? new User();
        if ($this->userModel->updatePasswordHash($userId, $passwordHash) !== 1) {
            $this->clearPasswordResetSession();
            $this->showForgotPassword('Không thể cập nhật mật khẩu tài khoản. Vui lòng yêu cầu mã mới.');
            return;
        }

        $this->clearPasswordResetSession();
        unset($_SESSION['csrf_token'], $_SESSION['auth_error']);
        (new ActivityLog())->log(
            'auth.reset_password',
            sprintf('Đặt lại mật khẩu tài khoản #%d bằng mã email.', $userId)
        );
        $_SESSION['auth_success'] = 'Đổi mật khẩu thành công. Vui lòng đăng nhập bằng mật khẩu mới.';
        $this->redirect('/auth/login');
    }

    private function showForgotPassword(
        ?string $error = null,
        ?string $success = null,
        array $values = [],
        ?bool $showOtpStep = null
    ): void {
        $showOtpStep = $showOtpStep ?? $this->hasPasswordResetSession();
        $this->render('auth/forgot_password', [
            'csrfToken' => $this->csrfToken(),
            'email' => (string) ($_SESSION['reset_user_email'] ?? ($values['email'] ?? '')),
            'error' => $error,
            'pageTitle' => 'Quên mật khẩu - Công ty TNHH Văn Toàn',
            'showOtpStep' => $showOtpStep,
            'success' => $success,
        ]);
    }

    private function hasPasswordResetSession(): bool
    {
        return isset(
            $_SESSION['reset_user_id'],
            $_SESSION['reset_user_email'],
            $_SESSION['reset_otp'],
            $_SESSION['reset_otp_expires']
        )
            && is_numeric($_SESSION['reset_user_id'])
            && is_string($_SESSION['reset_user_email'])
            && is_string($_SESSION['reset_otp'])
            && preg_match('/\A[0-9]{6}\z/', $_SESSION['reset_otp']) === 1
            && is_numeric($_SESSION['reset_otp_expires']);
    }

    private function clearPasswordResetSession(): void
    {
        unset(
            $_SESSION['reset_user_id'],
            $_SESSION['reset_user_email'],
            $_SESSION['reset_otp'],
            $_SESSION['reset_otp_expires'],
            $_SESSION['reset_otp_attempts']
        );
    }

    private function postString(string $field): string
    {
        $value = $_POST[$field] ?? '';

        return is_string($value) ? $value : '';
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
}
