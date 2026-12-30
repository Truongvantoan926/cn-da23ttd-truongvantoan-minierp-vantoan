<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Core\Database;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Product;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\Supplier;
use App\Services\MailService;
use DomainException;
use PDO;
use RuntimeException;
use Throwable;

final class ReceiptController extends Controller
{
    private const TYPES = ['IN', 'OUT'];
    private const MAX_ITEMS = 100;

    public function index(): void
    {
        AuthMiddleware::checkPermission('inventory.view');
        $search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
        $typeFilter = is_string($_GET['type'] ?? null) ? trim($_GET['type']) : '';
        if (!in_array($typeFilter, ['', 'IN', 'OUT'], true)) {
            $typeFilter = '';
        }
        $period = is_string($_GET['period'] ?? null) ? trim($_GET['period']) : 'all';
        if (!in_array($period, ['all', 'week', 'month'], true)) {
            $period = 'all';
        }

        $this->renderIndex(null, $this->requestedPage(), $search, $typeFilter, $period);
    }

    public function create(): void
    {
        AuthMiddleware::checkPermission('inventory.manage_receipts');
        $suppliers = (new Supplier())->findAll();
        $customers = (new Customer())->findAll();

        $this->renderForm($this->emptyValues(), null, $suppliers, $customers);
    }

    public function store(): void
    {
        AuthMiddleware::checkPermission('inventory.manage_receipts');
        if (!$this->isPostRequest()) {
            http_response_code(405);
            header('Allow: POST');
            $this->renderForm($this->emptyValues(), 'Phương thức gửi yêu cầu không hợp lệ.');
            return;
        }

        $values = $this->postedFields();
        if (!$this->hasValidCsrfToken()) {
            http_response_code(403);
            $this->renderForm($values, 'Yêu cầu không hợp lệ hoặc phiên đã hết hạn.');
            return;
        }

        $error = $this->validateFields($values);
        if ($error !== null) {
            $this->renderForm($values, $error);
            return;
        }

        $pdo = Database::getInstance()->getConnection();
        $type = $values['type'];
        $partnerId = (int) $values['partner_id'];
        $employeeId = $values['employee_id'] !== '' ? (int) $values['employee_id'] : null;
        $receiptCode = ($type === 'IN' ? 'PN-' : 'PX-') . strtoupper(bin2hex(random_bytes(8)));
        try {
            $pdo->beginTransaction();

            $this->lockPartner($pdo, $type, $partnerId);
            if ($employeeId !== null) {
                $this->lockEmployee($pdo, $employeeId);
            }

            $receiptInsert = $pdo->prepare(
                'INSERT INTO inventory_receipts '
                . '(code, type, partner_id, employee_id, total_amount, note, payment_status, paid_at) '
                . 'VALUES (:code, :type, :partner_id, :employee_id, 0, :note, :payment_status, NULL)'
            );
            $receiptInsert->execute([
                'code' => $receiptCode,
                'type' => $type,
                'partner_id' => $partnerId,
                'employee_id' => $employeeId,
                'note' => $values['note'] !== '' ? $values['note'] : null,
                'payment_status' => 'pending',
            ]);

            $receiptId = (int) $pdo->lastInsertId();
            if ($receiptId < 1) {
                throw new RuntimeException('Không thể tạo phiếu kho.');
            }

            $productLock = $pdo->prepare(
                'SELECT id FROM products WHERE id = :product_id FOR UPDATE'
            );
            $stockCheck = $pdo->prepare(
                'SELECT stock_qty >= :qty FROM products WHERE id = :product_id FOR UPDATE'
            );
            $stockIn = $pdo->prepare(
                'UPDATE products SET stock_qty = stock_qty + :qty WHERE id = :product_id'
            );
            $stockOut = $pdo->prepare(
                'UPDATE products SET stock_qty = stock_qty - :qty WHERE id = :product_id'
            );
            $itemInsert = $pdo->prepare(
                'INSERT INTO inventory_receipt_items '
                . '(receipt_id, product_id, qty, price, total) '
                . 'VALUES (:receipt_id, :product_id, :qty, :price, '
                . 'ROUND(:qty_for_total * :price_for_total, 2))'
            );

            foreach ($this->nonEmptyItems($values['items']) as $item) {
                $productId = (int) $item['product_id'];
                $quantity = (int) $item['qty'];

                if ($type === 'OUT') {
                    $stockCheck->execute([
                        'qty' => $quantity,
                        'product_id' => $productId,
                    ]);
                    $available = $stockCheck->fetchColumn();
                    if ($available === false) {
                        throw new RuntimeException('Sản phẩm không còn tồn tại.');
                    }

                    if ((int) $available !== 1) {
                        $pdo->rollBack();
                        $this->renderForm($values, 'Không đủ số lượng tồn kho để xuất.');
                        return;
                    }

                    $stockOut->execute(['qty' => $quantity, 'product_id' => $productId]);
                } else {
                    $productLock->execute(['product_id' => $productId]);
                    if ($productLock->fetchColumn() === false) {
                        throw new RuntimeException('Sản phẩm không còn tồn tại.');
                    }

                    $stockIn->execute(['qty' => $quantity, 'product_id' => $productId]);

                }

                $itemInsert->execute([
                    'receipt_id' => $receiptId,
                    'product_id' => $productId,
                    'qty' => $quantity,
                    'price' => $item['price'],
                    'qty_for_total' => $quantity,
                    'price_for_total' => $item['price'],
                ]);
            }

            $totalQuery = $pdo->prepare(
                'SELECT COALESCE(SUM(total), 0) '
                . 'FROM inventory_receipt_items WHERE receipt_id = :receipt_id'
            );
            $totalQuery->execute(['receipt_id' => $receiptId]);
            $total = $totalQuery->fetchColumn();

            $receiptUpdate = $pdo->prepare(
                'UPDATE inventory_receipts SET total_amount = :total WHERE id = :receipt_id'
            );
            $receiptUpdate->execute(['total' => $total, 'receipt_id' => $receiptId]);

            (new ActivityLog())->log(
                'receipt.create',
                sprintf('Lập phiếu %s (#%d), loại %s.', $receiptCode, $receiptId, $type)
            );
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }

        if ($type === 'OUT' && $this->isBrevoConfigured()) {
            try {
                $receipt = (new Receipt())->getByIdWithDetails($receiptId);
                $email = is_array($receipt) ? trim((string) ($receipt['partner_email'] ?? '')) : '';
                if ($receipt !== null && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
                    $this->sendReceiptEmail($receipt, (new ReceiptItem())->getItemsByReceiptId($receiptId));
                }
            } catch (Throwable $exception) {
                error_log(sprintf(
                    'Automatic receipt email failed for receipt #%d: %s',
                    $receiptId,
                    $exception->getMessage()
                ));
            }
        }

        $_SESSION['receipt_success'] = 'Đã lưu phiếu và cập nhật tồn kho thành công!';
        $this->redirect('/receipt/payment/' . $receiptId);
    }

