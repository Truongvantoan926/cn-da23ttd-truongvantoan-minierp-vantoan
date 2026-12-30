<main class="container-fluid flex-grow-1 p-4 p-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Nhà cung cấp</h1>
            <p class="text-secondary mb-0">Quản lý thông tin nhà cung cấp hàng hóa</p>
        </div>
        <?php if ($canManage): ?>
            <a class="btn btn-primary" href="<?= BASE_URL ?>/supplier/create">
                <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>
                Thêm nhà cung cấp
            </a>
        <?php endif; ?>
    </div>

    <?php if (isset($error) && is_string($error) && $error !== ''): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body border-bottom">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div style="width:360px;max-width:100%;flex:0 1 360px;">
                    <input
                        type="search"
                        class="form-control"
                        id="supplier-search"
                        placeholder="Tìm theo tên nhà cung cấp hoặc mã NCC..."
                        aria-label="Tìm theo tên nhà cung cấp hoặc mã NCC"
                        autocomplete="off"
                    >
                </div>
                <div class="d-flex gap-2">
                    <button
                        type="button"
                        id="supplier-search-button"
                        class="btn text-white"
                        style="background-color:#0b4a3f;border-color:#0b4a3f;padding:.375rem .75rem;width:auto;display:inline-flex;align-items:center;gap:6px;"
                    >
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        Tìm kiếm
                    </button>
                    <button type="button" id="supplier-search-clear" class="btn btn-outline-secondary">
                        Xóa lọc
                    </button>
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">Mã NCC</th>
                        <th scope="col">Tên nhà cung cấp</th>
                        <th scope="col">SĐT</th>
                        <th scope="col">Email</th>
                        <th scope="col">Mã số thuế</th>
                        <?php if ($canManage): ?>
                            <th scope="col" class="text-end pe-4">Thao tác</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($suppliers === []): ?>
                        <tr>
                            <td colspan="<?= $canManage ? '6' : '5' ?>" class="text-center text-secondary py-5">
                                Chưa có nhà cung cấp nào.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($suppliers as $supplier): ?>
                            <tr
                                data-supplier-row
                                data-supplier-name="<?= htmlspecialchars((string) $supplier['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                data-supplier-code="<?= htmlspecialchars((string) $supplier['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            >
                                <td class="ps-4 fw-semibold">
                                    <?= htmlspecialchars((string) $supplier['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </td>
                                <td><?= htmlspecialchars((string) $supplier['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) ($supplier['phone'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) ($supplier['email'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) ($supplier['tax_code'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <?php if ($canManage): ?>
                                <td class="text-end pe-4 text-nowrap">
                                    <a
                                        class="btn btn-sm btn-outline-primary me-1"
                                        href="<?= BASE_URL ?>/supplier/edit/<?= rawurlencode((string) $supplier['id']) ?>"
                                        aria-label="Sửa nhà cung cấp <?= htmlspecialchars((string) $supplier['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                    >
                                        <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                        <span class="d-none d-md-inline ms-1">Sửa</span>
                                    </a>
                                    <form
                                        class="d-inline"
                                        action="<?= BASE_URL ?>/supplier/delete/<?= rawurlencode((string) $supplier['id']) ?>"
                                        method="POST"
                                        onsubmit="return confirm('Bạn có chắc chắn muốn xóa nhà cung cấp này?');"
                                    >
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                        >
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            <span class="d-none d-md-inline ms-1">Xóa</span>
                                        </button>
                                    </form>
                                </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        <tr data-filter-empty hidden>
                            <td colspan="<?= $canManage ? '6' : '5' ?>" class="text-center text-secondary py-5">
                                Không tìm thấy nhà cung cấp phù hợp.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php require $paginationViewPath; ?>
</main>
<script>
(() => {
    const input = document.getElementById('supplier-search');
    const searchButton = document.getElementById('supplier-search-button');
    const clearButton = document.getElementById('supplier-search-clear');
    const rows = document.querySelectorAll('[data-supplier-row]');
    const emptyState = document.querySelector('[data-filter-empty]');

    const normalize = (value) => value
        .trim()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[đĐ]/g, 'd')
        .toLowerCase();

    const filterSuppliers = () => {
        const query = normalize(input.value);
        let visibleCount = 0;

        rows.forEach((row) => {
            const name = normalize(row.dataset.supplierName || '');
            const code = normalize(row.dataset.supplierCode || '');
            const matches = query === '' || name.startsWith(query) || code.startsWith(query);
            row.hidden = !matches;
            if (matches) {
                visibleCount += 1;
            }
        });

        if (emptyState) {
            emptyState.hidden = visibleCount > 0;
        }
    };

    input.addEventListener('input', () => {
        filterSuppliers();
    });

    searchButton.addEventListener('click', filterSuppliers);

    clearButton.addEventListener('click', () => {
        input.value = '';
        filterSuppliers();
        input.focus();
    });
})();
</script>
