<main class="container-fluid flex-grow-1 p-4 p-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Nhật ký hệ thống</h1>
            <p class="text-secondary mb-0">Theo dõi nhật ký hoạt động trong hệ thống</p>
        </div>
    </div>

    <form class="card border-0 shadow-sm mb-4" action="<?= BASE_URL ?>/log/index" method="GET">
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-lg-3">
                    <label class="form-label" for="log-keyword">Người thực hiện</label>
                    <input
                        class="form-control"
                        type="search"
                        id="log-keyword"
                        name="keyword"
                        value="<?= htmlspecialchars($keyword, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                        placeholder="Nhập tên tài khoản..."
                        style="min-width:0;"
                    >
                </div>
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label" for="log-date">Thời gian</label>
                    <input
                        class="form-control"
                        type="date"
                        id="log-date"
                        name="date"
                        value="<?= htmlspecialchars($dateFilter, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                        style="min-width:0;"
                    >
                </div>
                <div class="col-12 col-md-6 col-lg-3">
                    <label class="form-label" for="log-action">Loại hành động</label>
                    <select class="form-select" id="log-action" name="action" style="min-width:0;">
                        <option value="">Tất cả hành động</option>
                        <?php foreach ($actions as $action): ?>
                            <option
                                value="<?= htmlspecialchars((string) $action, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                <?= $actionFilter === (string) $action ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars((string) $action, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-lg-4 d-flex gap-2">
                    <button
                        class="btn text-white"
                        type="submit"
                        style="background-color:#0b4a3f;border-color:#0b4a3f;display:inline-flex;align-items:center;justify-content:center;gap:6px;white-space:nowrap;flex-shrink:0;width:auto;padding:0 16px;"
                    >
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        Tìm kiếm
                    </button>
                    <a
                        class="btn btn-outline-secondary"
                        href="<?= BASE_URL ?>/log/index"
                        style="white-space:nowrap;flex-shrink:0;"
                    >Xóa lọc</a>
                </div>
            </div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">Thời gian</th>
                        <th scope="col">Người thực hiện</th>
                        <th scope="col">Hành động</th>
                        <th scope="col">Mô tả chi tiết</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($logs === []): ?>
                        <tr>
                            <td colspan="4" class="text-center text-secondary py-5">
                                <?= $keyword !== '' || $dateFilter !== '' || $actionFilter !== ''
                                    ? 'Không tìm thấy nhật ký phù hợp.'
                                    : 'Chưa có hoạt động nào được ghi nhận.' ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <?php
                            $description = preg_replace_callback(
                                '/(số tiền\s*:?\s*)([0-9]+(?:\.[0-9]+)?)/iu',
                                static fn (array $matches): string => $matches[1]
                                    . number_format((float) $matches[2], 0, ',', '.') . ' đ',
                                (string) $log['description']
                            );
                            ?>
                            <tr>
                                <td class="ps-4 text-nowrap">
                                    <?= htmlspecialchars((string) $log['created_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars((string) $log['user_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </td>
                                <td>
                                    <span class="badge text-bg-light border">
                                        <?= htmlspecialchars((string) $log['action'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="text-break">
                                    <?= htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php require $paginationViewPath; ?>
</main>
