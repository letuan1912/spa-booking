<?php
require_once __DIR__ . '/config/config.php';
$pageTitle = 'Trang chủ';
$pageDesc = 'Lotus Spa — maison de beauté tại Sài Gòn. Massage trị liệu, Gold Facial, liệu trình couple và không gian im lặng.';

$services = $pdo->query("SELECT * FROM services WHERE status='active' ORDER BY price DESC LIMIT 6")->fetchAll();
$staff = $pdo->query("SELECT * FROM staff WHERE status='active' ORDER BY id LIMIT 4")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="hero" style="background-image:url('<?= spaImg('hero', 2000) ?>')">
    <div class="hero-veil"></div>
    <div class="container hero-inner">
        <p class="eyebrow">Maison de Beauté · Sài Gòn</p>
        <h1>Im lặng.<br>Rồi da, cơ, hơi thở<br>tự trở về.</h1>
        <p>Lotus không phải chỗ “làm đẹp nhanh”. Đây là maison trị liệu — sen, đá nóng, vàng 24K và những nghi thức được soạn riêng.</p>
        <div class="hero-actions">
            <a href="<?= pageUrl('dat-lich.php') ?>" class="btn-gold btn-lg">Đặt lịch</a>
            <a href="<?= pageUrl('gioithieu.php') ?>" class="btn-ghost">Câu chuyện Maison</a>
        </div>
        <div class="hero-meta">
            <span>Est. 2016</span>
            <span>Quận 1</span>
            <span>08:00 — 21:00</span>
        </div>
    </div>
</section>

<section class="section">
    <div class="container split">
        <div class="split-img">
            <img src="<?= spaImg('about', 1200) ?>" alt="Không gian hương liệu Lotus Spa">
            <span class="frame"></span>
        </div>
        <div class="split-copy">
            <p class="eyebrow">Triết lý</p>
            <h2>Một căn biệt thự,<br>không phải chuỗi.</h2>
            <p class="lead">Chúng tôi giữ ít giường, nhiều khoảng trống. Khách được gọi bằng tên, không bằng số thứ tự. Nhạc chỉ đủ để che tiếng phố — không beat, không podcast.</p>
            <p>Mỗi liệu trình bắt đầu bằng trà sen Huế và kết thúc bằng mười phút im. Không upsell khi bạn đang nằm. Concierge AI hỗ trợ 24/7 khi bạn cần hỏi giá, giờ trống, hay chọn đúng chuyên viên.</p>
            <a href="<?= pageUrl('gioithieu.php') ?>" class="btn-secondary">Đọc câu chuyện</a>
        </div>
    </div>
</section>

<section class="stats">
    <div class="container stats-row">
        <div class="stat"><b>10</b><span>Năm maison</span></div>
        <div class="stat"><b>12</b><span>Liệu trình signature</span></div>
        <div class="stat"><b>5</b><span>Chuyên viên cố định</span></div>
        <div class="stat"><b>21h</b><span>Đóng cửa mỗi ngày</span></div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Menu</p>
            <h2>Liệu trình được yêu thích</h2>
            <p>Từ facial 45 phút đến phòng couple 120 phút. Mỗi dịch vụ có chuyên viên riêng, khung giờ thật — không overbook.</p>
        </div>
        <div class="service-grid">
            <?php foreach ($services as $s): ?>
            <article class="service-card">
                <a href="<?= pageUrl('dichvu/chitiet.php?slug=' . urlencode($s['slug'])) ?>">
                    <img src="<?= clean($s['image'] ?: spaImg('facial', 900)) ?>" alt="<?= clean($s['name']) ?>" loading="lazy">
                </a>
                <div class="card-body">
                    <p class="tag"><?= (int)$s['duration_minutes'] ?> phút</p>
                    <h3><a href="<?= pageUrl('dichvu/chitiet.php?slug=' . urlencode($s['slug'])) ?>"><?= clean($s['name']) ?></a></h3>
                    <p><?= clean($s['description']) ?></p>
                    <p class="price"><?= formatMoney($s['price']) ?></p>
                    <a href="<?= pageUrl('dat-lich.php?service_id=' . (int)$s['id']) ?>" class="btn-secondary">Đặt liệu trình</a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <p class="text-center" style="margin-top:40px"><a href="<?= pageUrl('dichvu/') ?>" class="btn-primary">Xem toàn bộ menu</a></p>
    </div>
</section>

