<?php
$escape = static fn (mixed $value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
$companyHotline = defined('COMPANY_HOTLINE')
    ? COMPANY_HOTLINE
    : '0978110860';
$companyAddress = defined('COMPANY_ADDRESS')
    ? COMPANY_ADDRESS
    : 'Khóm 7, Phường Long Đức, tỉnh Vĩnh Long';
?>
<style>
.shop-about-hero-content .shop-about-headline {
    color: #FFFFFF !important;
    font-size: 1.85rem !important;
    font-weight: 700 !important;
    line-height: 1.35 !important;
    margin: 12px 0 !important;
    display: block !important;
    opacity: 1 !important;
    visibility: visible !important;
}
</style>
<main class="container-fluid px-3 px-lg-5 py-4 py-lg-5">
    <section class="shop-about mx-auto" style="max-width: 1200px;">
        <div class="shop-subpage-navigation">
            <a class="shop-return-link" href="<?= BASE_URL ?>/shop/index">
                ← Quay lại danh sách sản phẩm
            </a>
            <?php
            $hideProductsLink = true;
            require __DIR__ . '/_quick_nav.php';
            unset($hideProductsLink);
            ?>
        </div>
        <div class="shop-about-hero mb-4">
            <div class="shop-about-hero-content">
                <p class="text-uppercase fw-semibold mb-2">Đồng hành cùng công nghệ</p>
                <h1
                    class="shop-about-headline"
                    style="color: #FFFFFF !important; font-size: 1.85rem !important; font-weight: 700 !important; line-height: 1.35 !important; margin: 12px 0 !important; display: block !important; opacity: 1 !important; visibility: visible !important;"
                >
                    Công ty TNHH Văn Toàn — Giải pháp công nghệ &amp; Thiết bị chính hãng
                </h1>
                <p class="lead mb-0">
                    Cung cấp thiết bị công nghệ, điện tử và phụ kiện chính hãng,
                    cùng trải nghiệm mua sắm rõ ràng, thuận tiện và đáng tin cậy.
                </p>
            </div>
            <svg class="shop-about-hero-art" viewBox="0 0 240 180" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false">
                <rect x="82" y="18" width="92" height="144" rx="12"></rect>
                <rect x="92" y="32" width="72" height="108" rx="5"></rect>
                <circle cx="128" cy="151" r="3"></circle>
                <path d="M18 45h38l14 14h12M18 90h24l12-12h14M174 52h21l16-16h12M174 112h22l14 14h13"></path>
                <circle cx="18" cy="45" r="4"></circle>
                <circle cx="18" cy="90" r="4"></circle>
                <circle cx="222" cy="36" r="4"></circle>
                <circle cx="223" cy="126" r="4"></circle>
                <path d="M109 65h38M109 78h28M109 103h38M109 116h28"></path>
            </svg>
        </div>

        <div class="about-stats-grid" aria-label="Điểm nổi bật">
            <article class="about-stat-card">
                <div class="about-stat-value">100%</div>
                <div class="about-stat-description">Sản phẩm chính hãng, nguồn gốc rõ ràng</div>
            </article>
            <article class="about-stat-card">
                <div class="about-stat-value">8+ Nhóm</div>
                <div class="about-stat-description">Danh mục thiết bị &amp; phụ kiện công nghệ</div>
            </article>
            <article class="about-stat-card">
                <div class="about-stat-value">COD / VNPay</div>
                <div class="about-stat-description">Thanh toán linh hoạt, xuất hóa đơn đầy đủ</div>
            </article>
            <article class="about-stat-card">
                <div class="about-stat-value">08:00 – 21:00</div>
                <div class="about-stat-description">Tư vấn &amp; xử lý đơn hàng xuyên suốt tuần</div>
            </article>
        </div>

        <div class="row g-4 mb-4">
            <section class="col-12 col-md-6">
                <div class="shop-about-card h-100 p-4">
                    <div class="about-section-heading">
                        <span class="about-icon-box" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <rect x="3" y="4" width="18" height="12" rx="2"></rect>
                                <path d="M8 20h8M12 16v4M7 8h6M7 11h10"></path>
                            </svg>
                        </span>
                        <h2 class="h4 fw-bold mb-0">Sản phẩm và dịch vụ</h2>
                    </div>
                    <p>
                        Danh mục của chúng tôi bao gồm điện thoại, máy tính, thiết bị điện tử
                        và phụ kiện công nghệ. Đội ngũ hỗ trợ sẵn sàng giúp bạn chọn sản phẩm
                        phù hợp với nhu cầu sử dụng.
                    </p>
                    <div class="about-category-grid">
                        <div class="about-category">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <rect x="6" y="2.5" width="12" height="19" rx="2"></rect>
                                <path d="M10 5h4M11 18.5h2"></path>
                            </svg>
                            <span>Điện thoại thông minh</span>
                        </div>
                        <div class="about-category">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="13" rx="1.5"></rect>
                                <path d="M2 20h20l-2-3H4l-2 3Z"></path>
                            </svg>
                            <span>Laptop cao cấp</span>
                        </div>
                        <div class="about-category">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <rect x="5" y="2.5" width="14" height="19" rx="2"></rect>
                                <path d="M10 5h4M11 18.5h2"></path>
                            </svg>
                            <span>Máy tính bảng</span>
                        </div>
                        <div class="about-category">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M8 3 6 6v12l2 3M16 3l2 3v12l-2 3"></path>
                                <rect x="7" y="6" width="10" height="12" rx="3"></rect>
                                <path d="M10 9h4M10 12h4"></path>
                            </svg>
                            <span>Đồng hồ thông minh</span>
                        </div>
                        <div class="about-category">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M4 13v-2a8 8 0 0 1 16 0v2"></path>
                                <rect x="3" y="12" width="4" height="7" rx="2"></rect>
                                <rect x="17" y="12" width="4" height="7" rx="2"></rect>
                            </svg>
                            <span>Tai nghe &amp; Âm thanh</span>
                        </div>
                        <div class="about-category">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V10Z"></path>
                                <path d="M9 21v-7h6v7M12 6v3M10.5 7.5h3"></path>
                            </svg>
                            <span>Phụ kiện &amp; Nhà thông minh</span>
                        </div>
                    </div>
                </div>
            </section>
            <section class="col-12 col-md-6">
                <div class="shop-about-card h-100 p-4">
                    <div class="about-section-heading">
                        <span class="about-icon-box" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path d="m12 3 8 3v5c0 5-3.4 8.3-8 10-4.6-1.7-8-5-8-10V6l8-3Z"></path>
                                <path d="m8.5 12 2.3 2.3 4.8-5"></path>
                            </svg>
                        </span>
                        <h2 class="h4 fw-bold mb-0">Cam kết của chúng tôi</h2>
                    </div>
                    <ul class="shop-about-list mb-0">
                        <li>Sản phẩm chính hãng, thông tin và nguồn gốc minh bạch.</li>
                        <li>Hỗ trợ bảo hành theo chính sách của sản phẩm.</li>
                        <li>Hóa đơn, chứng từ đầy đủ theo quy định.</li>
                        <li>Hỗ trợ thanh toán linh hoạt qua COD và VNPay.</li>
                    </ul>
                </div>
            </section>
        </div>

        <section class="shop-about-card p-4 p-lg-5" aria-labelledby="shop-about-contact">
            <h2 class="h4 fw-bold mb-3" id="shop-about-contact">Liên hệ và giờ làm việc</h2>
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <div class="about-contact-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M6.6 3.5h3l1.5 4-2 1.5a15 15 0 0 0 5.9 5.9l1.5-2 4 1.5v3a2 2 0 0 1-2.2 2A17.5 17.5 0 0 1 4.6 5.7a2 2 0 0 1 2-2.2Z"></path>
                        </svg>
                        <div><div class="shop-about-label">Hotline</div><div><?= $escape($companyHotline) ?></div></div>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="about-contact-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                            <path d="m4 7 8 6 8-6"></path>
                        </svg>
                        <div>
                            <div class="shop-about-label">Email</div>
                            <a href="mailto:<?= $escape(MAIL_FROM_EMAIL) ?>"><?= $escape(MAIL_FROM_EMAIL) ?></a>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="about-contact-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"></path>
                            <circle cx="12" cy="10" r="2.5"></circle>
                        </svg>
                        <div><div class="shop-about-label">Địa chỉ</div><div><?= $escape($companyAddress) ?></div></div>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="about-contact-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M12 7v5l3 2"></path>
                        </svg>
                        <div>
                            <div class="shop-about-label">Giờ làm việc</div>
                            <div>08:00 – 21:00 (Thứ 2 – Chủ nhật, kể cả ngày lễ)</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </section>
</main>
