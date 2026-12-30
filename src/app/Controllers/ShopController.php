<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\Transaction;
use App\Services\MailService;
use DomainException;
use PDO;
use RuntimeException;
use Throwable;

final class ShopController extends Controller
{
    public function index(): void
    {
        $categoryId = $this->requestedCategoryId();
        $search = $this->requestedSearch();
        $sort = $this->requestedSort();
        $wishlistIds = $this->getWishlistIds();
        $result = $this->findStoreProducts(
            $categoryId,
            $search,
            $sort,
            $this->requestedPage()
        );
        $products = $result['products'];
        $pagination = $result['pagination'];
        $page = $pagination['current_page'];
        $totalPages = $pagination['total_pages'];
        $productModel = new Product();
        foreach ($products as &$product) {
            $product['imageUrls'] = $productModel->getImages($product);
            $product['imageCredits'] = $productModel->getImageAttributions($product);
        }
        unset($product);

        $isAjax = ($_GET['ajax'] ?? null) === '1'
            || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
        if ($isAjax) {
            header('Content-Type: text/html; charset=UTF-8');
            $csrfToken = $this->csrfToken();
            $escape = static fn (mixed $value): string => htmlspecialchars(
                (string) ($value ?? ''),
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            );
            require dirname(__DIR__)
                . DIRECTORY_SEPARATOR . 'Views'
                . DIRECTORY_SEPARATOR . 'shop'
                . DIRECTORY_SEPARATOR . '_product_grid.php';
            return;
        }

        $categories = (new Category())->findAll();
        $cartItems = $this->getCartItems();
        $notice = $_SESSION['shop_notice'] ?? null;
        unset($_SESSION['shop_notice']);

        $cartQuantity = 0;
        $cartTotal = 0.0;
        foreach ($cartItems as $item) {
            $cartQuantity += $item['quantity'];
            $cartTotal += $item['quantity'] * (float) $item['product']['sale_price'];
        }

        $this->renderShop('shop/index', [
            'cartItems' => $cartItems,
            'cartQuantity' => $cartQuantity,
            'cartTotal' => $cartTotal,
            'categories' => $categories,
            'categoryId' => $categoryId,
            'csrfToken' => $this->csrfToken(),
            'notice' => is_array($notice) ? $notice : null,
            'pageTitle' => 'Công ty TNHH Văn Toàn',
            'pagination' => $pagination,
            'page' => $page,
            'products' => $products,
            'search' => $search,
            'sort' => $sort,
            'totalPages' => $totalPages,
            'wishlistIds' => $wishlistIds,
        ]);
    }

    public function about(): void
    {
        $this->renderShop('shop/about', [
            'pageTitle' => 'Giới thiệu - Công ty TNHH Văn Toàn',
        ]);
    }

    public function wishlist(): void
    {
        $productModel = new Product();
        $products = [];
        $wishlistIds = [];
        foreach ($this->getWishlistIds() as $productId) {
            $product = $productModel->findByIdWithCategory($productId);
            if ($product === null || ($product['status'] ?? null) !== 'active') {
                continue;
            }

            $product['imageUrls'] = $productModel->getImages($product);
            $product['imageCredits'] = $productModel->getImageAttributions($product);
            $products[] = $product;
            $wishlistIds[] = (int) $product['id'];
        }
        $_SESSION['wishlist'] = $wishlistIds;

        $notice = $_SESSION['shop_notice'] ?? null;
        unset($_SESSION['shop_notice']);
        $this->renderShop('shop/wishlist', [
            'categoryId' => null,
            'csrfToken' => $this->csrfToken(),
            'notice' => is_array($notice) ? $notice : null,
            'page' => 1,
            'pageTitle' => 'Yêu thích - Công ty TNHH Văn Toàn',
            'products' => $products,
            'search' => '',
            'sort' => '',
            'totalPages' => 1,
            'wishlistIds' => $wishlistIds,
            'wishlistPage' => true,
        ]);
    }

