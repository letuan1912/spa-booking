<?php
require_once dirname(__DIR__) . '/khoitao.php';
$pageTitle = 'Gói liệu trình';
$pageDesc = 'Ritual Signature, Lotus Gold và Private Couple — hành trình 90 đến 150 phút.';
require_once BASE_PATH . '/includes/header.php';
renderPageHero('Gói liệu trình', 'Ba hành trình soạn sẵn. Có thể chỉnh theo da và ngày của bạn.', 'ritual');
?>
<div class="container pad-page">
    <div class="pack-grid">
        <?php foreach (SPA_PACKAGES as $p): ?>
        <article class="pack-card <?= !empty($p['featured']) ? 'featured' : '' ?>">
            <img src="<?= spaImg($p['image'], 1000) ?>" alt="<?= clean($p['name']) ?>">
            <div class="card-body">
                <p class="tag"><?= clean($p['tag']) ?></p>
                <h3><?= clean($p['name']) ?></h3>
                <p><?= clean($p['desc']) ?></p>
                <ul>
                    <?php foreach ($p['items'] as $item): ?><li><?= clean($item) ?></li><?php endforeach; ?>
                </ul>
                <p class="price"><?= formatMoney($p['price']) ?></p>
                <a href="<?= pageUrl('dat-lich.php') ?>" class="btn-gold">Đặt gói này</a>
            </div>
        </article>
        <?php endforeach; ?>
    </div>

    <div class="split" style="margin-top:80px">
        <div class="split-copy">
            <p class="eyebrow">Tuỳ chỉnh</p>
            <h2>Không khớp menu?<br>Concierge soạn giúp.</h2>
            <p>Bridal 3 buổi, detox 7 ngày, hay một chiều im lặng trước board meeting — gửi ghi chú khi đặt, hoặc chat với trợ lý AI ở góc phải.</p>
            <a href="<?= pageUrl('lienhe.php') ?>" class="btn-secondary">Nhờ concierge soạn liệu trình</a>
        </div>
        <div class="split-img">
            <img src="<?= spaImg('bath', 1200) ?>" alt="Phòng tắm thảo mộc">
            <span class="frame"></span>
        </div>
    </div>
</div>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
