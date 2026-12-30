<?php
$receipt = $transaction['receipt'] ?? null;
$isPaid = $receipt !== null && $receipt['payment_status'] === 'paid';
$isCancelled = $receipt !== null && $receipt['payment_status'] === 'cancelled';
$transactionDate = $transaction === null
    ? false
    : DateTimeImmutable::createFromFormat('!Y-m-d', (string) $transaction['trans_date']);
?>

<main class="container-fluid flex-grow-1 p-4 p-lg-5">
    <style>
        .finance-detail-title {
            color: #0F4C45;
        }

        .finance-detail-card {
            background: #FAF8F2;
        }

        .finance-payment-paid {
            background: #84CC16;
            color: #0F4C45;
        }
    </style>

    <div class="mb-4">
        <a class="btn btn-outline-secondary btn-sm" href="<?= BASE_URL ?>/finance/index">Quay lại</a>
        <h1 class="h3 mt-3 mb-1 finance-detail-title">Chi tiết phiếu Thu/Chi</h1>
    </div>

    <?php if ($transaction === null): ?>
        <div class="alert alert-danger" role="alert">Không tìm thấy giao dịch Thu/Chi.</div>
    <?php else: ?>
        <section class="card border-0 shadow-sm mb-4 finance-detail-card">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                    <div>
                        <div class="text-secondary">Trạng thái thanh toán</div>
                        <?php if ($receipt === null): ?>
                            <span class="badge text-bg-success">Đã ghi sổ (thủ công)</span>
                        <?php elseif ($isPaid): ?>
                            <span class="badge finance-payment-paid">Đã thanh toán</span>
                        <?php elseif ($isCancelled): ?>
                            <span class="badge text-bg-secondary">Đã hủy</span>
                        <?php else: ?>
                            <span class="badge text-bg-warning">Chưa thanh toán</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($receipt !== null): ?>
                        <a
                            class="btn btn-outline-primary btn-sm"
                            href="<?= BASE_URL ?>/receipt/show/<?= rawurlencode((string) $receipt['id']) ?>"
                        >Xem phiếu kho</a>
                    <?php endif; ?>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="text-secondary">Mã phiếu Thu/Chi</div>
                        <div class="fw-semibold">
                            <?= htmlspecialchars((string) $transaction['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="text-secondary">Mã phiếu kho liên kết</div>
                        <div class="fw-semibold">
                            <?= $receipt === null
                                ? 'Không có'
                                : htmlspecialchars((string) $receipt['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="text-secondary">Loại</div>
                        <div class="fw-semibold"><?= $transaction['type'] === 'income' ? 'Thu' : 'Chi' ?></div>
                    </div>
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="text-secondary">Đối tác</div>
                        <div class="fw-semibold">
                            <?= $receipt === null
                                ? 'Không áp dụng'
                                : htmlspecialchars((string) ($receipt['partner_name'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            <?php if ($receipt !== null && $receipt['partner_name'] !== null): ?>
                                <span class="text-secondary fw-normal">
                                    (<?= htmlspecialchars((string) $receipt['partner_type'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>)
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="text-secondary">Ngày giao dịch</div>
                        <div class="fw-semibold">
                            <?= $transactionDate === false
                                ? htmlspecialchars((string) $transaction['trans_date'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                                : $transactionDate->format('d/m/Y') ?>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="text-secondary">Phương thức thanh toán</div>
                        <div class="fw-semibold">
                            <?= htmlspecialchars((string) $transaction['payment_method'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="text-secondary">Người lập</div>
                        <div class="fw-semibold">
                            <?= htmlspecialchars((string) ($transaction['created_by_name'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="text-secondary">Tổng tiền giao dịch</div>
                        <div class="fw-semibold">
                            <?= \App\Core\CurrencyFormatter::format($transaction['amount']) ?>&nbsp;₫
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <?php if ($receipt === null): ?>
            <section class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0">Nội dung giao dịch thủ công</h2>
                </div>
                <div class="card-body">
                    <div class="text-secondary mb-1">Nội dung / Diễn giải</div>
                    <?php $description = trim((string) ($transaction['description'] ?? '')); ?>
                    <div class="text-break">
                        <?= $description === ''
                            ? nl2br(htmlspecialchars((string) ($transaction['note'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'))
                            : nl2br(htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?>
                    </div>
                    <div class="mt-3 fw-semibold">
                        Số tiền:
                        <?= \App\Core\CurrencyFormatter::format($transaction['amount']) ?>&nbsp;₫
                    </div>
                </div>
            </section>
        <?php else: ?>
            <section class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0">Chi tiết hàng hóa <?= $receipt['type'] === 'IN' ? 'nhập' : 'xuất' ?></h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col" class="ps-4">STT</th>
                                <th scope="col">Mã SKU</th>
                                <th scope="col">Tên sản phẩm</th>
                                <th scope="col" class="text-end">Số lượng</th>
                                <th scope="col" class="text-end">Đơn giá</th>
                                <th scope="col" class="text-end pe-4">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($receipt['items'] === []): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-secondary py-4">
                                        Phiếu kho chưa có hàng hóa chi tiết.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($receipt['items'] as $index => $item): ?>
                                    <tr>
                                        <td class="ps-4"><?= $index + 1 ?></td>
                                        <td><?= htmlspecialchars((string) $item['sku'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars((string) $item['product_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                        <td class="text-end"><?= (int) $item['qty'] ?></td>
                                        <td class="text-end text-nowrap">
                                            <?= \App\Core\CurrencyFormatter::format($item['price']) ?>&nbsp;₫
                                        </td>
                                        <td class="text-end pe-4 text-nowrap">
                                            <?= \App\Core\CurrencyFormatter::format($item['total']) ?>&nbsp;₫
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="5" class="text-end">Tổng phiếu kho</th>
                                <th class="text-end pe-4 text-nowrap">
                                    <?= \App\Core\CurrencyFormatter::format($receipt['total_amount']) ?>&nbsp;₫
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</main>