    public function toggleWishlist(): void
    {
        if (!$this->isPostRequest()) {
            $this->rejectMethod('POST');
            return;
        }

        $isAjax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
        if (!$this->hasValidCsrfToken()) {
            $this->failWishlistRequest('Phiên thao tác đã hết hạn. Vui lòng thử lại.', $isAjax, 403);
            return;
        }

        $productId = filter_var(
            $this->postString('product_id'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($productId === false) {
            $this->failWishlistRequest('Sản phẩm yêu thích không hợp lệ.', $isAjax, 400);
            return;
        }

        $product = (new Product())->findByIdWithCategory($productId);
        if ($product === null || ($product['status'] ?? null) !== 'active') {
            $this->failWishlistRequest('Sản phẩm không tồn tại hoặc hiện không được bán.', $isAjax, 404);
            return;
        }

        $wishlistIds = $this->getWishlistIds();
        $existingIndex = array_search($productId, $wishlistIds, true);
        if ($existingIndex === false) {
            $wishlistIds[] = $productId;
            $isFavorite = true;
        } else {
            array_splice($wishlistIds, $existingIndex, 1);
            $isFavorite = false;
        }
        $_SESSION['wishlist'] = $wishlistIds;

        if (!$isAjax) {
            $this->redirect('/shop/wishlist');
            return;
        }

        $this->respondWishlist([
            'success' => true,
            'is_favorite' => $isFavorite,
            'count' => count($wishlistIds),
        ]);
    }

    public function cart(): void
    {
        $this->redirect('/shop/index#cart');
    }

    public function productDetail(string $id): void
    {
        $product = (new Product())->findByIdWithCategory($id);
        if ($product === null || ($product['status'] ?? null) !== 'active') {
            http_response_code(404);
            $this->renderShop('shop/product_detail', [
                'csrfToken' => $this->csrfToken(),
                'imageCredits' => [],
                'imageUrls' => [],
                'pageTitle' => 'Không tìm thấy sản phẩm - Công ty TNHH Văn Toàn',
                'product' => null,
            ]);
            return;
        }

        $productModel = new Product();
        $this->renderShop('shop/product_detail', [
            'csrfToken' => $this->csrfToken(),
            'imageCredits' => $productModel->getImageAttributions($product),
            'imageUrls' => $productModel->getImages($product),
            'pageTitle' => (string) $product['name'] . ' - Công ty TNHH Văn Toàn',
            'product' => $product,
        ]);
    }

    public function checkout(): void
    {
        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $buyNow = $this->isBuyNowMode();
        if ($requestMethod === 'GET') {
            if ($this->getCheckoutCart($buyNow) === []) {
                if ($buyNow) {
                    $this->setNotice(false, 'Sản phẩm đặt mua nhanh không hợp lệ hoặc đã hết phiên.');
                    $this->redirect('/shop/index');
                    return;
                }
                $this->setNotice(false, 'Giỏ hàng đang trống.');
                $this->redirect('/shop/index#cart');
                return;
            }

            $this->renderCheckout();
            return;
        }

        if ($requestMethod !== 'POST') {
            header('Allow: GET, POST');
            http_response_code(405);
            $this->renderCheckout('Phương thức gửi yêu cầu không hợp lệ.');
            return;
        }

        $values = $this->checkoutFields();
        if (!$this->hasValidCsrfToken()) {
            $this->renderCheckout('Phiên đặt hàng đã hết hạn. Vui lòng thử lại.', $values);
            return;
        }

        $validationError = $this->validateCheckoutFields($values);
        if ($validationError !== null) {
            $this->renderCheckout($validationError, $values);
            return;
        }

        $cart = $this->getCheckoutCart($buyNow);
        if ($cart === []) {
            $error = $buyNow
                ? 'Sản phẩm đặt mua nhanh không hợp lệ hoặc đã hết phiên.'
                : 'Giỏ hàng đang trống.';
            $this->renderCheckout($error, $values);
            return;
        }
        ksort($cart, SORT_NUMERIC);

        $pdo = Database::getInstance()->getConnection();
        $receiptId = 0;
        $receiptCode = '';
        try {
            $pdo->beginTransaction();
            $products = [];
            $productLock = $pdo->prepare(
                'SELECT id, sku, name, unit, sale_price, stock_qty, status '
                . 'FROM products WHERE id = :product_id FOR UPDATE'
            );
            foreach ($cart as $productId => $quantity) {
                $productLock->execute(['product_id' => $productId]);
                $product = $productLock->fetch(PDO::FETCH_ASSOC);
                if ($product === false || $product['status'] !== 'active') {
                    throw new DomainException('Một sản phẩm trong giỏ không còn được bán.');
                }

                $availableQuantity = max(0, (int) $product['stock_qty']);
                if ($quantity > $availableQuantity) {
                    throw new DomainException(sprintf(
                        '%s chỉ còn %d sản phẩm. Vui lòng cập nhật lại giỏ hàng.',
                        (string) $product['name'],
                        $availableQuantity
                    ));
                }
                $products[(int) $productId] = $product;
            }

            $customerId = $this->findOrCreateCheckoutCustomer($pdo, $values);
            $receiptCode = 'PX-' . strtoupper(bin2hex(random_bytes(8)));
            $receiptInsert = $pdo->prepare(
                'INSERT INTO inventory_receipts '
                . '(code, type, partner_id, employee_id, total_amount, note, payment_status, paid_at) '
                . 'VALUES (:code, \'OUT\', :partner_id, NULL, 0, :note, \'pending\', NULL)'
            );
            $receiptInsert->execute([
                'code' => $receiptCode,
                'partner_id' => $customerId,
                'note' => $values['note'] !== '' ? $values['note'] : null,
            ]);
            $receiptId = (int) $pdo->lastInsertId();
            if ($receiptId < 1) {
                throw new RuntimeException('Không thể tạo phiếu xuất kho cho đơn hàng.');
            }

            $itemInsert = $pdo->prepare(
                'INSERT INTO inventory_receipt_items (receipt_id, product_id, qty, price, total) '
                . 'VALUES (:receipt_id, :product_id, :qty, :price, :total)'
            );
            $stockUpdate = $pdo->prepare(
                'UPDATE products SET stock_qty = stock_qty - :qty '
                . 'WHERE id = :product_id AND status = \'active\' AND stock_qty >= :required_qty'
            );
            foreach ($cart as $productId => $quantity) {
                $product = $products[(int) $productId];
                $price = (string) $product['sale_price'];
                $lineTotal = number_format((float) $price * $quantity, 2, '.', '');
                $stockUpdate->execute([
                    'qty' => $quantity,
                    'product_id' => $productId,
                    'required_qty' => $quantity,
                ]);
                if ($stockUpdate->rowCount() !== 1) {
                    throw new DomainException(
                        'Tồn kho vừa thay đổi. Vui lòng kiểm tra lại giỏ hàng trước khi đặt.'
                    );
                }

                $itemInsert->execute([
                    'receipt_id' => $receiptId,
                    'product_id' => $productId,
                    'qty' => $quantity,
                    'price' => $price,
                    'total' => $lineTotal,
                ]);
            }

            $totalQuery = $pdo->prepare(
                'SELECT COALESCE(SUM(total), 0) FROM inventory_receipt_items '
                . 'WHERE receipt_id = :receipt_id'
            );
            $totalQuery->execute(['receipt_id' => $receiptId]);
            $total = $totalQuery->fetchColumn();
            $receiptUpdate = $pdo->prepare(
                'UPDATE inventory_receipts SET total_amount = :total WHERE id = :receipt_id'
            );
            $receiptUpdate->execute([
                'total' => $total,
                'receipt_id' => $receiptId,
            ]);

            (new ActivityLog())->log(
                'receipt.create',
                sprintf('Khách đặt hàng, tạo phiếu xuất %s (#%d).', $receiptCode, $receiptId)
            );
            $pdo->commit();
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->renderCheckout($exception->getMessage(), $values);
            return;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        if ($buyNow) {
            unset($_SESSION['buy_now_item']);
        } else {
            unset($_SESSION['cart']);
        }
        $orderReceipts = $_SESSION['shop_order_receipts'] ?? [];
        if (!is_array($orderReceipts)) {
            $orderReceipts = [];
        }
        $orderReceipts[(string) $receiptId] = $receiptCode;
        $_SESSION['shop_order_receipts'] = array_slice($orderReceipts, -20, null, true);

        if ($this->isBrevoConfigured()) {
            try {
                $emailResult = $this->sendCheckoutEmail($receiptId);
            } catch (Throwable $exception) {
                error_log(sprintf(
                    'Checkout email failed for receipt #%d: %s',
                    $receiptId,
                    $exception->getMessage()
                ));
                $emailResult = [
                    'success' => false,
                    'message' => 'Đơn hàng đã tạo nhưng không gửi được email xác nhận.',
                ];
            }
        } else {
            $emailResult = [
                'success' => false,
                'message' => 'Đơn hàng đã tạo; email xác nhận chưa gửi vì Brevo chưa được cấu hình.',
            ];
        }
        $_SESSION['shop_order_email_notice'][(string) $receiptId] = $emailResult;

        if ($values['payment_method'] === 'vnpay') {
            $paymentUrl = $this->createVnpayPaymentUrl(
                (float) $total,
                $receiptCode
            );
            header('Location: ' . $paymentUrl, true, 303);
            exit;
        }

        $this->redirect('/shop/orderDetail/' . $receiptId);
    }

    public function orderDetail(string $id): void
    {
        if (!preg_match('/\A[1-9][0-9]*\z/', $id)) {
            $this->setNotice(false, 'Không tìm thấy đơn hàng.');
            $this->redirect('/shop/index');
            return;
        }

        $receipt = (new Receipt())->getByIdWithDetails($id);
        if ($receipt === null || $receipt['type'] !== 'OUT') {
            $this->setNotice(false, 'Không tìm thấy đơn hàng.');
            $this->redirect('/shop/index');
            return;
        }

        $emailNotices = $_SESSION['shop_order_email_notice'] ?? [];
        $emailNotice = is_array($emailNotices) ? ($emailNotices[$id] ?? null) : null;
        if (is_array($emailNotices)) {
            unset($_SESSION['shop_order_email_notice'][$id]);
        }
        $items = (new ReceiptItem())->getItemsByReceiptId($id);
        $sandboxPaymentUrl = rtrim(BASE_URL, '/') . '/shop/sandboxPay/'
            . rawurlencode((string) $receipt['id']);
        $paymentQrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data='
            . rawurlencode($sandboxPaymentUrl);

        $this->renderShop('shop/order_detail', [
            'emailNotice' => is_array($emailNotice) ? $emailNotice : null,
            'items' => $items,
            'notice' => $this->consumeShopNotice(),
            'receipt' => $receipt,
            'pageTitle' => 'Đơn hàng ' . (string) $receipt['code'] . ' - Công ty TNHH Văn Toàn',
            'paymentQrUrl' => $paymentQrUrl,
            'sandboxPaymentUrl' => $sandboxPaymentUrl,
        ]);
    }

    public function sandboxPay(string $id): void
    {
        if (!preg_match('/\A[1-9][0-9]*\z/', $id)) {
            $this->showNotFound();
            return;
        }

        $receipt = (new Receipt())->getByIdWithDetails($id);
        if ($receipt === null || $receipt['type'] !== 'OUT') {
            $this->showNotFound();
            return;
        }

        $this->renderShop('shop/sandbox_pay', [
            'csrfToken' => $this->csrfToken(),
            'pageTitle' => 'Thanh toán Sandbox - Công ty TNHH Văn Toàn',
            'receipt' => $receipt,
        ]);
    }

    public function sandboxConfirm(string $id): void
    {
        if (!preg_match('/\A[1-9][0-9]*\z/', $id)) {
            $this->showNotFound();
            return;
        }

        if (!$this->isPostRequest()) {
            http_response_code(405);
            header('Allow: POST');
            $this->setNotice(false, 'Phương thức gửi yêu cầu không hợp lệ.');
            $this->redirect('/shop/orderDetail/' . rawurlencode($id));
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            http_response_code(403);
            $this->setNotice(false, 'Yêu cầu không hợp lệ hoặc phiên đã hết hạn.');
            $this->redirect('/shop/orderDetail/' . rawurlencode($id));
            return;
        }

        $receiptModel = new Receipt();
        $receipt = $receiptModel->getByIdWithDetails($id);
        if ($receipt === null || $receipt['type'] !== 'OUT') {
            $this->showNotFound();
            return;
        }

        $userId = filter_var(
            $_SESSION['user_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $userId = $userId === false ? null : (int) $userId;

        try {
            $result = $receiptModel->confirmPayment($id, $userId);
        } catch (DomainException $exception) {
            $this->setNotice(false, $exception->getMessage());
            $this->redirect('/shop/orderDetail/' . rawurlencode($id));
            return;
        }

        if ($result === null) {
            $this->showNotFound();
            return;
        }

        $this->setNotice(
            $result,
            $result
                ? 'Thanh toán Sandbox thành công.'
                : 'Đơn hàng này đã được thanh toán trước đó.'
        );
        $this->redirect('/shop/orderDetail/' . rawurlencode($id));
    }

    public function orders(): void
    {
        $requestMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $input = $requestMethod === 'POST' ? $_POST : $_GET;
        $contactValue = $input['contact'] ?? '';
        $contact = is_string($contactValue) ? trim($contactValue) : '';
        $customerOrders = [];
        $searchError = $contactValue !== '' && !is_string($contactValue)
            ? 'Vui lòng nhập số điện thoại, email hoặc mã đơn hàng hợp lệ.'
            : null;
        $hasSearched = $contact !== '';

        if ($hasSearched && $searchError === null) {
            if (strlen($contact) > 190) {
                $searchError = 'Thông tin tra cứu không được vượt quá 190 ký tự.';
            } else {
                $pdo = Database::getInstance()->getConnection();
                $sql = 'SELECT inventory_receipts.id, inventory_receipts.code, '
                    . 'inventory_receipts.total_amount, inventory_receipts.payment_status, '
                    . 'inventory_receipts.created_at, customers.name AS partner_name, '
                    . 'customers.phone AS partner_phone, customers.email AS partner_email, '
                    . 'COALESCE(SUM(inventory_receipt_items.qty), 0) AS total_quantity '
                    . 'FROM inventory_receipts '
                    . 'INNER JOIN customers ON customers.id = inventory_receipts.partner_id '
                    . 'LEFT JOIN inventory_receipt_items '
                    . 'ON inventory_receipt_items.receipt_id = inventory_receipts.id '
                    . 'WHERE inventory_receipts.type = \'OUT\' AND ';

                if (preg_match('/\APX-[A-F0-9]{16}\z/', $contact) === 1) {
                    $sql .= 'inventory_receipts.code = :code ';
                    $parameters = ['code' => $contact];
                } elseif (filter_var($contact, FILTER_VALIDATE_EMAIL) !== false) {
                    $sql .= 'LOWER(customers.email) = LOWER(:email) ';
                    $parameters = ['email' => $contact];
                } elseif (preg_match('/\A[0-9+() .-]{1,30}\z/', $contact) === 1) {
                    $sql .= 'customers.phone = :phone ';
                    $parameters = ['phone' => $contact];
                } else {
                    $searchError = 'Vui lòng nhập số điện thoại, email hoặc mã đơn hàng hợp lệ.';
                    $parameters = [];
                }

                if ($searchError === null) {
                    $sql .= 'GROUP BY inventory_receipts.id, inventory_receipts.code, '
                        . 'inventory_receipts.total_amount, inventory_receipts.payment_status, '
                        . 'inventory_receipts.created_at, customers.name, customers.phone, customers.email '
                        . 'ORDER BY inventory_receipts.created_at DESC, inventory_receipts.id DESC';
                    $statement = $pdo->prepare($sql);
                    $statement->execute($parameters);
                    $customerOrders = $statement->fetchAll(PDO::FETCH_ASSOC);
                }
            }
        }

        $this->renderShop('shop/orders', [
            'contact' => $contact,
            'customerOrders' => $customerOrders,
            'hasSearched' => $hasSearched,
            'notice' => $this->consumeShopNotice(),
            'pageTitle' => 'Tra cứu đơn hàng - Công ty TNHH Văn Toàn',
            'searchError' => $searchError,
        ]);
    }

    public function track(): void
    {
        $codeValue = $_GET['code'] ?? '';
        $receiptCode = is_string($codeValue) ? trim($codeValue) : '';
        $receipt = null;
        $items = [];

        if ($receiptCode !== '') {
            if (preg_match('/\APX-[A-F0-9]{16}\z/', $receiptCode) !== 1) {
                $this->setNotice(false, 'Mã đơn hàng không hợp lệ.');
            } else {
                $query = Database::getInstance()->getConnection()->prepare(
                    'SELECT id FROM inventory_receipts WHERE code = :code AND type = \'OUT\' LIMIT 1'
                );
                $query->execute(['code' => $receiptCode]);
                $receiptId = $query->fetchColumn();
                if ($receiptId !== false) {
                    $receipt = (new Receipt())->getByIdWithDetails((int) $receiptId);
                    if ($receipt !== null) {
                        $items = (new ReceiptItem())->getItemsByReceiptId((int) $receiptId);
                    }
                } else {
                    $this->setNotice(false, 'Không tìm thấy đơn hàng với mã vừa nhập.');
                }
            }
        }

        $this->renderShop('shop/track', [
            'items' => $items,
            'notice' => $this->consumeShopNotice(),
            'pageTitle' => 'Tra cứu đơn hàng - Công ty TNHH Văn Toàn',
            'receipt' => $receipt,
            'receiptCode' => $receiptCode,
        ]);
    }

    public function payVnpay(string $code): void
    {
        if (preg_match('/\APX-[A-F0-9]{16}\z/', $code) !== 1) {
            $this->setNotice(false, 'Mã đơn hàng không hợp lệ.');
            $this->redirect('/shop/orders');
            return;
        }

        $pdo = Database::getInstance()->getConnection();
        $query = $pdo->prepare(
            'SELECT id, code, type, total_amount, payment_status '
            . 'FROM inventory_receipts WHERE code = :code LIMIT 1'
        );
        $query->execute(['code' => $code]);
        $receipt = $query->fetch(PDO::FETCH_ASSOC);
        if ($receipt === false || $receipt['type'] !== 'OUT') {
            $this->setNotice(false, 'Không tìm thấy đơn hàng.');
            $this->redirect('/shop/orders');
            return;
        }
        if ($receipt['payment_status'] !== 'pending') {
            $isPaid = $receipt['payment_status'] === 'paid';
            $this->setNotice(
                $isPaid,
                $isPaid
                    ? 'Đơn hàng này đã được thanh toán.'
                    : 'Đơn hàng này đã bị hủy; vui lòng tạo đơn hàng mới để thanh toán.'
            );
            $this->redirect('/shop/track?code=' . rawurlencode($code));
            return;
        }

        $paymentUrl = $this->createVnpayPaymentUrl(
            (float) $receipt['total_amount'],
            (string) $receipt['code']
        );
        header('Location: ' . $paymentUrl, true, 303);
        exit;
    }

    public function vnpayReturn(): void
    {
        $inputData = $_GET;
        if (!$this->hasValidVnpaySignature($inputData)) {
            $this->setNotice(false, 'Không thể xác thực kết quả thanh toán VNPay.');
            $this->redirect('/shop/orders');
            return;
        }

        $result = $this->processVnpayCallback($inputData);
        $receiptCode = $result['receipt']['code'] ?? null;
        if (is_string($receiptCode) && $receiptCode !== '') {
            $this->setNotice(
                (bool) $result['payment_success'],
                (string) $result['user_message']
            );
            $this->redirect('/shop/track?code=' . rawurlencode($receiptCode));
            return;
        }

        $this->setNotice(false, (string) $result['user_message']);
        $this->redirect('/shop/orders');
    }

    public function vnpayIpn(): void
    {
        $requestMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $inputData = $requestMethod === 'POST' ? $_POST : $_GET;
        if (!$this->hasValidVnpaySignature($inputData)) {
            $this->respondVnpayIpn('97', 'Invalid signature');
            return;
        }

        $result = $this->processVnpayCallback($inputData);
        $this->respondVnpayIpn((string) $result['response_code'], (string) $result['message']);
    }

    public function addToCart(): void
    {
        if (!$this->isPostRequest()) {
            $this->rejectMethod('POST');
            return;
        }
        $buyNow = $this->postString('action') === 'buy_now';
        if (!$this->hasValidCsrfToken()) {
            $this->setNotice(false, 'Phiên gửi biểu mẫu đã hết hạn. Vui lòng thử lại.');
            $this->redirectToShopFromPost();
            return;
        }

        $productId = $this->postString('product_id');
        $quantity = filter_var(
            $this->postString('qty'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if (!preg_match('/\A[1-9][0-9]*\z/', $productId) || $quantity === false) {
            $this->setNotice(false, 'Sản phẩm hoặc số lượng không hợp lệ.');
            $this->redirectToShopFromPost();
            return;
        }

        $product = (new Product())->findByIdWithCategory($productId);
        if ($product === null || $product['status'] !== 'active') {
            $this->setNotice(false, 'Sản phẩm không tồn tại hoặc hiện không được bán.');
            $this->redirectToShopFromPost();
            return;
        }

        $stockQuantity = max(0, (int) $product['stock_qty']);
        if ($stockQuantity < 1 || $quantity > $stockQuantity) {
            $this->setNotice(
                false,
                sprintf('Số lượng vượt quá tồn kho. Hiện chỉ còn %d sản phẩm.', $stockQuantity)
            );
            $this->redirectToShopFromPost();
            return;
        }

        if ($buyNow) {
            $_SESSION['buy_now_item'] = [
                'product_id' => (int) $productId,
                'quantity' => (int) $quantity,
            ];
            $this->setNotice(true, 'Sản phẩm đã sẵn sàng để đặt hàng nhanh.');
            $this->redirect('/shop/checkout?mode=buy_now');
            return;
        }

        $cart = $this->getCart();
        $currentQuantity = (int) ($cart[$productId] ?? 0);
        if ($currentQuantity + $quantity > $stockQuantity) {
            $this->setNotice(
                false,
                sprintf('Số lượng vượt quá tồn kho. Hiện chỉ còn %d sản phẩm.', $stockQuantity)
            );
            $this->redirectToShopFromPost();
            return;
        }

        $_SESSION['cart'][$productId] = $currentQuantity + $quantity;
        $this->setNotice(true, 'Đã thêm sản phẩm vào giỏ hàng.');
        $this->redirectToShopFromPost();
    }

    public function updateCart(): void
    {
        if (!$this->isPostRequest()) {
            $this->rejectMethod('POST');
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $this->setNotice(false, 'Phiên gửi biểu mẫu đã hết hạn. Vui lòng thử lại.');
            $this->redirect('/shop/index#cart');
            return;
        }

        $quantities = $_POST['quantities'] ?? null;
        if (!is_array($quantities)) {
            $this->setNotice(false, 'Danh sách số lượng giỏ hàng không hợp lệ.');
            $this->redirect('/shop/index#cart');
            return;
        }

        $this->getCart();
        $errors = [];
        $updated = false;
        foreach ($quantities as $productId => $rawQuantity) {
            $productId = (string) $productId;
            $quantity = is_string($rawQuantity)
                ? filter_var($rawQuantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]])
                : false;
            if (!preg_match('/\A[1-9][0-9]*\z/', $productId) || $quantity === false) {
                $errors[] = 'Một số sản phẩm có số lượng không hợp lệ.';
                continue;
            }

            if ($quantity === 0) {
                unset($_SESSION['cart'][$productId]);
                $updated = true;
                continue;
            }

            $product = (new Product())->findByIdWithCategory($productId);
            if ($product === null || $product['status'] !== 'active') {
                unset($_SESSION['cart'][$productId]);
                $errors[] = 'Sản phẩm không còn được bán và đã được xóa khỏi giỏ.';
                continue;
            }

            $stockQuantity = max(0, (int) $product['stock_qty']);
            if ($quantity > $stockQuantity) {
                $errors[] = sprintf(
                    '%s chỉ còn %d sản phẩm trong kho.',
                    (string) $product['name'],
                    $stockQuantity
                );
                continue;
            }

            $_SESSION['cart'][$productId] = $quantity;
            $updated = true;
        }

        if ($errors !== []) {
            $this->setNotice(false, implode(' ', $errors));
        } elseif ($updated) {
            $this->setNotice(true, 'Đã cập nhật giỏ hàng.');
        } else {
            $this->setNotice(false, 'Giỏ hàng chưa có thay đổi.');
        }
        $this->redirect('/shop/index#cart');
    }

    public function removeFromCart(string $productId): void
    {
        if (!$this->isPostRequest()) {
            $this->rejectMethod('POST');
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $this->setNotice(false, 'Phiên gửi biểu mẫu đã hết hạn. Vui lòng thử lại.');
            $this->redirect('/shop/index#cart');
            return;
        }
        if (!preg_match('/\A[1-9][0-9]*\z/', $productId)) {
            $this->setNotice(false, 'Mã sản phẩm không hợp lệ.');
            $this->redirect('/shop/index#cart');
            return;
        }

        $cart = $this->getCart();
        if (!array_key_exists($productId, $cart)) {
            $this->setNotice(false, 'Sản phẩm không có trong giỏ hàng.');
        } else {
            unset($_SESSION['cart'][$productId]);
            $this->setNotice(true, 'Đã xóa sản phẩm khỏi giỏ hàng.');
        }
        $this->redirect('/shop/index#cart');
    }

    private function checkoutFields(): array
    {
        return [
            'full_name' => trim($this->postString('full_name')),
            'phone' => trim($this->postString('phone')),
            'email' => trim($this->postString('email')),
            'address' => trim($this->postString('address')),
            'note' => trim($this->postString('note')),
            'payment_method' => trim($this->postString('payment_method')),
        ];
    }

    private function validateCheckoutFields(array $values): ?string
    {
        if (!in_array($values['payment_method'], ['vnpay', 'sandbox'], true)) {
            return 'Vui lòng chọn phương thức thanh toán hợp lệ.';
        }
        if (preg_match('/\A[^\r\n]{1,180}\z/u', $values['full_name']) !== 1) {
            return 'Họ tên là bắt buộc và không được vượt quá 180 ký tự.';
        }
        if (!preg_match('/\A[0-9+() .-]{1,30}\z/', $values['phone'])) {
            return 'Vui lòng nhập số điện thoại hợp lệ.';
        }
        if (
            strlen($values['email']) > 190
            || filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false
        ) {
            return 'Vui lòng nhập địa chỉ email hợp lệ.';
        }
        if ($values['address'] !== '' && preg_match('/\A[^\r\n]{1,255}\z/u', $values['address']) !== 1) {
            return 'Địa chỉ không được vượt quá 255 ký tự.';
        }
        if (preg_match('/\A.{0,5000}\z/us', $values['note']) !== 1) {
            return 'Ghi chú không được vượt quá 5000 ký tự.';
        }

        return null;
    }

    private function createVnpayPaymentUrl(float $totalAmount, string $receiptCode): string
    {
        foreach (['VNPAY_TMN_CODE', 'VNPAY_HASH_SECRET', 'VNPAY_URL', 'VNPAY_RETURN_URL'] as $name) {
            if (!defined($name) || constant($name) === '') {
                throw new RuntimeException('Cấu hình thanh toán VNPay chưa đầy đủ.');
            }
        }

        date_default_timezone_set('Asia/Ho_Chi_Minh');
        $remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $inputData = [
            'vnp_Version' => '2.1.0',
            'vnp_TmnCode' => VNPAY_TMN_CODE,
            'vnp_Amount' => ((int) round($totalAmount)) * 100,
            'vnp_Command' => 'pay',
            'vnp_CreateDate' => date('YmdHis'),
            'vnp_CurrCode' => 'VND',
            'vnp_IpAddr' => is_string($remoteAddress) ? $remoteAddress : '127.0.0.1',
            'vnp_Locale' => 'vn',
            'vnp_OrderInfo' => 'Thanh toan don hang ' . $receiptCode,
            'vnp_OrderType' => 'other',
            'vnp_ReturnUrl' => VNPAY_RETURN_URL,
            'vnp_TxnRef' => $receiptCode,
            'vnp_ExpireDate' => date('YmdHis', strtotime('+15 minutes')),
        ];
        ksort($inputData, SORT_STRING);
        $hashData = $this->encodeVnpayData($inputData);
        $secureHash = hash_hmac('sha512', $hashData, VNPAY_HASH_SECRET);

        return VNPAY_URL . '?' . $hashData . '&vnp_SecureHash=' . $secureHash;
    }

    private function hasValidVnpaySignature(array $inputData): bool
    {
        $secureHash = $inputData['vnp_SecureHash'] ?? null;
        if (
            !is_string($secureHash)
            || preg_match('/\A[a-f0-9]{128}\z/i', $secureHash) !== 1
            || !defined('VNPAY_HASH_SECRET')
            || VNPAY_HASH_SECRET === ''
        ) {
            return false;
        }

        unset($inputData['vnp_SecureHash'], $inputData['vnp_SecureHashType']);
        foreach ($inputData as $key => $value) {
            if (!is_string($key) || !is_string($value)) {
                return false;
            }
            if ($value === '') {
                unset($inputData[$key]);
            }
        }

        ksort($inputData, SORT_STRING);
        $calculatedHash = hash_hmac(
            'sha512',
            $this->encodeVnpayData($inputData),
            VNPAY_HASH_SECRET
        );

        return hash_equals(strtolower($secureHash), strtolower($calculatedHash));
    }

    private function encodeVnpayData(array $inputData): string
    {
        $parameters = [];
        foreach ($inputData as $key => $value) {
            if (!is_scalar($value)) {
                throw new RuntimeException('Tham số thanh toán VNPay không hợp lệ.');
            }
            $value = (string) $value;
            if ($value === '') {
                continue;
            }
            $parameters[] = urlencode((string) $key) . '=' . urlencode($value);
        }

        return implode('&', $parameters);
    }

    private function processVnpayCallback(array $inputData): array
    {
        $receiptCode = $inputData['vnp_TxnRef'] ?? null;
        $tmnCode = $inputData['vnp_TmnCode'] ?? null;
        $amount = $inputData['vnp_Amount'] ?? null;
        if (
            !is_string($receiptCode)
            || preg_match('/\APX-[A-F0-9]{16}\z/', $receiptCode) !== 1
            || !is_string($tmnCode)
            || !defined('VNPAY_TMN_CODE')
            || $tmnCode !== VNPAY_TMN_CODE
        ) {
            return [
                'message' => 'Invalid order reference',
                'payment_success' => false,
                'receipt' => null,
                'response_code' => '01',
                'user_message' => 'Không tìm thấy đơn hàng hợp lệ trong kết quả thanh toán.',
            ];
        }
        if (!is_string($amount) || preg_match('/\A[0-9]+\z/', $amount) !== 1) {
            return [
                'message' => 'Invalid amount',
                'payment_success' => false,
                'receipt' => null,
                'response_code' => '04',
                'user_message' => 'Số tiền thanh toán VNPay không hợp lệ.',
            ];
        }

        $pdo = Database::getInstance()->getConnection();
        $pdo->beginTransaction();
        try {
            $receiptQuery = $pdo->prepare(
                'SELECT id, code, type, total_amount, payment_status '
                . 'FROM inventory_receipts WHERE code = :code LIMIT 1 FOR UPDATE'
            );
            $receiptQuery->execute(['code' => $receiptCode]);
            $receipt = $receiptQuery->fetch(PDO::FETCH_ASSOC);
            if ($receipt === false || $receipt['type'] !== 'OUT') {
                $pdo->rollBack();
                return [
                    'message' => 'Order not found',
                    'payment_success' => false,
                    'receipt' => null,
                    'response_code' => '01',
                    'user_message' => 'Không tìm thấy đơn hàng với mã vừa nhận.',
                ];
            }

            $expectedAmount = ((int) round((float) $receipt['total_amount'])) * 100;
            if ((int) $amount !== $expectedAmount || (string) $expectedAmount !== $amount) {
                $pdo->rollBack();
                return [
                    'message' => 'Invalid amount',
                    'payment_success' => false,
                    'receipt' => $receipt,
                    'response_code' => '04',
                    'user_message' => 'Số tiền VNPay không khớp với tổng tiền đơn hàng.',
                ];
            }

            $isSuccessful = ($inputData['vnp_ResponseCode'] ?? '') === '00'
                && ($inputData['vnp_TransactionStatus'] ?? '') === '00';
            if (!$isSuccessful) {
                $wasPending = $receipt['payment_status'] === 'pending';
                if ($wasPending) {
                    $cancelReceipt = $pdo->prepare(
                        "UPDATE inventory_receipts SET payment_status = 'cancelled' "
                        . "WHERE id = :receipt_id AND payment_status = 'pending'"
                    );
                    $cancelReceipt->execute(['receipt_id' => $receipt['id']]);
                    if ($cancelReceipt->rowCount() !== 1) {
                        throw new RuntimeException('Không thể hủy đơn hàng sau khi thanh toán thất bại.');
                    }

                    $receiptItems = $pdo->prepare(
                        'SELECT product_id, qty FROM inventory_receipt_items '
                        . 'WHERE receipt_id = :receipt_id ORDER BY product_id ASC FOR UPDATE'
                    );
                    $receiptItems->execute(['receipt_id' => $receipt['id']]);
                    $restoreStock = $pdo->prepare(
                        'UPDATE products SET stock_qty = stock_qty + :qty WHERE id = :product_id'
                    );
                    while ($item = $receiptItems->fetch(PDO::FETCH_ASSOC)) {
                        $restoreStock->execute([
                            'qty' => $item['qty'],
                            'product_id' => $item['product_id'],
                        ]);
                        if ($restoreStock->rowCount() !== 1) {
                            throw new RuntimeException('Không thể hoàn lại tồn kho cho đơn hàng.');
                        }
                    }

                    (new ActivityLog())->log(
                        'receipt.stock.restore',
                        sprintf(
                            'Hủy phiếu xuất %s (#%d) do thanh toán VNPay thất bại; đã hoàn lại tồn kho.',
                            $receipt['code'],
                            $receipt['id']
                        )
                    );
                    $receipt['payment_status'] = 'cancelled';
                }

                $pdo->commit();
                $responseCode = (string) ($inputData['vnp_ResponseCode'] ?? '');
                $alreadyPaid = $receipt['payment_status'] === 'paid';
                if ($alreadyPaid) {
                    $userMessage = 'Đơn hàng đã được thanh toán thành công.';
                } elseif (!$wasPending) {
                    $userMessage = 'Đơn hàng đã được hủy trước đó; tồn kho không được hoàn lại lần nữa.';
                } elseif ($responseCode === '24') {
                    $userMessage = 'Bạn đã hủy thanh toán. Đơn hàng đã được hủy và tồn kho đã hoàn lại.';
                } else {
                    $userMessage = sprintf(
                        'Thanh toán VNPay không thành công (mã %s). Đơn hàng đã được hủy và tồn kho đã hoàn lại.',
                        $responseCode !== '' ? $responseCode : 'không xác định'
                    );
                }

                return [
                    'message' => 'Confirm Success',
                    'payment_success' => $alreadyPaid,
                    'receipt' => $receipt,
                    'response_code' => '00',
                    'user_message' => $userMessage,
                ];
            }

            $transactionNumber = $inputData['vnp_TransactionNo'] ?? null;
            if (!is_string($transactionNumber) || trim($transactionNumber) === '') {
                $pdo->rollBack();
                return [
                    'message' => 'Missing transaction number',
                    'payment_success' => false,
                    'receipt' => $receipt,
                    'response_code' => '99',
                    'user_message' => 'VNPay chưa trả về mã giao dịch. Vui lòng kiểm tra lại trạng thái đơn hàng.',
                ];
            }
            $transactionNumber = substr(trim($transactionNumber), 0, 100);

            if ($receipt['payment_status'] === 'cancelled') {
                (new ActivityLog())->log(
                    'receipt.payment.late_success',
                    sprintf(
                        'Nhận kết quả VNPay thành công cho phiếu đã hủy %s (#%d), mã giao dịch %s; cần đối soát.',
                        $receiptCode,
                        $receipt['id'],
                        $transactionNumber
                    )
                );
                $pdo->commit();

                return [
                    'message' => 'Confirm Success',
                    'payment_success' => false,
                    'receipt' => $receipt,
                    'response_code' => '00',
                    'user_message' => 'Đơn hàng đã bị hủy. Vui lòng liên hệ cửa hàng để kiểm tra giao dịch thanh toán.',
                ];
            }

            if ($receipt['payment_status'] !== 'paid') {
                $description = sprintf(
                    'Thanh toán VNPay phiếu xuất kho %s, mã giao dịch %s',
                    $receiptCode,
                    $transactionNumber
                );
                $transactionInsert = $pdo->prepare(
                    'INSERT INTO transactions '
                    . '(code, type, category, description, amount, ref_type, ref_id, '
                    . 'payment_method, note, created_by, trans_date) '
                    . 'VALUES (:code, :type, \'Bán hàng\', :description, :amount, '
                    . '\'inventory_receipt\', :receipt_id, \'Chuyển khoản\', :note, NULL, CURRENT_DATE)'
                );
                $transactionInsert->execute([
                    'code' => 'TC-' . strtoupper(bin2hex(random_bytes(8))),
                    'type' => Transaction::TYPE_INCOME,
                    'description' => $description,
                    'amount' => $receipt['total_amount'],
                    'receipt_id' => $receipt['id'],
                    'note' => 'Phiếu xuất kho ' . $receiptCode . '; mã giao dịch VNPay ' . $transactionNumber,
                ]);

                $receiptUpdate = $pdo->prepare(
                    'UPDATE inventory_receipts SET payment_status = \'paid\', paid_at = CURRENT_TIMESTAMP '
                    . 'WHERE id = :receipt_id AND payment_status <> \'paid\''
                );
                $receiptUpdate->execute(['receipt_id' => $receipt['id']]);
                if ($receiptUpdate->rowCount() !== 1) {
                    throw new RuntimeException('Không thể cập nhật trạng thái thanh toán đơn hàng.');
                }
                $receipt['payment_status'] = 'paid';
            }

            $pdo->commit();
            return [
                'message' => 'Confirm Success',
                'payment_success' => true,
                'receipt' => $receipt,
                'response_code' => '00',
                'user_message' => 'Thanh toán VNPay thành công! Đơn hàng đã được xác nhận.',
            ];
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function respondVnpayIpn(string $responseCode, string $message): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(
            ['RspCode' => $responseCode, 'Message' => $message],
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );
    }

    private function renderCheckout(?string $error = null, array $values = []): void
    {
        $buyNow = $this->isBuyNowMode();
        $cartItems = $this->getCartItems($buyNow);
        $cartTotal = 0.0;
        $cartQuantity = 0;
        foreach ($cartItems as $item) {
            $cartQuantity += $item['quantity'];
            $cartTotal += $item['quantity'] * (float) $item['product']['sale_price'];
        }

        $notice = $_SESSION['shop_notice'] ?? null;
        unset($_SESSION['shop_notice']);
        $values = array_replace([
            'full_name' => '',
            'phone' => '',
            'email' => '',
            'address' => '',
            'note' => '',
            'payment_method' => 'vnpay',
        ], $values);
        $this->renderShop('shop/checkout', [
            'cartItems' => $cartItems,
            'cartQuantity' => $cartQuantity,
            'cartTotal' => $cartTotal,
            'csrfToken' => $this->csrfToken(),
            'error' => $error,
            'notice' => is_array($notice) ? $notice : null,
            'pageTitle' => ($buyNow ? 'Đặt hàng nhanh' : 'Giỏ hàng & Đặt hàng')
                . ' - Công ty TNHH Văn Toàn',
            'buyNow' => $buyNow,
            'values' => $values,
        ]);
    }

    private function findOrCreateCheckoutCustomer(PDO $pdo, array $values): int
    {
        $customerQuery = $pdo->prepare(
            'SELECT id FROM customers '
            . 'WHERE phone = :phone_match OR email = :email_match '
            . 'ORDER BY CASE WHEN phone = :phone_priority THEN 0 ELSE 1 END, id ASC '
            . 'LIMIT 1 FOR UPDATE'
        );
        $customerQuery->execute([
            'phone_match' => $values['phone'],
            'email_match' => $values['email'],
            'phone_priority' => $values['phone'],
        ]);
        $customerId = $customerQuery->fetchColumn();

        if ($customerId !== false) {
            $updateCustomer = $pdo->prepare(
                'UPDATE customers SET name = :name, phone = :phone, email = :email, '
                . 'address = :address, type = \'individual\' '
                . 'WHERE id = :customer_id'
            );
            $updateCustomer->execute([
                'name' => $values['full_name'],
                'phone' => $values['phone'],
                'email' => $values['email'],
                'address' => $values['address'] !== '' ? $values['address'] : null,
                'customer_id' => $customerId,
            ]);

            return (int) $customerId;
        }

        $insertCustomer = $pdo->prepare(
            'INSERT INTO customers (code, name, phone, email, address, type) '
            . 'VALUES (:code, :name, :phone, :email, :address, \'individual\')'
        );
        $insertCustomer->execute([
            'code' => 'KH-' . strtoupper(bin2hex(random_bytes(8))),
            'name' => $values['full_name'],
            'phone' => $values['phone'],
            'email' => $values['email'],
            'address' => $values['address'] !== '' ? $values['address'] : null,
        ]);
        $customerId = (int) $pdo->lastInsertId();
        if ($customerId < 1) {
            throw new RuntimeException('Không thể tạo hồ sơ khách hàng.');
        }

        return $customerId;
    }

    private function sendCheckoutEmail(int $receiptId): array
    {
        $receipt = (new Receipt())->getByIdWithDetails($receiptId);
        if ($receipt === null) {
            throw new RuntimeException('Không tìm thấy phiếu xuất để gửi email.');
        }
        $items = (new ReceiptItem())->getItemsByReceiptId($receiptId);
        $escape = static fn (mixed $value): string => htmlspecialchars(
            (string) ($value ?? ''),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $orderUrl = rtrim(BASE_URL, '/') . '/shop/orderDetail/' . rawurlencode((string) $receiptId);
        $contractUrl = rtrim(BASE_URL, '/') . '/receipt/contract/' . rawurlencode((string) $receiptId);
        $trackUrl = rtrim(BASE_URL, '/') . '/shop/track?code='
            . rawurlencode((string) $receipt['code']);

        $itemRows = '';
        foreach ($items as $index => $item) {
            $itemRows .= '<tr><td style="padding:8px;border:1px solid #dee2e6;">'
                . ($index + 1) . '</td><td style="padding:8px;border:1px solid #dee2e6;">'
                . $escape($item['product_name']) . '</td><td style="padding:8px;border:1px solid #dee2e6;'
                . 'text-align:right;">' . number_format((int) $item['qty'], 0, ',', '.') . '</td>'
                . '<td style="padding:8px;border:1px solid #dee2e6;text-align:right;">'
                . $escape(\App\Core\CurrencyFormatter::format($item['total'])) . ' ₫</td></tr>';
        }

        $contractLink = (
            (int) $receipt['total_quantity'] >= 10
            || (float) $receipt['total_amount'] >= 50000000
        )
            ? '<p><a href="' . $escape($contractUrl) . '">Xem hợp đồng</a></p>'
            : '';
        $htmlContent = '<!doctype html><html lang="vi"><head><meta charset="utf-8"></head>'
            . '<body style="font-family:Arial,sans-serif;background:#FAF8F2;padding:24px;color:#24312e;">'
            . '<div style="max-width:680px;margin:auto;background:#fff;padding:28px;border-radius:8px;">'
            . '<h1 style="color:#0F4C45;">Cảm ơn quý khách đã đặt hàng</h1>'
            . '<p>Xin chào ' . $escape($receipt['partner_name']) . ',</p>'
            . '<p>Mã phiếu: <strong>' . $escape($receipt['code']) . '</strong></p>'
            . '<table style="width:100%;border-collapse:collapse;"><thead><tr>'
            . '<th style="padding:8px;border:1px solid #dee2e6;">STT</th>'
            . '<th style="padding:8px;border:1px solid #dee2e6;text-align:left;">Sản phẩm</th>'
            . '<th style="padding:8px;border:1px solid #dee2e6;">SL</th>'
            . '<th style="padding:8px;border:1px solid #dee2e6;">Thành tiền</th>'
            . '</tr></thead><tbody>' . $itemRows . '</tbody>'
            . '<tfoot><tr><th colspan="3" style="padding:8px;text-align:right;">Tổng thanh toán</th>'
            . '<th style="padding:8px;text-align:right;">'
            . $escape(\App\Core\CurrencyFormatter::format($receipt['total_amount'])) . ' ₫'
            . '</th></tr></tfoot></table>'
            . '<h2 style="font-size:18px;color:#0F4C45;">Thông tin thanh toán</h2>'
            . '<p>Đơn hàng đang chờ thanh toán. Mở trang tra cứu để xem trạng thái hoặc thanh toán lại.</p>'
            . '<p><a href="' . $escape($orderUrl) . '">Xem hóa đơn và chi tiết đơn hàng</a></p>'
            . $contractLink
            . '<p><a href="' . $escape($trackUrl) . '">Tra cứu đơn hàng và tiếp tục thanh toán</a></p>'
            . '<p>Trân trọng,<br>' . $escape(MAIL_FROM_NAME) . '</p></div></body></html>';

        $result = (new MailService())->sendEmail(
            (string) $receipt['partner_email'],
            (string) $receipt['partner_name'],
            'Xác nhận đơn hàng ' . (string) $receipt['code'] . ' - Công ty TNHH Văn Toàn',
            $htmlContent
        );

        try {
            (new ActivityLog())->log(
                'receipt.send_email',
                sprintf(
                    'Gửi email đơn hàng %s (#%d) tới khách hàng: %s.',
                    (string) $receipt['code'],
                    $receiptId,
                    $result['success'] ? 'thành công' : 'thất bại'
                )
            );
        } catch (Throwable $exception) {
            error_log(sprintf(
                'Could not log checkout email for receipt #%d: %s',
                $receiptId,
                $exception->getMessage()
            ));
        }

        return $result;
    }

    private function isBrevoConfigured(): bool
    {
        return defined('BREVO_API_KEY')
            && BREVO_API_KEY !== ''
            && BREVO_API_KEY !== 'DIEN_API_KEY_BREVO_CUA_BAN_VAO_DAY';
    }

    private function findStoreProducts(
        ?int $categoryId,
        string $search,
        string $sort,
        int $page
    ): array
    {
        $perPage = 12;
        $where = ['products.status = :status'];
        $parameters = ['status' => 'active'];
        if ($categoryId !== null) {
            $where[] = 'products.category_id = :category_id';
            $parameters['category_id'] = $categoryId;
        }
        if ($search !== '') {
            $where[] = '(products.name LIKE :name_search OR products.sku LIKE :sku_search)';
            $searchPattern = '%' . $search . '%';
            $parameters['name_search'] = $searchPattern;
            $parameters['sku_search'] = $searchPattern;
        }

        $connection = Database::getInstance()->getConnection();
        $whereSql = ' WHERE ' . implode(' AND ', $where);
        $countStatement = $connection->prepare(
            'SELECT COUNT(*) FROM products' . $whereSql
        );
        foreach ($parameters as $name => $value) {
            $countStatement->bindValue(
                ':' . $name,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }
        $countStatement->execute();
        $totalRecords = (int) $countStatement->fetchColumn();
        $totalPages = max(1, (int) ceil($totalRecords / $perPage));
        $currentPage = min(max(1, $page), $totalPages);
        $offset = ($currentPage - 1) * $perPage;
        $orderBy = match ($sort) {
            'price_asc' => 'products.sale_price ASC, products.id ASC',
            'price_desc' => 'products.sale_price DESC, products.id ASC',
            'name_asc' => 'products.name ASC, products.id ASC',
            default => 'products.name ASC, products.id ASC',
        };
        $statement = $connection->prepare(
            'SELECT products.id, products.sku, products.name, products.category_id, '
            . 'products.sale_price, products.stock_qty, products.image_1, products.image_2, '
            . 'products.image_3, products.image_4, categories.name AS category_name '
            . 'FROM products '
            . 'LEFT JOIN categories ON categories.id = products.category_id '
            . $whereSql
            . ' ORDER BY ' . $orderBy
            . ' LIMIT :pagination_limit OFFSET :pagination_offset'
        );
        foreach ($parameters as $name => $value) {
            $statement->bindValue(
                ':' . $name,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }
        $statement->bindValue(':pagination_limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':pagination_offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'products' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'pagination' => [
                'current_page' => $currentPage,
                'total_pages' => $totalPages,
                'total_records' => $totalRecords,
                'per_page' => $perPage,
            ],
        ];
    }

    private function isBuyNowMode(): bool
    {
        return ($_GET['mode'] ?? null) === 'buy_now'
            || ($_POST['mode'] ?? null) === 'buy_now';
    }

    private function getCheckoutCart(bool $buyNow): array
    {
        if (!$buyNow) {
            return $this->getCart();
        }

        $item = $_SESSION['buy_now_item'] ?? null;
        if (!is_array($item)) {
            unset($_SESSION['buy_now_item']);
            return [];
        }

        $productId = filter_var(
            $item['product_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $quantity = filter_var(
            $item['quantity'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($productId === false || $quantity === false) {
            unset($_SESSION['buy_now_item']);
            return [];
        }

        return [$productId => $quantity];
    }

    private function getCartItems(bool $buyNow = false): array
    {
        $cart = $this->getCheckoutCart($buyNow);
        $productModel = new Product();
        $items = [];

        foreach ($cart as $productId => $quantity) {
            $product = $productModel->findByIdWithCategory((string) $productId);
            if ($product === null) {
                if ($buyNow) {
                    unset($_SESSION['buy_now_item']);
                    $this->setNotice(false, 'Sản phẩm đặt mua nhanh không còn tồn tại.');
                } else {
                    unset($_SESSION['cart'][$productId]);
                    $this->setNotice(false, 'Một sản phẩm không còn tồn tại và đã được xóa khỏi giỏ.');
                }
                continue;
            }

            $items[] = [
                'product' => $product,
                'quantity' => $quantity,
            ];
        }

        return $items;
    }

    private function getWishlistIds(): array
    {
        $storedWishlist = $_SESSION['wishlist'] ?? [];
        if (!is_array($storedWishlist)) {
            $_SESSION['wishlist'] = [];
            return [];
        }

        $wishlistIds = [];
        foreach ($storedWishlist as $storedId) {
            if (!is_int($storedId) && !is_string($storedId)) {
                continue;
            }
            $productId = filter_var(
                $storedId,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            if ($productId !== false) {
                $wishlistIds[] = (int) $productId;
            }
        }

        $wishlistIds = array_values(array_unique($wishlistIds));
        $_SESSION['wishlist'] = $wishlistIds;

        return $wishlistIds;
    }

    private function failWishlistRequest(string $message, bool $isAjax, int $status): void
    {
        if ($isAjax) {
            $this->respondWishlist([
                'success' => false,
                'message' => $message,
                'count' => count($this->getWishlistIds()),
            ], $status);
            return;
        }

        $this->setNotice(false, $message);
        $this->redirect('/shop/wishlist');
    }

    private function respondWishlist(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function getCart(): array
    {
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        foreach ($_SESSION['cart'] as $productId => $quantity) {
            if (
                !preg_match('/\A[1-9][0-9]*\z/', (string) $productId)
                || !is_int($quantity)
                || $quantity < 1
            ) {
                unset($_SESSION['cart'][$productId]);
            }
        }

        return $_SESSION['cart'];
    }

    private function requestedCategoryId(): ?int
    {
        $rawCategoryId = $_GET['category_id'] ?? null;
        if (!is_string($rawCategoryId) || $rawCategoryId === '') {
            return null;
        }

        $categoryId = filter_var(
            $rawCategoryId,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        return $categoryId === false ? null : $categoryId;
    }

    private function requestedSearch(): string
    {
        $search = $_GET['q'] ?? $_GET['search'] ?? '';
        return is_string($search) ? $this->normalizeSearch($search) : '';
    }

    private function requestedSort(): string
    {
        $sort = $_GET['sort'] ?? '';
        if (!is_string($sort)) {
            return '';
        }

        return in_array($sort, ['price_asc', 'price_desc', 'name_asc'], true)
            ? $sort
            : '';
    }

    private function redirectToShopFromPost(): void
    {
        $categoryId = filter_var(
            $this->postString('category_id'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $search = $this->normalizeSearch($this->postString('search'));
        $parameters = [];
        if ($categoryId !== false) {
            $parameters['category_id'] = $categoryId;
        }
        if ($search !== '') {
            $parameters['search'] = $search;
        }

        $url = '/shop/index';
        if ($parameters !== []) {
            $url .= '?' . http_build_query($parameters);
        }
        $this->redirect($url);
    }

    private function normalizeSearch(string $search): string
    {
        if (preg_match('/\A.{0,120}/us', trim($search), $matches) !== 1) {
            return '';
        }

        return $matches[0];
    }

    private function setNotice(bool $success, string $message): void
    {
        $_SESSION['shop_notice'] = [
            'success' => $success,
            'message' => $message,
        ];
    }

    private function consumeShopNotice(): ?array
    {
        $notice = $_SESSION['shop_notice'] ?? null;
        unset($_SESSION['shop_notice']);

        return is_array($notice) ? $notice : null;
    }

    private function isPostRequest(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    private function hasValidCsrfToken(): bool
    {
        $sessionToken = $_SESSION['shop_csrf_token'] ?? null;
        $submittedToken = $_POST['csrf_token'] ?? null;

        return is_string($sessionToken)
            && is_string($submittedToken)
            && $sessionToken !== ''
            && hash_equals($sessionToken, $submittedToken);
    }

    private function csrfToken(): string
    {
        $token = $_SESSION['shop_csrf_token'] ?? null;
        if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            $token = bin2hex(random_bytes(32));
            $_SESSION['shop_csrf_token'] = $token;
        }

        return $token;
    }

    private function postString(string $field): string
    {
        $value = $_POST[$field] ?? '';

        return is_string($value) ? $value : '';
    }

    private function rejectMethod(string $method): void
    {
        header('Allow: ' . $method);
        http_response_code(405);
        $this->index();
    }
}
