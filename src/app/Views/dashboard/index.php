<main class="container-fluid flex-grow-1 p-4 p-lg-5">
    <div class="mb-4">
        <h1 class="h3 mb-2">
            Xin chào, <?= htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>!
        </h1>
        <p class="text-secondary mb-0">Tổng quan hoạt động doanh nghiệp</p>
    </div>
    <?php if (isset($flashError) && is_string($flashError) && $flashError !== ''): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($flashError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <?php if ($canViewHr): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <section class="card border-0 shadow-sm h-100 stat-card">
                <div class="card-body stat-card-body">
                    <div class="stat-card-content">
                        <p class="text-secondary stat-card-label">Tổng nhân viên</p>
                        <p class="h3 mb-0 stat-card-value"><?= number_format($employeeCount, 0, ',', '.') ?></p>
                    </div>
                    <div
                        class="d-flex align-items-center justify-content-center rounded-circle stat-card-icon bg-primary-subtle text-primary"
                    >
                        <i class="fa-solid fa-users fa-lg" aria-hidden="true"></i>
                    </div>
                </div>
            </section>
        </div>
        <?php endif; ?>

        <?php if ($canViewInventory): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <section class="card border-0 shadow-sm h-100 stat-card">
                <div class="card-body stat-card-body">
                    <div class="stat-card-content">
                        <p class="text-secondary stat-card-label">Tổng sản phẩm</p>
                        <p class="h3 mb-0 stat-card-value"><?= number_format($productCount, 0, ',', '.') ?></p>
                    </div>
                    <div
                        class="d-flex align-items-center justify-content-center rounded-circle stat-card-icon bg-success-subtle text-success"
                    >
                        <i class="fa-solid fa-boxes-stacked fa-lg" aria-hidden="true"></i>
                    </div>
                </div>
            </section>
        </div>
        <?php endif; ?>

        <?php if ($canViewInventory): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <section class="card border-0 shadow-sm h-100 stat-card">
                <div class="card-body stat-card-body">
                    <div class="stat-card-content">
                        <p class="text-secondary stat-card-label">Phiếu giao dịch kho</p>
                        <p class="h3 mb-0 stat-card-value"><?= number_format($receiptCount, 0, ',', '.') ?></p>
                    </div>
                    <div
                        class="d-flex align-items-center justify-content-center rounded-circle stat-card-icon bg-warning-subtle text-warning"
                    >
                        <i class="fa-solid fa-arrow-right-arrow-left fa-lg" aria-hidden="true"></i>
                    </div>
                </div>
            </section>
        </div>
        <?php endif; ?>

        <?php if ($canViewFinance): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <section class="card border-0 shadow-sm h-100 stat-card">
                <div class="card-body stat-card-body stat-card-balance-body">
                    <div class="stat-card-content">
                        <p class="text-secondary stat-card-label">Dư quỹ hiện tại</p>
                        <p class="h3 mb-0 stat-card-value stat-card-currency">
                            <?= \App\Core\CurrencyFormatter::format($financeSummary['balance']) ?>&nbsp;₫
                        </p>
                    </div>
                    <div
                        class="d-flex align-items-center justify-content-center rounded-circle stat-card-icon stat-card-wallet-icon bg-info-subtle text-info"
                    >
                        <i class="fa-solid fa-wallet fa-lg" aria-hidden="true"></i>
                    </div>
                </div>
            </section>
        </div>
        <?php endif; ?>

        <?php if ($canViewInventory): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <section class="card border-0 shadow-sm h-100 border-start border-4 border-danger stat-card">
                <div class="card-body stat-card-body">
                    <div class="stat-card-content">
                        <p class="text-secondary stat-card-label">Cảnh báo tồn kho</p>
                        <p class="h3 mb-0 text-danger stat-card-value"><?= number_format(count($lowStockProducts), 0, ',', '.') ?></p>
                        <p class="text-secondary stat-card-description mb-0">Sản phẩm cần nhập thêm</p>
                    </div>
                    <div
                        class="d-flex align-items-center justify-content-center rounded-circle stat-card-icon bg-danger-subtle text-danger"
                    >
                        <i class="fa-solid fa-triangle-exclamation fa-lg" aria-hidden="true"></i>
                    </div>
                </div>
            </section>
        </div>
        <?php endif; ?>
    </div>

    <div class="row g-4 mt-1">
        <?php if ($canViewFinance): ?>
        <div class="col-12 col-xl-6">
            <section class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h2 class="h5 mb-1">Tổng Thu và Tổng Chi</h2>
                    <p class="text-secondary small mb-3">
                        Tổng hợp từ sổ quỹ kế toán nội bộ (<?= htmlspecialchars(
                            $cashbookPeriodText ?? ('Năm ' . date('Y')),
                            ENT_QUOTES | ENT_SUBSTITUTE,
                            'UTF-8'
                        ) ?>)
                    </p>
                    <div style="height: 250px;">
                        <canvas id="finance-summary-chart" aria-label="Biểu đồ so sánh tổng thu và tổng chi" role="img"></canvas>
                    </div>
                    <div class="dashboard-summary-grid mt-3">
                        <div class="dashboard-summary-card">
                            <div class="dashboard-summary-label text-secondary">Tổng Thu</div>
                            <div class="dashboard-summary-value" style="color: #0F4C45;">
                                <?= number_format($totalIncome, 0, ',', '.') ?> đ
                            </div>
                        </div>
                        <div class="dashboard-summary-card">
                            <div class="dashboard-summary-label text-secondary">Tổng Chi</div>
                            <div class="dashboard-summary-value" style="color: #DC2626;">
                                <?= number_format($totalExpense, 0, ',', '.') ?> đ
                            </div>
                        </div>
                        <div class="dashboard-summary-card">
                            <div class="dashboard-summary-label text-secondary">Chênh lệch (Thu - Chi)</div>
                            <div
                                class="dashboard-summary-value"
                                style="color: <?= $netBalance >= 0 ? '#15803D' : '#DC2626' ?>;"
                            >
                                <?= $netBalance >= 0 ? '+' : '- ' ?><?= number_format(abs($netBalance), 0, ',', '.') ?> đ
                            </div>
                            <div class="dashboard-summary-status" style="color: <?= $netBalance >= 0 ? '#15803D' : '#DC2626' ?>;">
                                <?= $netBalance >= 0 ? 'Dương quỹ' : 'Âm quỹ' ?>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
        <?php endif; ?>

        <?php if ($canViewInventory): ?>
        <div class="col-12 col-xl-6">
            <section class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h2 class="h5 mb-1">5 giao dịch kho gần đây nhất</h2>
                    <p class="text-secondary small mb-3">Các phiếu nhập và xuất mới được tạo</p>
                    <style>
                        .dashboard-receipt-view {
                            color: #0F4C45;
                            border-color: #84CC16;
                            background: #FAF8F2;
                        }

                        .dashboard-receipt-view:hover {
                            color: #0F4C45;
                            border-color: #84CC16;
                            background: #84CC16;
                        }
                    </style>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Mã phiếu</th>
                                    <th scope="col">Loại</th>
                                    <th scope="col">Ngày tạo</th>
                                    <th scope="col" class="text-end">Tổng tiền</th>
                                    <th scope="col" class="text-end">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($recentReceipts === []): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-secondary py-4">
                                            Chưa có giao dịch kho nào.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recentReceipts as $receipt): ?>
                                        <?php $isInbound = $receipt['type'] === 'IN'; ?>
                                        <tr>
                                            <td class="fw-semibold">
                                                <?= htmlspecialchars((string) $receipt['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                            </td>
                                            <td>
                                                <span class="badge <?= $isInbound ? 'text-bg-success' : 'text-bg-danger' ?>">
                                                    <?= $isInbound ? 'IN' : 'OUT' ?>
                                                </span>
                                            </td>
                                            <td class="text-nowrap">
                                                <?= htmlspecialchars((string) $receipt['created_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <?= \App\Core\CurrencyFormatter::format($receipt['total_amount']) ?>&nbsp;₫
                                            </td>
                                            <td class="text-end">
                                                <a
                                                    class="btn btn-sm btn-outline-primary dashboard-receipt-view"
                                                    href="<?= BASE_URL ?>/receipt/show/<?= rawurlencode((string) $receipt['id']) ?>"
                                                >Xem</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($canViewInventory): ?>
    <div class="card border-0 shadow-sm mt-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h5 mb-1">Sản phẩm chạm ngưỡng tồn tối thiểu</h2>
                    <p class="text-secondary small mb-0">Tồn thực tế nhỏ hơn hoặc bằng tồn tối thiểu</p>
                </div>
                <span class="badge text-bg-danger">Cần nhập thêm: <?= number_format(count($lowStockProducts), 0, ',', '.') ?></span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">SKU</th>
                            <th scope="col">Sản phẩm</th>
                            <th scope="col">Danh mục</th>
                            <th scope="col" class="text-end">Tồn thực tế</th>
                            <th scope="col" class="text-end">Tồn tối thiểu</th>
                            <th scope="col" class="text-end">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($lowStockProducts === []): ?>
                            <tr>
                                <td colspan="6" class="text-center text-secondary py-4">
                                    Không có sản phẩm nào cần nhập thêm.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($lowStockProducts as $product): ?>
                                <tr class="table-warning">
                                    <td class="fw-semibold">
                                        <?= htmlspecialchars((string) $product['sku'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    </td>
                                    <td><?= htmlspecialchars((string) $product['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) ($product['category_name'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                    <td class="text-end"><?= number_format((int) $product['stock_qty'], 0, ',', '.') ?></td>
                                    <td class="text-end"><?= number_format((int) $product['min_stock'], 0, ',', '.') ?></td>
                                    <td class="text-end"><span class="badge text-bg-danger">Cần nhập thêm</span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</main>

<?php if ($canViewFinance): ?>
<script>
(() => {
    const canvas = document.getElementById('finance-summary-chart');
    const totals = <?= json_encode(
        [
            'income' => $totalIncome,
            'expense' => $totalExpense,
        ],
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
    ) ?>;
    const currencyFormat = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 0 });
    const valueLabels = {
        id: 'financeValueLabels',
        afterDatasetsDraw(chart) {
            const context = chart.ctx;
            const dataset = chart.data.datasets[0];
            const meta = chart.getDatasetMeta(0);

            context.save();
            context.font = '600 12px Arial, sans-serif';
            context.textAlign = 'center';
            context.textBaseline = 'bottom';
            meta.data.forEach((bar, index) => {
                const position = bar.getProps(['x', 'y'], true);
                context.fillStyle = dataset.borderColor[index];
                context.fillText(`${currencyFormat.format(dataset.data[index])} đ`, position.x, position.y - 8);
            });
            context.restore();
        },
    };

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: ['Tổng Thu', 'Tổng Chi'],
            datasets: [{
                label: 'Số tiền (đ)',
                data: [totals.income, totals.expense],
                backgroundColor: ['rgba(15, 76, 69, 0.75)', 'rgba(220, 38, 38, 0.75)'],
                borderColor: ['#0F4C45', '#DC2626'],
                borderWidth: 1,
                borderRadius: 6,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            layout: {
                padding: { top: 28 },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: (value) => value.toLocaleString('vi-VN') + ' đ',
                    },
                },
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (context) => `${context.label}: ${currencyFormat.format(context.parsed.y)} đ`,
                    },
                },
            },
        },
        plugins: [valueLabels],
    });
})();
</script>
<?php endif; ?>
