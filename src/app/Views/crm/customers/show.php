<?php
$escape = static fn (mixed $value): string => htmlspecialchars(
    (string) ($value ?? '—'),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
$customerType = $customer['type'] === 'individual' ? 'Cá nhân' : 'Doanh nghiệp';
?>
<style>
    .customer-history-page {
        background: #FAF8F2;
    }

    .customer-history-page .history-title,
    .customer-history-page .section-title {
        color: #0F4C45;
    }

    .customer-history-page .history-card {
        border: 1px solid #e8e3d5;
        border-radius: 12px;
        background: #fff;
    }

    .customer-history-page .payment-paid {
        color: #17310a;
        background: #84CC16;
    }
</style>

<main class="container-fluid flex-grow-1 p-4 p-lg-5 customer-history-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="history-title h3 mb-1">Lịch sử mua hàng</h1>
            <p class="text-secondary mb-0"><?= $escape($customer['name']) ?></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/customer/index">Quay lại</a>
        </div>
    </div>

    <?php if (is_string($success) && $success !== ''): ?>
        <div class="alert alert-success" role="status"><?= $escape($success) ?></div>
    <?php endif; ?>

    <section class="history-card p-4 mb-4" aria-labelledby="customer-information-heading">
        <h2 id="customer-information-heading" class="section-title h5 fw-bold mb-3">Thông tin khách hàng</h2>
        <div class="row g-3">
            <div class="col-12 col-md-6 col-xl-4">
                <div class="small text-secondary">Mã KH</div>
                <div class="fw-semibold"><?= $escape($customer['code']) ?></div>
            </div>
            <div class="col-12 col-md-6 col-xl-4">
                <div class="small text-secondary">Tên khách hàng</div>
                <div class="fw-semibold"><?= $escape($customer['name']) ?></div>
            </div>
            <div class="col-12 col-md-6 col-xl-4">
                <div class="small text-secondary">Phân loại</div>
                <div class="fw-semibold"><?= $escape($customerType) ?></div>
            </div>
            <div class="col-12 col-md-6 col-xl-4">
                <div class="small text-secondary">Số điện thoại</div>
                <div><?= $escape($customer['phone']) ?></div>
            </div>
            <div class="col-12 col-md-6 col-xl-4">
                <div class="small text-secondary">Email</div>
                <div><?= $escape($customer['email']) ?></div>
            </div>
            <div class="col-12 col-md-6 col-xl-4">
                <div class="small text-secondary">Địa chỉ</div>
                <div><?= $escape($customer['address']) ?></div>
            </div>
        </div>
    </section>

    <section class="history-card p-4 mb-4" aria-labelledby="purchased-products-heading">
        <h2 id="purchased-products-heading" class="section-title h5 fw-bold mb-3">
            Tổng hợp mặt hàng đã mua
        </h2>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col">STT</th>
                        <th scope="col">Mã SKU</th>
                        <th scope="col">Tên sản phẩm</th>
                        <th scope="col" class="text-end">Tổng số lượng đã mua</th>
                        <th scope="col" class="text-end">Tổng thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($purchasedProducts === []): ?>
                        <tr>
                            <td colspan="5" class="text-center text-secondary py-4">
                                Chưa có mặt hàng đã mua.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($purchasedProducts as $index => $product): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td class="fw-semibold"><?= $escape($product['sku']) ?></td>
                                <td><?= $escape($product['product_name']) ?></td>
                                <td class="text-end"><?= (int) $product['total_quantity'] ?></td>
                                <td class="text-end text-nowrap">
                                    <?= \App\Core\CurrencyFormatter::format($product['total_amount']) ?> ₫
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($receipts === []): ?>
            <p class="text-secondary mt-3 mb-0">Khách hàng này chưa có lịch sử mua hàng.</p>
        <?php endif; ?>
    </section>

    <section aria-labelledby="receipt-history-heading">
        <h2 id="receipt-history-heading" class="section-title h5 fw-bold mb-3">
            Chi tiết theo từng phiếu xuất / đơn hàng
        </h2>
        <?php if ($receipts === []): ?>
            <div class="history-card p-4 text-secondary">Chưa có đơn hàng.</div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($receipts as $receipt): ?>
                    <?php
                    $isPaid = $receipt['payment_status'] === 'paid';
                    $isCancelled = $receipt['payment_status'] === 'cancelled';
                    ?>
                    <article class="history-card p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                            <div>
                                <h3 class="section-title h6 fw-bold mb-1">
                                    Phiếu <?= $escape($receipt['code']) ?>
                                </h3>
                                <div class="small text-secondary">
                                    Ngày mua: <?= $escape($receipt['created_at']) ?>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="badge <?= $isPaid ? 'payment-paid' : ($isCancelled ? 'text-bg-secondary' : 'text-bg-warning') ?>">
                                    <?= $isPaid ? 'Đã thanh toán' : ($isCancelled ? 'Đã hủy' : 'Chờ chuyển khoản') ?>
                                </span>
                                <a
                                    class="btn btn-sm btn-outline-primary"
                                    href="<?= BASE_URL ?>/receipt/invoice/<?= rawurlencode((string) $receipt['id']) ?>?from=admin_customer"
                                >Xem hóa đơn</a>
                            </div>
                        </div>

                        <?php if ($receipt['items'] === []): ?>
                            <p class="text-secondary mb-0">Phiếu xuất không có chi tiết mặt hàng.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th scope="col">Mã SKU</th>
                                            <th scope="col">Sản phẩm</th>
                                            <th scope="col" class="text-end">Số lượng</th>
                                            <th scope="col" class="text-end">Đơn giá</th>
                                            <th scope="col" class="text-end">Thành tiền</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($receipt['items'] as $item): ?>
                                            <tr>
                                                <td><?= $escape($item['sku']) ?></td>
                                                <td><?= $escape($item['product_name']) ?></td>
                                                <td class="text-end"><?= (int) $item['qty'] ?></td>
                                                <td class="text-end text-nowrap">
                                                    <?= \App\Core\CurrencyFormatter::format($item['price']) ?> ₫
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <?= \App\Core\CurrencyFormatter::format($item['total']) ?> ₫
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>
