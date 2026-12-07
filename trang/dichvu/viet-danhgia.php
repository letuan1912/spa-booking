<?php
require_once dirname(__DIR__) . '/khoitao.php';
requireCustomerLogin();

$serviceId = (int)($_GET['service_id'] ?? 0);
if (!$serviceId) {
    header('Location: ' . SITE_URL . '/trang/dichvu/');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM services WHERE id = ? AND status = 'active'");
$stmt->execute([$serviceId]);
$service = $stmt->fetch();

if (!$service) {
    header('Location: ' . SITE_URL . '/trang/dichvu/');
    exit;
}

$customerId = currentCustomerId();
$checkStmt = $pdo->prepare("SELECT COUNT(*) FROM service_reviews WHERE service_id = ? AND customer_id = ?");
$checkStmt->execute([$serviceId, $customerId]);
$hasReviewed = $checkStmt->fetchColumn() > 0;

$verifiedStmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE service_id = ? AND customer_id = ? AND status = 'completed'");
$verifiedStmt->execute([$serviceId, $customerId]);
$hasCompleted = $verifiedStmt->fetchColumn() > 0;

$appointmentId = (int) ($_GET['appointment_id'] ?? 0);
if ($appointmentId) {
    $stmt = $pdo->prepare("SELECT 1 FROM appointments
        WHERE id = ? AND service_id = ? AND customer_id = ? AND status = 'completed'");
    $stmt->execute([$appointmentId, $serviceId, $customerId]);
    if (!$stmt->fetchColumn()) {
        redirect(SITE_URL . '/khachhang/lichhen.php');
    }
    $hasCompleted = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$hasReviewed) {
    $overallRating = (int)($_POST['overall_rating'] ?? 0);
    $reviewText = trim($_POST['review_text'] ?? '');

    $qualityRating = (int)($_POST['criteria_chat_luong'] ?? 0);
    $skillRating = (int)($_POST['criteria_tay_nghe'] ?? 0);
    $attitudeRating = (int)($_POST['criteria_thai_do'] ?? 0);
    $hygieneRating = (int)($_POST['criteria_ve_sinh'] ?? 0);
    $spaceRating = (int)($_POST['criteria_khong_gian'] ?? 0);
    $priceRating = (int)($_POST['criteria_gia_ca'] ?? 0);
    $effectivenessRating = (int)($_POST['criteria_hieu_qua'] ?? 0);

    $errors = [];
    if ($overallRating < 1 || $overallRating > 5) $errors[] = 'Vui lòng chọn số sao tổng thể';
    if (empty($reviewText)) $errors[] = 'Vui lòng nhập nội dung đánh giá';

    $criteriaRatings = [$qualityRating, $skillRating, $attitudeRating, $hygieneRating, $spaceRating, $priceRating, $effectivenessRating];
    foreach ($criteriaRatings as $val) {
        if ($val < 1 || $val > 5) {
            $errors[] = 'Vui lòng chấm điểm đầy đủ các tiêu chí';
            break;
        }
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            // Tuần tự hóa các lượt gửi của cùng khách, kể cả khi bảng cũ chưa có khóa duy nhất.
            $lock = $pdo->prepare("SELECT id FROM customers WHERE id = ? FOR UPDATE");
            $lock->execute([$customerId]);
            $lock->fetchColumn();
            $checkStmt->execute([$serviceId, $customerId]);
            if ($checkStmt->fetchColumn() > 0) {
                $pdo->rollBack();
                redirect(SITE_URL . '/trang/dichvu/danhgia.php?slug=' . urlencode($service['slug']));
            }

            $criteriaJson = json_encode([
                'chat_luong_dich_vu' => $qualityRating,
                'tay_nghe' => $skillRating,
                'thai_do' => $attitudeRating,
                've_sinh' => $hygieneRating,
                'khong_gian' => $spaceRating,
                'gia_ca' => $priceRating,
                'hieu_qua' => $effectivenessRating
            ]);

            $insertStmt = $pdo->prepare("INSERT INTO service_reviews
                (service_id, customer_id, appointment_id, overall_rating, criteria_ratings, content, is_verified, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'approved', NOW())");
            $insertStmt->execute([
                $serviceId, $customerId, $appointmentId ?: null, $overallRating,
                $criteriaJson, $reviewText,
                $hasCompleted ? 1 : 0
            ]);

            $reviewId = $pdo->lastInsertId();

            if (!empty($_FILES['images']['name'][0])) {
                $uploadDir = BASE_PATH . '/uploads/reviews/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                foreach ($_FILES['images']['name'] as $key => $name) {
                    if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                        $tmpName = $_FILES['images']['tmp_name'][$key];
                        $size = $_FILES['images']['size'][$key];
                        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

                        if (in_array($ext, ['jpg','jpeg','png','webp']) && $size <= 5*1024*1024) {
                            $filename = 'review_' . $reviewId . '_' . time() . '_' . $key . '.' . $ext;
                            if (move_uploaded_file($tmpName, $uploadDir . $filename)) {
                                $imgStmt = $pdo->prepare("INSERT INTO review_images (review_id, image_path) VALUES (?, ?)");
                                $imgStmt->execute([$reviewId, $filename]);
                            }
                        }
                    }
                }
            }

            $pdo->commit();
            header('Location: ' . SITE_URL . '/trang/dichvu/danhgia.php?slug=' . urlencode($service['slug']));
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Có lỗi xảy ra khi lưu đánh giá';
        }
    }
}

