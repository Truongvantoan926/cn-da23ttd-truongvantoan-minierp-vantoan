<?php
$escape = static fn (mixed $value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
?>
<style>
    input:-webkit-autofill,
    input:-webkit-autofill:hover,
    input:-webkit-autofill:focus {
        -webkit-box-shadow: 0 0 0 1000px #FFFFFF inset !important;
        transition: background-color 5000s ease-in-out 0s;
    }
</style>
<main class="container flex-grow-1 py-4 py-lg-5">
    <div class="mx-auto" style="max-width: 900px;">
        <div class="mb-4">
            <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/customer/index">Quay lại danh sách</a>
            <h1 class="h3 mt-3 mb-1">Thêm khách hàng</h1>
            <p class="text-secondary mb-0">Nhập thông tin khách hàng.</p>
        </div>

        <?php if (isset($error) && is_string($error) && $error !== ''): ?>
            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form class="card border-0 shadow-sm" action="<?= BASE_URL ?>/customer/store" method="POST" autocomplete="off">
            <div class="card-body p-4">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                >

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="code" class="form-label">Mã khách hàng <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            class="form-control"
                            id="code"
                            name="code"
                            value="<?= htmlspecialchars($values['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            maxlength="30"
                            pattern="[A-Za-z0-9][A-Za-z0-9_-]{0,29}"
                            required
                        >
                    </div>
                    <div class="col-md-6">
                        <label for="name" class="form-label">Tên khách hàng <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            class="form-control"
                            id="name"
                            name="name"
                            value="<?= htmlspecialchars($values['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            maxlength="180"
                            required
                        >
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="form-label">Số điện thoại</label>
                        <input
                            type="tel"
                            class="form-control"
                            id="phone"
                            name="phone"
                            autocomplete="off"
                            value="<?= htmlspecialchars($values['phone'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            maxlength="30"
                        >
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email</label>
                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            name="email"
                            autocomplete="off"
                            value="<?= htmlspecialchars($values['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            maxlength="190"
                        >
                    </div>
                    <div class="col-md-6">
                        <label for="type" class="form-label">Phân loại <span class="text-danger">*</span></label>
                        <select class="form-select" id="type" name="type" required>
                            <option value="individual" <?= $values['type'] === 'individual' ? 'selected' : '' ?>>Cá nhân</option>
                            <option value="business" <?= $values['type'] === 'business' ? 'selected' : '' ?>>Doanh nghiệp</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="address" class="form-label">Địa chỉ</label>
                        <input
                            type="text"
                            class="form-control"
                            id="address"
                            name="address"
                            autocomplete="off"
                            value="<?= htmlspecialchars($values['address'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            maxlength="255"
                        >
                    </div>
                    <div class="col-md-6">
                        <label for="bank_name" class="form-label">Tên ngân hàng</label>
                        <input
                            type="text"
                            class="form-control"
                            id="bank_name"
                            name="bank_name"
                            value="<?= htmlspecialchars($values['bank_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            maxlength="120"
                        >
                    </div>
                    <div class="col-md-6">
                        <label for="bank_account" class="form-label">Số tài khoản</label>
                        <input
                            type="text"
                            class="form-control"
                            id="bank_account"
                            name="bank_account"
                            value="<?= htmlspecialchars($values['bank_account'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            maxlength="50"
                        >
                    </div>
                    <div class="col-md-6">
                        <label for="bank_owner" class="form-label">Chủ tài khoản</label>
                        <input
                            type="text"
                            class="form-control"
                            id="bank_owner"
                            name="bank_owner"
                            value="<?= htmlspecialchars($values['bank_owner'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            maxlength="150"
                        >
                    </div>
                    <div class="col-md-6">
                        <label for="employee_id" class="form-label">Nhân viên lập phiếu</label>
                        <select class="form-select" id="employee_id" name="employee_id">
                            <option value="">Không chọn</option>
                            <?php foreach ($employees as $employee): ?>
                                <?php $employeeId = (string) $employee['id']; ?>
                                <option
                                    value="<?= $escape($employeeId) ?>"
                                    <?= $values['employee_id'] === $employeeId ? 'selected' : '' ?>
                                >
                                    <?= $escape($employee['code'] . ' - ' . $employee['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <div
                            class="d-flex justify-content-between align-items-center"
                            style="margin-bottom: 14px; line-height: 1.5;"
                        >
                            <h2 class="h6 mb-0" style="color: #0F4C45;">
                                Chọn sản phẩm cho khách hàng (Tùy chọn)
                            </h2>
                            <button type="button" class="btn btn-outline-success btn-sm" id="add-product-row">
                                Thêm dòng sản phẩm
                            </button>
                        </div>
                        <div
                            id="customer-product-rows"
                            style="padding: 16px; border-radius: 10px; border: 1px solid #E5E7EB; background-color: #FAF8F2;"
                        >
                            <?php foreach ($productItems as $item): ?>
                                <div class="row g-3 align-items-end customer-product-row mb-3">
                                    <div class="col-lg-5 col-md-6">
                                        <label class="form-label">Sản phẩm</label>
                                        <select name="product_id[]" class="form-select product-select">
                                            <option value="">-- Chọn sản phẩm --</option>
                                            <?php foreach ($products as $product): ?>
                                                <?php
                                                $stock = (int) $product['stock_qty'];
                                                $productId = (string) $product['id'];
                                                ?>
                                                <option
                                                    value="<?= $escape($productId) ?>"
                                                    data-price="<?= $escape($product['sale_price']) ?>"
                                                    <?= (string) $item['product_id'] === $productId ? 'selected' : '' ?>
                                                    <?= $stock === 0 ? 'disabled' : '' ?>
                                                >[<?= $escape($product['sku']) ?>] <?= $escape($product['name']) ?> - Giá: <?= $escape($product['sale_price']) ?> đ (Tồn: <?= $stock ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-sm-4 col-lg-2">
                                        <label class="form-label">Số lượng</label>
                                        <input
                                            type="number"
                                            name="qty[]"
                                            class="form-control product-qty"
                                            min="1"
                                            step="1"
                                            value="<?= $escape($item['qty']) ?>"
                                        >
                                    </div>
                                    <div class="col-sm-5 col-lg-3">
                                        <label class="form-label">Đơn giá (VND)</label>
                                        <input
                                            type="number"
                                            name="unit_price[]"
                                            class="form-control product-price"
                                            min="0"
                                            step="0.01"
                                            value="<?= $escape($item['unit_price']) ?>"
                                        >
                                    </div>
                                    <div class="col-sm-3 col-lg-2">
                                        <button type="button" class="btn btn-outline-danger w-100 remove-product-row">
                                            Xóa
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="text-end mt-3 fw-semibold" style="color: #0F4C45;">
                            Tổng tiền hàng: <span id="product-subtotal">0</span> đ
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white border-0 px-4 pb-4">
                <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/customer/index">Hủy</a>
                <button type="submit" class="btn btn-primary ms-2">
                    <i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>
                    Lưu khách hàng
                </button>
            </div>
        </form>
    </div>
</main>

<template id="customer-product-row-template">
    <div class="row g-3 align-items-end customer-product-row mb-3">
        <div class="col-lg-5 col-md-6">
            <label class="form-label">Sản phẩm</label>
            <select name="product_id[]" class="form-select product-select">
                <option value="">-- Chọn sản phẩm --</option>
                <?php foreach ($products as $product): ?>
                    <?php $stock = (int) $product['stock_qty']; ?>
                    <option
                        value="<?= $escape($product['id']) ?>"
                        data-price="<?= $escape($product['sale_price']) ?>"
                        <?= $stock === 0 ? 'disabled' : '' ?>
                    >[<?= $escape($product['sku']) ?>] <?= $escape($product['name']) ?> - Giá: <?= $escape($product['sale_price']) ?> đ (Tồn: <?= $stock ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-4 col-lg-2">
            <label class="form-label">Số lượng</label>
            <input type="number" name="qty[]" class="form-control product-qty" min="1" step="1">
        </div>
        <div class="col-sm-5 col-lg-3">
            <label class="form-label">Đơn giá (VND)</label>
            <input type="number" name="unit_price[]" class="form-control product-price" min="0" step="0.01">
        </div>
        <div class="col-sm-3 col-lg-2">
            <button type="button" class="btn btn-outline-danger w-100 remove-product-row">Xóa</button>
        </div>
    </div>
</template>

<script>
    (() => {
        const rows = document.getElementById('customer-product-rows');
        const template = document.getElementById('customer-product-row-template');
        const subtotal = document.getElementById('product-subtotal');
        const formatter = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 2 });

        const updateSubtotal = () => {
            let total = 0;
            rows.querySelectorAll('.customer-product-row').forEach((row) => {
                const quantity = Number(row.querySelector('.product-qty').value);
                const price = Number(row.querySelector('.product-price').value);
                if (Number.isFinite(quantity) && Number.isFinite(price)) {
                    total += quantity * price;
                }
            });
            subtotal.textContent = formatter.format(total);
        };

        document.getElementById('add-product-row').addEventListener('click', () => {
            rows.appendChild(template.content.cloneNode(true));
        });

        rows.addEventListener('click', (event) => {
            if (event.target.closest('.remove-product-row')) {
                event.target.closest('.customer-product-row').remove();
                updateSubtotal();
            }
        });

        rows.addEventListener('change', (event) => {
            if (event.target.matches('.product-select')) {
                const selectedOption = event.target.selectedOptions[0];
                const priceField = event.target.closest('.customer-product-row').querySelector('.product-price');
                priceField.value = selectedOption.dataset.price || '';
                updateSubtotal();
            }
        });

        rows.addEventListener('input', (event) => {
            if (event.target.matches('.product-qty, .product-price')) {
                updateSubtotal();
            }
        });

        updateSubtotal();
    })();
</script>
