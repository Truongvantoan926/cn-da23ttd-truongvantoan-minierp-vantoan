<footer class="shop-footer">
    <div class="container shop-footer-content">
        <div class="row g-4">
            <section class="col-12 col-md-4" aria-label="Giới thiệu cửa hàng">
                <a class="shop-footer-brand" href="<?= BASE_URL ?>/shop/index">
                    <?php
                    $brandVariant = 'dark';
                    $brandContext = 'footer';
                    require dirname(__DIR__) . '/partials/brand_logo.php';
                    unset($brandVariant, $brandContext);
                    ?>
                </a>
                <p class="shop-footer-description mb-0">
                    Công ty TNHH Văn Toàn cung cấp thiết bị công nghệ chính hãng, giúp bạn dễ dàng
                    tìm chọn sản phẩm phù hợp và an tâm khi mua sắm.
                </p>
            </section>

            <section class="col-12 col-md-4" aria-labelledby="shop-footer-contact">
                <h2 class="shop-footer-heading" id="shop-footer-contact">Thông tin liên hệ</h2>
                <ul class="shop-footer-information">
                    <li>Hotline: 0978110860</li>
                    <li>
                        Email:
                        <a href="mailto:<?= htmlspecialchars(MAIL_FROM_EMAIL, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <?= htmlspecialchars(MAIL_FROM_EMAIL, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </a>
                    </li>
                    <li>Địa chỉ: Khóm 7, Phường Long Đức, tỉnh Vĩnh Long</li>
                </ul>
            </section>

            <section class="col-12 col-md-4" aria-labelledby="shop-footer-support">
                <h2 class="shop-footer-heading" id="shop-footer-support">Hỗ trợ mua hàng</h2>
                <ul class="shop-footer-information">
                    <li>Giờ làm việc: 08:00 – 21:00 (Thứ 2 – Chủ nhật)</li>
                    <li>Thanh toán an toàn qua VNPay hoặc COD (thanh toán khi nhận hàng).</li>
                    <li>Cam kết hỗ trợ khách hàng trong suốt quá trình mua sắm.</li>
                </ul>
            </section>
        </div>
    </div>

    <div class="shop-footer-bottom">
        © <?= date('Y') ?> Công ty TNHH Văn Toàn. Bảo lưu mọi quyền.
    </div>
</footer>
<script>
document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.classList.contains('shop-wishlist-form')) {
        return;
    }

    event.preventDefault();
    const button = form.querySelector('button[type="submit"]');
    if (!button || button.disabled) {
        return;
    }
    button.disabled = true;

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: new FormData(form)
        });
        const result = await response.json();
        if (!response.ok || result.success !== true) {
            throw new Error(result.message || 'Không thể cập nhật danh sách yêu thích.');
        }

        const count = document.getElementById('wishlist-count');
        if (count) {
            count.textContent = String(result.count);
        }

        if (button.classList.contains('btn-wishlist')) {
            const isFavorite = result.is_favorite === true;
            button.setAttribute('aria-pressed', String(isFavorite));
            button.setAttribute('aria-label', isFavorite ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích');
            button.title = isFavorite ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích';
        }

        if (form.dataset.removeWishlistCard === 'true' && result.is_favorite === false) {
            const card = form.closest('.shop-product-card');
            const results = document.getElementById('shop-product-results');
            card?.remove();
            if (results && !results.querySelector('.shop-product-card')) {
                const emptyState = document.createElement('div');
                emptyState.className = 'alert alert-light border text-center py-5';
                emptyState.textContent = 'Bạn chưa lưu sản phẩm yêu thích nào.';
                results.replaceChildren(emptyState);
            }
        }
    } catch (error) {
        console.error(error);
        const feedback = form.querySelector('[data-wishlist-feedback]');
        if (feedback) {
            feedback.textContent = error instanceof Error
                ? error.message
                : 'Không thể cập nhật danh sách yêu thích.';
        }
    } finally {
        if (button.isConnected) {
            button.disabled = false;
        }
    }
});
</script>
</body>
</html>
