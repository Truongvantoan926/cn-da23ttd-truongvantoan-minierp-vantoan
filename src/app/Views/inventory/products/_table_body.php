<tbody id="product-table-body">
    <?php if ($products === []): ?>
        <tr data-product-empty-row>
            <td colspan="8" class="text-center text-secondary py-5">
                <?= $search === '' ? 'Chưa có sản phẩm nào.' : 'Không tìm thấy sản phẩm nào phù hợp' ?>
            </td>
        </tr>
    <?php else: ?>
        <?php foreach ($products as $product): ?>
            <?php $isLowStock = (float) $product['stock_qty'] <= (float) $product['min_stock']; ?>
            <tr
                class="<?= $isLowStock ? 'table-warning' : '' ?>"
                data-product-row
                data-product-name="<?= htmlspecialchars((string) $product['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
            >
                <td class="ps-4 fw-semibold" style="white-space: nowrap;">
                    <?= htmlspecialchars((string) $product['sku'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </td>
                <td><?= htmlspecialchars((string) $product['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) ($product['category_name'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) $product['unit'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td class="text-end text-nowrap">
                    <?= \App\Core\CurrencyFormatter::format($product['cost_price']) ?>&nbsp;₫
                </td>
                <td class="text-end text-nowrap">
                    <?= \App\Core\CurrencyFormatter::format($product['sale_price']) ?>&nbsp;₫
                </td>
                <td class="text-end">
                    <?= (int) $product['stock_qty'] ?>
                    <?php if ($isLowStock): ?>
                        <span class="badge text-bg-danger ms-1">Cần nhập thêm</span>
                    <?php endif; ?>
                </td>
                <td class="text-end pe-4 text-nowrap">
                    <a
                        class="btn btn-sm btn-outline-secondary me-1"
                        href="<?= BASE_URL ?>/product/show/<?= rawurlencode((string) $product['id']) ?>"
                        aria-label="Xem chi tiết sản phẩm <?= htmlspecialchars((string) $product['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    >
                        Xem
                    </a>
                    <?php if ($canManage): ?>
                        <a
                            class="btn btn-sm btn-outline-primary me-1"
                            href="<?= BASE_URL ?>/product/edit/<?= rawurlencode((string) $product['id']) ?>"
                            aria-label="Sửa sản phẩm <?= htmlspecialchars((string) $product['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                        >
                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                            <span class="d-none d-md-inline ms-1">Sửa</span>
                        </a>
                        <form
                            class="d-inline"
                            action="<?= BASE_URL ?>/product/delete/<?= rawurlencode((string) $product['id']) ?>"
                            method="POST"
                            onsubmit="return confirm('Bạn có chắc chắn muốn xóa sản phẩm này?');"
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
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
</tbody>
