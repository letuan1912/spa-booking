<?php
require_once dirname(__DIR__) . '/khoitao.php';

$slug = trim($_GET['slug'] ?? '');
$stmt = $pdo->prepare("SELECT s.*, c.name AS category_name FROM services s
    LEFT JOIN service_categories c ON c.id = s.category_id
    WHERE s.slug = ? AND s.status = 'active'");
$stmt->execute([$slug]);
$service = $stmt->fetch();

if (!$service) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy liệu trình';
    require_once BASE_PATH . '/includes/header.php';
    echo '<div class="container pad-page"><h1>Liệu trình không tồn tại</h1></div>';
    require_once BASE_PATH . '/includes/footer.php';
    exit;
}

// Overall statistics
$stats = $pdo->prepare("SELECT
    AVG(overall_rating) as avg_rating,
    COUNT(*) as total_reviews
    FROM service_reviews WHERE service_id = ? AND status = 'approved'");
$stats->execute([$service['id']]);
$statistics = $stats->fetch();

// Calculate average criteria ratings from JSON
$criteriaStmt = $pdo->prepare("SELECT criteria_ratings FROM service_reviews WHERE service_id = ? AND status = 'approved' AND criteria_ratings IS NOT NULL");
$criteriaStmt->execute([$service['id']]);
$allCriteria = $criteriaStmt->fetchAll(PDO::FETCH_COLUMN);

$criteriaAverages = [
    'chat_luong_dich_vu' => 0,
    'tay_nghe' => 0,
    'thai_do' => 0,
    've_sinh' => 0,
    'khong_gian' => 0,
    'gia_ca' => 0,
    'hieu_qua' => 0
];

if (!empty($allCriteria)) {
    $criteriaSums = array_fill_keys(array_keys($criteriaAverages), 0);
    $criteriaCounts = array_fill_keys(array_keys($criteriaAverages), 0);

    foreach ($allCriteria as $json) {
        $ratings = json_decode($json, true);
        if ($ratings && is_array($ratings)) {
            foreach ($ratings as $key => $value) {
                if (isset($criteriaSums[$key]) && $value > 0) {
                    $criteriaSums[$key] += $value;
                    $criteriaCounts[$key]++;
                }
            }
        }
    }

    foreach ($criteriaAverages as $key => $val) {
        if ($criteriaCounts[$key] > 0) {
            $criteriaAverages[$key] = $criteriaSums[$key] / $criteriaCounts[$key];
        }
    }
}

// Star distribution (only approved)
$distStmt = $pdo->prepare("SELECT overall_rating, COUNT(*) as count
    FROM service_reviews WHERE service_id = ? AND status = 'approved' GROUP BY overall_rating ORDER BY overall_rating DESC");
$distStmt->execute([$service['id']]);
$distribution = $distStmt->fetchAll(PDO::FETCH_KEY_PAIR);

$totalReviews = (int)$statistics['total_reviews'];
$avgRating = $statistics['avg_rating'] !== null ? round((float)$statistics['avg_rating'], 1) : 0;

$hasReviewed = false;
if (isCustomerLoggedIn()) {
    $chk = $pdo->prepare("SELECT COUNT(*) FROM service_reviews WHERE service_id = ? AND customer_id = ?");
    $chk->execute([$service['id'], currentCustomerId()]);
    $hasReviewed = $chk->fetchColumn() > 0;
}

// Reviews list with customer info and verification
$reviewStmt = $pdo->prepare("SELECT r.*, c.full_name, c.avatar,
    EXISTS(SELECT 1 FROM appointments a WHERE a.customer_id = r.customer_id
        AND a.service_id = r.service_id AND a.status = 'completed') as is_verified,
    (SELECT COUNT(*) FROM review_likes WHERE review_id = r.id) as like_count
    FROM service_reviews r
    JOIN customers c ON c.id = r.customer_id
    WHERE r.service_id = ? AND r.status = 'approved'
    ORDER BY r.created_at DESC");
$reviewStmt->execute([$service['id']]);
$reviews = $reviewStmt->fetchAll();

$pageTitle = 'Đánh giá ' . $service['name'];
require_once BASE_PATH . '/includes/header.php';
?>
<div class="container pad-page">
    <div style="margin-bottom:32px;">
        <a href="<?= pageUrl('dichvu/chitiet.php?slug=' . urlencode($slug)) ?>" style="color:#c9a961;">&larr; Quay lại liệu trình</a>
    </div>

    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; margin-bottom:40px;">
        <div>
            <h1 style="margin-bottom:8px;">Đánh giá <?= clean($service['name']) ?></h1>
            <p style="color:#777; margin:0;"><?= clean($service['category_name']) ?></p>
        </div>
        <?php if (!isCustomerLoggedIn()): ?>
            <a href="<?= SITE_URL ?>/khachhang/dangnhap.php?redirect=<?= urlencode(SITE_URL . '/trang/dichvu/viet-danhgia.php?service_id=' . $service['id']) ?>" style="flex-shrink:0; display:inline-block; padding:12px 24px; background:#c9a961; color:#fff; text-decoration:none; border-radius:4px; font-weight:600;">Đăng nhập để đánh giá</a>
        <?php elseif ($hasReviewed): ?>
            <span style="flex-shrink:0; display:inline-block; padding:12px 24px; background:#e8dfd0; color:#777; border-radius:4px; font-weight:600;">Bạn đã đánh giá</span>
        <?php else: ?>
            <a href="<?= SITE_URL ?>/trang/dichvu/viet-danhgia.php?service_id=<?= $service['id'] ?>" style="flex-shrink:0; display:inline-block; padding:12px 24px; background:#c9a961; color:#fff; text-decoration:none; border-radius:4px; font-weight:600;">Viết đánh giá</a>
        <?php endif; ?>
    </div>

    <?php if ($totalReviews > 0): ?>
    <!-- Overall Rating Section -->
    <div style="background:#faf8f5; border:1px solid #e8dfd0; border-radius:8px; padding:32px; margin-bottom:40px;">
        <div style="display:grid; grid-template-columns:1fr 2fr; gap:40px; align-items:start;">
            <div style="text-align:center;">
                <div style="font-size:56px; font-weight:600; color:#101915; line-height:1;"><?= $avgRating ?></div>
                <div style="margin:12px 0;">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <span style="color:<?= $i <= round($avgRating) ? '#f5a623' : '#ddd' ?>; font-size:20px;">★</span>
                    <?php endfor; ?>
                </div>
                <div style="color:#777; font-size:14px;"><?= $totalReviews ?> đánh giá</div>
            </div>

            <div>
                <?php for ($star = 5; $star >= 1; $star--): ?>
                    <?php
                    $count = $distribution[$star] ?? 0;
                    $percent = $totalReviews > 0 ? round(($count / $totalReviews) * 100) : 0;
                    ?>
                    <div style="display:flex; align-items:center; gap:12px; margin-bottom:8px;">
                        <span style="font-size:14px; color:#555; width:40px;"><?= $star ?> sao</span>
                        <div style="flex:1; height:8px; background:#e8dfd0; border-radius:4px; overflow:hidden;">
                            <div style="height:100%; background:#c9a961; width:<?= $percent ?>%;"></div>
                        </div>
                        <span style="font-size:14px; color:#777; width:50px; text-align:right;"><?= $percent ?>%</span>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>

    <!-- Criteria Ratings -->
    <div style="background:#fff; border:1px solid #e8dfd0; border-radius:8px; padding:32px; margin-bottom:40px;">
        <h2 style="font-size:20px; margin-bottom:24px;">Đánh giá theo tiêu chí</h2>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:20px;">
            <?php
            $criteriaDisplay = [
                ['label' => 'Chất lượng dịch vụ', 'key' => 'chat_luong_dich_vu'],
                ['label' => 'Tay nghề', 'key' => 'tay_nghe'],
                ['label' => 'Thái độ phục vụ', 'key' => 'thai_do'],
                ['label' => 'Vệ sinh', 'key' => 've_sinh'],
                ['label' => 'Không gian', 'key' => 'khong_gian'],
                ['label' => 'Giá cả', 'key' => 'gia_ca'],
                ['label' => 'Hiệu quả sau liệu trình', 'key' => 'hieu_qua']
            ];
            foreach ($criteriaDisplay as $c):
                $val = round($criteriaAverages[$c['key']], 1);
            ?>
            <div>
                <div style="font-size:14px; color:#555; margin-bottom:4px;"><?= $c['label'] ?></div>
                <div style="font-size:24px; font-weight:600; color:#c9a961;"><?= $val ?></div>
                <div style="font-size:12px; color:#999;">/ 5.0</div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Individual Reviews -->
    <h2 style="font-size:20px; margin-bottom:24px;">Nội dung đánh giá</h2>
    <?php foreach ($reviews as $review): ?>
    <div style="background:#fff; border:1px solid #e8dfd0; border-radius:8px; padding:24px; margin-bottom:16px;">
        <div style="display:flex; gap:16px; margin-bottom:16px;">
            <img src="<?= clean(getCustomerAvatarUrl($review)) ?>" alt="<?= clean($review['full_name']) ?>"
                style="width:48px; height:48px; border-radius:50%; object-fit:cover; flex-shrink:0;">
            <div style="flex:1;">
                <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px;">
                    <strong style="font-size:15px;"><?= clean($review['full_name']) ?></strong>
                    <?php if ($review['is_verified']): ?>
                        <span style="display:inline-flex; align-items:center; gap:4px; background:#e8f5e9; color:#2e7d32; font-size:12px; padding:2px 8px; border-radius:12px;">
                            <span style="color:#4caf50;">✓</span> Đã sử dụng dịch vụ
                        </span>
                    <?php endif; ?>
                </div>
                <div style="margin-bottom:8px;">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <span style="color:<?= $i <= $review['overall_rating'] ? '#f5a623' : '#ddd' ?>; font-size:16px;">★</span>
                    <?php endfor; ?>
                </div>
                <p style="color:#333; line-height:1.6; margin-bottom:12px;"><?= nl2br(clean($review['content'])) ?></p>

                <?php
                // Images from JSON column
                if (!empty($review['images'])):
                    $images = json_decode($review['images'], true);
                    if ($images && is_array($images)):
                ?>
                <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px;">
                    <?php foreach ($images as $img): ?>
                        <img src="<?= clean(SITE_URL . '/uploads/reviews/' . ltrim($img, '/')) ?>" alt="Review image"
                            style="width:100px; height:100px; object-fit:cover; border-radius:4px; cursor:pointer;">
                    <?php endforeach; ?>
                </div>
                <?php
                    endif;
                else:
                    // fallback: review_images table
                    $imgStmt = $pdo->prepare("SELECT image_path FROM review_images WHERE review_id = ?");
                    $imgStmt->execute([$review['id']]);
                    $fallbackImages = $imgStmt->fetchAll(PDO::FETCH_COLUMN);
                    if ($fallbackImages):
                ?>
                <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px;">
                    <?php foreach ($fallbackImages as $img): ?>
                        <img src="<?= clean(SITE_URL . '/uploads/reviews/' . ltrim($img, '/')) ?>" alt="Review image"
                            style="width:100px; height:100px; object-fit:cover; border-radius:4px; cursor:pointer;">
                    <?php endforeach; ?>
                </div>
                <?php endif; endif; ?>

                <div style="display:flex; align-items:center; gap:16px; font-size:13px; color:#777;">
                    <span><?= date('d/m/Y H:i', strtotime($review['created_at'])) ?></span>
                    <button onclick="likeReview(<?= $review['id'] ?>)" style="background:none; border:none; color:#777; cursor:pointer; display:flex; align-items:center; gap:4px; padding:4px 8px;">
                        <span>👍</span> <span id="like-count-<?= $review['id'] ?>"><?= $review['like_count'] ?></span>
                    </button>
                    <button onclick="toggleReply(<?= $review['id'] ?>)" style="background:none; border:none; color:#c9a961; cursor:pointer; padding:4px 8px;">
                        Trả lời
                    </button>
                </div>

                <div id="reply-box-<?= $review['id'] ?>" style="display:none; margin-top:16px; padding:16px; background:#faf8f5; border-radius:4px;">
                    <textarea id="reply-content-<?= $review['id'] ?>" placeholder="Nhập câu trả lời..."
                        style="width:100%; min-height:80px; padding:12px; border:1px solid #e8dfd0; border-radius:4px; resize:vertical;"></textarea>
                    <div style="margin-top:8px; display:flex; gap:8px;">
                        <button onclick="submitReply(<?= $review['id'] ?>)" class="btn-gold" style="padding:8px 16px; font-size:13px;">Gửi</button>
                        <button onclick="toggleReply(<?= $review['id'] ?>)" style="background:#eee; border:none; padding:8px 16px; border-radius:4px; cursor:pointer; font-size:13px;">Hủy</button>
                    </div>
                </div>

                <?php
                $repliesStmt = $pdo->prepare("SELECT rr.*, c.full_name, c.avatar
                    FROM review_replies rr
                    LEFT JOIN customers c ON c.id = rr.customer_id
                    LEFT JOIN admins a ON a.id = rr.admin_id
                    WHERE rr.review_id = ? ORDER BY rr.created_at ASC");
                $repliesStmt->execute([$review['id']]);
                $replies = $repliesStmt->fetchAll();

                if ($replies):
                ?>
                <div style="margin-top:16px; padding-left:16px; border-left:3px solid #e8dfd0;">
                    <?php foreach ($replies as $reply): ?>
                    <div style="margin-bottom:12px;">
                        <div style="display:flex; gap:8px; margin-bottom:4px;">
                            <?php if ($reply['customer_id']): ?>
                                <img src="<?= clean(getCustomerAvatarUrl($reply)) ?>" alt="" style="width:32px; height:32px; border-radius:50%; object-fit:cover;">
                            <?php endif; ?>
                            <div>
                                <strong style="font-size:14px;"><?= clean($reply['full_name'] ?? 'Quản trị viên') ?><?= !empty($reply['admin_id']) ? ' <span style="background:#c9a961;color:#fff;font-size:11px;padding:2px 6px;border-radius:10px;">Spa</span>' : '' ?></strong>
                                <p style="color:#555; font-size:14px; margin:4px 0;"><?= nl2br(clean($reply['reply_text'] ?? $reply['content'] ?? '')) ?></p>
                                <span style="font-size:12px; color:#999;"><?= date('d/m/Y H:i', strtotime($reply['created_at'])) ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <?php else: ?>
    <div style="text-align:center; padding:60px 20px; color:#777;">
        <p style="font-size:18px; margin-bottom:12px;">Chưa có đánh giá nào</p>
        <p style="margin-bottom:20px;">Hãy là người đầu tiên đánh giá liệu trình này sau khi sử dụng dịch vụ.</p>
        <?php if (!isCustomerLoggedIn()): ?>
            <a href="<?= SITE_URL ?>/khachhang/dangnhap.php?redirect=<?= urlencode(SITE_URL . '/trang/dichvu/viet-danhgia.php?service_id=' . $service['id']) ?>" style="display:inline-block; padding:12px 24px; background:#c9a961; color:#fff; text-decoration:none; border-radius:4px; font-weight:600;">Đăng nhập để đánh giá</a>
        <?php elseif (!$hasReviewed): ?>
            <a href="<?= SITE_URL ?>/trang/dichvu/viet-danhgia.php?service_id=<?= $service['id'] ?>" style="display:inline-block; padding:12px 24px; background:#c9a961; color:#fff; text-decoration:none; border-radius:4px; font-weight:600;">Viết đánh giá ngay</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<script>
function likeReview(reviewId) {
    fetch('<?= SITE_URL ?>/api/review-actions.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'like', review_id: reviewId})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            document.getElementById('like-count-' + reviewId).textContent = data.like_count;
        } else {
            alert(data.message || 'Có lỗi xảy ra');
        }
    });
}

function toggleReply(reviewId) {
    const box = document.getElementById('reply-box-' + reviewId);
    box.style.display = box.style.display === 'none' ? 'block' : 'none';
}

function submitReply(reviewId) {
    const content = document.getElementById('reply-content-' + reviewId).value.trim();
    if (!content) return alert('Vui lòng nhập nội dung trả lời');

    fetch('<?= SITE_URL ?>/api/review-actions.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'reply', review_id: reviewId, content: content})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Có lỗi xảy ra');
        }
    });
}
</script>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
