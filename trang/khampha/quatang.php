<?php
require_once dirname(__DIR__) . '/khoitao.php';
$pageTitle = 'Thẻ quà tặng';
$pageDesc = 'Thẻ quà Lotus Spa — phong thư ép kim, người nhận tự chọn liệu trình.';

$ok = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = clean($_POST['full_name'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $phone = clean($_POST['phone'] ?? '');
    $amount = clean($_POST['amount'] ?? '');
    $message = clean($_POST['message'] ?? '');
    if (!$name || !$email || !$amount) {
        $error = 'Vui lòng điền tên, email và mệnh giá.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO contact_messages (full_name, email, phone, subject, message) VALUES (?,?,?,?,?)");
            $stmt->execute([$name, $email, $phone, 'Thẻ quà ' . $amount, $message ?: 'Yêu cầu thẻ quà tặng']);
            $ok = true;
        } catch (PDOException $e) {
            $error = 'Không gửi được. Vui lòng gọi 1900 1234.';
        }
    }
}

require_once BASE_PATH . '/includes/header.php';
renderPageHero('Thẻ quà tặng', 'Phong thư cotton, ép kim, hộp gỗ thông. Người nhận tự chọn ngày và liệu trình.', 'tea');
?>
<div class="container pad-page">
    <div class="gift-grid">
        <div class="gift-card">
            <p class="tag">Petit</p>
            <h3>500.000đ</h3>
            <p>Foot ritual hoặc chăm sóc da cơ bản. Phù hợp lời cảm ơn.</p>
        </div>
        <div class="gift-card">
            <p class="tag">Maison</p>
            <h3>1.500.000đ</h3>
            <p>Gold Facial hoặc hot stone. Mệnh giá được chọn nhiều nhất.</p>
        </div>
        <div class="gift-card">
            <p class="tag">Private</p>
            <h3>3.000.000đ</h3>
            <p>Couple hoặc Lotus Gold 150’. Giao trong 4 giờ nội thành.</p>
        </div>
    </div>

    <?php if ($ok): ?>
        <div class="alert alert-success">Đã nhận yêu cầu. Concierge sẽ liên hệ trong giờ mở cửa để xác nhận lời chúc và địa chỉ giao.</div>
    <?php else: ?>
        <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
        <form method="post" class="gift-form" style="max-width:640px;margin:0 auto">
            <p class="eyebrow">Order</p>
            <h2>Đặt thẻ quà</h2>
            <label>Họ tên người gửi</label>
            <input type="text" name="full_name" required value="<?= clean($_POST['full_name'] ?? '') ?>">
            <label>Email</label>
            <input type="email" name="email" required value="<?= clean($_POST['email'] ?? '') ?>">
            <label>Điện thoại</label>
            <input type="text" name="phone" value="<?= clean($_POST['phone'] ?? '') ?>">
            <label>Mệnh giá</label>
            <select name="amount" required>
                <option value="500000">500.000đ — Petit</option>
                <option value="1500000">1.500.000đ — Maison</option>
                <option value="3000000">3.000.000đ — Private</option>
            </select>
            <label>Lời chúc viết tay (không bắt buộc)</label>
            <textarea name="message" rows="4" placeholder="Viết như bạn đang nói với họ..."><?= clean($_POST['message'] ?? '') ?></textarea>
            <button type="submit" class="btn-gold" style="margin-top:20px">Gửi yêu cầu</button>
        </form>
    <?php endif; ?>
</div>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
