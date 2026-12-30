<?php
$escape = static fn (mixed $value): string => htmlspecialchars(
    (string) ($value ?? '—'),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
$isPaid = $receipt['payment_status'] === 'paid';
$isCancelled = $receipt['payment_status'] === 'cancelled';
?>

<style>
    .shop-sandbox-payment {
        width: min(100% - 2rem, 480px);
        margin: 2rem auto;
    }

    .shop-sandbox-payment-card {
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        background: #FFFFFF;
    }

    .shop-sandbox-payment-amount {
        font-size: 2rem;
        font-weight: 700;
    }
</style>

<main class="container flex-grow-1 py-4">
    <section class="shop-sandbox-payment">
        <div class="text-center mb-3">
            <h1 class="h4 mb-1">Thanh toán chuyển khoản</h1>
            <div class="text-secondary">Cổng thanh toán mô phỏng Sandbox</div>
        </div>

        <div class="shop-sandbox-payment-card shadow-sm">
            <div class="p-4">
                <div class="text-center border-bottom pb-3 mb-3">
                    <div class="text-secondary">Số tiền thanh toán</div>
                    <div class="shop-sandbox-payment-amount text-primary">
                        <?= \App\Core\CurrencyFormatter::format($receipt['total_amount']) ?>&nbsp;₫
                    </div>
                    <span class="badge <?= $isPaid
                        ? 'text-bg-success'
                        : ($isCancelled ? 'text-bg-secondary' : 'text-bg-warning') ?>">
                        <?= $isPaid
                            ? 'ĐÃ THANH TOÁN'
                            : ($isCancelled ? 'ĐÃ HỦY' : 'CHỜ CHUYỂN KHOẢN') ?>
                    </span>
                </div>

                <dl class="row mb-0">
                    <dt class="col-5">Ngân hàng</dt>
                    <dd class="col-7">Vietcombank</dd>
                    <dt class="col-5">Người nhận</dt>
                    <dd class="col-7">CONG TY TNHH VAN TOAN</dd>
                    <dt class="col-5">Số tài khoản</dt>
                    <dd class="col-7">0123456789</dd>
                    <dt class="col-5">Mã hóa đơn</dt>
                    <dd class="col-7">HD-<?= $escape($receipt['code']) ?></dd>
                    <dt class="col-5">Nội dung</dt>
                    <dd class="col-7">Thanh toan hop dong <?= $escape($receipt['code']) ?></dd>
                </dl>

                <?php if ($isPaid): ?>
                    <div class="alert alert-success text-center mt-4 mb-0" role="status">
                        Đơn hàng đã được thanh toán.
                    </div>
                <?php elseif ($isCancelled): ?>
                    <div class="alert alert-secondary text-center mt-4 mb-0" role="status">
                        Đơn hàng đã bị hủy và không thể thanh toán lại.
                    </div>
                <?php else: ?>
                    <form
                        class="mt-4"
                        action="<?= BASE_URL ?>/shop/sandboxConfirm/<?= rawurlencode((string) $receipt['id']) ?>"
                        method="POST"
                    >
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= $escape($csrfToken) ?>"
                        >
                        <button type="submit" class="btn btn-success w-100">
                            Thanh toán thành công (Sandbox)
                        </button>
                    </form>
                <?php endif; ?>

                <a
                    class="btn btn-link text-decoration-none w-100 mt-2"
                    href="<?= BASE_URL ?>/shop/orderDetail/<?= rawurlencode((string) $receipt['id']) ?>"
                >
                    Quay lại hóa đơn
                </a>
            </div>
        </div>
    </section>
</main>
