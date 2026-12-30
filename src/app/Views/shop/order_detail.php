<?php
$escape = static fn (mixed $value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
$isPaid = $receipt['payment_status'] === 'paid';
$isCancelled = $receipt['payment_status'] === 'cancelled';
$hasContract = (int) $receipt['total_quantity'] >= 10
    || (float) $receipt['total_amount'] >= 50000000;
$statusUrl = rtrim(BASE_URL, '/') . '/receipt/checkPaymentStatus/'
    . rawurlencode((string) $receipt['id']);
?>
<main class="container py-4 py-lg-5">
    <div class="shop-subpage-navigation">
        <a class="shop-return-link" href="<?= BASE_URL ?>/shop/index">
            ← Quay lại danh sách sản phẩm
        </a>
    </div>
    <?php if (isset($emailNotice['message']) && is_string($emailNotice['message'])): ?>
        <div class="alert <?= !empty($emailNotice['success']) ? 'alert-success' : 'alert-warning' ?>" role="status">
            <?= $escape($emailNotice['message']) ?>
        </div>
    <?php endif; ?>
    <?php if (isset($notice['message']) && is_string($notice['message'])): ?>
        <div class="alert <?= !empty($notice['success']) ? 'alert-success' : 'alert-warning' ?>" role="status">
            <?= $escape($notice['message']) ?>
        </div>
    <?php endif; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <a class="text-decoration-none" href="<?= BASE_URL ?>/shop/orders">← Tra cứu đơn hàng</a>
            <h1 class="shop-title h3 fw-bold mt-2 mb-1">Đơn hàng <?= $escape($receipt['code']) ?></h1>
            <div class="text-secondary"><?= $escape($receipt['created_at']) ?></div>
        </div>
        <span
            id="payment-status-badge"
            class="badge fs-6 <?= $isPaid ? 'text-bg-success' : ($isCancelled ? 'text-bg-secondary' : 'text-bg-warning') ?>"
            role="status"
        ><?= $isPaid ? 'Đã thanh toán' : ($isCancelled ? 'Đã hủy' : 'Chờ chuyển khoản') ?></span>
    </div>

    <div class="row g-4">
        <section class="col-12 col-lg-8">
            <div class="shop-card p-4">
                <h2 class="shop-title h5 fw-bold">Sản phẩm đã đặt</h2>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Sản phẩm</th>
                                <th class="text-end">Số lượng</th>
                                <th class="text-end">Đơn giá</th>
                                <th class="text-end">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= $escape($item['product_name']) ?></div>
                                        <div class="small text-secondary"><?= $escape($item['sku']) ?></div>
                                    </td>
                                    <td class="text-end"><?= number_format((int) $item['qty'], 0, ',', '.') ?></td>
                                    <td class="text-end text-nowrap">
                                        <?= \App\Core\CurrencyFormatter::format($item['price']) ?> ₫
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <?= \App\Core\CurrencyFormatter::format($item['total']) ?> ₫
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Tổng cộng</th>
                                <th class="text-end text-nowrap">
                                    <?= \App\Core\CurrencyFormatter::format($receipt['total_amount']) ?> ₫
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a
                        class="btn btn-outline-success"
                        href="<?= BASE_URL ?>/receipt/invoice/<?= rawurlencode((string) $receipt['id']) ?>"
                    >Xem / in hóa đơn</a>
                    <?php if ($hasContract): ?>
                        <a
                            class="btn btn-outline-success"
                            href="<?= BASE_URL ?>/receipt/contract/<?= rawurlencode((string) $receipt['id']) ?>"
                        >Xem / in hợp đồng</a>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <aside class="col-12 col-lg-4">
            <section class="shop-card p-4 text-center">
                <h2 class="shop-title h5 fw-bold">Thanh toán Sandbox QR</h2>
                <?php if ($isPaid): ?>
                    <p class="text-success mb-0">Đơn hàng đã được thanh toán.</p>
                <?php elseif ($isCancelled): ?>
                    <p class="text-secondary mb-0">Đơn hàng đã bị hủy và tồn kho đã được hoàn lại.</p>
                <?php else: ?>
                    <p class="text-secondary">Quét mã để mở trang thanh toán mô phỏng an toàn.</p>
                    <a href="<?= $escape($sandboxPaymentUrl) ?>" aria-label="Mở trang thanh toán Sandbox">
                        <img
                            class="order-qr"
                            src="<?= $escape($paymentQrUrl) ?>"
                            alt="Mã QR mở thanh toán Sandbox cho đơn hàng <?= $escape($receipt['code']) ?>"
                            width="220"
                            height="220"
                        >
                    </a>
                    <a class="btn shop-button-accent w-100 mt-3" href="<?= $escape($sandboxPaymentUrl) ?>">
                        Mở thanh toán Sandbox
                    </a>
                    <p id="payment-polling-message" class="small text-secondary mt-3 mb-0" aria-live="polite">
                        Đang tự động kiểm tra trạng thái thanh toán.
                    </p>
                <?php endif; ?>
            </section>
        </aside>
    </div>
</main>

<?php if (!$isPaid && !$isCancelled): ?>
    <script>
        (() => {
            const badge = document.getElementById('payment-status-badge');
            const message = document.getElementById('payment-polling-message');
            const statusUrl = <?= json_encode($statusUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

            const checkPaymentStatus = async () => {
                try {
                    const response = await fetch(statusUrl, {
                        cache: 'no-store',
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json' }
                    });
                    if (!response.ok) {
                        throw new Error('Không thể kiểm tra trạng thái thanh toán.');
                    }

                    const result = await response.json();
                    if (result.payment_status === 'paid') {
                        badge.classList.remove('text-bg-warning');
                        badge.classList.add('text-bg-success');
                        badge.textContent = 'Đã thanh toán';
                        message.textContent = 'Thanh toán đã được xác nhận.';
                        window.clearInterval(pollingTimer);
                    } else if (result.payment_status === 'cancelled') {
                        badge.classList.remove('text-bg-warning');
                        badge.classList.add('text-bg-secondary');
                        badge.textContent = 'Đã hủy';
                        message.textContent = 'Đơn hàng đã bị hủy và tồn kho đã được hoàn lại.';
                        window.clearInterval(pollingTimer);
                    }
                } catch (error) {
                    message.textContent = 'Chưa thể cập nhật trạng thái. Hệ thống sẽ tiếp tục kiểm tra.';
                }
            };

            const pollingTimer = window.setInterval(checkPaymentStatus, 3000);
            checkPaymentStatus();
        })();
    </script>
<?php endif; ?>
