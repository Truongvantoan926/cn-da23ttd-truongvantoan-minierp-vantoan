<main class="container-fluid flex-grow-1 p-4 p-lg-5">
    <style>
        .new-category-row > td {
            background: #F4F7E9 !important;
        }

        .new-category-row > td:first-child {
            border-left: 4px solid #84CC16;
        }
    </style>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Danh mục sản phẩm</h1>
            <p class="text-secondary mb-0">Quản lý các nhóm hàng trong kho</p>
        </div>
        <?php if ($canManage): ?>
            <a class="btn btn-primary" href="<?= BASE_URL ?>/category/create">
                <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>
                Thêm danh mục
            </a>
        <?php endif; ?>
    </div>

    <?php if (isset($error) && is_string($error) && $error !== ''): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (isset($success) && is_string($success) && $success !== ''): ?>
        <div class="alert alert-success" role="status">
            <?= htmlspecialchars($success, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form class="row g-2 mb-3" id="category-search-form" action="<?= BASE_URL ?>/category/index" method="GET">
        <div class="col-sm-8 col-md-6 col-lg-4">
            <label class="visually-hidden" for="category-search">Tìm danh mục theo tên</label>
            <input
                class="form-control"
                id="category-search"
                type="search"
                name="search"
                value="<?= htmlspecialchars($search, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                placeholder="Tìm danh mục theo tên"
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
    <div class="alert alert-danger d-none" id="category-search-error" role="alert"></div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">#</th>
                        <th scope="col">Tên danh mục</th>
                        <th scope="col" class="text-end">Số lượng sản phẩm</th>
                        <th scope="col" class="text-end pe-4">Thao tác</th>
                    </tr>
                </thead>
                <?php require __DIR__ . '/_table_body.php'; ?>
            </table>
        </div>
    </div>
    <div id="category-pagination">
        <?php require $paginationViewPath; ?>
    </div>
</main>

<script>
(() => {
    const form = document.getElementById('category-search-form');
    const input = document.getElementById('category-search');
    const error = document.getElementById('category-search-error');
    let body = document.getElementById('category-table-body');
    const pagination = document.getElementById('category-pagination');
    const endpoint = <?= json_encode(
        rtrim(BASE_URL, '/') . '/category/index',
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>;
    let debounceTimer;
    let activeRequest;

    const normalize = (value) => value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[đĐ]/g, 'd')
        .toLowerCase();

    const filterCategoryRows = () => {
        const keyword = normalize(input.value.trim());
        const rows = Array.from(body.querySelectorAll('[data-category-row]'));
        let visibleCount = 0;

        rows.forEach((row) => {
            const matches = keyword === ''
                || normalize(row.dataset.categoryName || '').startsWith(keyword);
            row.hidden = !matches;
            if (matches) {
                row.querySelector('[data-category-number]').textContent = String(++visibleCount);
            }
        });

        let emptyRow = body.querySelector('[data-category-empty-row]');
        if (visibleCount === 0 && rows.length > 0) {
            if (!emptyRow) {
                emptyRow = document.createElement('tr');
                emptyRow.dataset.categoryEmptyRow = '';
                const cell = document.createElement('td');
                cell.colSpan = 4;
                cell.className = 'text-center text-secondary py-5';
                emptyRow.appendChild(cell);
                body.appendChild(emptyRow);
            }
            emptyRow.querySelector('td').textContent = 'Không tìm thấy danh mục phù hợp.';
            emptyRow.hidden = false;
        } else if (emptyRow && rows.length > 0) {
            emptyRow.hidden = true;
        }
    };

    const searchUrl = (page = 1) => {
        const url = new URL(endpoint, window.location.origin);
        const parameters = new URLSearchParams();
        const keyword = input.value.trim();
        if (keyword !== '') {
            parameters.set('search', keyword);
        }
        if (page > 1) {
            parameters.set('page', String(page));
        }
        parameters.set('ajax', '1');
        url.search = parameters.toString();
        return url;
    };

    const updateAddress = (url) => {
        const address = new URL(url.href);
        address.searchParams.delete('ajax');
        if (address.searchParams.get('search') === '') {
            address.searchParams.delete('search');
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
                throw new Error(`Tải danh sách danh mục thất bại (${response.status}).`);
            }

            const html = await response.text();
            const documentFragment = new DOMParser().parseFromString(html, 'text/html');
            const nextBody = documentFragment.getElementById('category-table-body');
            const nextPagination = documentFragment.getElementById('category-pagination');
            if (!nextBody || !nextPagination) {
                throw new Error('Phản hồi tìm kiếm danh mục không hợp lệ.');
            }

            body.replaceWith(nextBody);
            body = nextBody;
            pagination.innerHTML = nextPagination.innerHTML;
            filterCategoryRows();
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

    filterCategoryRows();
})();
</script>
