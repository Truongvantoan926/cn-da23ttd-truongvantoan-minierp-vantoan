</div>
<footer class="app-footer">
    <div class="container-fluid d-flex align-items-center justify-content-between gap-3 flex-wrap">
        <a href="<?= BASE_URL ?>/dashboard/index" aria-label="Trang chủ Công ty TNHH Văn Toàn">
            <?php
            $brandVariant = 'light';
            $brandContext = 'footer';
            require dirname(__DIR__) . '/partials/brand_logo.php';
            unset($brandVariant, $brandContext);
            ?>
        </a>
        <span class="small text-secondary">© <?= date('Y') ?> Công ty TNHH Văn Toàn</span>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
