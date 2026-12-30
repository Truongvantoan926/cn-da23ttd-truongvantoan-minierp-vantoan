<?php
$escape = static fn (mixed $value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
?>
<style>
    .shop-orders-payment-button {
        background: #0F4C45;
        border: 1px solid #0F4C45;
        color: #FFFFFF;
    }

    .shop-orders-payment-button:hover,
    .shop-orders-payment-button:focus {
        background: #0B3B35;
        border-color: #0B3B35;
        color: #FFFFFF;
    }
</style>

<main class="container py-4 py-lg-5">
    <div class="shop-subpage-navigation">
        <a class="shop-return-link" href="<?= BASE_URL ?>/shop/index">
            ← Quay lại danh sách sản phẩm
        </a>
    </div>
    <?php if (isset($notice['message']) && is_string($notice['message'])): ?>
        <div
            class="alert <?= !empty($notice['success']) ? 'alert-success' : 'alert-warning' ?>"
            role="status"
        ><?= $escape($notice['message']) ?></div>
    <?php endif; ?>
    <section class="shop-card p-4 p-lg-5 mb-4">
        <h1 class="shop-title h3 fw-bold">Tra cứu đơn hàng</h1>
        <p class="text-secondary">Nhập số điện thoại, email hoặc mã đơn hàng để tra cứu.</p>
        <form action="<?= BASE_URL ?>/shop/orders" method="GET" class="row g-2">
            <div class="col-12 col-md">
                <label class="visually-hidden" for="order-contact">Số điện thoại, email hoặc mã đơn hàng</label>
                <input
                    class="form-control form-control-lg"
                    id="order-contact"
                    name="contact"
                    type="text"
                    value="<?= $escape($contact) ?>"
                    maxlength="190"
                    autocomplete="off"
                    placeholder="Số điện thoại, email hoặc mã đơn hàng"
                    required
                >
            </div>
            <div class="col-12 col-md-auto">
                <button class="btn shop-button-accent btn-lg w-100" type="submit">Tra cứu</button>
            </div>
        </form>

        <?php if (is_string($searchError) && $searchError !== ''): ?>
            <div class="alert alert-warning mt-3 mb-0" role="alert"><?= $escape($searchError) ?></div>
        <?php endif; ?>
    </section>

    <?php if ($hasSearched && $searchError === null): ?>
        <section class="shop-card p-4">
            <h2 class="shop-title h5 fw-bold mb-3">Lịch sử đơn hàng</h2>
            <?php if ($customerOrders === []): ?>
                <div class="alert alert-light border mb-0" role="status">
                    Không tìm thấy đơn hàng nào phù hợp với thông tin bạn đã nhập.
                </div>
            <?php else: ?>
                <?php $matchedCustomer = $customerOrders[0]; ?>
                <div class="alert alert-light border mb-3" role="status">
                    <strong><?= $escape($matchedCustomer['partner_name']) ?></strong>
                    <span class="d-block small text-secondary">
                        SĐT: <?= $escape($matchedCustomer['partner_phone'] ?? 'Chưa có') ?>
                        <span class="mx-1">·</span>
                        Email: <?= $escape($matchedCustomer['partner_email'] ?? 'Chưa có') ?>
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Mã đơn</th>
                                <th>Ngày đặt</th>
                                <th class="text-end">Sản phẩm</th>
                                <th class="text-end">Tổng tiền</th>
                                <th>Thanh toán</th>
                                <th><span class="visually-hidden">Chi tiết</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customerOrders as $customerOrder): ?>
                                <?php
                                $isPaid = $customerOrder['payment_status'] === 'paid';
                                $isCancelled = $customerOrder['payment_status'] === 'cancelled';
                                ?>
                                <tr>
                                    <td class="fw-semibold"><?= $escape($customerOrder['code']) ?></td>
                                    <td><?= $escape($customerOrder['created_at']) ?></td>
                                    <td class="text-end"><?= number_format((int) $customerOrder['total_quantity'], 0, ',', '.') ?></td>
                                    <td class="text-end text-nowrap">
                                        <?= \App\Core\CurrencyFormatter::format($customerOrder['total_amount']) ?> ₫
                                    </td>
                                    <td>
                                        <span class="badge <?= $isPaid ? 'text-bg-success' : ($isCancelled ? 'text-bg-secondary' : 'text-bg-warning') ?>">
                                            <?= $isPaid ? 'Đã thanh toán' : ($isCancelled ? 'Đã hủy' : 'Chờ chuyển khoản') ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                            <a
                                                class="btn btn-outline-success btn-sm"
                                                href="<?= BASE_URL ?>/shop/orderDetail/<?= rawurlencode((string) $customerOrder['id']) ?>"
                                            >Chi tiết</a>
                                            <?php if ($customerOrder['payment_status'] === 'pending'): ?>
                                                <a
                                                    class="btn shop-orders-payment-button btn-sm"
                                                    href="<?= BASE_URL ?>/shop/sandboxPay/<?= rawurlencode((string) $customerOrder['id']) ?>"
                                                >Thanh toán</a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
