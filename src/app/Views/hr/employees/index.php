<main class="container-fluid flex-grow-1 p-4 p-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Danh sách nhân viên</h1>
            <p class="text-secondary mb-0">Quản lý hồ sơ nhân viên</p>
        </div>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/employee/create">
            <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>
            Thêm nhân viên
        </a>
    </div>

    <?php if (isset($error) && is_string($error) && $error !== ''): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php
    $statusLabels = [
        '1' => 'Đang làm việc',
        '0' => 'Đã nghỉ việc',
        'active' => 'Đang làm việc',
        'inactive' => 'Đã nghỉ việc',
        'on_leave' => 'Nghỉ phép',
    ];
    $statusClasses = [
        '1' => 'bg-success-subtle text-success-emphasis',
        '0' => 'bg-secondary-subtle text-secondary-emphasis',
        'active' => 'bg-success-subtle text-success-emphasis',
        'inactive' => 'bg-secondary-subtle text-secondary-emphasis',
        'on_leave' => 'bg-warning-subtle text-warning-emphasis',
    ];
    ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body border-bottom">
            <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
                <div style="width:360px;max-width:100%;flex:0 1 360px;">
                    <input
                        type="search"
                        class="form-control"
                        id="employee-search"
                        placeholder="Tìm theo họ tên hoặc mã nhân viên..."
                        aria-label="Tìm theo họ tên hoặc mã nhân viên"
                        autocomplete="off"
                    >
                </div>
                <div class="d-flex" style="gap:8px;">
                    <button
                        type="button"
                        id="employee-search-button"
                        class="btn text-white"
                        style="background-color:#0b4a3f;border-color:#0b4a3f;padding:.375rem .75rem;width:auto;display:inline-flex;align-items:center;gap:6px;"
                    >
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        Tìm kiếm
                    </button>
                    <button type="button" id="employee-search-clear" class="btn btn-outline-secondary">
                        Xóa lọc
                    </button>
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">Mã NV</th>
                        <th scope="col">Họ tên</th>
                        <th scope="col">Phòng ban</th>
                        <th scope="col">Chức vụ</th>
                        <th scope="col">SĐT</th>
                        <th scope="col">Email</th>
                        <th scope="col">Ngày vào làm</th>
                        <th scope="col">Trạng thái</th>
                        <th scope="col" class="text-end pe-4">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($employees === []): ?>
                        <tr>
                            <td colspan="9" class="text-center text-secondary py-5" data-empty-state>
                                Chưa có nhân viên nào.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($employees as $employee): ?>
                            <?php
                            $status = (string) $employee['status'];
                            $statusLabel = $statusLabels[$status] ?? 'Đã nghỉ việc';
                            $statusClass = $statusClasses[$status] ?? 'bg-secondary-subtle text-secondary-emphasis';
                            $hireDate = (string) ($employee['hire_date'] ?? '');
                            $hireDateValue = $hireDate !== ''
                                ? DateTimeImmutable::createFromFormat('!Y-m-d', $hireDate)
                                : false;
                            $hireDateDisplay = $hireDateValue === false
                                ? ($hireDate !== '' ? $hireDate : '—')
                                : $hireDateValue->format('d/m/Y');
                            ?>
                            <tr
                                data-employee-row
                                data-employee-name="<?= htmlspecialchars((string) $employee['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                data-employee-code="<?= htmlspecialchars((string) $employee['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            >
                                <td class="ps-4 fw-semibold">
                                    <?= htmlspecialchars((string) $employee['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </td>
                                <td><?= htmlspecialchars((string) $employee['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) ($employee['department_name'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) ($employee['position'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) ($employee['phone'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) ($employee['email'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td class="text-nowrap" style="white-space: nowrap;">
                                    <?= htmlspecialchars($hireDateDisplay, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </td>
                                <td>
                                    <span class="badge <?= htmlspecialchars($statusClass, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                        <?= htmlspecialchars($statusLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4 text-nowrap">
                                    <a
                                        class="btn btn-sm btn-outline-primary me-1"
                                        href="<?= BASE_URL ?>/employee/edit/<?= rawurlencode((string) $employee['id']) ?>"
                                        aria-label="Sửa nhân viên <?= htmlspecialchars((string) $employee['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                    >
                                        <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                        <span class="d-none d-md-inline ms-1">Sửa</span>
                                    </a>
                                    <form
                                        class="d-inline"
                                        action="<?= BASE_URL ?>/employee/delete/<?= rawurlencode((string) $employee['id']) ?>"
                                        method="POST"
                                        onsubmit="return confirm('Bạn có chắc chắn muốn xóa nhân viên này?');"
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
                            </tr>
                        <?php endforeach; ?>
                        <tr data-filter-empty hidden>
                            <td colspan="9" class="text-center text-secondary py-5">
                                Không tìm thấy nhân viên phù hợp.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<script>
    const employeeSearch = document.getElementById('employee-search');
    const employeeSearchButton = document.getElementById('employee-search-button');
    const employeeSearchClear = document.getElementById('employee-search-clear');
    const employeeRows = document.querySelectorAll('[data-employee-row]');
    const filterEmptyState = document.querySelector('[data-filter-empty]');
    let employeeSearchTimeout;

    function normalizeSearchText(value) {
        return value
            .toLocaleLowerCase('vi')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/g, 'd');
    }

    function filterEmployees() {
        const query = normalizeSearchText(employeeSearch.value.trim());
        let visibleCount = 0;

        employeeRows.forEach((row) => {
            const name = normalizeSearchText(row.dataset.employeeName);
            const code = normalizeSearchText(row.dataset.employeeCode);
            const isVisible = query === '' || name.startsWith(query) || code.startsWith(query);

            row.hidden = !isVisible;
            if (isVisible) {
                visibleCount += 1;
            }
        });

        if (filterEmptyState) {
            filterEmptyState.hidden = visibleCount > 0;
        }
    }

    employeeSearch.addEventListener('input', () => {
        window.clearTimeout(employeeSearchTimeout);
        employeeSearchTimeout = window.setTimeout(filterEmployees, 300);
    });

    employeeSearchButton.addEventListener('click', () => {
        window.clearTimeout(employeeSearchTimeout);
        filterEmployees();
    });

    employeeSearchClear.addEventListener('click', () => {
        employeeSearch.value = '';
        window.clearTimeout(employeeSearchTimeout);
        filterEmployees();
        employeeSearch.focus();
    });
</script>
<?php require $paginationViewPath; ?>
</main>
