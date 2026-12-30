<?php $customerTypes = ['individual' => 'Cá nhân', 'business' => 'Doanh nghiệp']; ?>
<tbody id="customer-table-body">
    <?php if ($customers === []): ?>
        <tr data-customer-empty-row>
            <td colspan="7" class="text-center text-secondary py-5">
                <?= $search !== '' ? 'Không tìm thấy khách hàng phù hợp.' : 'Chưa có khách hàng nào.' ?>
            </td>
        </tr>
    <?php else: ?>
        <?php foreach ($customers as $index => $customer): ?>
            <?php
            $type = (string) $customer['type'];
            $typeLabel = $customerTypes[$type] ?? $type;
            $rowNumber = ((int) $pagination['current_page'] - 1)
                * (int) $pagination['per_page']
                + $index + 1;
            $isNewCustomer = isset($newCustomerId)
                && (int) $customer['id'] === $newCustomerId;
            ?>
            <tr
                class="<?= $isNewCustomer ? 'new-customer-row' : '' ?>"
                data-customer-row
                data-customer-name="<?= htmlspecialchars((string) $customer['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
            >
                <td class="ps-4"><?= $rowNumber ?></td>
                <td class="fw-semibold">
                    <?= htmlspecialchars((string) $customer['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </td>
                <td><?= htmlspecialchars((string) $customer['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) ($customer['phone'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) ($customer['email'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td>
                    <span class="badge <?= $type === 'individual' ? 'text-bg-info' : 'text-bg-primary' ?>">
                        <?= htmlspecialchars($typeLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    </span>
                </td>
                <td class="text-end pe-4 text-nowrap">
                    <a
                        class="btn btn-sm btn-outline-success me-1"
                        href="<?= BASE_URL ?>/customer/show/<?= rawurlencode((string) $customer['id']) ?>"
                    >Xem</a>
                    <?php if ($canManage): ?>
                        <a
                            class="btn btn-sm btn-outline-primary me-1"
                            href="<?= BASE_URL ?>/customer/edit/<?= rawurlencode((string) $customer['id']) ?>"
                            aria-label="Sửa khách hàng <?= htmlspecialchars((string) $customer['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                        >Sửa</a>
                        <form
                            class="d-inline"
                            action="<?= BASE_URL ?>/customer/delete/<?= rawurlencode((string) $customer['id']) ?>"
                            method="POST"
                            onsubmit="return confirm('Bạn có chắc chắn muốn xóa khách hàng này?');"
                        >
                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            >
                            <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
</tbody>
