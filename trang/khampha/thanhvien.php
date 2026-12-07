<?php
require_once dirname(__DIR__) . '/khoitao.php';
$pageTitle = 'Thành viên Lotus';
$pageDesc = 'Lotus Silver, Gold và Private — ưu đãi, phòng giờ vàng và concierge.';
require_once BASE_PATH . '/includes/header.php';
renderPageHero('Thành viên Lotus', 'Ba tầng. Không điểm tích lũy phức tạp — chỉ ưu đãi thật và chỗ ngồi được giữ.', 'tea');
?>
<div class="container pad-page">
    <div class="member-grid">
        <?php foreach (SPA_MEMBERSHIP as $m): ?>
        <article class="member-card <?= !empty($m['featured']) ? 'featured' : '' ?>">
            <p class="tag"><?= clean($m['perk']) ?></p>
            <h3><?= clean($m['name']) ?></h3>
            <p class="price"><?= clean($m['price']) ?></p>
            <ul>
                <?php foreach ($m['items'] as $item): ?><li><?= clean($item) ?></li><?php endforeach; ?>
            </ul>
            <a href="<?= pageUrl('lienhe.php') ?>" class="btn-gold">Đăng ký tư vấn</a>
        </article>
        <?php endforeach; ?>
    </div>
    <p class="text-center muted" style="margin-top:40px">Thành viên gia hạn mỗi năm. Có thể tặng thẻ Gold như quà — xem thêm <a href="<?= pageUrl('khampha/quatang.php') ?>">thẻ quà tặng</a>.</p>
</div>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
