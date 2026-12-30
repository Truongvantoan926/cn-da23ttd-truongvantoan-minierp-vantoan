<main class="container-fluid flex-grow-1 p-4 p-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Giao dịch kho</h1>
            <p class="text-secondary mb-0">Theo dõi phiếu nhập và phiếu xuất</p>
        </div>
        <?php if ($canManage): ?>
            <a class="btn btn-primary" href="<?= BASE_URL ?>/receipt/create">
                Tạo phiếu kho
            </a>
        <?php endif; ?>
    </div>

    <?php if (isset($error) && is_string($error) && $error !== ''): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form class="card border-0 shadow-sm mb-4" action="<?= BASE_URL ?>/receipt/index" method="GET">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-lg-5">
                    <label class="form-label" for="receipt-search">Mã phiếu hoặc đối tác</label>
                    <input
                        class="form-control"
                        type="search"
                        id="receipt-search"
                        name="search"
                        value="<?= htmlspecialchars($search, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                        maxlength="190"
                        placeholder="Nhập mã phiếu hoặc tên đối tác..."
                    >
                </div>
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label" for="receipt-type">Loại phiếu</label>
                    <select class="form-select" id="receipt-type" name="type">
                        <option value="" <?= $typeFilter === '' ? 'selected' : '' ?>>Tất cả</option>
                        <option value="IN" <?= $typeFilter === 'IN' ? 'selected' : '' ?>>Nhập kho (IN)</option>
                        <option value="OUT" <?= $typeFilter === 'OUT' ? 'selected' : '' ?>>Xuất kho (OUT)</option>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label" for="receipt-period">Thời gian</label>
                    <select class="form-select" id="receipt-period" name="period">
                        <option value="all" <?= $period === 'all' ? 'selected' : '' ?>>Tất cả</option>
                        <option value="week" <?= $period === 'week' ? 'selected' : '' ?>>Tuần này</option>
                        <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>Tháng này</option>
                    </select>
                </div>
                <div class="col-12 col-lg-3 d-flex gap-2">
                    <button
                        class="btn text-white"
                        type="submit"
                        style="background-color:#0b4a3f;border-color:#0b4a3f;padding:.375rem .75rem;width:auto;"
                    >
                        <i class="fa-solid fa-magnifying-glass me-2" aria-hidden="true"></i>
                        Tìm kiếm
                    </button>
                    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/receipt/index">Xóa lọc</a>
                </div>
            </div>
        </div>
    </form>

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="best-selling-title">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <h2 class="h5 mb-0" id="best-selling-title">Sản phẩm bán chạy nhất</h2>
            <span class="badge text-bg-light border">
                <?= $period === 'week' ? 'Tuần này' : ($period === 'month' ? 'Tháng này' : 'Tất cả') ?>
            </span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">Hạng</th>
                        <th scope="col" class="text-nowrap">SKU</th>
                        <th scope="col">Tên sản phẩm</th>
                        <th scope="col" class="text-end text-nowrap">Đã bán (SL)</th>
                        <th scope="col" class="text-end pe-4 text-nowrap">Doanh thu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($bestSellingProducts === []): ?>
                        <tr>
                            <td colspan="5" class="text-center text-secondary py-4">
                                Chưa có dữ liệu xuất bán
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($bestSellingProducts as $rank => $product): ?>
                            <tr>
                                <td class="ps-4"><?= $rank + 1 ?></td>
                                <td class="text-nowrap">
                                    <?= htmlspecialchars((string) $product['sku'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars((string) $product['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?= \App\Core\CurrencyFormatter::format($product['total_quantity']) ?>
                                </td>
                                <td class="text-end pe-4 text-nowrap">
                                    <?= \App\Core\CurrencyFormatter::format($product['total_revenue']) ?>&nbsp;₫
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4 text-nowrap">Mã phiếu</th>
                        <th scope="col">Loại</th>
                        <th scope="col" class="text-nowrap">Ngày lập</th>
                        <th scope="col">Đối tác</th>
                        <th scope="col">Người lập</th>
                        <th scope="col" class="text-end">Tổng tiền</th>
                        <th scope="col">Thanh toán</th>
                        <th scope="col" class="text-end pe-4">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($receipts === []): ?>
                        <tr>
                            <td colspan="8" class="text-center text-secondary py-5">
                                <?= $search !== '' || $typeFilter !== '' || $period !== 'all'
                                    ? 'Không tìm thấy giao dịch kho phù hợp.'
                                    : 'Chưa có giao dịch kho nào.' ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($receipts as $receipt): ?>
                            <?php $isInbound = $receipt['type'] === 'IN'; ?>
                            <?php $isLargeOutbound = !$isInbound
                                && (
                                    (int) $receipt['total_quantity'] >= 10
                                    || (float) $receipt['total_amount'] >= 50000000
                                ); ?>
                            <tr>
                                <td class="ps-4 fw-semibold text-nowrap">
                                    <?= htmlspecialchars((string) $receipt['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </td>
                                <td>
                                    <span class="badge <?= $isInbound ? 'text-bg-success' : 'text-bg-danger' ?>">
                                        <?= $isInbound ? 'IN · Nhập' : 'OUT · Xuất' ?>
                                    </span>
                                </td>
                                <td class="text-nowrap"><?= htmlspecialchars((string) $receipt['created_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) ($receipt['partner_name'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) ($receipt['employee_name'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td class="text-end text-nowrap">
                                    <?= \App\Core\CurrencyFormatter::format($receipt['total_amount']) ?>&nbsp;₫
                                </td>
                                <td>
                                    <span class="badge <?= $receipt['payment_status'] === 'paid'
                                        ? 'text-bg-success'
                                        : ($receipt['payment_status'] === 'cancelled' ? 'text-bg-secondary' : 'text-bg-warning') ?>">
                                        <?= $receipt['payment_status'] === 'paid'
                                            ? 'Đã thanh toán'
                                            : ($receipt['payment_status'] === 'cancelled' ? 'Đã hủy' : 'Chờ chuyển khoản') ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-flex flex-nowrap gap-1 justify-content-end">
                                        <?php if ($isLargeOutbound): ?>
                                            <a
                                                href="<?= BASE_URL ?>/receipt/contract/<?= rawurlencode((string) $receipt['id']) ?>"
                                            class="btn btn-outline-secondary btn-sm text-nowrap"
                                            >Hợp đồng</a>
                                        <?php endif; ?>
                                        <a
                                            href="<?= BASE_URL ?>/receipt/invoice/<?= rawurlencode((string) $receipt['id']) ?>"
                                        class="btn btn-outline-primary btn-sm text-nowrap"
                                        >Hóa đơn</a>
                                        <a
                                            href="<?= BASE_URL ?>/receipt/show/<?= rawurlencode((string) $receipt['id']) ?>"
                                        class="btn btn-outline-dark btn-sm text-nowrap"
                                        >Xem</a>
                                    </div>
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