$pageTitle = 'Viết đánh giá - ' . $service['name'];
require_once BASE_PATH . '/includes/header.php';
?>

<div class="container pad-page">
    <h1>Viết đánh giá</h1>
    <p class="lead">Dịch vụ: <strong><?= clean($service['name']) ?></strong></p>

    <?php if ($hasReviewed): ?>
        <div class="alert alert-info">
            Bạn đã đánh giá dịch vụ này rồi. <a href="<?= SITE_URL ?>/trang/dichvu/danhgia.php?slug=<?= urlencode($service['slug']) ?>">Xem đánh giá</a>
        </div>
    <?php else: ?>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul><?php foreach ($errors as $e) echo '<li>' . clean($e) . '</li>'; ?></ul>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="review-form">
            <div class="form-group">
                <label>Đánh giá tổng thể <span style="color:red">*</span></label>
                <div class="star-rating-input">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <input type="radio" name="overall_rating" id="overall_<?= $i ?>" value="<?= $i ?>" required>
                        <label for="overall_<?= $i ?>">★</label>
                    <?php endfor; ?>
                </div>
            </div>

            <h3>Đánh giá theo tiêu chí</h3>
            <?php
            $criteria = [
                'chat_luong' => 'Chất lượng dịch vụ',
                'tay_nghe' => 'Tay nghề',
                'thai_do' => 'Thái độ phục vụ',
                've_sinh' => 'Vệ sinh',
                'khong_gian' => 'Không gian',
                'gia_ca' => 'Giá cả',
                'hieu_qua' => 'Hiệu quả sau liệu trình'
            ];
            foreach ($criteria as $key => $label):
            ?>
            <div class="form-group">
                <label><?= $label ?> <span style="color:red">*</span></label>
                <div class="star-rating-input">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <input type="radio" name="criteria_<?= $key ?>" id="<?= $key ?>_<?= $i ?>" value="<?= $i ?>" required>
                        <label for="<?= $key ?>_<?= $i ?>">★</label>
                    <?php endfor; ?>
                </div>
            </div>
            <?php endforeach; ?>

            <div class="form-group">
                <label for="review_text">Nội dung đánh giá <span style="color:red">*</span></label>
                <textarea id="review_text" name="review_text" rows="6" required placeholder="Chia sẻ trải nghiệm của bạn về dịch vụ..."></textarea>
            </div>

            <div class="form-group">
                <label for="images">Hình ảnh (tối đa 5 ảnh, mỗi ảnh &lt; 5MB)</label>
                <input type="file" id="images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple>
                <small>Định dạng: JPG, PNG, WEBP</small>
            </div>

            <?php if (!$hasCompleted): ?>
                <p class="alert alert-warning">
                    Dấu tích xanh “Đã sử dụng dịch vụ” sẽ xuất hiện khi spa cập nhật lịch hẹn của bạn thành “Hoàn thành”.
                    Bạn vẫn có thể gửi đánh giá và xem trạng thái trong <a href="<?= SITE_URL ?>/khachhang/lichhen.php">Lịch hẹn của tôi</a>.
                </p>
            <?php endif; ?>

            <button type="submit" class="btn-gold">Gửi đánh giá</button>
            <a href="<?= SITE_URL ?>/trang/dichvu/chitiet.php?slug=<?= urlencode($service['slug']) ?>" class="btn-outline">Hủy</a>
        </form>
    <?php endif; ?>
</div>

<style>
.review-form { max-width:700px; margin:40px 0; }
.form-group { margin-bottom:24px; }
.form-group label { display:block; margin-bottom:8px; font-weight:500; }
.form-group input[type="text"],
.form-group input[type="email"],
.form-group textarea { width:100%; padding:12px; border:1px solid #ddd; border-radius:4px; font-family:inherit; }
.form-group small { color:#666; font-size:13px; }
.star-rating-input { display:flex; flex-direction:row-reverse; justify-content:flex-end; gap:4px; font-size:32px; }
.star-rating-input input[type="radio"] { display:none; }
.star-rating-input label { cursor:pointer; color:#ddd; transition:color 0.2s; }
.star-rating-input input:checked ~ label,
.star-rating-input label:hover,
.star-rating-input label:hover ~ label { color:#c9a961; }
.alert { padding:16px; border-radius:4px; margin:20px 0; }
.alert-info { background:#e3f2fd; border:1px solid #90caf9; }
.alert-danger { background:#ffebee; border:1px solid #ef5350; }
.alert-warning { background:#fff8e1; border:1px solid #ffb74d; }
.btn-outline { display:inline-block; padding:12px 24px; border:2px solid #c9a961; color:#c9a961; text-decoration:none; border-radius:4px; margin-left:12px; }
.btn-outline:hover { background:#c9a961; color:#fff; }
</style>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
