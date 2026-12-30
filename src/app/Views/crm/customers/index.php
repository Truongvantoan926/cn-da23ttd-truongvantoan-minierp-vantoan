<main class="container-fluid flex-grow-1 p-4 p-lg-5">
    <style>
        .new-customer-row > td {
            background: #FAF8F2 !important;
        }

        .new-customer-row > td:first-child {
            border-left: 4px solid #84CC16;
        }
    </style>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Khách hàng</h1>
            <p class="text-secondary mb-0">Quản lý thông tin và phân loại khách hàng</p>
        </div>
        <?php if ($canManage): ?>
            <a class="btn btn-primary" href="<?= BASE_URL ?>/customer/create">
                <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>
                Thêm khách hàng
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

    <?php $customerTypes = ['individual' => 'Cá nhân', 'business' => 'Doanh nghiệp']; ?>

    <form class="card border-0 shadow-sm mb-4" id="customer-search-form" action="<?= BASE_URL ?>/customer/index" method="GET">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-end gap-2">
                <div style="width:360px;max-width:100%;flex:0 1 360px;">
                    <label class="form-label" for="customer-search">Tìm kiếm khách hàng</label>
                    <input
                        class="form-control"
                        type="search"
                        id="customer-search"
                        name="search"
                        value="<?= htmlspecialchars($search, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                        maxlength="190"
                        placeholder="Tìm theo tên khách hàng"
                    >
                </div>
                <div style="width:190px;max-width:100%;flex:0 1 190px;">
                    <label class="form-label" for="customer-period">Kỳ thống kê</label>
                    <select class="form-select" id="customer-period" name="period">
                        <option value="all" <?= $period === 'all' ? 'selected' : '' ?>>Tất cả</option>
                        <option value="week" <?= $period === 'week' ? 'selected' : '' ?>>Tuần này</option>
                        <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>Tháng này</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button
                        class="btn text-white"
                        type="submit"
                        style="display:inline-flex;align-items:center;gap:6px;background-color:#0b4a3f;border-color:#0b4a3f;"
                    >
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        Tìm kiếm
                    </button>
                    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/customer/index">Xóa lọc</a>
                </div>
            </div>
        </div>
    </form>
    <div class="alert alert-danger d-none" id="customer-search-error" role="alert"></div>

    <?php require __DIR__ . '/_best_customers.php'; ?>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">STT</th>
                        <th scope="col">Mã KH</th>
                        <th scope="col">Tên khách hàng</th>
                        <th scope="col">SĐT</th>
                        <th scope="col">Email</th>
                        <th scope="col">Phân loại</th>
                        <th scope="col" class="text-end pe-4">Thao tác</th>
                    </tr>
                </thead>
                <?php require __DIR__ . '/_table_body.php'; ?>
            </table>
        </div>
    </div>
    <div id="customer-pagination">
        <?php require $paginationViewPath; ?>
    </div>
</main>

<script>
(() => {
    const form = document.getElementById('customer-search-form');
    const input = document.getElementById('customer-search');
    const periodSelect = document.getElementById('customer-period');
    const error = document.getElementById('customer-search-error');
    let body = document.getElementById('customer-table-body');
    const pagination = document.getElementById('customer-pagination');
    let bestCustomers = document.getElementById('customer-best-customers');
    const endpoint = <?= json_encode(
        rtrim(BASE_URL, '/') . '/customer/index',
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

    const filterCustomerRows = () => {
        const keyword = normalize(input.value);
        const rows = Array.from(body.querySelectorAll('[data-customer-row]'));
        let visibleCount = 0;

        rows.forEach((row) => {
            const matches = keyword === ''
                || normalize(row.dataset.customerName || '').startsWith(keyword);
            row.hidden = !matches;
            if (matches) {
                visibleCount += 1;
            }
        });

        let emptyRow = body.querySelector('[data-customer-empty-row]');
        if (visibleCount === 0 && rows.length > 0) {
            if (!emptyRow) {
                emptyRow = document.createElement('tr');
                emptyRow.dataset.customerEmptyRow = '';
                const cell = document.createElement('td');
                cell.colSpan = 7;
                cell.className = 'text-center text-secondary py-5';
                emptyRow.appendChild(cell);
                body.appendChild(emptyRow);
            }
            emptyRow.querySelector('td').textContent = 'Không tìm thấy khách hàng phù hợp.';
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
        parameters.set('period', periodSelect.value);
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
                throw new Error(`Tải danh sách khách hàng thất bại (${response.status}).`);
            }

            const html = await response.text();
            const documentFragment = new DOMParser().parseFromString(html, 'text/html');
            const nextBody = documentFragment.getElementById('customer-table-body');
            const nextPagination = documentFragment.getElementById('customer-pagination');
            const nextBestCustomers = documentFragment.getElementById('customer-best-customers');
            if (!nextBody || !nextPagination || !nextBestCustomers) {
                throw new Error('Phản hồi tìm kiếm khách hàng không hợp lệ.');
            }

            body.replaceWith(nextBody);
            body = nextBody;
            pagination.innerHTML = nextPagination.innerHTML;
            bestCustomers.replaceWith(nextBestCustomers);
            bestCustomers = nextBestCustomers;
            filterCustomerRows();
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

    periodSelect.addEventListener('change', () => loadResults(searchUrl()));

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

    filterCustomerRows();
})();
</script>
