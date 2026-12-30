<?php
$escape = static fn (mixed $value): string => htmlspecialchars(
    (string) ($value ?? '—'),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
$isInbound = $receipt['type'] === 'IN';
$paymentStatus = trim((string) ($receipt['payment_status'] ?? ''));
$isPaid = strtolower($paymentStatus) === 'paid' || $paymentStatus === 'Đã thanh toán';
$isCancelled = $paymentStatus === 'cancelled';
$isAdminCustomerSource = ($_GET['from'] ?? null) === 'admin_customer';
$paymentContextQuery = $isAdminCustomerSource ? '?from=admin_customer' : '';
$returnListUrl = $isAdminCustomerSource
    ? BASE_URL . '/customer/index'
    : BASE_URL . '/receipt/index';
$returnListLabel = $isAdminCustomerSource ? 'Về danh sách khách hàng' : 'Quay lại danh sách';
$createNewUrl = $isAdminCustomerSource
    ? BASE_URL . '/customer/create'
    : BASE_URL . '/receipt/create';
$createNewLabel = $isAdminCustomerSource ? 'Thêm khách hàng mới' : 'Tạo phiếu mới';
$partnerEmail = trim((string) ($receipt['partner_email'] ?? ''));
$defaultRecipientEmail = filter_var($partnerEmail, FILTER_VALIDATE_EMAIL) !== false
    ? $partnerEmail
    : '';
$partnerBankComplete = trim((string) ($receipt['partner_bank_name'] ?? '')) !== ''
    && trim((string) ($receipt['partner_bank_account'] ?? '')) !== ''
    && trim((string) ($receipt['partner_account_holder'] ?? '')) !== '';
$paymentBank = $isInbound
    ? trim((string) ($receipt['partner_bank_name'] ?? ''))
    : 'Vietcombank';
$paymentAccount = $isInbound
    ? trim((string) ($receipt['partner_bank_account'] ?? ''))
    : '0123456789';
$paymentHolder = $isInbound
    ? trim((string) ($receipt['partner_account_holder'] ?? ''))
    : 'CONG TY TNHH VAN TOAN';
$paymentAmount = (int) round((float) $receipt['total_amount']);
$transferContent = 'Thanh toan phieu ' . (string) $receipt['code'];
$bankAliases = [
    'vietcombank' => 'VCB',
    'techcombank' => 'TCB',
    'mbbank' => 'MB',
    'mb' => 'MB',
    'bidv' => 'BIDV',
    'vietinbank' => 'ICB',
    'icb' => 'ICB',
    'acb' => 'ACB',
    'vpbank' => 'VPB',
    'tpbank' => 'TPB',
    'agribank' => 'VBA',
    'sacombank' => 'STB',
];
$bankKey = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $paymentBank));
$bankCode = $bankAliases[$bankKey] ?? '';
$canGenerateQr = $bankCode !== ''
    && $paymentAccount !== ''
    && $paymentHolder !== ''
    && $paymentAmount > 0;
$vietQrUrl = $canGenerateQr
    ? 'https://img.vietqr.io/image/'
        . rawurlencode($bankCode) . '-' . rawurlencode($paymentAccount)
        . '-compact2.png?amount=' . $paymentAmount
        . '&addInfo=' . rawurlencode($transferContent)
        . '&accountName=' . rawurlencode($paymentHolder)
    : '';
$fallbackQrUrl = $canGenerateQr
    ? 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . rawurlencode($vietQrUrl)
    : '';
?>

