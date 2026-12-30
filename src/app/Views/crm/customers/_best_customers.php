<section class="card border-0 shadow-sm mb-4" id="customer-best-customers" aria-labelledby="best-customers-title">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
        <h2 class="h5 mb-0" id="best-customers-title">Khách hàng mua nhiều nhất</h2>
        <span class="badge text-bg-light border">
            <?= $period === 'week' ? 'Tuần này' : ($period === 'month' ? 'Tháng này' : 'Tất cả') ?>
        </span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col" class="ps-4">Hạng</th>
                    <th scope="col" class="text-nowrap">Mã KH</th>
                    <th scope="col">Tên khách hàng</th>
                    <th scope="col" class="text-end text-nowrap">Số đơn</th>
                    <th scope="col" class="text-end pe-4 text-nowrap">Tổng tiền đã mua</th>
                    <th scope="col" class="text-end pe-4">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($bestCustomers === []): ?>
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-4">
                            Chưa có giao dịch mua hàng trong kỳ này
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($bestCustomers as $rank => $customer): ?>
                        <tr>
                            <td class="ps-4"><?= $rank + 1 ?></td>
                            <td class="text-nowrap">
                                <?= htmlspecialchars((string) $customer['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            </td>
                            <td>
                                <?= htmlspecialchars((string) $customer['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            </td>
                            <td class="text-end text-nowrap"><?= (int) $customer['total_orders'] ?></td>
                            <td class="text-end pe-4 text-nowrap">
                                <?= \App\Core\CurrencyFormatter::format($customer['total_purchased']) ?>&nbsp;₫
                            </td>
                            <td class="text-end pe-4 text-nowrap">
                                <a
                                    class="btn btn-sm btn-outline-success me-1"
                                    href="<?= BASE_URL ?>/customer/show/<?= rawurlencode((string) $customer['id']) ?>"
                                >Xem</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
