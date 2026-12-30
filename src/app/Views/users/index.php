<main class="container-fluid flex-grow-1 p-4 p-lg-5">
    <?php
    $roleLabels = [
        'admin' => 'Quản trị viên',
        'manager' => 'Quản lý',
        'accountant' => 'Kế toán',
        'warehouse' => 'Thủ kho',
        'hr' => 'Nhân sự',
        'sales' => 'Kinh doanh',
    ];
    ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Quản lý tài khoản</h1>
            <p class="text-secondary mb-0">Cập nhật vai trò truy cập của người dùng</p>
        </div>
        <button
            type="button"
            class="btn btn-primary text-nowrap"
            data-bs-toggle="modal"
            data-bs-target="#createUserModal"
            style="background-color: #0F4C45; border-color: #0F4C45;"
        >
            + Tạo tài khoản
        </button>
    </div>

    <form
        class="d-flex flex-wrap align-items-end gap-2 mb-4"
        action="<?= BASE_URL ?>/user/index"
        method="GET"
    >
        <label class="visually-hidden" for="user-search">Tìm kiếm tài khoản</label>
        <input
            type="search"
            class="form-control"
            id="user-search"
            name="q"
            value="<?= htmlspecialchars((string) $search, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
            placeholder="Tên đăng nhập, họ tên hoặc email"
            aria-label="Tìm theo tên đăng nhập, họ tên hoặc email"
            style="width:360px;max-width:100%;flex:0 1 360px;"
        >
        <label class="visually-hidden" for="user-role-filter">Lọc theo vai trò</label>
        <select class="form-select w-auto" id="user-role-filter" name="role_id">
            <option value="">Tất cả vai trò</option>
            <?php foreach ($roles as $role): ?>
                <option
                    value="<?= (int) $role['id'] ?>"
                    <?= $selectedRoleId === (int) $role['id'] ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($roleLabels[$role['name']] ?? (string) $role['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button
            type="submit"
            class="btn text-white text-nowrap"
            style="background-color:#0b4a3f;border-color:#0b4a3f;display:inline-flex;align-items:center;gap:6px;"
        >
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            Tìm kiếm
        </button>
        <a class="btn btn-outline-secondary text-nowrap" href="<?= BASE_URL ?>/user/index">Xóa lọc</a>
    </form>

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

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">Tên đăng nhập</th>
                        <th scope="col">Họ tên</th>
                        <th scope="col">Vai trò hiện tại</th>
                        <th scope="col" class="pe-4">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users === []): ?>
                        <tr>
                            <td colspan="4" class="text-center text-secondary py-5">
                                <?= $search !== '' || $selectedRoleId !== null
                                    ? 'Không tìm thấy tài khoản phù hợp.'
                                    : 'Chưa có tài khoản nào.' ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                            <?php $isCurrentUser = (int) $user['id'] === (int) ($_SESSION['user_id'] ?? 0); ?>
                            <tr>
                                <td class="ps-4">
                                    <?= htmlspecialchars((string) $user['username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars((string) ($user['full_name'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </td>
                                <td>
                                    <span class="badge text-bg-light border">
                                        <?= htmlspecialchars($roleLabels[$user['role_name']] ?? (string) $user['role_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="pe-4">
                                    <div class="d-flex align-items-center gap-2 flex-nowrap">
                                        <form
                                            class="d-flex align-items-center gap-2 flex-nowrap mb-0"
                                            action="<?= BASE_URL ?>/user/update/<?= rawurlencode((string) $user['id']) ?>"
                                            method="POST"
                                        >
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                            >
                                            <label class="visually-hidden" for="email-<?= (int) $user['id'] ?>">
                                                Email khôi phục của <?= htmlspecialchars((string) $user['username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                            </label>
                                            <input
                                                type="email"
                                                class="form-control form-control-sm"
                                                id="email-<?= (int) $user['id'] ?>"
                                                name="email"
                                                value="<?= htmlspecialchars((string) ($user['email'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                                maxlength="150"
                                                placeholder="Email khôi phục"
                                                style="min-width: 13rem;"
                                            >
                                            <label class="visually-hidden" for="role-<?= (int) $user['id'] ?>">
                                                Vai trò của <?= htmlspecialchars((string) $user['username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                            </label>
                                            <select
                                                class="form-select form-select-sm w-auto"
                                                id="role-<?= (int) $user['id'] ?>"
                                                name="role_id"
                                                style="min-width: 9rem;"
                                                <?= $isCurrentUser ? 'disabled' : '' ?>
                                                required
                                            >
                                                <?php foreach ($roles as $role): ?>
                                                    <option
                                                        value="<?= (int) $role['id'] ?>"
                                                        <?= (int) $user['role_id'] === (int) $role['id'] ? 'selected' : '' ?>
                                                    >
                                                        <?= htmlspecialchars($roleLabels[$role['name']] ?? (string) $role['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <?php if ($isCurrentUser): ?>
                                                <input type="hidden" name="role_id" value="<?= (int) $user['role_id'] ?>">
                                            <?php endif; ?>
                                            <button
                                                type="submit"
                                                class="btn btn-primary btn-sm"
                                            >
                                                Lưu
                                            </button>
                                        </form>
                                        <button
                                            type="button"
                                            class="btn btn-outline-secondary btn-sm text-nowrap"
                                            data-bs-toggle="modal"
                                            data-bs-target="#resetPasswordModal"
                                            data-reset-url="<?= htmlspecialchars(
                                                BASE_URL . '/user/reset-password/' . rawurlencode((string) $user['id']),
                                                ENT_QUOTES | ENT_SUBSTITUTE,
                                                'UTF-8'
                                            ) ?>"
                                            data-username="<?= htmlspecialchars((string) $user['username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                        >
                                            Đặt lại MK
                                        </button>
                                        <?php if ($isCurrentUser): ?>
                                            <span
                                                class="text-nowrap"
                                                style="background:#F1F5F9;color:#475569;font-size:12px;padding:5px 10px;border-radius:6px;font-weight:500;"
                                            >Đang đăng nhập</span>
                                        <?php else: ?>
                                            <form
                                                class="mb-0"
                                                action="<?= BASE_URL ?>/user/delete/<?= (int) $user['id'] ?>"
                                                method="POST"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                                >
                                                <button
                                                    type="submit"
                                                    class="btn btn-outline-danger btn-sm"
                                                    onclick="return confirm('Bạn có chắc chắn muốn xóa tài khoản này?');"
                                                >
                                                    Xóa
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="createUserModal" tabindex="-1" aria-labelledby="createUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="<?= BASE_URL ?>/user/create" method="POST">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="createUserModalLabel">Tạo tài khoản</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                    </div>
                    <div class="modal-body">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                        >
                        <div class="mb-3">
                            <label for="new-username" class="form-label">Tên đăng nhập</label>
                            <input
                                type="text"
                                class="form-control"
                                id="new-username"
                                name="username"
                                maxlength="80"
                                autocomplete="username"
                                required
                            >
                        </div>
                        <div class="mb-3">
                            <label for="new-full-name" class="form-label">Họ tên</label>
                            <input
                                type="text"
                                class="form-control"
                                id="new-full-name"
                                name="full_name"
                                maxlength="150"
                                autocomplete="name"
                                required
                            >
                        </div>
                        <div class="mb-3">
                            <label for="new-email" class="form-label">Email khôi phục</label>
                            <input
                                type="email"
                                class="form-control"
                                id="new-email"
                                name="email"
                                maxlength="150"
                                autocomplete="email"
                            >
                        </div>
                        <div class="mb-3">
                            <label for="new-password" class="form-label">Mật khẩu khởi tạo</label>
                            <div class="password-input-wrap">
                                <input
                                    type="password"
                                    class="form-control"
                                    id="new-password"
                                    name="password"
                                    minlength="8"
                                    maxlength="72"
                                    autocomplete="new-password"
                                    required
                                >
                                <button
                                    type="button"
                                    class="toggle-password-btn"
                                    aria-label="Hiển thị mật khẩu"
                                    aria-controls="new-password"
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
                            <div class="form-text">Mật khẩu cần có từ 8 đến 72 ký tự.</div>
                        </div>
                        <div>
                            <label for="new-role" class="form-label">Vai trò</label>
                            <select class="form-select" id="new-role" name="role_id" required>
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?= (int) $role['id'] ?>">
                                        <?= htmlspecialchars($roleLabels[$role['name']] ?? (string) $role['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary">Tạo tài khoản</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="reset-password-form" action="<?= BASE_URL ?>/user/reset-password/0" method="POST">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="resetPasswordModalLabel">Đặt lại mật khẩu</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                    </div>
                    <div class="modal-body">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                        >
                        <p>Đặt mật khẩu mới cho tài khoản <strong id="reset-password-username"></strong>.</p>
                        <label for="reset-password" class="form-label">Mật khẩu mới</label>
                        <div class="password-input-wrap">
                            <input
                                type="password"
                                class="form-control"
                                id="reset-password"
                                name="password"
                                minlength="8"
                                maxlength="72"
                                autocomplete="new-password"
                                required
                            >
                            <button
                                type="button"
                                class="toggle-password-btn"
                                aria-label="Hiển thị mật khẩu"
                                aria-controls="reset-password"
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
                        <div class="form-text">Mật khẩu cần có từ 8 đến 72 ký tự.</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary">Đặt lại MK</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const resetModal = document.getElementById('resetPasswordModal');
    const resetForm = document.getElementById('reset-password-form');
    const resetUsername = document.getElementById('reset-password-username');
    const resetPasswordInput = document.getElementById('reset-password');
    const createModal = document.getElementById('createUserModal');

    if (resetModal && resetForm && resetUsername && resetPasswordInput) {
        resetModal.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            if (trigger instanceof HTMLElement) {
                resetForm.action = trigger.dataset.resetUrl || '';
                resetUsername.textContent = trigger.dataset.username || '';
            }
            resetPasswordInput.value = '';
        });
    }

    [createModal, resetModal].forEach(function (modal) {
        if (!modal) {
            return;
        }

        const resetVisibility = function () {
            modal.querySelectorAll('.password-input-wrap').forEach(function (wrap) {
                const input = wrap.querySelector('input');
                const button = wrap.querySelector('.toggle-password-btn');
                const eyeOpen = wrap.querySelector('[data-password-eye-open]');
                const eyeClosed = wrap.querySelector('[data-password-eye-closed]');

                if (!input || !button || !eyeOpen || !eyeClosed) {
                    return;
                }

                input.type = 'password';
                input.value = '';
                button.setAttribute('aria-label', 'Hiển thị mật khẩu');
                button.setAttribute('aria-pressed', 'false');
                eyeOpen.hidden = false;
                eyeClosed.hidden = true;
            });
        };

        modal.addEventListener('show.bs.modal', resetVisibility);
        modal.addEventListener('hidden.bs.modal', resetVisibility);
    });
});
</script>
<?php require dirname(__DIR__) . '/auth/_password_toggle.php'; ?>