<main class="container-fluid flex-grow-1 p-4 p-lg-5">
    <style>
        .receipt-payment-title {
            color: #0F4C45;
        }

        .receipt-payment-card {
            background: #FAF8F2;
        }

        .receipt-payment-accent {
            border-left: 4px solid #84CC16;
        }

        .receipt-payment-paid {
            color: #0F4C45;
            background: #84CC16;
        }

        .receipt-payment-qr {
            width: 220px;
            height: 220px;
            object-fit: contain;
        }

        .receipt-payment-confirmation {
            padding: 28px 20px;
            text-align: center;
            background: #DCFCE7;
            border: 1px solid #BBF7D0;
            border-radius: 12px;
        }

        .receipt-payment-confirmation-icon {
            width: 48px;
            height: 48px;
            color: #166534;
        }

        .receipt-payment-confirm-button {
            margin-top: 14px;
            padding: 10px 20px;
            width: 100%;
            border: 0;
            border-radius: 8px;
            background: #0F4C45;
            color: #FFFFFF;
            font-weight: 600;
        }

        .receipt-email-modal .modal-content {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
        }

        .receipt-email-send-button {
            background: #0F4C45;
            border: 1px solid #0F4C45;
            color: #FFFFFF;
        }

        .receipt-email-send-button:hover,
        .receipt-email-send-button:focus {
            background: #0B3B35;
            border-color: #0B3B35;
            color: #FFFFFF;
        }
    </style>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1 receipt-payment-title">Thông tin thanh toán phiếu kho</h1>
            <p class="text-secondary mb-0">
                <?= $isInbound ? 'Phiếu nhập kho' : 'Phiếu xuất kho' ?>
                · <?= $escape($receipt['code']) ?>
            </p>
        </div>
        <a class="btn btn-outline-secondary" href="<?= $escape($returnListUrl) ?>">
            <?= $escape($returnListLabel) ?>
        </a>
    </div>

    <?php if (isset($error) && is_string($error) && $error !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= $escape($error) ?></div>
    <?php endif; ?>
    <?php if (isset($success) && is_string($success) && $success !== ''): ?>
        <div class="alert alert-success" role="status"><?= $escape($success) ?></div>
    <?php endif; ?>
    <?php if (isset($emailNotice) && is_array($emailNotice)): ?>
        <div class="alert <?= $emailNotice['success'] ? 'alert-success' : 'alert-danger' ?>" role="status">
            <?= $escape($emailNotice['message']) ?>
        </div>
    <?php endif; ?>

    <section class="card border-0 shadow-sm mb-4 receipt-payment-card receipt-payment-accent">
        <div class="card-header bg-transparent">
            <h2 class="h5 mb-0">Thông tin thanh toán của <?= $isInbound ? 'nhà cung cấp' : 'khách hàng' ?></h2>
        </div>
        <div class="card-body p-4">
            <div class="row g-4">
                <div class="col-12 col-lg-6">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Tên đối tác</dt>
                        <dd class="col-sm-8"><?= $escape($receipt['partner_name']) ?></dd>
                        <dt class="col-sm-4">Mã đối tác</dt>
                        <dd class="col-sm-8"><?= $escape($receipt['partner_code']) ?></dd>
                        <dt class="col-sm-4">Số điện thoại</dt>
                        <dd class="col-sm-8"><?= $escape($receipt['partner_phone']) ?></dd>
                        <dt class="col-sm-4">Email</dt>
                        <dd class="col-sm-8"><?= $escape($receipt['partner_email']) ?></dd>
                        <dt class="col-sm-4">Địa chỉ</dt>
                        <dd class="col-sm-8"><?= $escape($receipt['partner_address']) ?></dd>
                    </dl>
                </div>
                <div class="col-12 col-lg-6">
                    <h3 class="h6">Tài khoản ngân hàng của đối tác</h3>
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Ngân hàng</dt>
                        <dd class="col-sm-8"><?= $escape($receipt['partner_bank_name']) ?></dd>
                        <dt class="col-sm-4">Số tài khoản</dt>
                        <dd class="col-sm-8"><?= $escape($receipt['partner_bank_account']) ?></dd>
                        <dt class="col-sm-4">Chủ tài khoản</dt>
                        <dd class="col-sm-8"><?= $escape($receipt['partner_account_holder']) ?></dd>
                    </dl>
                </div>
            </div>

            <?php if (!$partnerBankComplete): ?>
                <div class="border-top mt-3 pt-3">
                    <h3 class="h6">Bổ sung thông tin ngân hàng để tạo mã QR</h3>
                    <?php if ($canUpdatePartnerBank): ?>
                        <form
                            action="<?= BASE_URL ?>/receipt/updatePartnerBank/<?= rawurlencode((string) $receipt['id']) ?><?= $paymentContextQuery ?>"
                            method="POST"
                        >
                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= $escape($csrfToken) ?>"
                            >
                            <div class="row g-3">
                                <div class="col-12 col-md-4">
                                    <label class="form-label" for="payment-bank-name">Tên ngân hàng</label>
                                    <input
                                        class="form-control"
                                        id="payment-bank-name"
                                        name="bank_name"
                                        value="<?= $escape($bankValues['bank_name']) ?>"
                                        maxlength="120"
                                        required
                                    >
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label" for="payment-bank-account">Số tài khoản</label>
                                    <input
                                        class="form-control"
                                        id="payment-bank-account"
                                        name="bank_account"
                                        value="<?= $escape($bankValues['bank_account']) ?>"
                                        maxlength="50"
                                        required
                                    >
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label" for="payment-bank-owner">Chủ tài khoản</label>
                                    <input
                                        class="form-control"
                                        id="payment-bank-owner"
                                        name="bank_owner"
                                        value="<?= $escape($bankValues['bank_owner']) ?>"
                                        maxlength="150"
                                        required
                                    >
                                </div>
                            </div>
                            <button class="btn btn-outline-primary mt-3" type="submit">Lưu thông tin ngân hàng</button>
                        </form>
                    <?php else: ?>
                        <p class="text-secondary mb-0">
                            Vui lòng cập nhật thông tin ngân hàng trong hồ sơ đối tác để sử dụng mã QR.
                        </p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <div class="row g-4 mb-4">
        <div class="col-12 col-xl-7">
            <section class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0">Chi tiết thanh toán</h2>
                </div>
                <div class="card-body">
                    <dl class="row mb-3">
                        <dt class="col-sm-5">Mã phiếu</dt>
                        <dd class="col-sm-7 fw-semibold"><?= $escape($receipt['code']) ?></dd>
                        <dt class="col-sm-5">Loại phiếu</dt>
                        <dd class="col-sm-7"><?= $isInbound ? 'Nhập kho' : 'Xuất kho' ?></dd>
                        <dt class="col-sm-5">Tổng số tiền thanh toán</dt>
                        <dd class="col-sm-7 fw-semibold text-nowrap">
                            <?= \App\Core\CurrencyFormatter::format($receipt['total_amount']) ?>&nbsp;₫
                        </dd>
                        <dt class="col-sm-5">Nội dung chuyển khoản</dt>
                        <dd class="col-sm-7"><?= $escape($transferContent) ?></dd>
                        <dt class="col-sm-5">Trạng thái thanh toán</dt>
                        <dd class="col-sm-7">
                            <?php if ($isPaid): ?>
                                <span class="badge receipt-payment-paid">Đã thanh toán</span>
                            <?php elseif ($isCancelled): ?>
                                <span class="badge text-bg-secondary">Đã hủy</span>
                            <?php else: ?>
                                <span class="badge text-bg-warning">Chờ thanh toán</span>
                            <?php endif; ?>
                        </dd>
                    </dl>

                    <h3 class="h6">Tài khoản nhận thanh toán</h3>
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Ngân hàng</dt>
                        <dd class="col-sm-7"><?= $escape($paymentBank) ?></dd>
                        <dt class="col-sm-5">Số tài khoản</dt>
                        <dd class="col-sm-7"><?= $escape($paymentAccount) ?></dd>
                        <dt class="col-sm-5">Chủ tài khoản</dt>
                        <dd class="col-sm-7"><?= $escape($paymentHolder) ?></dd>
                    </dl>
                </div>
            </section>
        </div>
        <div class="col-12 col-xl-5">
            <section class="card border-0 shadow-sm h-100 text-center">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0">Mã QR thanh toán</h2>
                </div>
                <div class="card-body">
                    <?php if ($isPaid): ?>
                        <div class="receipt-payment-confirmation">
                            <svg
                                class="receipt-payment-confirmation-icon mb-2"
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 48 48"
                                fill="none"
                                aria-hidden="true"
                            >
                                <circle cx="24" cy="24" r="20" stroke="currentColor" stroke-width="3"></circle>
                                <path
                                    d="m15 24 6 6 12-13"
                                    stroke="currentColor"
                                    stroke-width="3"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                ></path>
                            </svg>
                            <h3 class="h6 fw-bold mb-2">Phiếu đã thanh toán hoàn tất</h3>
                            <p class="mb-0">Giao dịch này đã được ghi nhận, không cần quét mã thanh toán lại.</p>
                        </div>
                    <?php elseif ($isCancelled): ?>
                        <div class="text-secondary py-4">
                            Phiếu đã bị hủy; tồn kho đã được hoàn lại.
                        </div>
                    <?php elseif ($canGenerateQr): ?>
                        <img
                            class="receipt-payment-qr border rounded p-1"
                            src="<?= $escape($vietQrUrl) ?>"
                            onerror="this.onerror=null;this.src='<?= $escape($fallbackQrUrl) ?>';"
                            alt="Mã QR thanh toán phiếu <?= $escape($receipt['code']) ?>"
                            width="220"
                            height="220"
                        >
                        <p class="small text-secondary mt-2 mb-0">
                            <?php if ($isInbound): ?>
                                Kế toán quét mã để thanh toán cho Nhà cung cấp (<?= $escape($paymentHolder) ?>).
                            <?php else: ?>
                                Khách hàng quét mã để thanh toán cho Công ty TNHH Văn Toàn.
                            <?php endif; ?>
                        </p>
                    <?php else: ?>
                        <div class="text-secondary py-4">
                            <?= $isInbound
                                ? 'Chưa thể tạo QR vì tài khoản ngân hàng của nhà cung cấp chưa đầy đủ hoặc ngân hàng chưa được hỗ trợ.'
                                : 'Chưa thể tạo mã QR cho tài khoản nhận thanh toán.' ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($canConfirmPayment): ?>
                        <form
                            action="<?= BASE_URL ?>/receipt/confirmPayment/<?= rawurlencode((string) $receipt['id']) ?><?= $paymentContextQuery ?>"
                            method="POST"
                            onsubmit="return confirm('Xác nhận phiếu này đã được thanh toán hoàn tất?')"
                        >
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                            <button class="receipt-payment-confirm-button" type="submit">
                                Xác nhận đã thanh toán
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>

    <section class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white">
            <h2 class="h5 mb-0">Thao tác thanh toán và chứng từ</h2>
        </div>
        <div class="card-body d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/receipt/invoice/<?= rawurlencode((string) $receipt['id']) ?><?= $paymentContextQuery ?>">Xem Hóa đơn</a>
            <?php if ($hasContract): ?>
                <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/receipt/contract/<?= rawurlencode((string) $receipt['id']) ?>">Xem Hợp đồng</a>
            <?php endif; ?>
            <?php if ($canSendEmail): ?>
                <button
                    class="btn btn-outline-primary"
                    type="button"
                    data-bs-toggle="modal"
                    data-bs-target="#receiptEmailModal"
                >Gửi Gmail cho đối tác</button>
            <?php endif; ?>
            <a class="btn btn-outline-secondary" href="<?= $escape($createNewUrl) ?>">
                <?= $escape($createNewLabel) ?>
            </a>
            <a class="btn btn-outline-secondary" href="<?= $escape($returnListUrl) ?>">
                <?= $escape($returnListLabel) ?>
            </a>
        </div>
    </section>

    <?php if ($canSendEmail): ?>
        <div
            class="modal fade receipt-email-modal"
            id="receiptEmailModal"
            tabindex="-1"
            aria-labelledby="receiptEmailModalTitle"
            aria-hidden="true"
        >
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow-sm">
                    <div class="modal-header border-0 pb-0">
                        <h2 class="modal-title h5 fw-bold" id="receiptEmailModalTitle">
                            Gửi chứng từ qua Gmail
                        </h2>
                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Đóng"
                        ></button>
                    </div>
                    <form
                        action="<?= BASE_URL ?>/receipt/sendEmail/<?= rawurlencode((string) $receipt['id']) ?><?= $paymentContextQuery ?>"
                        method="POST"
                    >
                        <div class="modal-body">
                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= $escape($csrfToken) ?>"
                            >
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="recipient-email">
                                    Địa chỉ Gmail người nhận
                                </label>
                                <input
                                    class="form-control"
                                    id="recipient-email"
                                    type="email"
                                    name="recipient_email"
                                    value="<?= $escape($defaultRecipientEmail) ?>"
                                    autocomplete="email"
                                    required
                                >
                            </div>
                            <div>
                                <label class="form-label fw-semibold" for="recipient-custom-note">
                                    Ghi chú thêm (tùy chọn)
                                </label>
                                <textarea
                                    class="form-control"
                                    id="recipient-custom-note"
                                    name="custom_note"
                                    rows="2"
                                    maxlength="2000"
                                ></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-0 pt-0">
                            <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">
                                Hủy
                            </button>
                            <button class="btn receipt-email-send-button" type="submit">
                                Gửi ngay
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white">
            <h2 class="h5 mb-0">Chi tiết hàng hóa <?= $isInbound ? 'nhập' : 'xuất' ?></h2>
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
                    <?php if ($items === []): ?>
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-4">Phiếu kho chưa có hàng hóa.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $index => $item): ?>
                            <tr>
                                <td class="ps-4"><?= $index + 1 ?></td>
                                <td><?= $escape($item['sku']) ?></td>
                                <td><?= $escape($item['product_name']) ?></td>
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
                        <th colspan="5" class="text-end">Tổng phiếu</th>
                        <th class="text-end pe-4 text-nowrap">
                            <?= \App\Core\CurrencyFormatter::format($receipt['total_amount']) ?>&nbsp;₫
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
</main>
