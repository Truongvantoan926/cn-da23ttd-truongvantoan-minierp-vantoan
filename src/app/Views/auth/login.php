<style>
    .auth-shop-link {
        border-color: #0F4C45;
        color: #0F4C45;
    }

    .auth-shop-link:hover,
    .auth-shop-link:focus {
        border-color: #0F4C45;
        background-color: #0F4C45;
        color: #FFFFFF;
    }
</style>

<main class="container d-flex flex-grow-1 align-items-center justify-content-center py-5">
    <div class="card border-0 shadow-sm w-100" style="max-width: 420px;">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="logo-container">
                    <?php
                    $brandVariant = 'light';
                    $brandContext = 'auth';
                    require dirname(__DIR__) . '/partials/brand_logo.php';
                    unset($brandVariant, $brandContext);
                    ?>
                </div>
                <h1 class="h3 mb-2">Đăng nhập nội bộ</h1>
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

            <form action="<?= BASE_URL ?>/auth/login" method="POST">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                >

                <div class="mb-3">
                    <label for="username" class="form-label">Tên đăng nhập</label>
                    <input
                        type="text"
                        class="form-control"
                        id="username"
                        name="username"
                        autocomplete="username"
                        maxlength="80"
                        required
                        autofocus
                    >
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">Mật khẩu</label>
                    <div class="password-input-wrap">
                        <input
                            type="password"
                            class="form-control"
                            id="password"
                            name="password"
                            autocomplete="current-password"
                            required
                        >
                        <button
                            type="button"
                            class="toggle-password-btn"
                            aria-label="Hiện mật khẩu"
                            aria-controls="password"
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
                    <i class="fa-solid fa-right-to-bracket me-2" aria-hidden="true"></i>
                    Đăng nhập
                </button>
            </form>

            <a class="d-block text-center mt-3" href="<?= BASE_URL ?>/auth/forgotPassword">
                Quên mật khẩu?
            </a>
            <a class="btn btn-outline-success auth-shop-link w-100 mt-3 text-nowrap" href="<?= BASE_URL ?>/shop/index">
                <svg
                    class="me-2"
                    width="18"
                    height="18"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                    focusable="false"
                >
                    <path d="m3 10 9-7 9 7"></path>
                    <path d="M5 9v12h14V9"></path>
                    <path d="M9 21v-7h6v7"></path>
                </svg>
                Trang khách hàng &amp; Tra cứu đơn
            </a>
        </div>
    </div>
</main>
<?php require __DIR__ . '/_password_toggle.php'; ?>
