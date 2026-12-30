<?php
$escape = static fn (mixed $value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
?>
<main class="container-fluid px-3 px-lg-5 py-4 py-lg-5">
    <section class="mx-auto" style="max-width: 1280px;">
        <div class="shop-subpage-navigation">
            <a class="shop-return-link" href="<?= BASE_URL ?>/shop/index">
                ← Quay lại danh sách sản phẩm
            </a>
        </div>
        <?php if ($product === null): ?>
            <div class="alert alert-warning">Sản phẩm không tồn tại hoặc hiện không được kinh doanh.</div>
        <?php else: ?>
            <?php $stockQuantity = max(0, (int) $product['stock_qty']); ?>
            <div class="row g-4 shop-product-detail-layout">
                <section class="col-lg-7" aria-label="Bộ sưu tập hình ảnh sản phẩm">
                    <div class="card border-0 shadow-sm p-3 shop-product-detail-card">
                        <div class="shop-detail-main-wrap">
                            <img
                                id="shop-product-main-image"
                                class="shop-detail-main"
                                src="<?= $escape($imageUrls[0]) ?>"
                                alt="<?= $escape($product['name']) ?>"
                            >
                        </div>
                        <div class="d-flex justify-content-center flex-wrap gap-2 mt-3" role="group" aria-label="Chọn ảnh sản phẩm">
                            <?php foreach ($imageUrls as $index => $imageUrl): ?>
                                <button
                                    class="shop-detail-thumb-button rounded<?= $index === 0 ? ' active' : '' ?>"
                                    type="button"
                                    data-shop-thumbnail
                                    data-image-src="<?= $escape($imageUrl) ?>"
                                    aria-label="Xem ảnh sản phẩm <?= $index + 1 ?>"
                                    aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"
                                >
                                    <img src="<?= $escape($imageUrl) ?>" alt="">
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <?php foreach ($imageCredits as $credit): ?>
                            <div class="small text-secondary mt-2">
                                Ảnh <?= $escape($credit['slot'] ?? '') ?>:
                                <a href="<?= $escape($credit['source_url'] ?? '') ?>" target="_blank" rel="noopener noreferrer">
                                    <?= $escape($credit['title'] ?? 'Wikimedia Commons') ?>
                                </a>
                                — <?= $escape($credit['artist'] ?? '') ?>,
                                <a href="<?= $escape($credit['license_url'] ?? '') ?>" target="_blank" rel="noopener noreferrer">
                                    <?= $escape($credit['license'] ?? '') ?>
                                </a>
                                (<?= $escape($credit['changes'] ?? 'nguyên bản') ?>)
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="col-lg-5" aria-label="Thông tin sản phẩm">
                    <div class="card border-0 shadow-sm h-100 shop-product-detail-card">
                        <div class="card-body p-4">
                            <div class="small text-secondary mb-2">
                                <?= $escape($product['category_name'] ?? 'Chưa phân loại') ?>
                            </div>
                            <h1 class="h3 fw-bold mb-2" style="color:#0F4C45;">
                                <?= $escape($product['name']) ?>
                            </h1>
                            <div class="text-secondary mb-3">Mã SKU: <?= $escape($product['sku']) ?></div>
                            <div class="h4 fw-bold mb-3" style="color:#0F4C45;">
                                <?= \App\Core\CurrencyFormatter::format($product['sale_price']) ?> ₫
                            </div>
                            <p class="mb-4">Còn: <?= $stockQuantity ?> sản phẩm</p>

                            <form action="<?= BASE_URL ?>/shop/addToCart" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <div class="mb-3">
                                    <label class="form-label" for="shop-detail-quantity">Số lượng</label>
                                    <input
                                        class="form-control"
                                        id="shop-detail-quantity"
                                        type="number"
                                        name="qty"
                                        value="1"
                                        min="1"
                                        max="<?= $stockQuantity ?>"
                                        <?= $stockQuantity < 1 ? 'disabled' : '' ?>
                                    >
                                </div>
                                <div class="shop-product-detail-actions">
                                    <button
                                        class="btn shop-button-accent flex-fill"
                                        type="submit"
                                        <?= $stockQuantity < 1 ? 'disabled' : '' ?>
                                    ><?= $stockQuantity < 1 ? 'Hết hàng' : 'Thêm vào giỏ' ?></button>
                                    <button
                                        class="btn shop-buy-now shop-buy-now-inline flex-fill"
                                        type="submit"
                                        name="action"
                                        value="buy_now"
                                        <?= $stockQuantity < 1 ? 'disabled' : '' ?>
                                    ><?= $stockQuantity < 1 ? 'Hết hàng' : 'Mua ngay' ?></button>
                                </div>
                            </form>
                        </div>
                    </div>
                </section>
            </div>
        <?php endif; ?>
    </section>
</main>

<script>
document.querySelectorAll('[data-shop-thumbnail]').forEach((thumbnail) => {
    thumbnail.addEventListener('click', () => {
        const mainImage = document.getElementById('shop-product-main-image');
        if (!(mainImage instanceof HTMLImageElement)) {
            return;
        }

        mainImage.style.opacity = '0.35';
        mainImage.src = thumbnail.dataset.imageSrc;
        mainImage.onload = () => {
            mainImage.style.opacity = '1';
        };
        document.querySelectorAll('[data-shop-thumbnail]').forEach((item) => {
            item.classList.toggle('active', item === thumbnail);
            item.setAttribute('aria-pressed', item === thumbnail ? 'true' : 'false');
        });
    });
});
</script>
