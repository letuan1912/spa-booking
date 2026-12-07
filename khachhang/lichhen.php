<?php
require_once __DIR__ . '/../config/config.php';
requireCustomerLogin();

// Hủy lịch hẹn (chỉ được hủy khi trạng thái đang pending/confirmed)
if (isset($_POST['cancel_id'])) {
    $cancelId = (int) $_POST['cancel_id'];
    $stmt = $pdo->prepare("UPDATE appointments SET status = 'cancelled'
        WHERE id = ? AND customer_id = ? AND status IN ('pending','confirmed')");
    $stmt->execute([$cancelId, currentCustomerId()]);

    if ($stmt->rowCount() > 0) {
        $info = $pdo->prepare("SELECT a.appointment_date, a.appointment_time, s.name AS service_name,
                c.full_name, c.email, c.id AS customer_id
            FROM appointments a
            JOIN services s ON s.id = a.service_id
            JOIN customers c ON c.id = a.customer_id
            WHERE a.id = ?");
        $info->execute([$cancelId]);
        if ($row = $info->fetch()) {
            notifyCancelled($row);
        }
    }
    redirect(SITE_URL . '/khachhang/lichhen.php?cancelled=1');
}

$stmt = $pdo->prepare("SELECT a.*, s.name AS service_name, s.price, s.status AS service_status, st.full_name AS staff_name,
        EXISTS (SELECT 1 FROM service_reviews r WHERE r.service_id = a.service_id AND r.customer_id = a.customer_id) AS has_review
    FROM appointments a
    JOIN services s ON s.id = a.service_id
    LEFT JOIN staff st ON st.id = a.staff_id
    WHERE a.customer_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC");
$stmt->execute([currentCustomerId()]);
$appointments = $stmt->fetchAll();

$pageTitle = 'Lịch hẹn của tôi';
require_once __DIR__ . '/../includes/header.php';
renderPageHero('Lịch hẹn', 'Huỷ miễn phí trước 4 giờ. Thanh toán tại Maison hoặc VNPay.', 'booking');
?>
<div class="container pad-page">
    <?php if (isset($_GET['booked'])): ?>
        <div class="alert alert-success">Đặt lịch thành công! Chúng tôi sẽ liên hệ xác nhận sớm nhất.</div>
    <?php endif; ?>
    <?php if (isset($_GET['cancelled'])): ?>
        <div class="alert alert-success">Đã hủy lịch hẹn thành công.</div>
    <?php endif; ?>

    <?php if (!$appointments): ?>
        <p>Bạn chưa có lịch hẹn nào. <a href="<?= pageUrl('dat-lich.php') ?>">Đặt lịch ngay</a></p>
    <?php else: ?>
    <table class="data-table">
        <thead>
            <tr><th>Dịch vụ</th><th>Nhân viên</th><th>Ngày</th><th>Giờ</th><th>Giá</th><th>Trạng thái</th><th>Thanh toán</th><th>Thao tác</th></tr>
        </thead>
        <tbody>
        <?php foreach ($appointments as $a): ?>
            <tr>
                <td><?= clean($a['service_name']) ?></td>
                <td><?= clean($a['staff_name'] ?? 'Chưa phân công') ?></td>
                <td><?= date('d/m/Y', strtotime($a['appointment_date'])) ?></td>
                <td><?= substr($a['appointment_time'], 0, 5) ?></td>
                <td><?= formatMoney($a['price']) ?></td>
                <td><span class="badge badge-<?= $a['status'] ?>"><?= statusLabel($a['status']) ?></span></td>
                <td><span class="badge badge-<?= $a['payment_status'] ?>"><?= statusLabel($a['payment_status']) ?></span></td>
                <td>
                    <?php if (in_array($a['status'], ['pending','confirmed'])): ?>
                        <form method="post" onsubmit="return confirm('Bạn chắc chắn muốn hủy lịch hẹn này?');">
                            <input type="hidden" name="cancel_id" value="<?= $a['id'] ?>">
                            <button type="submit" class="btn-small btn-danger">Hủy</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($a['payment_status'] === 'unpaid' && $a['status'] !== 'cancelled'): ?>
                        <a href="<?= SITE_URL ?>/thanhtoan/vnpay.php?appointment_id=<?= $a['id'] ?>" class="btn-small btn-primary">Thanh toán</a>
                    <?php endif; ?>
                    <?php if ($a['service_status'] === 'active'): ?>
                        <a href="<?= pageUrl('dat-lich.php?service_id=' . (int) $a['service_id']) ?>" class="btn-small btn-secondary">Đặt lại</a>
                        <?php if ($a['status'] === 'completed' && !$a['has_review']): ?>
                            <a href="<?= pageUrl('dichvu/viet-danhgia.php?service_id=' . (int) $a['service_id'] . '&amp;appointment_id=' . (int) $a['id']) ?>" class="btn-small btn-secondary">Viết đánh giá</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