<section class="section" style="background:var(--cream);padding:96px 0">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Journey</p>
            <h2>Ba gói cho những ngày cần được nâng đỡ</h2>
        </div>
        <div class="pack-grid">
            <?php foreach (SPA_PACKAGES as $p): ?>
            <article class="pack-card <?= !empty($p['featured']) ? 'featured' : '' ?>">
                <img src="<?= spaImg($p['image'], 900) ?>" alt="<?= clean($p['name']) ?>" loading="lazy">
                <div class="card-body">
                    <p class="tag"><?= clean($p['tag']) ?></p>
                    <h3><?= clean($p['name']) ?></h3>
                    <p><?= clean($p['desc']) ?></p>
                    <ul>
                        <?php foreach ($p['items'] as $item): ?><li><?= clean($item) ?></li><?php endforeach; ?>
                    </ul>
                    <p class="price"><?= formatMoney($p['price']) ?></p>
                    <a href="<?= pageUrl('dichvu/goi.php') ?>" class="btn-secondary">Chi tiết gói</a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Artisans</p>
            <h2>Đôi tay bạn sẽ nhớ</h2>
            <p>Năm chuyên viên cố định — không freelancer. Hồ sơ da và lực tay được ghi lại sau mỗi buổi.</p>
        </div>
        <div class="team-grid">
            <?php foreach ($staff as $st): ?>
            <article class="team-card">
                <img src="<?= clean($st['avatar'] ?: spaImg('gold', 800)) ?>" alt="<?= clean($st['full_name']) ?>" loading="lazy">
                <div class="card-body">
                    <h3><?= clean($st['full_name']) ?></h3>
                    <p class="role">Chuyên viên</p>
                    <p><?= clean($st['bio']) ?></p>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <p class="text-center" style="margin-top:36px"><a href="<?= pageUrl('khampha/doingu.php') ?>" class="btn-secondary">Gặp cả đội ngũ</a></p>
    </div>
</section>

<section class="section" style="padding-top:0">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Maison</p>
            <h2>Không gian</h2>
        </div>
        <div class="gallery-mosaic">
            <?php foreach (array_slice(SPA_GALLERY, 0, 6) as $g): ?>
            <a href="<?= spaImg($g['key'], 1600) ?>" data-lightbox="<?= clean($g['label']) ?>">
                <img src="<?= spaImg($g['key'], 900) ?>" alt="<?= clean($g['label']) ?>" loading="lazy">
                <span class="gallery-caption"><?= clean($g['label']) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
        <p class="text-center" style="margin-top:32px"><a href="<?= pageUrl('khampha/khonggian.php') ?>" class="btn-secondary">Xem thêm ảnh</a></p>
    </div>
</section>

<section class="section" style="background:var(--ivory)">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Voices</p>
            <h2>Lời khách để lại</h2>
        </div>
        <div class="quote-grid">
            <?php foreach (SPA_TESTIMONIALS as $t): ?>
            <blockquote class="quote">
                <p>“<?= clean($t['text']) ?>”</p>
                <footer><?= clean($t['name']) ?> · <?= clean($t['role']) ?></footer>
            </blockquote>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Journal</p>
            <h2>Nhật ký sắc đẹp</h2>
            <p>Ritual, da sau nắng, đá nóng và cách tặng một buổi im lặng.</p>
        </div>
        <div class="journal-grid">
            <?php foreach (array_slice(JOURNAL_POSTS, 0, 3) as $post): ?>
            <article class="journal-card">
                <a href="<?= pageUrl('nhatky/baiviet.php?slug=' . urlencode($post['slug'])) ?>">
                    <img src="<?= spaImg($post['image'], 900) ?>" alt="<?= clean($post['title']) ?>" loading="lazy">
                </a>
                <div class="card-body">
                    <p class="tag"><?= clean($post['tag']) ?> · <?= date('d.m.Y', strtotime($post['date'])) ?></p>
                    <h3><a href="<?= pageUrl('nhatky/baiviet.php?slug=' . urlencode($post['slug'])) ?>"><?= clean($post['title']) ?></a></h3>
                    <p><?= clean($post['excerpt']) ?></p>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="cta-band">
    <p class="eyebrow">Reserve</p>
    <h2>Giữ một khung giờ im lặng</h2>
    <p>Đặt trước 2 giờ. Chọn chuyên viên, ngày, và cách thanh toán — tại Maison hoặc VNPay.</p>
    <a href="<?= pageUrl('dat-lich.php') ?>" class="btn-gold btn-lg">Đặt lịch ngay</a>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