    public function confirmPayment(string $id): void
    {
        AuthMiddleware::checkPermission('inventory.manage_receipts');
        if (!preg_match('/\A[1-9][0-9]*\z/', $id)) {
            $this->showNotFound();
            return;
        }

        if (!$this->isPostRequest()) {
            http_response_code(405);
            header('Allow: POST');
            $_SESSION['receipt_payment_error'] = 'Phương thức gửi yêu cầu không hợp lệ.';
            $this->redirect('/receipt/payment/' . $id . $this->paymentContextQuery());
        }

        if (!$this->hasValidCsrfToken()) {
            http_response_code(403);
            $_SESSION['receipt_payment_error'] = 'Yêu cầu không hợp lệ hoặc phiên đã hết hạn.';
            $this->redirect('/receipt/payment/' . $id . $this->paymentContextQuery());
        }

        try {
            $result = (new Receipt())->confirmPayment($id, (int) $_SESSION['user_id']);
        } catch (DomainException $exception) {
            $_SESSION['receipt_payment_error'] = $exception->getMessage();
            $this->redirect('/receipt/payment/' . $id . $this->paymentContextQuery());
        }

        if ($result === null) {
            $this->showNotFound();
            return;
        }

        $_SESSION['receipt_payment_success'] = $result
            ? 'Xác nhận thanh toán phiếu thành công.'
            : 'Phiếu kho này đã được thanh toán trước đó.';
        $this->redirect('/receipt/payment/' . $id . $this->paymentContextQuery());
    }

    public function show(string $id): void
    {
        AuthMiddleware::checkPermission('inventory.view');
        $receipt = (new Receipt())->getByIdWithDetails($id);
        if ($receipt === null) {
            $this->showNotFound();
            return;
        }

        $items = (new ReceiptItem())->getItemsByReceiptId($id);
        $this->render('inventory/receipts/show', [
            'items' => $items,
            'pageTitle' => 'Chi tiết phiếu ' . (string) $receipt['code'] . ' - Công ty TNHH Văn Toàn',
            'receipt' => $receipt,
        ]);
    }

    public function payment(string $id): void
    {
        AuthMiddleware::checkPermission('inventory.view');
        if (!preg_match('/\A[1-9][0-9]*\z/', $id)) {
            $this->showNotFound();
            return;
        }

        $receipt = (new Receipt())->getByIdWithDetails($id);
        if ($receipt === null) {
            $this->showNotFound();
            return;
        }

        $success = $_SESSION['receipt_success'] ?? $_SESSION['receipt_payment_success'] ?? null;
        unset($_SESSION['receipt_success'], $_SESSION['receipt_payment_success']);
        $error = $_SESSION['receipt_payment_error'] ?? null;
        unset($_SESSION['receipt_payment_error']);
        $this->renderPaymentPage($receipt, is_string($error) ? $error : null, null, is_string($success) ? $success : null);
    }

