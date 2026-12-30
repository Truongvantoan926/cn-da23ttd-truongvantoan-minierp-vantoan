<?php
$escape = static fn (mixed $value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
$filterParams = [];
if ($search !== '') {
    $filterParams['q'] = $search;
}
if ($sort !== '') {
    $filterParams['sort'] = $sort;
}
$categoryUrl = static function (?int $id) use ($filterParams): string {
    $parameters = $filterParams;
    if ($id !== null) {
        $parameters['category_id'] = $id;
    }

    return rtrim(BASE_URL, '/') . '/shop/index'
        . ($parameters !== [] ? '?' . http_build_query($parameters) : '');
};
?>
<style>
.shop-pagination-wrap {
    display: flex !important;
    justify-content: center !important;
    margin: 28px 0 12px 0 !important;
}

.shop-pagination {
    display: inline-flex !important;
    flex-direction: row !important;
    list-style: none !important;
    padding: 0 !important;
    margin: 0 !important;
    border-radius: 6px !important;
    overflow: hidden !important;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05) !important;
}

.shop-pagination li {
    list-style: none !important;
    margin: 0 !important;
    padding: 0 !important;
}

.shop-pagination li a,
.shop-pagination li span {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    min-width: 38px !important;
    height: 38px !important;
    padding: 0 12px !important;
    font-size: 0.9rem !important;
    font-weight: 500 !important;
    text-decoration: none !important;
    background-color: #FFFFFF !important;
    color: #0F4C45 !important;
    border: 1px solid #DEE2E6 !important;
    margin-left: -1px !important;
}

.shop-pagination li:first-child a,
.shop-pagination li:first-child span {
    margin-left: 0 !important;
    border-top-left-radius: 6px !important;
    border-bottom-left-radius: 6px !important;
}

.shop-pagination li:last-child a,
.shop-pagination li:last-child span {
    border-top-right-radius: 6px !important;
    border-bottom-right-radius: 6px !important;
}

.shop-pagination li.active a,
.shop-pagination li.active span {
    background-color: #0F4C45 !important;
    color: #FFFFFF !important;
    border-color: #0F4C45 !important;
    position: relative !important;
    z-index: 1 !important;
}

.shop-pagination li:not(.active):not(.disabled) a:hover {
    background-color: #F3F4F6 !important;
}

