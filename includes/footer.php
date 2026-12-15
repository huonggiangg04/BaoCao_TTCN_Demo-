<?php
// =====================================================================
// includes/footer.php – phần CUỐI của MỌI trang công khai
// (đóng thẻ <main> mà header.php đã mở)
//
// CSS của file này: mục "4. CHÂN TRANG" trong assets/css/style.css
// =====================================================================
?>
</main>

<footer class="site-footer">
    <div class="container site-footer__inner">

        <div class="site-footer__about">
            <strong class="site-footer__brand"><span aria-hidden="true">🍅</span> Sổ tay cà chua</strong>
            <p>Sổ tay hướng dẫn canh tác cà chua – Báo cáo thực tập cơ sở.</p>
        </div>

        <nav class="site-footer__column" aria-label="Khám phá">
            <h2 class="site-footer__title">Khám phá</h2>
            <ul>
                <li><a href="<?= url('public/posts.php') ?>">Bài viết</a></li>
                <li><a href="<?= url('public/pests.php') ?>">Tra cứu sâu bệnh</a></li>
                <li><a href="<?= url('public/calendar.php') ?>">Lịch canh tác</a></li>
                <li><a href="<?= url('public/community.php') ?>">Góc cộng đồng</a></li>
            </ul>
        </nav>

        <div class="site-footer__column">
            <h2 class="site-footer__title">Quản trị</h2>
            <ul>
                <li><a href="<?= url('admin/login.php') ?>">Đăng nhập quản trị</a></li>
            </ul>
            <!-- TODO (hỏi nhóm): thêm email liên hệ ở đây nếu dự án có -->
        </div>

    </div>
    <div class="site-footer__bottom">© <?= date('Y') ?> Sổ tay cà chua</div>
</footer>

<?php if (!empty($siteUser)): ?><nav class="gp-mobile-nav" aria-label="Điều hướng nhanh"><?php foreach([['home','Trang chủ','⌂','public/index.php'],['calendar','Vườn tôi','🌱','public/calendar.php'],['record','Ghi nhận','＋','public/quick_record.php'],['pests','Tra cứu','⌕','public/pests.php'],['profile','Cá nhân','☷','public/garden.php']] as $n): ?><a href="<?= e(url($n[3])) ?>" <?= $active===$n[0]?'aria-current="page"':'' ?>><span aria-hidden="true"><?= $n[2] ?></span><?= e($n[1]) ?></a><?php endforeach; ?></nav><?php endif; ?>
<script defer src="<?= e(url('assets/js/garden-plus.js?v='.filemtime(__DIR__.'/../assets/js/garden-plus.js'))) ?>"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>

</html>
