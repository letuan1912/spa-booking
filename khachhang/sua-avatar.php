<?php
require_once __DIR__ . '/../config/config.php';
requireCustomerLogin();

$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([currentCustomerId()]);
$customer = $stmt->fetch();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['avatar'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        $maxSize = 5 * 1024 * 1024; // 5MB

        if (!in_array($file['type'], $allowedTypes)) {
            $error = 'Chỉ chấp nhận file ảnh JPG, PNG hoặc WebP';
        } elseif ($file['size'] > $maxSize) {
            $error = 'File không được vượt quá 5MB';
        } else {
            $uploadDir = __DIR__ . '/../uploads/avatars/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Xóa avatar cũ nếu không phải URL Google
            if (!empty($customer['avatar']) && !str_starts_with($customer['avatar'], 'http')) {
                $oldFile = $uploadDir . basename($customer['avatar']);
                if (file_exists($oldFile)) {
                    unlink($oldFile);
                }
            }

            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'avatar_' . currentCustomerId() . '_' . time() . '.' . $extension;
            $destination = $uploadDir . $filename;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $stmt = $pdo->prepare("UPDATE customers SET avatar = ? WHERE id = ?");
                $stmt->execute([$filename, currentCustomerId()]);
                $success = 'Cập nhật avatar thành công!';

                // Refresh customer data
                $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
                $stmt->execute([currentCustomerId()]);
                $customer = $stmt->fetch();
            } else {
                $error = 'Không thể upload file. Vui lòng thử lại.';
            }
        }
    } else {
        $error = 'Vui lòng chọn một file ảnh';
    }
}

$pageTitle = 'Thay đổi avatar';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container pad-page" style="max-width:600px; margin:60px auto;">
    <div class="card">
        <a href="<?= SITE_URL ?>/khachhang/taikhoan.php" style="color:#c9a961; text-decoration:none; font-size:14px; display:inline-block; margin-bottom:16px;">← Quay lại tài khoản</a>

        <p class="eyebrow">Profile</p>
        <h2>Thay đổi avatar</h2>

        <div style="text-align:center; margin:32px 0;">
            <img src="<?= clean(getCustomerAvatarUrl($customer)) ?>" alt="Avatar" style="width:150px; height:150px; border-radius:50%; object-fit:cover; border:3px solid #c9a961;">
            <p style="margin-top:12px; color:#7a7166;">Avatar hiện tại</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= clean($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success" style="background:#d4edda; color:#155724; padding:12px; border-radius:4px; margin-bottom:20px;">
                <?= clean($success) ?>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="auth-form">
            <label>Chọn ảnh mới (JPG, PNG, WebP - tối đa 5MB)</label>
            <input type="file" name="avatar" accept="image/jpeg,image/png,image/jpg,image/webp" required style="padding:10px; border:1px solid #d5c8b5; background:#fff;">

            <button type="submit" class="btn-gold" style="margin-top:24px; width:100%;">Upload avatar</button>
        </form>

        <div style="margin-top:24px; padding-top:24px; border-top:1px solid #e8dfd0;">
            <p style="font-size:14px; color:#7a7166;">
                <strong>Lưu ý:</strong> Ảnh của bạn sẽ được hiển thị ở trang tài khoản và thanh menu.
                Nếu bạn đăng nhập bằng Google, avatar mặc định sẽ là ảnh từ tài khoản Google của bạn.
            </p>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
