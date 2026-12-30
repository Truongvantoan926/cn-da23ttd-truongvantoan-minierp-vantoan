<?php
$escape = static fn (mixed $value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
?>
<?php if (isset($customerOrders) && is_array($customerOrders)): ?>
    <main class="container py-4 py-lg-5">
        <div class="shop-card p-4">
            <h1 class="shop-title h3 fw-bold">Tra cứu đơn hàng</h1>
            <?php if ($customerOrders === []): ?>
                <p class="text-secondary mb-0">
                    Phiên này chưa có đơn hàng. Sau khi đặt hàng, thông tin sẽ xuất hiện tại đây.
                </p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Mã đơn</th>
                                <th>Ngày đặt</th>
                                <th class="text-end">Tổng tiền</th>
                                <th>Thanh toán</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customerOrders as $customerOrder): ?>
                                <tr>
                                    <td class="fw-semibold"><?= $escape($customerOrder['code']) ?></td>
                                    <td><?= $escape($customerOrder['created_at']) ?></td>
                                    <td class="text-end text-nowrap">
                                        <?= \App\Core\CurrencyFormatter::format($customerOrder['total_amount']) ?> ₫
                                    </td>
                                    <td>
                                        <?= $customerOrder['payment_status'] === 'paid'
                                            ? 'Đã thanh toán'
                                            : ($customerOrder['payment_status'] === 'cancelled'
                                                ? 'Đã hủy'
                                                : 'Chờ thanh toán') ?>
                                    </td>
                                    <td class="text-end">
                                        <a
                                            class="btn btn-outline-success btn-sm"
                                            href="<?= BASE_URL ?>/shop/orderDetail/<?= rawurlencode((string) $customerOrder['id']) ?>"
                                        >Chi tiết</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
<?php elseif (isset($orderReceipt) && is_array($orderReceipt)): ?>
    <main class="container py-4 py-lg-5">
        <?php if (isset($emailNotice['message']) && is_string($emailNotice['message'])): ?>
            <div class="alert <?= !empty($emailNotice['success']) ? 'alert-success' : 'alert-warning' ?>" role="status">
                <?= $escape($emailNotice['message']) ?>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <section class="col-12 col-lg-7">
                <div class="shop-card p-4">
                    <div class="text-success fw-semibold mb-2">Đặt hàng thành công</div>
                    <h1 class="shop-title h3 fw-bold">Đơn hàng <?= $escape($orderReceipt['code']) ?></h1>
                    <p class="text-secondary">
                        Đơn hàng đang chờ thanh toán. Mã phiếu đã được lưu trong phiên tra cứu này.
                    </p>

                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th class="text-end">SL</th>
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
                                        <?= \App\Core\CurrencyFormatter::format($orderReceipt['total_amount']) ?> ₫
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="small text-secondary">
                        Khách hàng: <?= $escape($orderReceipt['partner_name']) ?><br>
                        Điện thoại: <?= $escape($orderReceipt['partner_phone']) ?><br>
                        Email: <?= $escape($orderReceipt['partner_email']) ?><br>
                        Địa chỉ: <?= $escape($orderReceipt['partner_address']) ?>
                    </div>
                </div>
            </section>

            <section class="col-12 col-lg-5" id="payment-qr">
                <div class="shop-card p-4 text-center">
                    <h2 class="shop-title h4 fw-bold">Thanh toán QR</h2>
                    <p class="text-secondary mb-3">
                        Quét mã để mở trang thanh toán Sandbox cho đơn hàng này.
                    </p>
                    <img class="order-qr" src="<?= $escape($paymentQrUrl) ?>" alt="Mã QR thanh toán đơn hàng">
                    <a class="btn btn-outline-success w-100 mt-3" href="<?= $escape($sandboxPaymentUrl) ?>">
                        Mở trang thanh toán Sandbox QR
                    </a>
                    <a class="btn shop-button-accent w-100 mt-4" href="<?= BASE_URL ?>/shop/index">
                        Tiếp tục mua hàng
                    </a>
                </div>
            </section>
        </div>
    </main>
