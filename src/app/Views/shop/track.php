<?php
$escape = static fn (mixed $value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
$isPaid = is_array($receipt) && $receipt['payment_status'] === 'paid';
$isCancelled = is_array($receipt) && $receipt['payment_status'] === 'cancelled';
?>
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

    <?php if (is_array($receipt)): ?>
        <section class="shop-card p-4 p-lg-5">
            <div class="text-secondary mb-2"><?= $escape($receipt['created_at']) ?></div>
            <h1 class="shop-title h3 fw-bold">Đơn hàng <?= $escape($receipt['code']) ?></h1>
            <p class="<?= $isPaid ? 'text-success' : 'text-secondary' ?>">
                <?= $isPaid
                    ? 'Đơn hàng đã được thanh toán.'
                    : ($isCancelled
                        ? 'Đơn hàng đã bị hủy và tồn kho đã được hoàn lại.'
                        : 'Đơn hàng đang chờ thanh toán.') ?>
            </p>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Sản phẩm</th>
                            <th class="text-end">Số lượng</th>
                            <th class="text-end">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= $escape($item['product_name']) ?></div>
                                    <div class="small text-secondary">SKU: <?= $escape($item['sku']) ?></div>
                                </td>
                                <td class="text-end"><?= number_format((int) $item['qty'], 0, ',', '.') ?></td>
                                <td class="text-end text-nowrap">
                                    <?= \App\Core\CurrencyFormatter::format($item['total']) ?> ₫
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="2" class="text-end">Tổng thanh toán</th>
                            <th class="text-end text-nowrap">
                                <?= \App\Core\CurrencyFormatter::format($receipt['total_amount']) ?> ₫
                            </th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="small text-secondary mb-4">
                Khách hàng: <?= $escape($receipt['partner_name']) ?><br>
                Điện thoại: <?= $escape($receipt['partner_phone']) ?><br>
                Email: <?= $escape($receipt['partner_email']) ?>
            </div>

            <?php if (!$isPaid): ?>
                <aside
                    class="p-3 mb-3"
                    style="background:#FAF8F2;border:1px solid #E5E7EB;border-radius:8px;"
                >
                    <div class="fw-semibold mb-2">Thẻ thử nghiệm VNPay Sandbox</div>
                    <div>Ngân hàng: NCB</div>
                    <div>Số thẻ: 9704198526191432198</div>
                    <div>Tên chủ thẻ: NGUYEN VAN A</div>
                    <div>Ngày phát hành: 07/15</div>
                    <div>Mật khẩu OTP: 123456</div>
                </aside>
                <a
                    class="btn shop-button-accent"
                    href="<?= BASE_URL ?>/shop/payVnpay/<?= rawurlencode((string) $receipt['code']) ?>"
                >Thanh toán lại qua VNPay</a>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <section class="shop-card p-4 p-lg-5">
            <h1 class="shop-title h3 fw-bold">Tra cứu đơn hàng</h1>
            <p class="text-secondary">Nhập mã phiếu xuất kho để xem trạng thái thanh toán.</p>
            <form action="<?= BASE_URL ?>/shop/track" method="GET" class="row g-2">
                <div class="col-12 col-md">
                    <label class="visually-hidden" for="receipt-code">Mã phiếu xuất kho</label>
                    <input
                        class="form-control form-control-lg"
                        id="receipt-code"
                        name="code"
                        type="text"
                        value="<?= $escape($receiptCode) ?>"
                        maxlength="19"
                        placeholder="Ví dụ: PX-0123456789ABCDEF"
                        required
                    >
                </div>
                <div class="col-12 col-md-auto">
                    <button class="btn shop-button-accent btn-lg w-100" type="submit">Tra cứu</button>
                </div>
            </form>
        </section>
    <?php endif; ?>
</main>
