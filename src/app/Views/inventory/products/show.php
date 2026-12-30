<?php
$escape = static fn (mixed $value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
$isLowStock = isset($product['min_stock'])
    && (float) $product['stock_qty'] <= (float) $product['min_stock'];
$expectedProfit = (float) $product['sale_price'] - (float) $product['cost_price'];
$description = trim((string) ($product['description'] ?? ''));
?>
<style>
    .product-detail-page {
        background: #FAF8F2;
        color: #23332f;
    }

    .product-detail-title {
        color: #0F4C45;
    }

    .product-gallery-main {
        width: 100%;
        height: min(58vw, 360px);
        max-height: 360px;
        object-fit: contain;
        background-color: #FFFFFF;
        padding: 8px;
        transition: opacity .2s ease;
    }

    .product-detail-edit-button {
        background-color: #0F4C45;
        border-color: #0F4C45;
        color: #FFFFFF;
    }

    .product-detail-edit-button:hover,
    .product-detail-edit-button:focus {
        background-color: #0b3934;
        border-color: #0b3934;
        color: #FFFFFF;
    }

    .product-gallery-thumb {
        width: 76px;
        height: 76px;
        object-fit: contain;
        background-color: #FFFFFF;
        padding: 8px;
    }

    .product-gallery-select {
        border: 2px solid #dce5df;
        background: #fff;
    }

    .product-gallery-select.active {
        border-color: #0F4C45;
        box-shadow: 0 0 0 2px #84CC16;
    }
</style>

<main class="container flex-grow-1 py-4 py-lg-5 product-detail-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 product-detail-title mb-1"><?= $escape($product['name']) ?></h1>
            <div class="text-secondary">Chi tiết sản phẩm</div>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-success" href="<?= BASE_URL ?>/product/index">Quay lại</a>
            <a class="btn product-detail-edit-button" href="<?= BASE_URL ?>/product/edit/<?= rawurlencode((string) $product['id']) ?>">
                Sửa sản phẩm
            </a>
        </div>
    </div>

    <div class="row g-4">
        <section class="col-lg-6" aria-label="Bộ sưu tập hình ảnh sản phẩm">
            <div class="card border-0 shadow-sm p-3">
                <img
                    id="product-gallery-main"
                    class="product-gallery-main rounded"
                    src="<?= $escape($imageUrls[0]) ?>"
                    alt="<?= $escape($product['name']) ?>"
                >
                <div class="d-flex justify-content-center gap-2 flex-wrap mt-3" role="group" aria-label="Chọn ảnh sản phẩm">
                    <?php foreach ($imageUrls as $index => $imageUrl): ?>
                        <button
                            class="product-gallery-select rounded p-1<?= $index === 0 ? ' active' : '' ?>"
                            type="button"
                            data-product-gallery-thumbnail
                            data-image-src="<?= $escape($imageUrl) ?>"
                            aria-label="Xem ảnh sản phẩm <?= $index + 1 ?>"
                            aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"
                        >
                            <img class="product-gallery-thumb rounded" src="<?= $escape($imageUrl) ?>" alt="">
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

        <section class="col-lg-6" aria-label="Thông tin chi tiết sản phẩm">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h2 class="h5 product-detail-title mb-4">Thông tin sản phẩm</h2>
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-secondary">Mã SKU</dt>
                        <dd class="col-sm-8 fw-semibold"><?= $escape($product['sku']) ?></dd>

                        <dt class="col-sm-4 text-secondary">Tên sản phẩm</dt>
                        <dd class="col-sm-8"><?= $escape($product['name']) ?></dd>

                        <dt class="col-sm-4 text-secondary">Danh mục</dt>
                        <dd class="col-sm-8"><?= $escape($product['category_name'] ?? '—') ?></dd>

                        <dt class="col-sm-4 text-secondary">Giá nhập</dt>
                        <dd class="col-sm-8">
                            <?= \App\Core\CurrencyFormatter::format($product['cost_price']) ?>&nbsp;₫
                        </dd>

                        <dt class="col-sm-4 text-secondary">Giá bán</dt>
                        <dd class="col-sm-8 fw-semibold product-detail-title">
                            <?= \App\Core\CurrencyFormatter::format($product['sale_price']) ?>&nbsp;₫
                        </dd>

                        <dt class="col-sm-4 text-secondary">Lợi nhuận dự kiến</dt>
                        <dd class="col-sm-8">
                            <?= \App\Core\CurrencyFormatter::format($expectedProfit) ?>&nbsp;₫
                        </dd>

                        <dt class="col-sm-4 text-secondary">Số lượng tồn kho</dt>
                        <dd class="col-sm-8 mb-0">
                            <?= (int) $product['stock_qty'] ?>
                            <?= $escape($product['unit']) ?>
                            <span class="badge text-bg-<?= $isLowStock ? 'danger' : 'success' ?> ms-1">
                                <?= $isLowStock ? 'Sắp hết hàng' : 'Còn hàng' ?>
                            </span>
                        </dd>
                    </dl>
                    <?php if ($description !== ''): ?>
                        <div class="border-top mt-3 pt-3">
                            <h3 class="h6 text-secondary">Mô tả</h3>
                            <p class="mb-0 text-break" style="white-space: pre-line;"><?= $escape($description) ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </div>
</main>

<script>
document.querySelectorAll('[data-product-gallery-thumbnail]').forEach((thumbnail) => {
    thumbnail.addEventListener('click', () => {
        const mainImage = document.getElementById('product-gallery-main');
        if (!(mainImage instanceof HTMLImageElement)) {
            return;
        }

        mainImage.style.opacity = '0.35';
        mainImage.src = thumbnail.dataset.imageSrc;
        mainImage.onload = () => {
            mainImage.style.opacity = '1';
        };
        document.querySelectorAll('[data-product-gallery-thumbnail]').forEach((item) => {
            item.classList.toggle('active', item === thumbnail);
            item.setAttribute('aria-pressed', item === thumbnail ? 'true' : 'false');
        });
    });
});
</script>
