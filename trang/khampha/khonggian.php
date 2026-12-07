<?php
require_once dirname(__DIR__) . '/khoitao.php';
$pageTitle = 'Không gian';
$pageDesc = 'Phòng trị liệu, khoáng, couple và góc trà của Lotus Spa Quận 1.';
require_once BASE_PATH . '/includes/header.php';
renderPageHero('Không gian', 'Ánh giếng trời, khăn lanh, đá muối. Bấm ảnh để xem lớn.', 'gallery1');
?>
<div class="container pad-page">
    <div class="gallery-mosaic">
        <?php foreach (SPA_GALLERY as $g): ?>
        <a href="<?= spaImg($g['key'], 1800) ?>" data-lightbox="<?= clean($g['label']) ?>">
            <img src="<?= spaImg($g['key'], 1000) ?>" alt="<?= clean($g['label']) ?>" loading="lazy">
            <span class="gallery-caption"><?= clean($g['label']) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
</div>
<section class="cta-band">
    <p class="eyebrow">Walk in</p>
    <h2>Tham quan Maison trước khi đặt</h2>
    <p>Liên hệ concierge để hẹn 15 phút xem phòng — không bắt buộc trị liệu trong ngày.</p>
    <a href="<?= pageUrl('lienhe.php') ?>" class="btn-gold">Liên hệ concierge</a>
</section>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
