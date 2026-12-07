<?php
require_once __DIR__ . '/khoitao.php';
$pageTitle = 'Đặt lịch';
$pageDesc = 'Đặt lịch Lotus Spa: chọn liệu trình, chuyên viên, ngày và khung giờ trống.';

$services = $pdo->query("SELECT * FROM services WHERE status='active' ORDER BY name")->fetchAll();
$preselectedService = (int) ($_GET['service_id'] ?? 0);
$selectedName = '';
$selectedPrice = '';
$selectedDuration = '';
foreach ($services as $s) {
    if ((int)$s['id'] === $preselectedService) {
        $selectedName = $s['name'];
        $selectedPrice = formatMoney($s['price']);
        $selectedDuration = $s['duration_minutes'] . ' phút';
    }
}

require_once BASE_PATH . '/includes/header.php';
renderPageHero('Đặt lịch', 'Bốn bước. Giờ trống là giờ thật — không overbook.', 'booking');
?>
<div class="container booking-wrap">
    <form id="booking-form" class="booking-form">
        <p class="eyebrow">Reservation</p>
        <h2>Giữ một khung giờ</h2>
        <div class="steps">
            <span class="on">1. Liệu trình</span>
            <span>2. Chuyên viên</span>
            <span>3. Ngày</span>
            <span>4. Giờ</span>
        </div>

        <?php if (!isCustomerLoggedIn()): ?>
            <div class="alert alert-info">
                Cần <a href="<?= SITE_URL ?>/khachhang/dangnhap.php?redirect=<?= urlencode(pageUrl('dat-lich.php')) ?>">đăng nhập</a>
                hoặc <a href="<?= SITE_URL ?>/khachhang/dangky.php">tạo tài khoản</a> để xác nhận lịch.
            </div>
        <?php endif; ?>

        <label>1. Chọn liệu trình</label>
        <select id="service_id" name="service_id" required>
            <option value="">— Chọn liệu trình —</option>
            <?php foreach ($services as $s): ?>
                <option value="<?= (int)$s['id'] ?>"
                    data-duration="<?= (int)$s['duration_minutes'] ?>"
                    data-name="<?= clean($s['name']) ?>"
                    data-price="<?= formatMoney($s['price']) ?>"
                    <?= $preselectedService === (int)$s['id'] ? 'selected' : '' ?>>
                    <?= clean($s['name']) ?> — <?= formatMoney($s['price']) ?> (<?= (int)$s['duration_minutes'] ?> phút)
                </option>
            <?php endforeach; ?>
        </select>

        <label>2. Chọn chuyên viên</label>
        <select id="staff_id" name="staff_id" required>
            <option value="">— Chọn liệu trình trước —</option>
        </select>

        <label>3. Chọn ngày</label>
        <input type="date" id="date" name="date" min="<?= date('Y-m-d') ?>" required>

        <label>4. Khung giờ còn trống</label>
        <div id="time-slots" class="time-slots" aria-live="polite">
            <p class="muted">Chọn liệu trình, chuyên viên và ngày.</p>
        </div>
        <input type="hidden" id="time" name="time" required>

        <label>Ghi chú cho Maison</label>
        <textarea id="note" name="note" rows="3" placeholder="Dị ứng, lực tay, phòng yên tĩnh, mang thai..."></textarea>

        <label>Thanh toán</label>
        <select id="payment_method" name="payment_method">
            <option value="cash">Thanh toán tại Maison (tiền mặt / thẻ)</option>
            <option value="vnpay">Thanh toán online qua VNPay <?= VNPAY_MODE === 'mock' ? '(cổng ảo — demo)' : '(sandbox)' ?></option>
        </select>
        <p class="muted" style="margin-top:-6px;font-size:13px">
            <?= VNPAY_MODE === 'mock'
                ? 'VNPay đang chạy ở chế độ ảo: bạn sẽ được đưa tới cổng giả lập để bấm “Thanh toán thành công” hoặc “Huỷ”, không mất tiền thật.'
                : 'VNPay sandbox: dùng thẻ thử NCB 9704198526191432198 — NGUYEN VAN A — 07/15 — OTP 123456.' ?>
        </p>

        <div id="booking-message" role="status"></div>
        <button type="submit" class="btn-gold btn-lg" <?= isCustomerLoggedIn() ? '' : 'disabled' ?>>Xác nhận đặt lịch</button>
    </form>

    <aside class="booking-summary">
        <p class="eyebrow">Tóm tắt</p>
        <h3 id="sum-name"><?= $selectedName ? clean($selectedName) : 'Chưa chọn liệu trình' ?></h3>
        <p id="sum-meta"><?= $selectedPrice ? ($selectedPrice . ' · ' . $selectedDuration) : 'Giá và thời lượng sẽ hiện khi bạn chọn.' ?></p>
        <p id="sum-time" aria-live="polite"></p>
        <p>Trà sen chào đón · khăn lanh · phòng riêng. Huỷ miễn phí trước 4 giờ. Đến sớm 10 phút để thay đồ.</p>
        <p>Hotline concierge: <strong style="color:var(--gold)">1900 1234</strong></p>
    </aside>
</div>
<script>
const SITE_URL = "<?= SITE_URL ?>";
const IS_LOGGED_IN = <?= isCustomerLoggedIn() ? 'true' : 'false' ?>;
</script>
<script src="<?= SITE_URL ?>/assets/js/booking.js"></script>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
