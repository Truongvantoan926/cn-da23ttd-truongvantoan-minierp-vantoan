<?php
$exportQuery = http_build_query($filters);
$exportHref = BASE_URL . '/finance/exportCsv' . ($exportQuery !== '' ? '?' . $exportQuery : '');
$isNegativeBalance = (float) $global_balance < 0;
?>

<main class="container-fluid flex-grow-1 p-4 p-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Sổ quỹ Thu/Chi</h1>
            <p class="text-secondary mb-0">Theo dõi các giao dịch và số dư quỹ</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a
                class="btn btn-outline-success"
                href="<?= htmlspecialchars($exportHref, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
            >
                Xuất Excel/CSV
            </a>
            <a class="btn btn-primary" href="<?= BASE_URL ?>/finance/create">
                Lập phiếu Thu/Chi
            </a>
        </div>
    </div>

    <?php if (isset($error) && is_string($error) && $error !== ''): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div
                        class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 bg-success-subtle text-success"
                        style="width: 60px; height: 60px;"
                    >
                        <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="text-secondary">
                            Tổng Thu
                            <?php if ($isFiltered): ?><small class="ms-1">(theo bộ lọc)</small><?php endif; ?>
                        </div>
                        <div class="fs-4 fw-semibold text-success">
                            <?= \App\Core\CurrencyFormatter::format($filtered_income) ?>&nbsp;₫
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div
                        class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 bg-danger-subtle text-danger"
                        style="width: 60px; height: 60px;"
                    >
                        <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="text-secondary">
                            Tổng Chi
                            <?php if ($isFiltered): ?><small class="ms-1">(theo bộ lọc)</small><?php endif; ?>
                        </div>
                        <div class="fs-4 fw-semibold text-danger">
                            <?= \App\Core\CurrencyFormatter::format($filtered_expense) ?>&nbsp;₫
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div
                        class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 <?= $isNegativeBalance ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' ?>"
                        style="width: 60px; height: 60px;"
                    >
                        <i class="fa-solid fa-wallet" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="text-secondary">Dư quỹ hiện tại</div>
                        <div class="fs-4 fw-semibold <?= $isNegativeBalance ? 'text-danger' : 'text-primary' ?>">
                            <?= \App\Core\CurrencyFormatter::format($global_balance) ?>&nbsp;₫
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form class="card border-0 shadow-sm mb-4 filter-bar" action="<?= BASE_URL ?>/finance/index" method="GET">
        <div class="card-header bg-white py-3">
            <h2 class="h5 mb-0">Tra cứu &amp; Lọc</h2>
        </div>
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-end gap-2">
                <div style="flex: 1; min-width: 170px;">
                    <label for="search" class="form-label">Tên đối tác</label>
                    <input
                        type="search"
                        class="form-control"
                        id="search"
                        name="search"
                        value="<?= htmlspecialchars($filters['search'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                        maxlength="255"
                        placeholder="Tên đối tác hoặc nội dung giao dịch..."
                    >
                </div>
                <div style="flex: 0 0 135px; width: 135px;">
                    <label for="type" class="form-label">Loại giao dịch</label>
                    <select class="form-select" id="type" name="type">
                        <option value="all" <?= $filters['type'] === 'all' ? 'selected' : '' ?>>Tất cả</option>
                        <option value="in" <?= $filters['type'] === 'in' ? 'selected' : '' ?>>Thu</option>
                        <option value="out" <?= $filters['type'] === 'out' ? 'selected' : '' ?>>Chi</option>
                    </select>
                </div>
                <div style="flex: 0 0 140px; width: 140px;">
                    <label for="payment_method" class="form-label">Phương thức</label>
                    <select class="form-select" id="payment_method" name="payment_method">
                        <option value="all" <?= $filters['payment_method'] === 'all' ? 'selected' : '' ?>>Tất cả</option>
                        <option value="cash" <?= $filters['payment_method'] === 'cash' ? 'selected' : '' ?>>Tiền mặt</option>
                        <option value="bank_transfer" <?= $filters['payment_method'] === 'bank_transfer' ? 'selected' : '' ?>>Chuyển khoản</option>
                        <option value="vnpay" <?= $filters['payment_method'] === 'vnpay' ? 'selected' : '' ?>>VNPay</option>
                    </select>
                </div>
                <div style="flex: 0 0 140px; width: 140px;">
                    <label for="date_from" class="form-label">Từ ngày</label>
                    <input
                        type="date"
                        class="form-control"
                        id="date_from"
                        name="date_from"
                        value="<?= htmlspecialchars($filters['date_from'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    >
                </div>
                <div style="flex: 0 0 140px; width: 140px;">
                    <label for="date_to" class="form-label">Đến ngày</label>
                    <input
                        type="date"
                        class="form-control"
                        id="date_to"
                        name="date_to"
                        value="<?= htmlspecialchars($filters['date_to'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    >
                </div>
                <div class="d-flex gap-2 ms-lg-auto">
                    <button
                        type="submit"
                        class="btn btn-primary"
                        style="background-color: #0F4C45; border-color: #0F4C45;"
                    >Tra cứu</button>
                    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/finance/index">Đặt lại</a>
                </div>
            </div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h2 class="h5 mb-0">Danh sách giao dịch</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4" style="white-space: nowrap;">Mã phiếu</th>
                        <th scope="col">Loại</th>
                        <th scope="col">Khoản mục thu/chi</th>
                        <th scope="col">Nội dung / Diễn giải</th>
                        <th scope="col" class="text-end" style="white-space: nowrap;">Số tiền</th>
                        <th scope="col">Phương thức</th>
                        <th scope="col">Ngày GD</th>
                        <th scope="col">Người lập</th>
                        <th scope="col" class="text-end pe-4">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($transactions === []): ?>
                        <tr>
                            <td colspan="9" class="text-center text-secondary py-5">
                                Chưa có giao dịch thu/chi nào.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $lastDisplayedDate = null; ?>
                        <?php foreach ($transactions as $transaction): ?>
                            <?php $isIncome = $transaction['type'] === 'income'; ?>
                            <?php $transactionDate = (string) $transaction['trans_date']; ?>
                            <?php if ($lastDisplayedDate !== $transactionDate): ?>
                                <?php
                                $lastDisplayedDate = $transactionDate;
                                $displayDate = DateTimeImmutable::createFromFormat('!Y-m-d', $transactionDate);
                                $dayTotals = $dailyTotals[$transactionDate] ?? [
                                    'total_income' => 0,
                                    'total_expense' => 0,
                                ];
                                ?>
                                <tr class="table-light">
                                    <th colspan="9" class="px-4">
                                        Ngày <?= $displayDate === false
                                            ? htmlspecialchars($transactionDate, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                                            : $displayDate->format('d/m/Y') ?>
                                        <span class="float-end fw-normal d-flex align-items-center gap-2">
                                            Thu:
                                            <span class="text-success fw-semibold">
                                                <?= \App\Core\CurrencyFormatter::format($dayTotals['total_income']) ?>&nbsp;₫
                                            </span>
                                            <span class="mx-2">|</span>
                                            Chi:
                                            <span class="text-danger fw-semibold">
                                                <?= \App\Core\CurrencyFormatter::format($dayTotals['total_expense']) ?>&nbsp;₫
                                            </span>
                                            <a
                                                class="btn btn-sm btn-outline-primary"
                                                href="<?= BASE_URL ?>/finance/dayDetail?date=<?= rawurlencode($transactionDate) ?>"
                                            >Xem trong ngày</a>
                                        </span>
                                    </th>
                                </tr>
                            <?php endif; ?>
                            <?php
                            $description = trim((string) ($transaction['description'] ?? ''));
                            if ($description === '') {
                                $description = trim((string) ($transaction['note'] ?? ''));
                            }
                            ?>
                            <tr>
                                <td class="ps-4 fw-semibold" style="white-space: nowrap;">
                                    <?= htmlspecialchars((string) $transaction['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </td>
                                <td>
                                    <span class="badge <?= $isIncome ? 'text-bg-success' : 'text-bg-danger' ?>">
                                        <?= $isIncome ? 'Thu' : 'Chi' ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars((string) $transaction['category'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td class="text-break">
                                    <?= $description === ''
                                        ? '—'
                                        : nl2br(htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?>
                                </td>
                                <td class="text-end text-nowrap <?= $isIncome ? 'text-success' : 'text-danger' ?>" style="white-space: nowrap;">
                                    <?= \App\Core\CurrencyFormatter::format($transaction['amount']) ?>&nbsp;₫
                                </td>
                                <td><?= htmlspecialchars((string) $transaction['payment_method'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td class="text-nowrap">
                                    <?= $displayDate === false
                                        ? htmlspecialchars($transactionDate, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                                        : $displayDate->format('d/m/Y') ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars((string) ($transaction['created_by_name'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </td>
                                <td class="text-end pe-4">
                                    <a
                                        class="btn btn-sm btn-outline-primary"
                                        href="<?= BASE_URL ?>/finance/show/<?= rawurlencode((string) $transaction['id']) ?>"
                                    >Xem</a>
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
