<?php
require_once dirname(__DIR__) . '/khoitao.php';

$slug = trim($_GET['slug'] ?? '');
$post = findJournal($slug);

if (!$post) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy bài viết';
    require_once BASE_PATH . '/includes/header.php';
    echo '<div class="container pad-page"><h1>Bài viết không tồn tại</h1><p><a href="' . pageUrl('nhatky/') . '">Quay lại nhật ký</a></p></div>';
    require_once BASE_PATH . '/includes/footer.php';
    exit;
}

$pageTitle = $post['title'];
$pageDesc = $post['excerpt'];
require_once BASE_PATH . '/includes/header.php';
?>
<article class="container article">
    <p class="eyebrow"><?= clean($post['tag']) ?> · <?= date('d.m.Y', strtotime($post['date'])) ?></p>
    <h1><?= clean($post['title']) ?></h1>
    <p class="lead" style="font-size:20px;color:var(--stone)"><?= clean($post['excerpt']) ?></p>
    <img class="cover" src="<?= spaImg($post['image'], 1600) ?>" alt="<?= clean($post['title']) ?>">
    <div class="body"><?= $post['body'] ?></div>
    <p><a href="<?= pageUrl('nhatky/') ?>" class="btn-secondary">Tất cả nhật ký</a>
       <a href="<?= pageUrl('dat-lich.php') ?>" class="btn-gold">Đặt lịch</a></p>
</article>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
