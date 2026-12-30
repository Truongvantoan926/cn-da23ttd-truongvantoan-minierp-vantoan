<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Core\Database;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Employee;
use DomainException;
use PDO;
use PDOException;
use RuntimeException;

final class CustomerController extends Controller
{
    private const TYPES = ['individual', 'business'];

    public function __construct()
    {
        AuthMiddleware::checkPermission('crm.view');
    }

    public function index(): void
    {
        $error = $_SESSION['customer_error'] ?? null;
        $success = $_SESSION['customer_success'] ?? null;
        unset($_SESSION['customer_error'], $_SESSION['customer_success']);
        $search = $_GET['search'] ?? '';
        $search = is_string($search) ? trim($search) : '';
        $period = $_GET['period'] ?? 'all';
        $period = is_string($period) ? trim($period) : 'all';
        if (!in_array($period, ['all', 'week', 'month'], true)) {
            $period = 'all';
        }
        $newCustomerId = filter_var(
            $_SESSION['new_customer_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        unset($_SESSION['new_customer_id']);
        $isAjax = ($_GET['ajax'] ?? null) === '1'
            || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
        $this->renderIndex(
            is_string($error) ? $error : null,
            $this->requestedPage(),
            $search,
            $period,
            $newCustomerId === false ? null : $newCustomerId,
            is_string($success) ? $success : null,
            $isAjax
        );
    }

    public function show(string $id): void
    {
        $customer = (new Customer())->findById($id);
        if ($customer === null) {
            $_SESSION['customer_error'] = 'Không tìm thấy khách hàng được yêu cầu.';
            $this->redirect('/customer/index');
            return;
        }

        $pdo = Database::getInstance()->getConnection();
        $productQuery = $pdo->prepare(
            'SELECT products.sku, products.name AS product_name, '
            . 'SUM(inventory_receipt_items.qty) AS total_quantity, '
            . 'SUM(inventory_receipt_items.total) AS total_amount '
            . 'FROM inventory_receipts '
            . 'INNER JOIN inventory_receipt_items '
            . 'ON inventory_receipt_items.receipt_id = inventory_receipts.id '
            . 'INNER JOIN products ON products.id = inventory_receipt_items.product_id '
            . 'WHERE inventory_receipts.type = \'OUT\' '
            . 'AND inventory_receipts.partner_id = :customer_id '
            . 'GROUP BY products.id, products.sku, products.name '
            . 'ORDER BY products.name ASC, products.sku ASC'
        );
        $productQuery->execute(['customer_id' => $id]);
        $purchasedProducts = $productQuery->fetchAll(PDO::FETCH_ASSOC);

        $receiptQuery = $pdo->prepare(
            'SELECT inventory_receipts.id AS receipt_id, inventory_receipts.code, '
            . 'inventory_receipts.created_at, inventory_receipts.payment_status, '
            . 'inventory_receipts.total_amount AS receipt_total, '
            . 'inventory_receipt_items.id AS item_id, inventory_receipt_items.qty, '
            . 'inventory_receipt_items.price, inventory_receipt_items.total AS item_total, '
            . 'products.sku, products.name AS product_name '
            . 'FROM inventory_receipts '
            . 'LEFT JOIN inventory_receipt_items '
            . 'ON inventory_receipt_items.receipt_id = inventory_receipts.id '
            . 'LEFT JOIN products ON products.id = inventory_receipt_items.product_id '
            . 'WHERE inventory_receipts.type = \'OUT\' '
            . 'AND inventory_receipts.partner_id = :customer_id '
            . 'ORDER BY inventory_receipts.created_at DESC, inventory_receipts.id DESC, '
            . 'inventory_receipt_items.id ASC'
        );
        $receiptQuery->execute(['customer_id' => $id]);
        $receiptsById = [];
        foreach ($receiptQuery->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $receiptId = (string) $row['receipt_id'];
            if (!array_key_exists($receiptId, $receiptsById)) {
                $receiptsById[$receiptId] = [
                    'id' => $row['receipt_id'],
                    'code' => $row['code'],
                    'created_at' => $row['created_at'],
                    'payment_status' => $row['payment_status'],
                    'total_amount' => $row['receipt_total'],
                    'items' => [],
                ];
            }

            if ($row['item_id'] !== null) {
                $receiptsById[$receiptId]['items'][] = [
                    'sku' => $row['sku'],
                    'product_name' => $row['product_name'],
                    'qty' => $row['qty'],
                    'price' => $row['price'],
                    'total' => $row['item_total'],
                ];
            }
        }

        $this->render('crm/customers/show', [
            'canManage' => AuthMiddleware::hasRole(1)
                || AuthMiddleware::hasRole(2)
                || AuthMiddleware::hasRole(6),
            'customer' => $customer,
            'success' => $this->consumeSuccessMessage(),
            'pageTitle' => 'Lịch sử mua hàng - ' . (string) $customer['name'] . ' - Công ty TNHH Văn Toàn',
            'purchasedProducts' => $purchasedProducts,
            'receipts' => array_values($receiptsById),
        ]);
    }

    public function create(): void
    {
        AuthMiddleware::checkPermission('crm.manage_customers');
        $this->renderForm('create', $this->emptyValues());
    }

    public function store(): void
    {
        AuthMiddleware::checkPermission('crm.manage_customers');
        if (!$this->isPostRequest()) {
            http_response_code(405);
            header('Allow: POST');
            $this->renderForm('create', $this->emptyValues(), 'Phương thức gửi yêu cầu không hợp lệ.');
            return;
        }

        $values = $this->postedFields();
        [$productItems, $itemsError] = $this->postedProductItems();
        if (!$this->hasValidCsrfToken()) {
            http_response_code(403);
            $this->renderForm(
                'create',
                $values,
                'Yêu cầu không hợp lệ hoặc phiên đã hết hạn.',
                null,
                $productItems
            );
            return;
        }

        $error = $this->validateFields($values);
        if ($error === null) {
            $error = $itemsError ?? $this->validateProductItems($productItems);
        }
        $hasSale = false;
        if ($error === null) {
            $totalQuantity = 0;
            $totalAmount = 0.0;
            foreach ($productItems as $item) {
                $quantity = (int) $item['qty'];
                $totalQuantity += $quantity;
                $totalAmount += round($quantity * (float) $item['unit_price'], 2);
            }
            $hasSale = $totalQuantity > 0 && $totalAmount > 0;
            if ($hasSale) {
                $error = $this->validateEmployeeSelection($values['employee_id']);
            }
        }
        if ($error !== null) {
            $this->renderForm('create', $values, $error, null, $productItems);
            return;
        }

        $pdo = Database::getInstance()->getConnection();
        try {
            $pdo->beginTransaction();
            $productsById = [];
            $employeeId = $hasSale && $values['employee_id'] !== ''
                ? (int) $values['employee_id']
                : null;
            if ($hasSale) {
                $quantitiesById = [];
                if ($employeeId !== null) {
                    $employeeLock = $pdo->prepare(
                        'SELECT id FROM employees WHERE id = :employee_id FOR UPDATE'
                    );
                    $employeeLock->execute(['employee_id' => $employeeId]);
                    if ($employeeLock->fetchColumn() === false) {
                        throw new DomainException('Nhân viên lập phiếu không còn tồn tại. Vui lòng chọn lại.');
                    }
                }

                $productLock = $pdo->prepare(
                    'SELECT id, name, sale_price, stock_qty FROM products '
                    . 'WHERE id = :product_id FOR UPDATE'
                );
                foreach ($productItems as $item) {
                    $productId = (int) $item['product_id'];
                    $productLock->execute(['product_id' => $productId]);
                    $product = $productLock->fetch(PDO::FETCH_ASSOC);
                    if ($product === false) {
                        throw new DomainException('Sản phẩm được chọn không còn tồn tại.');
                    }

                    $productsById[$productId] = $product;
                    $quantitiesById[$productId] = ($quantitiesById[$productId] ?? 0) + (int) $item['qty'];
                }

                foreach ($quantitiesById as $productId => $quantity) {
                    $availableQuantity = (int) $productsById[$productId]['stock_qty'];
                    if ($quantity > $availableQuantity) {
                        throw new DomainException(sprintf(
                            'Sản phẩm %s chỉ còn %d sản phẩm trong kho.',
                            (string) $productsById[$productId]['name'],
                            $availableQuantity
                        ));
                    }
                }
            }

            $newCustomerId = (new Customer())->create($this->databaseValues($values));
            if ($newCustomerId < 1) {
                throw new RuntimeException('Không thể xác định khách hàng vừa tạo.');
            }

            if ($hasSale) {
                $receiptCode = 'PX-' . strtoupper(bin2hex(random_bytes(8)));
                $receiptInsert = $pdo->prepare(
                    'INSERT INTO inventory_receipts '
                    . '(code, type, partner_id, employee_id, total_amount, note, payment_status, paid_at) '
                    . 'VALUES (:code, \'OUT\', :partner_id, :employee_id, 0, NULL, \'pending\', NULL)'
                );
                $receiptInsert->execute([
                    'code' => $receiptCode,
                    'partner_id' => $newCustomerId,
                    'employee_id' => $employeeId,
                ]);
                $receiptId = (int) $pdo->lastInsertId();
                if ($receiptId < 1) {
                    throw new RuntimeException('Không thể tạo phiếu xuất kho.');
                }

                $itemInsert = $pdo->prepare(
                    'INSERT INTO inventory_receipt_items (receipt_id, product_id, qty, price, total) '
                    . 'VALUES (:receipt_id, :product_id, :qty, :price, '
                    . 'ROUND(:qty_for_total * :price_for_total, 2))'
                );
                $stockUpdate = $pdo->prepare(
                    'UPDATE products SET stock_qty = stock_qty - :qty '
                    . 'WHERE id = :product_id AND stock_qty >= :required_qty'
                );
                foreach ($productItems as $item) {
                    $productId = (int) $item['product_id'];
                    $quantity = (int) $item['qty'];
                    $stockUpdate->execute([
                        'qty' => $quantity,
                        'product_id' => $productId,
                        'required_qty' => $quantity,
                    ]);
                    if ($stockUpdate->rowCount() !== 1) {
                        throw new DomainException(sprintf(
                            'Tồn kho sản phẩm %s vừa thay đổi. Vui lòng kiểm tra lại số lượng.',
                            (string) $productsById[$productId]['name']
                        ));
                    }

                    $itemInsert->execute([
                        'receipt_id' => $receiptId,
                        'product_id' => $productId,
                        'qty' => $quantity,
                        'price' => $item['unit_price'],
                        'qty_for_total' => $quantity,
                        'price_for_total' => $item['unit_price'],
                    ]);
                }

                $totalQuery = $pdo->prepare(
                    'SELECT COALESCE(SUM(total), 0) FROM inventory_receipt_items '
                    . 'WHERE receipt_id = :receipt_id'
                );
                $totalQuery->execute(['receipt_id' => $receiptId]);
                $receiptTotal = $pdo->prepare(
                    'UPDATE inventory_receipts SET total_amount = :total WHERE id = :receipt_id'
                );
                $receiptTotal->execute([
                    'total' => $totalQuery->fetchColumn(),
                    'receipt_id' => $receiptId,
                ]);
            }

            (new ActivityLog())->log(
                'customer.create',
                sprintf('Tạo khách hàng %s (#%d).', $values['code'], $newCustomerId)
            );
            if ($hasSale) {
                (new ActivityLog())->log(
                    'receipt.create',
                    sprintf('Lập phiếu xuất kho %s (#%d) cho khách hàng %s.', $receiptCode, $receiptId, $values['code'])
                );
            }

            $pdo->commit();
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->renderForm('create', $values, $exception->getMessage(), null, $productItems);
            return;
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (
                $exception->getCode() !== '23000'
                || !isset($exception->errorInfo[1])
                || (int) $exception->errorInfo[1] !== 1062
            ) {
                throw $exception;
            }

            $this->renderForm('create', $values, 'Mã khách hàng đã tồn tại.', null, $productItems);
            return;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        if (!$hasSale) {
            $_SESSION['customer_success'] = 'Thêm khách hàng thành công!';
            $_SESSION['new_customer_id'] = $newCustomerId;
            $this->redirect('/customer/index');
        }

        $_SESSION['receipt_success'] = 'Đã tạo khách hàng và phiếu xuất kho. Vui lòng xác nhận thanh toán.';
        $this->redirect('/receipt/payment/' . $receiptId . '?from=admin_customer');
    }

    public function edit(string $id): void
    {
        AuthMiddleware::checkPermission('crm.manage_customers');
        $customer = (new Customer())->findById($id);
        if ($customer === null) {
            $this->showNotFound();
            return;
        }

        $this->renderForm('edit', $this->formValues($customer), null, $customer);
    }

    public function update(string $id): void
    {
        AuthMiddleware::checkPermission('crm.manage_customers');
        $model = new Customer();
        $customer = $model->findById($id);
        if ($customer === null) {
            $this->showNotFound();
            return;
        }

        if (!$this->isPostRequest()) {
            http_response_code(405);
            header('Allow: POST');
            $this->renderForm(
                'edit',
                $this->formValues($customer),
                'Phương thức gửi yêu cầu không hợp lệ.',
                $customer
            );
            return;
        }

        $values = $this->postedFields();
        if (!$this->hasValidCsrfToken()) {
            http_response_code(403);
            $this->renderForm('edit', $values, 'Yêu cầu không hợp lệ hoặc phiên đã hết hạn.', $customer);
            return;
        }

        $error = $this->validateFields($values);
        if ($error !== null) {
            $this->renderForm('edit', $values, $error, $customer);
            return;
        }

        try {
            $model->update($id, $this->databaseValues($values));
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }

            $this->renderForm('edit', $values, 'Mã khách hàng đã tồn tại.', $customer);
            return;
        }

        $this->redirect('/customer/index');
    }

    public function delete(string $id): void
    {
        AuthMiddleware::checkPermission('crm.manage_customers');
        if (!$this->isPostRequest()) {
            http_response_code(405);
            header('Allow: POST');
            $this->renderIndex('Phương thức gửi yêu cầu không hợp lệ.');
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            http_response_code(403);
            $this->renderIndex('Yêu cầu không hợp lệ hoặc phiên đã hết hạn.');
            return;
        }

        try {
            (new Customer())->delete($id);
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }

            $this->renderIndex('Không thể xóa khách hàng vì đã có cơ hội hoặc đơn hàng liên quan.');
            return;
        }

        $this->redirect('/customer/index');
    }

    private function renderIndex(
        ?string $error = null,
        int $page = 1,
        string $search = '',
        string $period = 'all',
        ?int $newCustomerId = null,
        ?string $success = null,
        bool $ajax = false
    ): void
    {
        $customerModel = new Customer();
        $result = $customerModel->getPaginated($page, self::ITEMS_PER_PAGE, $search);
        $data = [
            'canManage' => AuthMiddleware::hasRole(1)
                || AuthMiddleware::hasRole(2)
                || AuthMiddleware::hasRole(6),
            'bestCustomers' => $customerModel->getTopPurchasingCustomers($period),
            'csrfToken' => $this->csrfToken(),
            'customers' => $result['items'],
            'error' => $error,
            'pageTitle' => 'Khách hàng - Công ty TNHH Văn Toàn',
            'pagination' => $result['pagination'],
            'period' => $period,
            'search' => $search,
            'newCustomerId' => $newCustomerId,
            'success' => $success,
        ];
        if ($ajax) {
            header('Content-Type: text/html; charset=UTF-8');
            $viewsDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views';
            $paginationViewPath = $viewsDirectory
                . DIRECTORY_SEPARATOR . 'layouts'
                . DIRECTORY_SEPARATOR . 'pagination.php';
            extract($data, EXTR_SKIP);
            require $viewsDirectory
                . DIRECTORY_SEPARATOR . 'crm'
                . DIRECTORY_SEPARATOR . 'customers'
                . DIRECTORY_SEPARATOR . '_search_results.php';
            return;
        }

        $this->render('crm/customers/index', $data);
    }

    private function renderForm(
        string $form,
        array $values,
        ?string $error = null,
        ?array $customer = null,
        array $productItems = []
    ): void {
        $data = [
            'csrfToken' => $this->csrfToken(),
            'customer' => $customer,
            'error' => $error,
            'pageTitle' => ($form === 'edit' ? 'Sửa' : 'Thêm') . ' khách hàng - Công ty TNHH Văn Toàn',
            'values' => $values,
        ];
        if ($form === 'create') {
            $productQuery = Database::getInstance()->getConnection()->query(
                'SELECT id, sku, name, sale_price, stock_qty FROM products ORDER BY name ASC'
            );
            $data['products'] = $productQuery->fetchAll(PDO::FETCH_ASSOC);
            $data['employees'] = (new Employee())->findAll();
            $data['productItems'] = $productItems !== []
                ? $productItems
                : [['product_id' => '', 'qty' => '', 'unit_price' => '']];
        }

        $this->render('crm/customers/' . $form, $data);
    }

    private function postedProductItems(): array
    {
        $productIds = $_POST['product_id'] ?? [];
        $quantities = $_POST['qty'] ?? [];
        $unitPrices = $_POST['unit_price'] ?? [];
        if (!is_array($productIds) || !is_array($quantities) || !is_array($unitPrices)) {
            return [[], 'Thông tin sản phẩm gửi lên không hợp lệ.'];
        }

        $productIds = array_values($productIds);
        $quantities = array_values($quantities);
        $unitPrices = array_values($unitPrices);
        $items = [];
        foreach ($productIds as $index => $productId) {
            $quantity = $quantities[$index] ?? '';
            $unitPrice = $unitPrices[$index] ?? '';
            if (!is_scalar($productId) || !is_scalar($quantity) || !is_scalar($unitPrice)) {
                return [$items, 'Thông tin sản phẩm gửi lên không hợp lệ.'];
            }

            $productId = trim((string) $productId);
            if ($productId === '') {
                continue;
            }

            $quantity = trim((string) $quantity);
            if ($quantity === '' || $quantity === '0') {
                continue;
            }

            $items[] = [
                'product_id' => $productId,
                'qty' => $quantity,
                'unit_price' => trim((string) $unitPrice),
            ];
        }

        return [$items, null];
    }

    private function validateProductItems(array $items): ?string
    {
        foreach ($items as $item) {
            if (!preg_match('/\A[1-9][0-9]*\z/', $item['product_id'])) {
                return 'Sản phẩm được chọn không hợp lệ.';
            }

            if (!preg_match('/\A[1-9][0-9]*\z/', $item['qty'])) {
                return 'Số lượng sản phẩm phải là số nguyên dương.';
            }

            if (!preg_match('/\A[0-9]{1,13}(?:\.[0-9]{1,2})?\z/', $item['unit_price'])) {
                return 'Đơn giá sản phẩm phải là số không âm, tối đa 2 chữ số thập phân.';
            }
        }

        return null;
    }

    private function emptyValues(): array
    {
        return [
            'code' => '',
            'name' => '',
            'phone' => '',
            'email' => '',
            'address' => '',
            'type' => 'business',
            'bank_name' => '',
            'bank_account' => '',
            'bank_owner' => '',
            'employee_id' => '',
        ];
    }

    private function validateEmployeeSelection(string $employeeId): ?string
    {
        if ($employeeId === '') {
            return null;
        }

        if (
            !preg_match('/\A[1-9][0-9]*\z/', $employeeId)
            || (new Employee())->findById($employeeId) === null
        ) {
            return 'Nhân viên lập phiếu được chọn không hợp lệ.';
        }

        return null;
    }

    private function postedFields(): array
    {
        $values = [];
        foreach (array_keys($this->emptyValues()) as $field) {
            $value = $_POST[$field] ?? '';
            $values[$field] = is_string($value) ? trim($value) : '';
        }

        return $values;
    }

    private function formValues(array $customer): array
    {
        $values = [];
        foreach (array_keys($this->emptyValues()) as $field) {
            $column = $field === 'bank_owner' ? 'account_holder' : $field;
            $value = $customer[$column] ?? '';
            $values[$field] = $value === null ? '' : (string) $value;
        }

        return $values;
    }

    private function validateFields(array $values): ?string
    {
        if (!preg_match('/\A[A-Za-z0-9][A-Za-z0-9_-]{0,29}\z/', $values['code'])) {
            return 'Mã khách hàng phải có từ 1 đến 30 ký tự chữ, số, gạch ngang hoặc gạch dưới.';
        }

        if (!$this->hasTextLength($values['name'], 180)) {
            return 'Tên khách hàng là bắt buộc và không được vượt quá 180 ký tự.';
        }

        if ($values['phone'] !== '' && !preg_match('/\A[0-9+() .-]{1,30}\z/', $values['phone'])) {
            return 'Số điện thoại không hợp lệ.';
        }

        if (
            $values['email'] !== ''
            && (strlen($values['email']) > 190 || filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false)
        ) {
            return 'Email không hợp lệ.';
        }

        if (!$this->hasOptionalTextLength($values['address'], 255)) {
            return 'Địa chỉ không được vượt quá 255 ký tự.';
        }

        if (!$this->hasOptionalTextLength($values['bank_name'], 120)) {
            return 'Tên ngân hàng không được vượt quá 120 ký tự.';
        }

        if (!$this->hasOptionalTextLength($values['bank_account'], 50)) {
            return 'Số tài khoản không được vượt quá 50 ký tự.';
        }

        if (!$this->hasOptionalTextLength($values['bank_owner'], 150)) {
            return 'Chủ tài khoản không được vượt quá 150 ký tự.';
        }

        if (!in_array($values['type'], self::TYPES, true)) {
            return 'Phân loại khách hàng không hợp lệ.';
        }

        return null;
    }

    private function databaseValues(array $values): array
    {
        return [
            'code' => $values['code'],
            'name' => $values['name'],
            'phone' => $values['phone'] !== '' ? $values['phone'] : null,
            'email' => $values['email'] !== '' ? $values['email'] : null,
            'address' => $values['address'] !== '' ? $values['address'] : null,
            'type' => $values['type'],
            'bank_name' => $values['bank_name'] !== '' ? $values['bank_name'] : null,
            'bank_account' => $values['bank_account'] !== '' ? $values['bank_account'] : null,
            'account_holder' => $values['bank_owner'] !== '' ? $values['bank_owner'] : null,
        ];
    }

    private function hasTextLength(string $value, int $maxLength): bool
    {
        return preg_match('/\A[^\r\n]{1,' . $maxLength . '}\z/u', $value) === 1;
    }

    private function hasOptionalTextLength(string $value, int $maxLength): bool
    {
        return $value === '' || $this->hasTextLength($value, $maxLength);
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
        $this->renderIndex('Không tìm thấy khách hàng được yêu cầu.');
    }

    private function consumeSuccessMessage(): ?string
    {
        $message = $_SESSION['customer_success'] ?? null;
        unset($_SESSION['customer_success']);

        return is_string($message) ? $message : null;
    }
}
