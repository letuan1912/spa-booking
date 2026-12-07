<?php
require_once dirname(__DIR__) . '/khoitao.php';
$pageTitle = 'Dịch vụ';
$pageDesc = 'Menu trị liệu Lotus Spa: chăm sóc da, massage, body wrap, aroma và liệu trình couple.';

$categories = $pdo->query("SELECT * FROM service_categories ORDER BY id")->fetchAll();
$services = $pdo->query("SELECT * FROM services WHERE status='active' ORDER BY category_id, price")->fetchAll();

$byCategory = [];
foreach ($services as $s) {
    $byCategory[$s['category_id']][] = $s;
}

require_once BASE_PATH . '/includes/header.php';
renderPageHero('Menu trị liệu', 'Mười hai liệu trình. Ít giường, đúng giờ, chuyên viên cố định.', 'facial');
?>
<div class="container pad-page">
    <div class="filter-bar">
        <a class="is-on" href="#menu">Tất cả</a>
        <?php foreach ($categories as $cat): ?>
            <?php if (empty($byCategory[$cat['id']])) continue; ?>
            <a href="#<?= clean($cat['slug']) ?>"><?= clean($cat['name']) ?></a>
        <?php endforeach; ?>
    </div>

    <div id="menu">
    <?php foreach ($categories as $cat): ?>
        <?php if (empty($byCategory[$cat['id']])) continue; ?>
        <h2 class="category-title" id="<?= clean($cat['slug']) ?>"><?= clean($cat['name']) ?></h2>
        <div class="service-grid">
            <?php foreach ($byCategory[$cat['id']] as $s): ?>
            <article class="service-card">
                <a href="<?= pageUrl('dichvu/chitiet.php?slug=' . urlencode($s['slug'])) ?>">
                    <img src="<?= clean($s['image'] ?: spaImg('facial', 900)) ?>" alt="<?= clean($s['name']) ?>" loading="lazy">
                </a>
                <div class="card-body">
                    <p class="tag"><?= (int)$s['duration_minutes'] ?> phút</p>
                    <h3><a href="<?= pageUrl('dichvu/chitiet.php?slug=' . urlencode($s['slug'])) ?>"><?= clean($s['name']) ?></a></h3>
                    <p><?= clean($s['description']) ?></p>
                    <p class="price"><?= formatMoney($s['price']) ?></p>
                    <a href="<?= pageUrl('dat-lich.php?service_id=' . (int)$s['id']) ?>" class="btn-secondary">Đặt lịch</a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
    </div>
</div>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
