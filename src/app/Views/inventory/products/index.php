<main class="container-fluid flex-grow-1 p-4 p-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Sản phẩm</h1>
            <p class="text-secondary mb-0">Quản lý thông tin và tồn kho sản phẩm</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-success" href="<?= BASE_URL ?>/product/exportCsv">
                <i class="fa-solid fa-file-csv me-2" aria-hidden="true"></i>
                Xuất Excel/CSV
            </a>
            <?php if ($canManage): ?>
            <a class="btn btn-primary" href="<?= BASE_URL ?>/product/create">
                <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>
                Thêm sản phẩm
            </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (isset($error) && is_string($error) && $error !== ''): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form class="row g-2 mb-3" id="product-search-form" action="<?= BASE_URL ?>/product/index" method="GET">
        <div class="col-sm-8 col-md-6 col-lg-4">
            <label class="visually-hidden" for="product-search">Tìm theo tên sản phẩm</label>
            <input
                class="form-control"
                id="product-search"
                type="search"
                name="q"
                value="<?= htmlspecialchars($search, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                placeholder="Tìm theo tên sản phẩm"
            >
        </div>
        <div class="col-auto">
            <button
                class="btn text-white"
                type="submit"
                style="background-color:#0b4a3f;border-color:#0b4a3f;padding:.375rem .75rem;width:auto;"
            >
                <i class="fa-solid fa-magnifying-glass me-2" aria-hidden="true"></i>
                Tìm kiếm
            </button>
        </div>
    </form>
    <div class="alert alert-danger d-none" id="product-search-error" role="alert"></div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4" style="white-space: nowrap;">SKU</th>
                        <th scope="col">Tên sản phẩm</th>
                        <th scope="col">Danh mục</th>
                        <th scope="col">ĐVT</th>
                        <th scope="col" class="text-end">Giá vốn</th>
                        <th scope="col" class="text-end">Giá bán</th>
                        <th scope="col" class="text-end">Tổng kho</th>
                        <th scope="col" class="text-end pe-4">Thao tác</th>
                    </tr>
                </thead>
                <?php require __DIR__ . '/_table_body.php'; ?>
            </table>
        </div>
    </div>
    <div id="product-pagination">
        <?php require $paginationViewPath; ?>
    </div>
</main>

<script>
(() => {
    const form = document.getElementById('product-search-form');
    const input = document.getElementById('product-search');
    const error = document.getElementById('product-search-error');
    let body = document.getElementById('product-table-body');
    const pagination = document.getElementById('product-pagination');
    const endpoint = <?= json_encode(
        rtrim(BASE_URL, '/') . '/product/index',
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>;
    let debounceTimer;
    let activeRequest;

    const normalize = (value) => value
        .trim()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[đĐ]/g, 'd')
        .toLowerCase();

    const filterProductRows = () => {
        const keyword = normalize(input.value);
        const rows = Array.from(body.querySelectorAll('[data-product-row]'));
        let visibleCount = 0;

        rows.forEach((row) => {
            const matches = keyword === ''
                || normalize(row.dataset.productName || '').startsWith(keyword);
            row.hidden = !matches;
            if (matches) {
                visibleCount += 1;
            }
        });

        let emptyRow = body.querySelector('[data-product-empty-row]');
        if (visibleCount === 0 && rows.length > 0) {
            if (!emptyRow) {
                emptyRow = document.createElement('tr');
                emptyRow.dataset.productEmptyRow = '';
                const cell = document.createElement('td');
                cell.colSpan = 8;
                cell.className = 'text-center text-secondary py-5';
                emptyRow.appendChild(cell);
                body.appendChild(emptyRow);
            }
            emptyRow.querySelector('td').textContent = 'Không tìm thấy sản phẩm nào phù hợp';
            emptyRow.hidden = false;
        } else if (emptyRow && rows.length > 0) {
            emptyRow.hidden = true;
        }
    };

    const searchUrl = () => {
        const url = new URL(endpoint, window.location.origin);
        const keyword = input.value.trim();
        url.search = keyword === ''
            ? 'ajax=1'
            : `q=${encodeURIComponent(keyword)}&ajax=1`;
        return url;
    };

    const updateAddress = (url) => {
        const address = new URL(url.href);
        address.searchParams.delete('ajax');
        if (address.searchParams.get('q') === '') {
            address.searchParams.delete('q');
        }
        window.history.replaceState(null, '', address.pathname + address.search);
    };

    const loadResults = async (url) => {
        if (activeRequest) {
            activeRequest.abort();
        }
        activeRequest = new AbortController();
        error.classList.add('d-none');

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
            const nextBody = documentFragment.getElementById('product-table-body');
            const nextPagination = documentFragment.getElementById('product-pagination');
            if (!nextBody || !nextPagination) {
                throw new Error('Phản hồi tìm kiếm sản phẩm không hợp lệ.');
            }

            body.replaceWith(nextBody);
            body = nextBody;
            pagination.innerHTML = nextPagination.innerHTML;
            filterProductRows();
            updateAddress(url);
        } catch (requestError) {
            if (requestError.name !== 'AbortError') {
                console.error(requestError);
                error.textContent = 'Không thể tải kết quả tìm kiếm. Vui lòng thử lại.';
                error.classList.remove('d-none');
            }
        }
    };

    input.addEventListener('input', () => {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(() => loadResults(searchUrl()), 150);
    });
    filterProductRows();

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        window.clearTimeout(debounceTimer);
        loadResults(searchUrl());
    });

    pagination.addEventListener('click', (event) => {
        const link = event.target.closest('a.page-link');
        if (!link || link.closest('.page-item').classList.contains('disabled')) {
            return;
        }

        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin) {
            return;
        }
        event.preventDefault();
        url.searchParams.set('ajax', '1');
        loadResults(url);
    });
})();
</script>
