<?php
$pageTitle = isset($pageTitle) && is_string($pageTitle) ? $pageTitle : 'Công ty TNHH Văn Toàn';
$shopCart = $_SESSION['cart'] ?? [];
$cartQuantity = 0;
if (is_array($shopCart)) {
    foreach ($shopCart as $quantity) {
        if (is_int($quantity) && $quantity > 0) {
            $cartQuantity += $quantity;
        }
    }
}
$shopWishlist = $_SESSION['wishlist'] ?? [];
$wishlistCount = is_array($shopWishlist) ? count($shopWishlist) : 0;
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$currentShopAction = is_string($requestPath)
    ? strtolower(basename(rtrim($requestPath, '/')))
    : '';
$shopNavActive = static fn (string $action): string =>
    $currentShopAction === $action ? ' active' : '';
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/custom-theme.css?v=20261230-1">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
</head>
<body class="shop-body">
<header class="shop-header py-2">
    <div class="container shop-header-inner d-flex align-items-center justify-content-between gap-3">
        <a class="shop-brand d-inline-flex align-items-center gap-2" href="<?= BASE_URL ?>/shop/index">
            <?php
            $brandVariant = 'dark';
            $brandContext = 'navbar';
            require dirname(__DIR__) . '/partials/brand_logo.php';
            unset($brandVariant, $brandContext);
            ?>
        </a>
        <nav class="d-flex align-items-center" aria-label="Điều hướng cửa hàng">
            <a
                class="shop-nav-link header-nav-pill<?= $shopNavActive('orders') ?>"
                href="<?= BASE_URL ?>/shop/orders"
            >
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false">
                    <circle cx="11" cy="11" r="6.5"></circle>
                    <path d="m16 16 4 4"></path>
                </svg>
                <span>Tra cứu đơn hàng</span>
            </a>
            <a class="shop-nav-link header-nav-pill" href="<?= BASE_URL ?>/auth/login">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false">
                    <circle cx="12" cy="8" r="3.5"></circle>
                    <path d="M5 20c.7-3.5 3.2-5.3 7-5.3s6.3 1.8 7 5.3"></path>
                </svg>
                <span>Đăng nhập nội bộ</span>
            </a>
        </nav>
    </div>
</header>