<?php else: ?>
    <main class="container-fluid px-3 px-lg-5 py-4 py-lg-5">
        <div class="mx-auto" style="max-width: 1440px;">
            <?php require __DIR__ . '/_quick_nav.php'; ?>
            <?php
            $checkoutItemQuantity = 0;
            foreach ($cartItems as $cartItem) {
                $checkoutItemQuantity += (int) ($cartItem['quantity'] ?? 0);
            }
            ?>
            <h1 class="shop-title h2 fw-bold mb-4">
                <?= $buyNow ? 'Đặt hàng nhanh' : 'Giỏ hàng &amp; Đặt hàng' ?>
            </h1>

            <?php if (isset($error) && is_string($error) && $error !== ''): ?>
                <div class="alert alert-danger" role="alert">
                    <?= $escape($error) ?>
                </div>
            <?php endif; ?>
            <?php if (isset($notice['message']) && is_string($notice['message'])): ?>
                <div class="alert <?= !empty($notice['success']) ? 'alert-success' : 'alert-warning' ?>" role="status">
                    <?= $escape($notice['message']) ?>
                </div>
            <?php endif; ?>

            <div class="row g-4 align-items-start">
                <section class="col-12 col-lg-7">
                    <div class="shop-card p-3 p-lg-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="shop-title h4 mb-0">
                                <?= $buyNow ? 'Sản phẩm đặt mua' : 'Sản phẩm trong giỏ' ?>
                            </h2>
                            <span class="text-secondary"><?= $checkoutItemQuantity ?> sản phẩm</span>
                        </div>

                        <?php if ($cartItems === []): ?>
                            <p class="text-secondary">Giỏ hàng đang trống.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead>
                                        <tr>
                                            <th>Sản phẩm</th>
                                            <th class="text-end">Đơn giá</th>
                                            <th class="text-center">Số lượng</th>
                                            <?php if (!$buyNow): ?>
                                                <th></th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($cartItems as $item): ?>
                                            <?php
                                            $product = $item['product'];
                                            $productId = (int) $product['id'];
                                            $stockQuantity = max(0, (int) $product['stock_qty']);
                                            ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold"><?= $escape($product['name']) ?></div>
                                                    <div class="small text-secondary">
                                                        SKU: <?= $escape($product['sku']) ?>
                                                    </div>
                                                    <?php if ($product['status'] !== 'active' || $item['quantity'] > $stockQuantity): ?>
                                                        <div class="small text-danger">
                                                            Tồn kho hiện tại: <?= number_format($stockQuantity, 0, ',', '.') ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <?= \App\Core\CurrencyFormatter::format($product['sale_price']) ?> ₫
                                                </td>
                                                <td>
                                                    <?php if ($buyNow): ?>
                                                        <div class="text-center"><?= (int) $item['quantity'] ?></div>
                                                    <?php else: ?>
                                                    <form
                                                        action="<?= BASE_URL ?>/shop/updateCart"
                                                        method="POST"
                                                        class="d-flex gap-2 justify-content-center"
                                                    >
                                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                                        <label class="visually-hidden" for="checkout-qty-<?= $productId ?>">
                                                            Số lượng <?= $escape($product['name']) ?>
                                                        </label>
                                                        <input
                                                            class="form-control form-control-sm"
                                                            id="checkout-qty-<?= $productId ?>"
                                                            type="number"
                                                            name="quantities[<?= $productId ?>]"
                                                            value="<?= (int) $item['quantity'] ?>"
                                                            min="0"
                                                            max="<?= $stockQuantity ?>"
                                                            style="width: 78px;"
                                                        >
                                                        <button class="btn btn-outline-success btn-sm" type="submit">
                                                            Lưu
                                                        </button>
                                                    </form>
                                                    <?php endif; ?>
                                                </td>
                                                <?php if (!$buyNow): ?>
                                                    <td>
                                                    <form
                                                        action="<?= BASE_URL ?>/shop/removeFromCart/<?= $productId ?>"
                                                        method="POST"
                                                    >
                                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                                        <button class="btn btn-outline-danger btn-sm" type="submit">Xóa</button>
                                                    </form>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="<?= $buyNow ? 2 : 3 ?>" class="text-end">Tạm tính</th>
                                            <th class="text-nowrap text-end">
                                                <?= \App\Core\CurrencyFormatter::format($cartTotal) ?> ₫
                                            </th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        <?php endif; ?>

                        <a class="btn btn-outline-secondary mt-2" href="<?= BASE_URL ?>/shop/index">
                            ← Quay lại trang sản phẩm
                        </a>
                    </div>
                </section>

                <section class="col-12 col-lg-5">
                    <div class="shop-card p-3 p-lg-4">
                        <h2 class="shop-title h4 mb-3">Thông tin nhận hàng</h2>
                        <form
                            action="<?= BASE_URL ?>/shop/checkout<?= $buyNow ? '?mode=buy_now' : '' ?>"
                            method="POST"
                        >
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                            <?php if ($buyNow): ?>
                                <input type="hidden" name="mode" value="buy_now">
                            <?php endif; ?>
                            <div class="mb-3">
                                <label for="full_name" class="form-label">Họ tên <span class="text-danger">*</span></label>
                                <input
                                    class="form-control"
                                    id="full_name"
                                    name="full_name"
                                    type="text"
                                    value="<?= $escape($values['full_name']) ?>"
                                    maxlength="180"
                                    autocomplete="name"
                                    required
                                >
                            </div>
                            <div class="mb-3">
                                <label for="phone" class="form-label">Số điện thoại <span class="text-danger">*</span></label>
                                <input
                                    class="form-control"
                                    id="phone"
                                    name="phone"
                                    type="tel"
                                    value="<?= $escape($values['phone']) ?>"
                                    maxlength="30"
                                    autocomplete="tel"
                                    required
                                >
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">
                                    Email (Gmail nhận hóa đơn &amp; hợp đồng) <span class="text-danger">*</span>
                                </label>
                                <input
                                    class="form-control"
                                    id="email"
                                    name="email"
                                    type="email"
                                    value="<?= $escape($values['email']) ?>"
                                    maxlength="190"
                                    autocomplete="email"
                                    required
                                >
                            </div>
                            <div class="mb-3">
                                <label for="address" class="form-label">Địa chỉ giao hàng</label>
                                <input
                                    class="form-control"
                                    id="address"
                                    name="address"
                                    type="text"
                                    value="<?= $escape($values['address']) ?>"
                                    maxlength="255"
                                    autocomplete="street-address"
                                >
                            </div>
                            <div class="mb-3">
                                <label for="note" class="form-label">Ghi chú</label>
                                <textarea
                                    class="form-control"
                                    id="note"
                                    name="note"
                                    rows="3"
                                    maxlength="5000"
                                ><?= $escape($values['note']) ?></textarea>
                            </div>
                            <fieldset class="mb-3">
                                <legend class="form-label">Phương thức thanh toán</legend>
                                <div class="form-check">
                                    <input
                                        class="form-check-input"
                                        id="payment-method-vnpay"
                                        name="payment_method"
                                        type="radio"
                                        value="vnpay"
                                        <?= $values['payment_method'] === 'vnpay' ? 'checked' : '' ?>
                                    >
                                    <label class="form-check-label" for="payment-method-vnpay">
                                        VNPay Sandbox (thẻ hoặc QR)
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input
                                        class="form-check-input"
                                        id="payment-method-sandbox"
                                        name="payment_method"
                                        type="radio"
                                        value="sandbox"
                                        <?= $values['payment_method'] === 'sandbox' ? 'checked' : '' ?>
                                    >
                                    <label class="form-check-label" for="payment-method-sandbox">
                                        Thanh toán QR mô phỏng tại cửa hàng
                                    </label>
                                </div>
                            </fieldset>
                            <aside
                                id="vnpay-test-card"
                                class="p-3 mb-3 text-start"
                                style="background:#FAF8F2;border:1px solid #E5E7EB;border-radius:8px;"
                                <?= $values['payment_method'] === 'vnpay' ? '' : 'hidden' ?>
                            >
                                <div class="fw-semibold mb-2">Thẻ thử nghiệm VNPay Sandbox</div>
                                <div>Ngân hàng: NCB</div>
                                <div>Số thẻ: 9704198526191432198</div>
                                <div>Tên chủ thẻ: NGUYEN VAN A</div>
                                <div>Ngày phát hành: 07/15</div>
                                <div>Mật khẩu OTP: 123456</div>
                            </aside>
                            <div class="d-flex justify-content-between fw-semibold mb-3">
                                <span>Tổng thanh toán</span>
                                <span><?= \App\Core\CurrencyFormatter::format($cartTotal) ?> ₫</span>
                            </div>
                            <button
                                class="btn shop-button-accent w-100 py-2"
                                type="submit"
                                <?= $cartItems === [] ? 'disabled' : '' ?>
                            ><?= $buyNow ? 'Xác nhận đặt mua nhanh' : 'Đặt hàng và thanh toán' ?></button>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    </main>
    <script>
        (() => {
            const testCard = document.getElementById('vnpay-test-card');
            const methods = document.querySelectorAll('input[name="payment_method"]');
            if (!testCard || methods.length === 0) {
                return;
            }

            const updateTestCardVisibility = () => {
                const selectedMethod = document.querySelector('input[name="payment_method"]:checked');
                testCard.hidden = !selectedMethod || selectedMethod.value !== 'vnpay';
            };
            methods.forEach((method) => method.addEventListener('change', updateTestCardVisibility));
            updateTestCardVisibility();
        })();
    </script>
<?php endif; ?>
