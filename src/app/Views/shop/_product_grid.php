<div id="shop-product-results">
    <?php if ($products === []): ?>
        <div class="alert alert-light border text-center py-5">
            <?= !empty($wishlistPage)
                ? 'Bạn chưa lưu sản phẩm yêu thích nào.'
                : 'Không tìm thấy sản phẩm nào phù hợp' ?>
        </div>
    <?php else: ?>
        <div class="shop-product-grid">
            <?php foreach ($products as $product): ?>
            <?php $stockQuantity = max(0, (int) $product['stock_qty']); ?>
            <?php $isWishlisted = in_array((int) $product['id'], $wishlistIds, true); ?>
            <article class="shop-product-card">
                <div class="shop-product-img-wrap">
                    <a
                        class="shop-product-image-link"
                        href="<?= BASE_URL ?>/shop/productDetail/<?= rawurlencode((string) $product['id']) ?>"
                        aria-label="Xem chi tiết <?= $escape($product['name']) ?>"
                    >
                        <img
                            src="<?= $escape($product['imageUrls'][0]) ?>"
                            alt="<?= $escape($product['name']) ?>"
                            loading="lazy"
                        >
                    </a>
                    <form
                        class="shop-wishlist-form"
                        action="<?= BASE_URL ?>/shop/toggleWishlist"
                        method="POST"
                        data-remove-wishlist-card="<?= !empty($wishlistPage) ? 'true' : 'false' ?>"
                    >
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                        <button
                            class="btn-wishlist"
                            type="submit"
                            aria-label="<?= $isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' ?>"
                            aria-pressed="<?= $isWishlisted ? 'true' : 'false' ?>"
                            title="<?= $isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' ?>"
                        >
                            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"></path>
                            </svg>
                        </button>
                        <span class="visually-hidden" data-wishlist-feedback aria-live="polite"></span>
                    </form>
                </div>
                <div class="shop-product-body">
                    <?php foreach ($product['imageCredits'] as $credit): ?>
                        <?php if (($credit['slot'] ?? '') === 'image_1'): ?>
                            <div class="small text-secondary mb-2">
                                Ảnh:
                                <a href="<?= $escape($credit['source_url'] ?? '') ?>" target="_blank" rel="noopener noreferrer">
                                    <?= $escape($credit['artist'] ?? '') ?>
                                </a>
                                ·
                                <a href="<?= $escape($credit['license_url'] ?? '') ?>" target="_blank" rel="noopener noreferrer">
                                    <?= $escape($credit['license'] ?? '') ?>
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <div class="small text-secondary mb-2">
                        <?= $escape($product['category_name'] ?? 'Chưa phân loại') ?>
                    </div>
                    <h2 class="h5 fw-semibold mb-2 shop-product-name">
                        <a
                            class="shop-product-title"
                            href="<?= BASE_URL ?>/shop/productDetail/<?= rawurlencode((string) $product['id']) ?>"
                        ><?= $escape($product['name']) ?></a>
                    </h2>
                    <div class="small text-secondary mb-2">SKU: <?= $escape($product['sku']) ?></div>
                    <div class="small mb-2">
                        Còn: <?= (int) $stockQuantity ?> sản phẩm
                    </div>
                    <div class="product-card-footer">
                        <div class="shop-price">
                            <?= \App\Core\CurrencyFormatter::format($product['sale_price']) ?> ₫
                        </div>
                        <a
                            class="btn btn-outline-success shop-product-details"
                            href="<?= BASE_URL ?>/shop/productDetail/<?= rawurlencode((string) $product['id']) ?>"
                        >Xem chi tiết</a>

                        <form
                            class="shop-add-to-cart product-action-row"
                            action="<?= BASE_URL ?>/shop/addToCart"
                            method="POST"
                        >
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                            <input type="hidden" name="category_id" value="<?= $categoryId === null ? '' : (int) $categoryId ?>">
                            <input type="hidden" name="search" value="<?= $escape($search) ?>">
                            <label class="visually-hidden" for="qty-<?= (int) $product['id'] ?>">
                                Số lượng <?= $escape($product['name']) ?>
                            </label>
                            <input
                                class="product-action-quantity"
                                id="qty-<?= (int) $product['id'] ?>"
                                type="number"
                                name="qty"
                                value="1"
                                min="1"
                                max="<?= $stockQuantity ?>"
                                <?= $stockQuantity < 1 ? 'disabled' : '' ?>
                            >
                            <button
                                class="product-action-add"
                                type="submit"
                                <?= $stockQuantity < 1 ? 'disabled' : '' ?>
                            ><?= $stockQuantity < 1 ? 'Hết hàng' : 'Thêm giỏ' ?></button>
                            <button
                                class="btn shop-buy-now"
                                type="submit"
                                name="action"
                                value="buy_now"
                                <?= $stockQuantity < 1 ? 'disabled' : '' ?>
                            ><?= $stockQuantity < 1 ? 'Hết hàng' : 'Mua ngay' ?></button>
                        </form>
                        <?php if (!empty($wishlistPage)): ?>
                            <form
                                class="shop-wishlist-form shop-wishlist-remove"
                                action="<?= BASE_URL ?>/shop/toggleWishlist"
                                method="POST"
                                data-remove-wishlist-card="true"
                            >
                                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <button
                                    class="btn btn-outline-danger w-100"
                                    type="submit"
                                    aria-label="Bỏ yêu thích <?= $escape($product['name']) ?>"
                                    aria-pressed="true"
                                >Bỏ yêu thích</button>
                                <span class="visually-hidden" data-wishlist-feedback aria-live="polite"></span>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($totalPages > 1): ?>
        <?php
        $currentPage = $page;
        $pageParameters = $_GET;
        unset($pageParameters['ajax']);
        $pageUrl = static function (int $targetPage) use ($pageParameters): string {
            return rtrim(BASE_URL, '/') . '/shop/index?'
                . http_build_query(array_merge($pageParameters, ['page' => $targetPage]));
        };
        ?>
        <nav class="shop-pagination-wrap" aria-label="Phân trang sản phẩm">
            <ul class="shop-pagination">
                <li class="<?= $currentPage <= 1 ? 'disabled' : '' ?>">
                    <a
                        href="<?= $escape($pageUrl(max(1, $currentPage - 1))) ?>"
                        data-shop-page="<?= max(1, $currentPage - 1) ?>"
                        <?= $currentPage <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>
                    >Trước</a>
                </li>
                <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                    <li class="<?= $pageNumber === $currentPage ? 'active' : '' ?>">
                        <a
                            href="<?= $escape($pageUrl($pageNumber)) ?>"
                            data-shop-page="<?= $pageNumber ?>"
                            <?= $pageNumber === $currentPage ? 'aria-current="page"' : '' ?>
                        ><?= $pageNumber ?></a>
                    </li>
                <?php endfor; ?>
                <li class="<?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                    <a
                        href="<?= $escape($pageUrl(min($totalPages, $currentPage + 1))) ?>"
                        data-shop-page="<?= min($totalPages, $currentPage + 1) ?>"
                        <?= $currentPage >= $totalPages ? 'aria-disabled="true" tabindex="-1"' : '' ?>
                    >Sau</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>
