<nav class="shop-quick-nav" aria-label="Điều hướng nhanh cửa hàng">
    <?php if (empty($hideProductsLink)): ?>
        <a class="shop-quick-link<?= $shopNavActive('index') ?>" href="<?= BASE_URL ?>/shop/index">
            Sản phẩm
        </a>
    <?php endif; ?>
    <a class="shop-quick-link<?= $shopNavActive('about') ?>" href="<?= BASE_URL ?>/shop/about">
        Giới thiệu
    </a>
    <a class="shop-quick-link<?= $shopNavActive('wishlist') ?>" href="<?= BASE_URL ?>/shop/wishlist">
        <span>Yêu thích (<span id="wishlist-count"><?= (int) $wishlistCount ?></span>)</span>
    </a>
    <a class="shop-quick-link shop-quick-link-cart<?= $shopNavActive('checkout') ?>" href="<?= BASE_URL ?>/shop/checkout">
        Giỏ hàng (<?= (int) $cartQuantity ?>)
    </a>
</nav>
