<?php
require_once dirname(__DIR__) . '/khoitao.php';
$pageTitle = 'Nhật ký sắc đẹp';
$pageDesc = 'Ritual, phục hồi da, hot stone và thẻ quà — nhật ký từ Lotus Spa.';
require_once BASE_PATH . '/includes/header.php';
renderPageHero('Nhật ký sắc đẹp', 'Những ghi chú ngắn từ Maison: nghi thức, da, giấc ngủ, quà tặng.', 'lotus');
?>
<div class="container pad-page">
    <div class="journal-grid">
        <?php foreach (JOURNAL_POSTS as $post): ?>
        <article class="journal-card">
            <a href="<?= pageUrl('nhatky/baiviet.php?slug=' . urlencode($post['slug'])) ?>">
                <img src="<?= spaImg($post['image'], 1000) ?>" alt="<?= clean($post['title']) ?>" loading="lazy">
            </a>
            <div class="card-body">
                <p class="tag"><?= clean($post['tag']) ?> · <?= date('d.m.Y', strtotime($post['date'])) ?></p>
                <h3><a href="<?= pageUrl('nhatky/baiviet.php?slug=' . urlencode($post['slug'])) ?>"><?= clean($post['title']) ?></a></h3>
                <p><?= clean($post['excerpt']) ?></p>
                <a href="<?= pageUrl('nhatky/baiviet.php?slug=' . urlencode($post['slug'])) ?>">Đọc bài →</a>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
</div>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