    public function updatePartnerBank(string $id): void
    {
        if (!preg_match('/\A[1-9][0-9]*\z/', $id)) {
            $this->showNotFound();
            return;
        }

        $receipt = (new Receipt())->getByIdWithDetails($id);
        if ($receipt === null) {
            $this->showNotFound();
            return;
        }

        $permission = $receipt['type'] === 'IN'
            ? 'crm.manage_suppliers'
            : 'crm.manage_customers';
        AuthMiddleware::checkPermission($permission);
        $partnerId = filter_var(
            $receipt['partner_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($partnerId === false) {
            $this->renderPaymentPage($receipt, 'Phiếu kho chưa liên kết với đối tác hợp lệ.');
            return;
        }

        $values = $this->postedBankFields();

        if (!$this->isPostRequest()) {
            http_response_code(405);
            header('Allow: POST');
            $this->renderPaymentPage($receipt, 'Phương thức gửi yêu cầu không hợp lệ.', $values);
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            http_response_code(403);
            $this->renderPaymentPage($receipt, 'Yêu cầu không hợp lệ hoặc phiên đã hết hạn.', $values);
            return;
        }

        $error = $this->validateBankFields($values);
        if ($error !== null) {
            $this->renderPaymentPage($receipt, $error, $values);
            return;
        }

        if ($receipt['type'] === 'IN') {
            (new Supplier())->updateBankDetails($partnerId, $values);
        } else {
            (new Customer())->updateBankDetails($partnerId, $values);
        }

        $_SESSION['receipt_payment_success'] = 'Đã cập nhật thông tin ngân hàng của đối tác.';
        $this->redirect('/receipt/payment/' . $id . $this->paymentContextQuery());
    }

    public function contract(string $id): void
    {
        $receipt = (new Receipt())->getByIdWithDetails($id);
        if ($receipt === null || !$this->hasContract($receipt)) {
            $this->showNotFound();
            return;
        }

        $items = (new ReceiptItem())->getItemsByReceiptId($id);
        $this->render('receipt/contract', [
            'canSendEmail' => AuthMiddleware::hasPermission('inventory.manage_receipts'),
            'csrfToken' => $this->csrfToken(),
            'items' => $items,
            'pageTitle' => 'Hợp đồng HĐ-' . (string) $receipt['code'] . ' - Công ty TNHH Văn Toàn',
            'receipt' => $receipt,
            'emailNotice' => $this->consumeEmailNotice(),
        ]);
    }

    public function invoice(string $id): void
    {
        $receipt = (new Receipt())->getByIdWithDetails($id);
        if ($receipt === null) {
            $this->showNotFound();
            return;
        }
        if ($receipt['type'] !== 'OUT') {
            AuthMiddleware::checkPermission('inventory.view');
        }

        $items = (new ReceiptItem())->getItemsByReceiptId($id);
        $sandboxPaymentUrl = rtrim(BASE_URL, '/')
            . '/receipt/sandboxPay/' . rawurlencode((string) $receipt['id']);
        $returnUrl = rtrim(BASE_URL, '/') . '/receipt/index';
        if (($_GET['from'] ?? null) === 'admin_customer' && $receipt['type'] === 'OUT') {
            $returnUrl = rtrim(BASE_URL, '/') . '/customer/index';
            $customerId = filter_var(
                $receipt['partner_id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            if ($customerId !== false) {
                $returnUrl = rtrim(BASE_URL, '/') . '/customer/show/' . $customerId;
            }
        }

        $this->render('receipt/invoice', [
            'canSendEmail' => AuthMiddleware::hasPermission('inventory.manage_receipts'),
            'csrfToken' => $this->csrfToken(),
            'items' => $items,
            'pageTitle' => 'Hóa đơn HD-' . (string) $receipt['code'] . ' - Công ty TNHH Văn Toàn',
            'receipt' => $receipt,
            'returnUrl' => $returnUrl,
            'sandboxPaymentUrl' => $sandboxPaymentUrl,
            'emailNotice' => $this->consumeEmailNotice(),
        ]);
    }

    public function sendEmail(string $id): void
    {
        AuthMiddleware::checkPermission('inventory.manage_receipts');
        if (!preg_match('/\A[1-9][0-9]*\z/', $id)) {
            $this->showNotFound();
            return;
        }

        $receipt = (new Receipt())->getByIdWithDetails($id);
        if ($receipt === null) {
            $this->showNotFound();
            return;
        }

        if (!$this->isPostRequest()) {
            http_response_code(405);
            header('Allow: POST');
            $this->setEmailNotice(false, 'Phương thức gửi yêu cầu không hợp lệ.');
            $this->redirectToPreviousPage($id);
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            http_response_code(403);
            $this->setEmailNotice(false, 'Phiên gửi email đã hết hạn. Vui lòng thử lại.');
            $this->redirectToPreviousPage($id);
            return;
        }

        $recipientValue = $_POST['recipient_email'] ?? '';
        $email = is_string($recipientValue) ? trim($recipientValue) : '';
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $message = 'Vui lòng nhập địa chỉ email người nhận hợp lệ.';
            (new ActivityLog())->log(
                'receipt.send_email',
                sprintf('Không gửi được email phiếu %s (#%d): %s', $receipt['code'], $id, $message)
            );
            $this->setEmailNotice(false, $message);
            $this->redirectToPreviousPage($id);
            return;
        }

        $noteValue = $_POST['custom_note'] ?? '';
        if (!is_string($noteValue)) {
            $this->setEmailNotice(false, 'Ghi chú email không hợp lệ.');
            $this->redirectToPreviousPage($id);
            return;
        }

        $customNote = trim($noteValue);
        if (preg_match('/\A.{0,2000}\z/us', $customNote) !== 1) {
            $this->setEmailNotice(false, 'Ghi chú không được vượt quá 2000 ký tự.');
            $this->redirectToPreviousPage($id);
            return;
        }

        try {
            $result = $this->sendReceiptEmail(
                $receipt,
                (new ReceiptItem())->getItemsByReceiptId($id),
                $email,
                $customNote
            );
        } catch (Throwable $exception) {
            error_log(sprintf('Receipt email failed for receipt #%d: %s', $id, $exception->getMessage()));
            $result = ['success' => false, 'message' => 'Không thể gửi email do lỗi hệ thống.'];
        }

        $this->setEmailNotice($result['success'], $result['message']);
        $this->redirectToPreviousPage($id);
    }

    public function sandboxPay(string $id): void
    {
        if (!preg_match('/\A[1-9][0-9]*\z/', $id)) {
            $this->showNotFound();
            return;
        }

        $receiptModel = new Receipt();
        $receipt = $receiptModel->getByIdWithDetails($id);
        if ($receipt === null || $receipt['type'] !== 'OUT') {
            $this->showNotFound();
            return;
        }

        $paymentUserId = filter_var(
            $_SESSION['user_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($paymentUserId === false) {
            $paymentUserId = filter_var(
                $receipt['created_by'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            if ($paymentUserId === false) {
                $this->showNotFound();
                return;
            }
        }

        if (!$this->isPostRequest()) {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
                http_response_code(405);
                header('Allow: GET, POST');
                $this->renderSandboxPay($receipt, false, 'Phương thức gửi yêu cầu không hợp lệ.');
                return;
            }

            $isPaid = $receipt['payment_status'] === 'paid';
            $this->renderSandboxPay(
                $receipt,
                $isPaid,
                $isPaid ? 'Phiếu này đã được thanh toán.' : null
            );
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            http_response_code(403);
            $this->renderSandboxPay($receipt, false, 'Yêu cầu không hợp lệ hoặc phiên đã hết hạn.');
            return;
        }

        try {
            $result = $receiptModel->confirmPayment($id, $paymentUserId);
        } catch (DomainException $exception) {
            $this->renderSandboxPay($receipt, false, $exception->getMessage());
            return;
        }

        if ($result === null) {
            $this->showNotFound();
            return;
        }

        $receipt = $receiptModel->getByIdWithDetails($id);
        if ($receipt === null) {
            $this->showNotFound();
            return;
        }

        $this->renderSandboxPay(
            $receipt,
            true,
            $result ? 'Giao dịch Sandbox thành công.' : 'Phiếu này đã được thanh toán trước đó.'
        );
    }

    public function checkPaymentStatus(string $id): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, private');

        if (!preg_match('/\A[1-9][0-9]*\z/', $id)) {
            http_response_code(400);
            echo json_encode(['error' => 'Mã phiếu không hợp lệ.']);
            return;
        }

        $receipt = (new Receipt())->getByIdWithDetails($id);
        if ($receipt === null || $receipt['type'] !== 'OUT') {
            http_response_code(404);
            echo json_encode(['error' => 'Không tìm thấy phiếu kho.']);
            return;
        }

        echo json_encode([
            'payment_status' => $receipt['payment_status'],
            'paid_at' => $receipt['paid_at'],
        ], JSON_THROW_ON_ERROR);
    }

    private function renderIndex(
        ?string $error = null,
        int $page = 1,
        string $search = '',
        string $typeFilter = '',
        string $period = 'all'
    ): void {
        $receiptModel = new Receipt();
        $result = $receiptModel->getPaginatedWithDetails(
            $page,
            self::ITEMS_PER_PAGE,
            $search,
            $typeFilter,
            $period
        );
        $this->render('inventory/receipts/index', [
            'canManage' => AuthMiddleware::hasPermission('inventory.manage_receipts'),
            'csrfToken' => $this->csrfToken(),
            'error' => $error,
            'bestSellingProducts' => $receiptModel->getBestSellingProducts($period),
            'pageTitle' => 'Giao dịch kho - Công ty TNHH Văn Toàn',
            'pagination' => $result['pagination'],
            'period' => $period,
            'receipts' => $result['items'],
            'search' => $search,
            'typeFilter' => $typeFilter,
        ]);
    }

    private function renderSandboxPay(array $receipt, bool $success, ?string $message): void
    {
        $this->render('receipt/sandbox_pay', [
            'csrfToken' => $this->csrfToken(),
            'error' => $success ? null : $message,
            'pageTitle' => 'Sandbox thanh toán - Công ty TNHH Văn Toàn',
            'receipt' => $receipt,
            'success' => $success,
            'successMessage' => $success ? $message : null,
        ]);
    }

    private function sendReceiptEmail(
        array $receipt,
        array $items,
        ?string $recipientEmail = null,
        string $customNote = ''
    ): array
    {
        $email = trim($recipientEmail ?? (string) ($receipt['partner_email'] ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['success' => false, 'message' => 'Địa chỉ email người nhận không hợp lệ.'];
        }

        $result = (new MailService())->sendEmail(
            $email,
            (string) ($receipt['partner_name'] ?? ''),
            'Hóa đơn HD-' . (string) $receipt['code'] . ' - Công ty TNHH Văn Toàn',
            $this->buildReceiptEmailContent($receipt, $items, $customNote)
        );
        (new ActivityLog())->log(
            'receipt.send_email',
            sprintf(
                'Gửi email phiếu %s (#%d) tới %s: %s.',
                $receipt['code'],
                $receipt['id'],
                $email,
                $result['success'] ? 'thành công' : 'thất bại'
            )
        );

        return $result;
    }

    private function buildReceiptEmailContent(array $receipt, array $items, string $customNote = ''): string
    {
        $escape = static fn (mixed $value): string => htmlspecialchars(
            (string) ($value ?? ''),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $isInbound = $receipt['type'] === 'IN';
        $invoiceUrl = rtrim(BASE_URL, '/') . '/receipt/invoice/' . rawurlencode((string) $receipt['id']);
        $sandboxPaymentUrl = rtrim(BASE_URL, '/') . '/receipt/sandboxPay/'
            . rawurlencode((string) $receipt['id']);
        $bankName = $isInbound ? ($receipt['partner_bank_name'] ?? '') : 'Vietcombank';
        $bankAccount = $isInbound ? ($receipt['partner_bank_account'] ?? '') : '0123456789';
        $accountHolder = $isInbound
            ? ($receipt['partner_account_holder'] ?? '')
            : 'CONG TY TNHH VAN TOAN';
        $customNoteBlock = $customNote === ''
            ? ''
            : '<div style="margin:20px 0;padding:12px 16px;background:#f8fafc;'
                . 'border-left:3px solid #0F4C45;">'
                . '<strong>Ghi chú:</strong><br>' . nl2br($escape($customNote), false)
                . '</div>';

        $itemRows = '';
        foreach ($items as $index => $item) {
            $itemRows .= '<tr>'
                . '<td style="padding:8px;border:1px solid #dee2e6;">' . ($index + 1) . '</td>'
                . '<td style="padding:8px;border:1px solid #dee2e6;">'
                . $escape($item['product_name'] ?? '') . '</td>'
                . '<td style="padding:8px;border:1px solid #dee2e6;text-align:right;">'
                . number_format((int) ($item['qty'] ?? 0), 0, ',', '.') . '</td>'
                . '<td style="padding:8px;border:1px solid #dee2e6;text-align:right;">'
                . $escape(\App\Core\CurrencyFormatter::format($item['price'] ?? 0)) . ' ₫</td>'
                . '<td style="padding:8px;border:1px solid #dee2e6;text-align:right;">'
                . $escape(\App\Core\CurrencyFormatter::format($item['total'] ?? 0)) . ' ₫</td>'
                . '</tr>';
        }

        $contractLink = $this->hasContract($receipt)
            ? '<a href="' . $escape(rtrim(BASE_URL, '/') . '/receipt/contract/'
                . rawurlencode((string) $receipt['id']))
                . '" style="display:inline-block;margin:6px;padding:10px 16px;'
                . 'background:#198754;color:#fff;text-decoration:none;border-radius:4px;">'
                . 'Xem hợp đồng</a>'
            : '';

        return '<!doctype html><html lang="vi"><head><meta charset="utf-8"></head>'
            . '<body style="margin:0;padding:24px;background:#f4f6f8;font-family:Arial,sans-serif;'
            . 'color:#212529;"><div style="max-width:760px;margin:auto;padding:28px;background:#fff;'
            . 'border:1px solid #e9ecef;border-radius:8px;">'
            . '<h1 style="margin-top:0;color:#0d6efd;font-size:24px;">Hóa đơn Công ty TNHH Văn Toàn</h1>'
            . '<p>Xin chào ' . $escape($receipt['partner_name'] ?? 'Quý đối tác') . ',</p>'
            . '<p>Thông tin hóa đơn/phiếu kho của quý đối tác:</p>'
            . '<table style="width:100%;border-collapse:collapse;margin-bottom:18px;">'
            . '<tr><th style="padding:8px;text-align:left;">Mã phiếu</th><td style="padding:8px;">'
            . $escape($receipt['code'] ?? '') . '</td></tr>'
            . '<tr><th style="padding:8px;text-align:left;">Loại phiếu</th><td style="padding:8px;">'
            . ($isInbound ? 'Nhập kho (IN)' : 'Xuất kho (OUT)') . '</td></tr>'
            . '<tr><th style="padding:8px;text-align:left;">Ngày lập</th><td style="padding:8px;">'
            . $escape($receipt['created_at'] ?? '') . '</td></tr>'
            . '</table>'
            . '<table style="width:100%;border-collapse:collapse;">'
            . '<thead><tr style="background:#f1f3f5;">'
            . '<th style="padding:8px;border:1px solid #dee2e6;">STT</th>'
            . '<th style="padding:8px;border:1px solid #dee2e6;text-align:left;">Sản phẩm</th>'
            . '<th style="padding:8px;border:1px solid #dee2e6;text-align:right;">SL</th>'
            . '<th style="padding:8px;border:1px solid #dee2e6;text-align:right;">Đơn giá</th>'
            . '<th style="padding:8px;border:1px solid #dee2e6;text-align:right;">Thành tiền</th>'
            . '</tr></thead><tbody>' . $itemRows . '</tbody>'
            . '<tfoot><tr><th colspan="4" style="padding:8px;text-align:right;">Tổng tiền</th>'
            . '<th style="padding:8px;text-align:right;">'
            . $escape(\App\Core\CurrencyFormatter::format($receipt['total_amount'] ?? 0))
            . ' ₫</th></tr></tfoot></table>'
            . '<h2 style="margin:24px 0 8px;font-size:18px;">Thông tin chuyển khoản</h2>'
            . '<p style="margin:4px 0;">Ngân hàng: ' . $escape($bankName) . '</p>'
            . '<p style="margin:4px 0;">Số tài khoản: ' . $escape($bankAccount) . '</p>'
            . '<p style="margin:4px 0;">Chủ tài khoản: ' . $escape($accountHolder) . '</p>'
            . $customNoteBlock
            . '<p style="margin:20px 0 8px;">Liên kết trực tuyến:</p>'
            . '<a href="' . $escape($invoiceUrl) . '" style="display:inline-block;margin:6px;'
            . 'padding:10px 16px;background:#0d6efd;color:#fff;text-decoration:none;border-radius:4px;">'
            . 'Xem hóa đơn</a>' . $contractLink
            . ($isInbound ? '' : '<a href="' . $escape($sandboxPaymentUrl) . '" '
                . 'style="display:inline-block;margin:6px;padding:10px 16px;background:#6c757d;'
                . 'color:#fff;text-decoration:none;border-radius:4px;">Thanh toán Sandbox QR</a>')
            . '<p style="margin-top:24px;color:#6c757d;">Trân trọng,<br>'
            . $escape(defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : 'Công ty TNHH Văn Toàn')
            . '</p></div></body></html>';
    }

    private function hasContract(array $receipt): bool
    {
        return $receipt['type'] === 'OUT'
            && (
                (int) $receipt['total_quantity'] >= 10
                || (float) $receipt['total_amount'] >= 50000000
            );
    }

    private function isBrevoConfigured(): bool
    {
        return defined('BREVO_API_KEY')
            && BREVO_API_KEY !== ''
            && BREVO_API_KEY !== 'DIEN_API_KEY_BREVO_CUA_BAN_VAO_DAY';
    }

    private function setEmailNotice(bool $success, string $message): void
    {
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);
        $_SESSION[$success ? 'flash_success' : 'flash_error'] = $message;
    }

    private function consumeEmailNotice(): ?array
    {
        $notice = $_SESSION['receipt_email_notice'] ?? null;
        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset(
            $_SESSION['receipt_email_notice'],
            $_SESSION['flash_success'],
            $_SESSION['flash_error']
        );

        if (
            is_array($notice)
            && isset($notice['success'], $notice['message'])
            && is_bool($notice['success'])
            && is_string($notice['message'])
        ) {
            return $notice;
        }

        if (is_string($success)) {
            return ['success' => true, 'message' => $success];
        }
        if (is_string($error)) {
            return ['success' => false, 'message' => $error];
        }

        return null;
    }

    private function redirectToPreviousPage(string $id): void
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $parts = is_string($referer) ? parse_url($referer) : false;
        $currentHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $refererHost = is_array($parts) ? strtolower((string) ($parts['host'] ?? '')) : '';
        $refererPath = is_array($parts) ? ($parts['path'] ?? '') : '';
        $basePath = parse_url(BASE_URL, PHP_URL_PATH);
        $basePath = is_string($basePath) ? rtrim($basePath, '/') : '';

        if (
            $parts !== false
            && $currentHost !== ''
            && $refererHost === $currentHost
            && is_string($refererPath)
            && (
                $basePath === ''
                || $refererPath === $basePath
                || str_starts_with($refererPath, $basePath . '/')
            )
        ) {
            $target = $basePath !== '' ? substr($refererPath, strlen($basePath)) : $refererPath;
            if ($target === '') {
                $target = '/';
            }
            if (isset($parts['query']) && is_string($parts['query'])) {
                $target .= '?' . $parts['query'];
            }
            $this->redirect($target);
        }

        if ($this->paymentContextQuery() !== '') {
            $this->redirect('/receipt/payment/' . rawurlencode($id) . $this->paymentContextQuery());
        }

        $this->redirect('/receipt/invoice/' . rawurlencode($id));
    }

    private function paymentContextQuery(): string
    {
        return ($_GET['from'] ?? null) === 'admin_customer'
            ? '?from=admin_customer'
            : '';
    }

    private function renderPaymentPage(
        array $receipt,
        ?string $error = null,
        ?array $bankValues = null,
        ?string $success = null
    ): void {
        $isInbound = $receipt['type'] === 'IN';
        $partnerId = filter_var(
            $receipt['partner_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $canUpdateBank = $partnerId !== false
            && AuthMiddleware::hasPermission(
                $isInbound ? 'crm.manage_suppliers' : 'crm.manage_customers'
            );
        $this->render('receipt/payment', [
            'bankValues' => $bankValues ?? [
                'bank_name' => (string) ($receipt['partner_bank_name'] ?? ''),
                'bank_account' => (string) ($receipt['partner_bank_account'] ?? ''),
                'bank_owner' => (string) ($receipt['partner_account_holder'] ?? ''),
            ],
            'canConfirmPayment' => AuthMiddleware::hasPermission('inventory.manage_receipts')
                && $receipt['payment_status'] === 'pending',
            'canSendEmail' => AuthMiddleware::hasPermission('inventory.manage_receipts'),
            'canUpdatePartnerBank' => $canUpdateBank,
            'csrfToken' => $this->csrfToken(),
            'emailNotice' => $this->consumeEmailNotice(),
            'error' => $error,
            'hasContract' => $this->hasContract($receipt),
            'items' => (new ReceiptItem())->getItemsByReceiptId((int) $receipt['id']),
            'pageTitle' => 'Thông tin thanh toán phiếu ' . (string) $receipt['code'] . ' - Công ty TNHH Văn Toàn',
            'receipt' => $receipt,
            'success' => $success,
        ]);
    }

    private function postedBankFields(): array
    {
        $values = [];
        foreach (['bank_name', 'bank_account', 'bank_owner'] as $field) {
            $value = $_POST[$field] ?? '';
            $values[$field] = is_string($value) ? trim($value) : '';
        }

        return $values;
    }

    private function validateBankFields(array $values): ?string
    {
        if (preg_match('/\A[^\r\n]{1,120}\z/u', $values['bank_name']) !== 1) {
            return 'Tên ngân hàng là bắt buộc và không được vượt quá 120 ký tự.';
        }
        if (preg_match('/\A[^\r\n]{1,50}\z/u', $values['bank_account']) !== 1) {
            return 'Số tài khoản là bắt buộc và không được vượt quá 50 ký tự.';
        }
        if (preg_match('/\A[^\r\n]{1,150}\z/u', $values['bank_owner']) !== 1) {
            return 'Chủ tài khoản là bắt buộc và không được vượt quá 150 ký tự.';
        }

        return null;
    }

    private function renderForm(
        array $values,
        ?string $error = null,
        ?array $suppliers = null,
        ?array $customers = null
    ): void
    {
        $this->render('inventory/receipts/create', [
            'customers' => $customers ?? (new Customer())->findAll(),
            'csrfToken' => $this->csrfToken(),
            'employees' => (new Employee())->findAll(),
            'error' => $error,
            'pageTitle' => 'Tạo phiếu kho - Công ty TNHH Văn Toàn',
            'products' => (new Product())->findAll(),
            'suppliers' => $suppliers ?? (new Supplier())->findAll(),
            'values' => $values,
        ]);
    }

    private function emptyValues(): array
    {
        return [
            'type' => 'IN',
            'partner_id' => '',
            'employee_id' => '',
            'note' => '',
            'items' => [[
                'product_id' => '',
                'qty' => '',
                'price' => '',
            ]],
            'invalid_items' => false,
        ];
    }

    private function postedFields(): array
    {
        $values = $this->emptyValues();
        foreach (['type', 'partner_id', 'employee_id', 'note'] as $field) {
            $value = $_POST[$field] ?? '';
            $values[$field] = is_string($value) ? trim($value) : '';
        }

        $postedItems = $_POST['items'] ?? [];
        if (!is_array($postedItems) || count($postedItems) > self::MAX_ITEMS) {
            $values['invalid_items'] = true;
            return $values;
        }

        $values['items'] = [];
        foreach ($postedItems as $postedItem) {
            if (!is_array($postedItem)) {
                $values['invalid_items'] = true;
                continue;
            }

            $item = [];
            foreach (['product_id', 'qty', 'price'] as $field) {
                $value = $postedItem[$field] ?? '';
                $item[$field] = is_scalar($value) ? trim((string) $value) : '';
            }

            $values['items'][] = $item;
        }

        if ($values['items'] === []) {
            $values['items'][] = [
                'product_id' => '',
                'qty' => '',
                'price' => '',
            ];
        }

        return $values;
    }

    private function validateFields(array $values): ?string
    {
        if (!in_array($values['type'], self::TYPES, true)) {
            return 'Loại phiếu không hợp lệ.';
        }

        if (!preg_match('/\A[1-9][0-9]*\z/', $values['partner_id'])) {
            return 'Vui lòng chọn đối tác phù hợp với loại phiếu.';
        }

        $partner = $values['type'] === 'IN'
            ? (new Supplier())->findById($values['partner_id'])
            : (new Customer())->findById($values['partner_id']);
        if ($partner === null) {
            return 'Đối tác được chọn không tồn tại.';
        }

        if ($values['employee_id'] !== '') {
            if (
                !preg_match('/\A[1-9][0-9]*\z/', $values['employee_id'])
                || (new Employee())->findById($values['employee_id']) === null
            ) {
                return 'Nhân viên lập phiếu không hợp lệ.';
            }
        }

        if (preg_match('/\A.{0,5000}\z/us', $values['note']) !== 1) {
            return 'Ghi chú không được vượt quá 5000 ký tự.';
        }

        if ($values['invalid_items'] || count($values['items']) > self::MAX_ITEMS) {
            return 'Danh sách sản phẩm không hợp lệ.';
        }

        $validItemCount = 0;
        $hasPositivePrice = false;
        $productModel = new Product();
        foreach ($values['items'] as $item) {
            if (
                $item['product_id'] === ''
                && $item['qty'] === ''
                && $item['price'] === ''
            ) {
                continue;
            }

            if (!preg_match('/\A[1-9][0-9]*\z/', $item['product_id'])) {
                return 'Vui lòng chọn sản phẩm cho từng dòng.';
            }

            if (
                !preg_match('/\A[1-9][0-9]{0,9}\z/', $item['qty'])
                || (strlen($item['qty']) === 10 && strcmp($item['qty'], '2147483647') > 0)
            ) {
                return 'Số lượng phải là số nguyên dương hợp lệ.';
            }

            if (!preg_match('/\A[0-9]{1,13}(?:\.[0-9]{1,2})?\z/', $item['price'])) {
                return 'Đơn giá phải là số không âm, tối đa 2 chữ số thập phân.';
            }
            if ((float) $item['price'] > 0) {
                $hasPositivePrice = true;
            }

            if ($productModel->findById($item['product_id']) === null) {
                return 'Một sản phẩm được chọn không còn tồn tại.';
            }

            $validItemCount++;
        }

        if ($validItemCount === 0) {
            return 'Phiếu kho phải có ít nhất một sản phẩm.';
        }
        if (!$hasPositivePrice) {
            return 'Tổng tiền phiếu kho phải lớn hơn 0.';
        }

        return null;
    }

    private function nonEmptyItems(array $items): array
    {
        return array_values(array_filter(
            $items,
            static fn (array $item): bool => $item['product_id'] !== ''
                || $item['qty'] !== ''
                || $item['price'] !== ''
        ));
    }

    private function lockPartner(PDO $pdo, string $type, int $partnerId): void
    {
        $table = $type === 'IN' ? 'suppliers' : 'customers';
        $statement = $pdo->prepare("SELECT id FROM {$table} WHERE id = :partner_id FOR UPDATE");
        $statement->execute(['partner_id' => $partnerId]);

        if ($statement->fetchColumn() === false) {
            throw new RuntimeException('Đối tác không còn tồn tại.');
        }
    }

    private function lockEmployee(PDO $pdo, int $employeeId): void
    {
        $statement = $pdo->prepare('SELECT id FROM employees WHERE id = :employee_id FOR UPDATE');
        $statement->execute(['employee_id' => $employeeId]);

        if ($statement->fetchColumn() === false) {
            throw new RuntimeException('Nhân viên lập phiếu không còn tồn tại.');
        }
    }

    private function isPostRequest(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    private function hasValidCsrfToken(): bool
    {
        $sessionToken = $_SESSION['csrf_token'] ?? null;
        $submittedToken = $_POST['csrf_token'] ?? null;

        return is_string($sessionToken)
            && is_string($submittedToken)
            && $sessionToken !== ''
            && hash_equals($sessionToken, $submittedToken);
    }

    private function csrfToken(): string
    {
        $token = $_SESSION['csrf_token'] ?? null;
        if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            $token = bin2hex(random_bytes(32));
            $_SESSION['csrf_token'] = $token;
        }

        return $token;
    }

    private function showNotFound(): void
    {
        http_response_code(404);
        $this->renderIndex('Không tìm thấy phiếu kho được yêu cầu.');
    }
}
