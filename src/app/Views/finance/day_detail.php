<?php
$dateTitle = isset($displayDate)
    ? $displayDate
    : htmlspecialchars($date, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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
        <h1 class="h3 mt-3 mb-1 finance-detail-title">Chi tiết Sổ quỹ ngày <?= $dateTitle ?></h1>
    </div>

    <?php if (isset($error) && is_string($error) && $error !== ''): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </div>
    <?php else: ?>
        <section class="card border-0 shadow-sm mb-4 finance-detail-card">
            <div class="card-header bg-transparent">
                <h2 class="h5 mb-0">Giao dịch Thu/Chi trong ngày</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-4">Mã phiếu</th>
                            <th scope="col">Loại</th>
                            <th scope="col">Nội dung / Diễn giải</th>
                            <th scope="col">Phiếu kho liên kết</th>
                            <th scope="col">Người lập</th>
                            <th scope="col" class="text-end">Số tiền</th>
                            <th scope="col" class="text-end pe-4">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($transactions === []): ?>
                            <tr>
                                <td colspan="7" class="text-center text-secondary py-4">
                                    Không có giao dịch Thu/Chi trong ngày này.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($transactions as $transaction): ?>
                                <?php
                                $description = trim((string) ($transaction['description'] ?? ''));
                                if ($description === '') {
                                    $description = trim((string) ($transaction['note'] ?? ''));
                                }
                                $isIncome = $transaction['type'] === 'income';
                                ?>
                                <tr>
                                    <td class="ps-4 fw-semibold">
                                        <?= htmlspecialchars((string) $transaction['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $isIncome ? 'text-bg-success' : 'text-bg-danger' ?>">
                                            <?= $isIncome ? 'Thu' : 'Chi' ?>
                                        </span>
                                    </td>
                                    <td class="text-break">
                                        <?= $description === ''
                                            ? '—'
                                            : nl2br(htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?>
                                    </td>
                                    <td>
                                        <?= $transaction['receipt_code'] === null
                                            ? '—'
                                            : htmlspecialchars((string) $transaction['receipt_code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars((string) ($transaction['created_by_name'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    </td>
                                    <td class="text-end text-nowrap <?= $isIncome ? 'text-success' : 'text-danger' ?>">
                                        <?= \App\Core\CurrencyFormatter::format($transaction['amount']) ?>&nbsp;₫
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
        </section>

        <section class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h2 class="h5 mb-0">Hàng hóa nhập / xuất trong ngày</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-4">Mã phiếu kho</th>
                            <th scope="col">Loại</th>
                            <th scope="col">Đối tác</th>
                            <th scope="col">Mã SKU</th>
                            <th scope="col">Tên sản phẩm</th>
                            <th scope="col" class="text-end">Số lượng</th>
                            <th scope="col" class="text-end">Đơn giá</th>
                            <th scope="col" class="text-end">Thành tiền</th>
                            <th scope="col" class="text-end">Tổng phiếu</th>
                            <th scope="col">Thanh toán</th>
                            <th scope="col" class="text-end pe-4">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($receipts === []): ?>
                            <tr>
                                <td colspan="11" class="text-center text-secondary py-4">
                                    Không có phiếu nhập / xuất kho trong ngày này.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($receipts as $receipt): ?>
                                <?php
                                $isReceiptPaid = $receipt['payment_status'] === 'paid';
                                $isReceiptCancelled = $receipt['payment_status'] === 'cancelled';
                                $itemRows = $receipt['items'] === [] ? [null] : $receipt['items'];
                                ?>
                                <?php foreach ($itemRows as $item): ?>
                                    <tr>
                                        <td class="ps-4 fw-semibold">
                                            <?= htmlspecialchars((string) $receipt['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        </td>
                                        <td><?= $receipt['type'] === 'IN' ? 'Nhập' : 'Xuất' ?></td>
                                        <td>
                                            <?= htmlspecialchars((string) ($receipt['partner_name'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                            <span class="text-secondary">
                                                (<?= htmlspecialchars((string) $receipt['partner_type'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>)
                                            </span>
                                        </td>
                                        <td>
                                            <?= $item === null
                                                ? '—'
                                                : htmlspecialchars((string) $item['sku'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        </td>
                                        <td>
                                            <?= $item === null
                                                ? 'Không có hàng hóa chi tiết'
                                                : htmlspecialchars((string) $item['product_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        </td>
                                        <td class="text-end"><?= $item === null ? '—' : (int) $item['qty'] ?></td>
                                        <td class="text-end text-nowrap">
                                            <?= $item === null
                                                ? '—'
                                                : \App\Core\CurrencyFormatter::format($item['price']) . '&nbsp;₫' ?>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <?= $item === null
                                                ? '—'
                                                : \App\Core\CurrencyFormatter::format($item['total']) . '&nbsp;₫' ?>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <?= \App\Core\CurrencyFormatter::format($receipt['total_amount']) ?>&nbsp;₫
                                        </td>
                                        <td>
                                            <?php if ($isReceiptPaid): ?>
                                                <span class="badge finance-payment-paid">Đã thanh toán</span>
                                            <?php elseif ($isReceiptCancelled): ?>
                                                <span class="badge text-bg-secondary">Đã hủy</span>
                                            <?php else: ?>
                                                <span class="badge text-bg-warning">Chưa thanh toán</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <a
                                                class="btn btn-sm btn-outline-primary"
                                                href="<?= BASE_URL ?>/receipt/show/<?= rawurlencode((string) $receipt['id']) ?>"
                                            >Xem phiếu kho</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</main>