.shop-pagination li.disabled a,
.shop-pagination li.disabled span {
    background-color: #E9ECEF !important;
    color: #6C757D !important;
    pointer-events: none !important;
}
</style>
<main class="container-fluid px-3 px-lg-5 py-4 py-lg-5">
    <section class="mx-auto" style="max-width: 1440px;">
        <?php if (isset($notice['message']) && is_string($notice['message'])): ?>
            <div class="alert <?= !empty($notice['success']) ? 'alert-success' : 'alert-warning' ?>" role="status">
                <?= $escape($notice['message']) ?>
            </div>
        <?php endif; ?>

        <div class="mb-4">
            <h1 class="h2 fw-bold mb-1" style="color:#0F4C45;">Sản phẩm</h1>
            <p class="text-secondary mb-0">Chọn sản phẩm bạn cần từ Công ty TNHH Văn Toàn.</p>
        </div>

        <div class="shop-toolbar-row mb-3">
            <form class="shop-search-form" id="shop-search-form" action="<?= BASE_URL ?>/shop/index" method="GET">
                <div class="shop-search-field">
                    <label class="visually-hidden" for="shop-search">Tìm theo tên sản phẩm hoặc mã SKU</label>
                    <input
                        class="form-control"
                        id="shop-search"
                        name="q"
                        type="search"
                        value="<?= $escape($search) ?>"
                        placeholder="Tìm theo tên sản phẩm hoặc mã SKU"
                    >
                </div>
                <div class="shop-filter-field">
                    <label class="visually-hidden" for="shop-category">Lọc theo danh mục</label>
                    <select class="form-select" id="shop-category" name="category_id">
                        <option value="">Tất cả danh mục</option>
                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= (int) $category['id'] ?>"
                                <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>
                            >
                                <?= $escape($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="shop-filter-field">
                    <label class="visually-hidden" for="shop-sort">Sắp xếp sản phẩm</label>
                    <select class="form-select" id="shop-sort" name="sort">
                        <option value="" <?= $sort === '' ? 'selected' : '' ?>>Mặc định</option>
                        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>
                            Giá: Thấp đến Cao
                        </option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>
                            Giá: Cao đến Thấp
                        </option>
                        <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>
                            Tên: A-Z
                        </option>
                    </select>
                </div>
                <div class="shop-search-action">
                    <button class="btn shop-button-accent" type="submit">Tìm sản phẩm</button>
                </div>
            </form>
            <?php
            $hideProductsLink = true;
            require __DIR__ . '/_quick_nav.php';
            unset($hideProductsLink);
            ?>
        </div>

        <nav class="shop-category-nav mb-3" aria-label="Lọc danh mục">
            <a
                class="shop-category-link px-3 py-2<?= $categoryId === null ? ' active' : '' ?>"
                data-category-id=""
                href="<?= $escape($categoryUrl(null)) ?>"
            >Tất cả</a>
            <?php foreach ($categories as $category): ?>
                <a
                    class="shop-category-link px-3 py-2<?= $categoryId === (int) $category['id'] ? ' active' : '' ?>"
                    data-category-id="<?= (int) $category['id'] ?>"
                    href="<?= $escape($categoryUrl((int) $category['id'])) ?>"
                ><?= $escape($category['name']) ?></a>
            <?php endforeach; ?>
        </nav>

        <?php require __DIR__ . '/_product_grid.php'; ?>
    </section>

</main>

<script>
(() => {
    const form = document.getElementById('shop-search-form');
    const input = document.getElementById('shop-search');
    const categorySelect = document.getElementById('shop-category');
    const sortSelect = document.getElementById('shop-sort');
    const categoryNav = document.querySelector('.shop-category-nav');
    const results = document.getElementById('shop-product-results');
    const endpoint = <?= json_encode(
        rtrim(BASE_URL, '/') . '/shop/index',
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>;
    let debounceTimer;
    let activeRequest;

    const searchUrl = (page = 1) => {
        const url = new URL(endpoint, window.location.origin);
        const query = input.value.trim();
        const categoryId = categorySelect.value;
        const sort = sortSelect.value;
        const parameters = [];
        if (query !== '') {
            parameters.push(`q=${encodeURIComponent(query)}`);
        }
        if (categoryId !== '') {
            parameters.push(`category_id=${encodeURIComponent(categoryId)}`);
        }
        if (sort !== '') {
            parameters.push(`sort=${encodeURIComponent(sort)}`);
        }
        if (page > 1) {
            parameters.push(`page=${page}`);
        }
        parameters.push('ajax=1');
        url.search = parameters.join('&');
        return url;
    };

    const updateAddress = (url) => {
        const address = new URL(url.href);
        address.searchParams.delete('ajax');
        if (address.searchParams.get('q') === '') {
            address.searchParams.delete('q');
        }
        if (address.searchParams.get('category_id') === '') {
            address.searchParams.delete('category_id');
        }
        window.history.replaceState(null, '', address.pathname + address.search);
    };

    const updateActiveCategory = () => {
        categoryNav.querySelectorAll('.shop-category-link').forEach((link) => {
            link.classList.toggle('active', link.dataset.categoryId === categorySelect.value);
        });
    };

    const loadProducts = async (page = 1) => {
        if (activeRequest) {
            activeRequest.abort();
        }
        activeRequest = new AbortController();
        const url = searchUrl(page);

        try {
            const response = await fetch(url.href, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: activeRequest.signal
            });
            if (!response.ok) {
                throw new Error(`Tải danh sách sản phẩm thất bại (${response.status}).`);
            }

            const html = await response.text();
            const documentFragment = new DOMParser().parseFromString(html, 'text/html');
            const nextResults = documentFragment.getElementById('shop-product-results');
            if (!nextResults) {
                throw new Error('Phản hồi tìm kiếm sản phẩm không hợp lệ.');
            }

            results.innerHTML = nextResults.innerHTML;
            updateAddress(url);
        } catch (requestError) {
            if (requestError.name !== 'AbortError') {
                console.error(requestError);
                results.innerHTML = '<div class="alert alert-danger" role="alert">Không thể tải sản phẩm. Vui lòng thử lại.</div>';
            }
        }
    };

    input.addEventListener('input', () => {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(loadProducts, 150);
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        window.clearTimeout(debounceTimer);
        loadProducts();
    });

    categorySelect.addEventListener('change', () => {
        updateActiveCategory();
        loadProducts();
    });

    sortSelect.addEventListener('change', () => loadProducts());

    categoryNav.addEventListener('click', (event) => {
        const link = event.target.closest('.shop-category-link');
        if (!link) {
            return;
        }
        event.preventDefault();
        categorySelect.value = link.dataset.categoryId;
        updateActiveCategory();
        loadProducts();
    });

    results.addEventListener('click', (event) => {
        const pageLink = event.target.closest('[data-shop-page]');
        if (!pageLink) {
            return;
        }
        event.preventDefault();
        loadProducts(Number(pageLink.dataset.shopPage));
    });
})();
</script>
