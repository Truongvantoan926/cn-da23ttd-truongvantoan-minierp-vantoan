<?php
$escape = static fn (mixed $value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
?>
<main class="container-fluid px-3 px-lg-5 py-4 py-lg-5 shop-wishlist-page">
    <section class="mx-auto" style="max-width: 1440px;">
        <div class="shop-subpage-navigation">
            <a class="shop-return-link" href="<?= BASE_URL ?>/shop/index">
                ← Quay lại danh sách sản phẩm
            </a>
            <?php
            $hideProductsLink = true;
            require __DIR__ . '/_quick_nav.php';
            unset($hideProductsLink);
            ?>
        </div>
        <?php if (isset($notice['message']) && is_string($notice['message'])): ?>
            <div class="alert <?= !empty($notice['success']) ? 'alert-success' : 'alert-warning' ?>" role="status">
                <?= $escape($notice['message']) ?>
            </div>
        <?php endif; ?>

        <div class="mb-4">
            <h1 class="h2 fw-bold mb-1" style="color:#0F4C45;">Yêu thích</h1>
            <p class="text-secondary mb-0">Những sản phẩm bạn đã lưu để xem lại sau.</p>
        </div>

        <?php require __DIR__ . '/_product_grid.php'; ?>
    </section>
</main>
