<style>
    .forgot-password-page {
        background: #FAF8F2;
    }

    .forgot-password-page h1 {
        color: #0F4C45;
    }

    .auth-login-return {
        color: #0F4C45;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 14px;
        font-weight: 500;
        text-decoration: none;
    }

    .auth-login-return:hover {
        opacity: 0.8;
    }
</style>

<main class="forgot-password-page container-fluid d-flex flex-grow-1 align-items-center justify-content-center py-5">
    <div class="card border-0 shadow-sm w-100" style="max-width: 420px;">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <?php
                $brandVariant = 'light';
                $brandContext = 'auth';
                require dirname(__DIR__) . '/partials/brand_logo.php';
                unset($brandVariant, $brandContext);
                ?>
                <h1 class="h3 mb-2">Quên mật khẩu?</h1>
                <p class="text-secondary mb-0">
                    <?= $showOtpStep
                        ? 'Nhập mã xác nhận để đặt mật khẩu mới.'
                        : 'Nhận mã xác nhận qua email công việc đã đăng ký.' ?>
                </p>
            </div>

            <?php if (isset($error) && is_string($error) && $error !== ''): ?>
                <div class="alert alert-danger" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if (isset($success) && is_string($success) && $success !== ''): ?>
                <div class="alert alert-success" role="status">
                    <?= htmlspecialchars($success, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if ($showOtpStep): ?>
                <p class="small text-secondary">
                    Mã xác nhận đã được gửi tới
                    <strong><?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>.
                    Mã có hiệu lực trong 10 phút.
                </p>
                <form action="<?= BASE_URL ?>/auth/forgotPassword" method="POST">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    >
                    <input type="hidden" name="reset_action" value="reset">

                    <div class="mb-3">
                        <label for="otp" class="form-label">Mã xác minh 6 chữ số</label>
                        <input
                            type="text"
                            class="form-control text-center"
                            id="otp"
                            name="otp"
                            inputmode="numeric"
                            pattern="[0-9]{6}"
                            maxlength="6"
                            autocomplete="one-time-code"
                            required
                            autofocus
                        >
                    </div>
                    <div class="mb-3">
                        <label for="new_password" class="form-label">Mật khẩu mới</label>
                        <div class="password-input-wrap">
                            <input
                                type="password"
                                class="form-control"
                                id="new_password"
                                name="new_password"
                                minlength="8"
                                maxlength="72"
                                autocomplete="new-password"
                                required
                            >
                            <button
                                type="button"
                                class="toggle-password-btn"
                                aria-label="Hiện mật khẩu"
                                aria-controls="new_password"
                                aria-pressed="false"
                            >
                                <svg data-password-eye-open viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg data-password-eye-closed viewBox="0 0 24 24" aria-hidden="true" hidden>
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                    <path d="m3 3 18 18"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="confirm_password" class="form-label">Xác nhận mật khẩu mới</label>
                        <div class="password-input-wrap">
                            <input
                                type="password"
                                class="form-control"
                                id="confirm_password"
                                name="confirm_password"
                                minlength="8"
                                maxlength="72"
                                autocomplete="new-password"
                                required
                            >
                            <button
                                type="button"
                                class="toggle-password-btn"
                                aria-label="Hiện mật khẩu"
                                aria-controls="confirm_password"
                                aria-pressed="false"
                            >
                                <svg data-password-eye-open viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg data-password-eye-closed viewBox="0 0 24 24" aria-hidden="true" hidden>
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                    <path d="m3 3 18 18"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        Xác minh và đổi mật khẩu
                    </button>
                </form>

                <form action="<?= BASE_URL ?>/auth/forgotPassword" method="POST" class="mt-3">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    >
                    <input type="hidden" name="reset_action" value="restart">
                    <button type="submit" class="btn btn-outline-secondary w-100">
                        Nhập email khác
                    </button>
                </form>
            <?php else: ?>
                <form action="<?= BASE_URL ?>/auth/forgotPassword" method="POST">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    >
                    <div class="mb-4">
                        <label for="email" class="form-label">Email công việc</label>
                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            name="email"
                            value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            maxlength="150"
                            autocomplete="email"
                            required
                            autofocus
                        >
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        Gửi mã xác nhận
                    </button>
                </form>
            <?php endif; ?>

            <div class="text-center mt-3">
                <a class="auth-login-return" href="<?= BASE_URL ?>/auth/login">
                    ← Đăng nhập nội bộ
                </a>
            </div>
        </div>
    </div>
</main>
<?php require __DIR__ . '/_password_toggle.php'; ?>
