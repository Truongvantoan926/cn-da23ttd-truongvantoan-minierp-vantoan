<main class="container flex-grow-1 py-4 py-lg-5">
    <div class="mx-auto" style="max-width: 900px;">
        <div class="mb-4">
            <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/finance/index">Quay lại danh sách</a>
            <h1 class="h3 mt-3 mb-1">Lập phiếu Thu/Chi</h1>
            <p class="text-secondary mb-0">Nhập thông tin giao dịch nội bộ.</p>
        </div>

        <?php if (isset($error) && is_string($error) && $error !== ''): ?>
            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form class="card border-0 shadow-sm" action="<?= BASE_URL ?>/finance/store" method="POST">
            <div class="card-body p-4">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                >

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="type" class="form-label">Loại giao dịch <span class="text-danger">*</span></label>
                        <select class="form-select" id="type" name="type" required>
                            <option value="income" <?= $values['type'] === 'income' ? 'selected' : '' ?>>Thu</option>
                            <option value="expense" <?= $values['type'] === 'expense' ? 'selected' : '' ?>>Chi</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="category" class="form-label">Khoản mục thu/chi <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            class="form-control"
                            id="category"
                            name="category"
                            value="<?= htmlspecialchars($values['category'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            list="finance-category-suggestions"
                            maxlength="100"
                            placeholder="Ví dụ: Góp vốn, Lương nhân viên, Điện nước &amp; Internet..."
                            required
                        >
                        <datalist id="finance-category-suggestions"></datalist>
                    </div>
                    <div class="col-md-6">
                        <label for="amount" class="form-label">Số tiền (VND) <span class="text-danger">*</span></label>
                        <input
                            type="number"
                            class="form-control"
                            id="amount"
                            name="amount"
                            value="<?= htmlspecialchars(\App\Core\CurrencyFormatter::formatInput((string) $values['amount']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            min="0.01"
                            max="9999999999999.99"
                            step="0.01"
                            required
                        >
                        <div id="amount-preview" class="form-text" style="color: #0F4C45;" aria-live="polite"></div>
                    </div>
                    <div class="col-md-6">
                        <label for="payment_method" class="form-label">Hình thức thanh toán <span class="text-danger">*</span></label>
                        <select class="form-select" id="payment_method" name="payment_method" required>
                            <?php foreach ($paymentMethods as $paymentMethod): ?>
                                <option
                                    value="<?= htmlspecialchars($paymentMethod, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                    <?= $values['payment_method'] === $paymentMethod ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($paymentMethod, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="trans_date" class="form-label">Ngày giao dịch <span class="text-danger">*</span></label>
                        <input
                            type="date"
                            class="form-control"
                            id="trans_date"
                            name="trans_date"
                            value="<?= htmlspecialchars($values['trans_date'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            required
                        >
                    </div>
                    <div class="col-md-6">
                        <label for="employee_id" class="form-label">Nhân viên thực hiện</label>
                        <select class="form-select" id="employee_id" name="employee_id">
                            <option value="">Không chọn</option>
                            <?php foreach ($employees as $employee): ?>
                                <?php
                                $employeeCode = (string) ($employee['code'] ?? $employee['employee_code'] ?? '');
                                $employeeName = trim((string) ($employee['full_name'] ?? ''));
                                if ($employeeName === '') {
                                    $employeeName = (string) ($employee['name'] ?? '');
                                }
                                ?>
                                <option
                                    value="<?= htmlspecialchars((string) $employee['id'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                    <?= $values['employee_id'] === (string) $employee['id'] ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars(
                                        ($employeeCode !== '' ? $employeeCode . ' - ' : '') . $employeeName,
                                        ENT_QUOTES | ENT_SUBSTITUTE,
                                        'UTF-8'
                                    ) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label">Nội dung / Diễn giải</label>
                        <textarea
                            class="form-control"
                            id="description"
                            name="description"
                            rows="4"
                            maxlength="255"
                            placeholder="Ghi rõ người nộp/nhận tiền hoặc nội dung chi tiết."
                        ><?= htmlspecialchars($values['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white border-0 px-4 pb-4">
                <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/finance/index">Hủy</a>
                <button type="submit" class="btn btn-primary ms-2">
                    Lưu giao dịch
                </button>
            </div>
        </form>
    </div>
</main>

<script>
(() => {
    const typeSelect = document.getElementById('type');
    const categorySuggestions = document.getElementById('finance-category-suggestions');
    const amountInput = document.getElementById('amount');
    const amountPreview = document.getElementById('amount-preview');
    const suggestionsByType = {
        income: ['Góp vốn kinh doanh', 'Thu hồi công nợ', 'Thu hoàn tiền nhà cung cấp', 'Thu khác'],
        expense: ['Lương nhân viên', 'Thuê mặt bằng', 'Điện nước & Internet', 'Chi phí vận hành', 'Văn phòng phẩm', 'Chi khác'],
    };

    const updateCategorySuggestions = () => {
        categorySuggestions.replaceChildren();
        suggestionsByType[typeSelect.value].forEach((category) => {
            const option = document.createElement('option');
            option.value = category;
            categorySuggestions.appendChild(option);
        });
    };

    const updateAmountPreview = () => {
        const amount = Number(amountInput.value);
        amountPreview.textContent = Number.isFinite(amount) && amount > 0
            ? 'Số tiền bằng số định dạng: ' + amount.toLocaleString('vi-VN') + ' đ'
            : '';
    };

    typeSelect.addEventListener('change', updateCategorySuggestions);
    amountInput.addEventListener('input', updateAmountPreview);
    updateCategorySuggestions();
    updateAmountPreview();
})();
</script>
