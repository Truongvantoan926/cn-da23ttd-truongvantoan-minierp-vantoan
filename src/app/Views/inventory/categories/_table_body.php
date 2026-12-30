<tbody id="category-table-body">
    <?php if ($categories === []): ?>
        <tr data-category-empty-row>
            <td colspan="4" class="text-center text-secondary py-5">
                <?= $search === '' ? 'Chưa có danh mục nào.' : 'Không tìm thấy danh mục phù hợp.' ?>
            </td>
        </tr>
    <?php else: ?>
        <?php $stt = 1; ?>
        <?php foreach ($categories as $category): ?>
            <?php $isNewCategory = isset($newCategoryId) && (int) $category['id'] === $newCategoryId; ?>
            <tr
                class="<?= $isNewCategory ? 'new-category-row' : '' ?>"
                data-category-row
                data-category-name="<?= htmlspecialchars((string) $category['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
            >
                <td class="ps-4 text-secondary" data-category-number>
                    <?= $stt++ ?>
                </td>
                <td class="fw-semibold">
                    <?= htmlspecialchars((string) $category['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </td>
                <td class="text-end">
                    <?= (int) $category['product_count'] ?>
                </td>
                <td class="text-end pe-4 text-nowrap">
                    <a
                        class="btn btn-sm btn-outline-secondary me-1"
                        href="<?= BASE_URL ?>/category/show/<?= rawurlencode((string) $category['id']) ?>"
                        aria-label="Xem danh mục <?= htmlspecialchars((string) $category['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    >
                        Xem
                    </a>
                    <?php if ($canManage): ?>
                    <a
                        class="btn btn-sm btn-outline-primary me-1"
                        href="<?= BASE_URL ?>/category/edit/<?= rawurlencode((string) $category['id']) ?>"
                        aria-label="Sửa danh mục <?= htmlspecialchars((string) $category['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    >
                        Sửa
                    </a>
                    <form
                        class="d-inline"
                        action="<?= BASE_URL ?>/category/delete/<?= rawurlencode((string) $category['id']) ?>"
                        method="POST"
                        onsubmit="return confirm('Bạn có chắc chắn muốn xóa danh mục này?');"
                    >
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                        >
                        <button type="submit" class="btn btn-sm btn-outline-danger">
                            Xóa
                        </button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
</tbody>
