<?php
require_once __DIR__ . '/../config/config.php';
requireCustomerLogin();

$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([currentCustomerId()]);
$customer = $stmt->fetch();

$stmt = $pdo->prepare("SELECT a.*, s.name AS service_name FROM appointments a
    JOIN services s ON s.id = a.service_id
    WHERE a.customer_id = ? AND a.appointment_date >= CURDATE() AND a.status != 'cancelled'
    ORDER BY a.appointment_date, a.appointment_time LIMIT 3");
$stmt->execute([currentCustomerId()]);
$upcoming = $stmt->fetchAll();

// Thông báo email gần nhất
$mailCount = 0;
$recentMails = [];
try {
    $stmt = $pdo->prepare("SELECT id, subject, type, created_at FROM email_logs
        WHERE customer_id = ? OR to_email = ?
        ORDER BY created_at DESC, id DESC LIMIT 3");
    $stmt->execute([currentCustomerId(), $customer['email']]);
    $recentMails = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM email_logs WHERE customer_id = ? OR to_email = ?");
    $stmt->execute([currentCustomerId(), $customer['email']]);
    $mailCount = (int) $stmt->fetchColumn();
} catch (PDOException $e) {
    error_log('dashboard mails: ' . $e->getMessage());
}

$pageTitle = 'Tài khoản của tôi';
require_once __DIR__ . '/../includes/header.php';
renderPageHero('Xin chào, ' . $customer['full_name'], 'Hồ sơ, lịch sắp tới, và lối tắt vào Maison.', 'hero_inner');
?>
<div class="container pad-page">
    <div class="dashboard-grid">
        <div class="card">
            <p class="eyebrow">Profile</p>
            <h3>Hồ sơ</h3>
            <div style="display:flex; align-items:center; gap:20px; margin-bottom:24px; padding-bottom:24px; border-bottom:1px solid #e8dfd0;">
                <img src="<?= clean(getCustomerAvatarUrl($customer)) ?>" alt="<?= clean($customer['full_name']) ?>" style="width:80px; height:80px; border-radius:50%; object-fit:cover; border:2px solid #c9a961;">
                <div>
                    <h4 style="margin:0 0 4px 0; font-size:18px;"><?= clean($customer['full_name']) ?></h4>
                    <a href="<?= SITE_URL ?>/khachhang/sua-avatar.php" style="color:#c9a961; font-size:14px; text-decoration:none;">Thay đổi avatar →</a>
                </div>
            </div>
            <p><strong>Email:</strong> <?= clean($customer['email']) ?></p>
            <p><strong>Điện thoại:</strong> <?= clean($customer['phone']) ?></p>
            <a href="<?= pageUrl('dat-lich.php') ?>" class="btn-gold">Đặt lịch mới</a>
            <a href="<?= SITE_URL ?>/khachhang/dangxuat.php" class="btn-secondary" style="margin-left:8px">Đăng xuất</a>
        </div>

        <div class="card">
            <p class="eyebrow">Upcoming</p>
            <h3>Lịch hẹn sắp tới</h3>
            <?php if (!$upcoming): ?>
                <p>Chưa có lịch. <a href="<?= pageUrl('dat-lich.php') ?>">Giữ một khung giờ</a>.</p>
            <?php else: ?>
                <ul class="appointment-list">
                <?php foreach ($upcoming as $a): ?>
                    <li>
                        <strong><?= clean($a['service_name']) ?></strong><br>
                        <?= date('d/m/Y', strtotime($a['appointment_date'])) ?> · <?= substr($a['appointment_time'],0,5) ?>
                        <span class="badge badge-<?= $a['status'] ?>"><?= statusLabel($a['status']) ?></span>
                    </li>
                <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <a href="<?= SITE_URL ?>/khachhang/lichhen.php">Tất cả lịch hẹn →</a>
        </div>

        <div class="card">
            <p class="eyebrow">Inbox</p>
            <h3>Thông báo <?= $mailCount ? '(' . $mailCount . ')' : '' ?></h3>
            <?php if (!$recentMails): ?>
                <p>Chưa có email nào. Xác nhận đặt lịch, thanh toán và nhắc lịch sẽ hiện ở đây.</p>
            <?php else: ?>
                <ul class="appointment-list">
                <?php foreach ($recentMails as $m): ?>
                    <li>
                        <a href="<?= SITE_URL ?>/khachhang/thongbao.php?open=<?= (int)$m['id'] ?>"><?= clean($m['subject']) ?></a><br>
                        <span class="muted"><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></span>
                    </li>
                <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <a href="<?= SITE_URL ?>/khachhang/thongbao.php">Mở hộp thư →</a>
        </div>

        <div class="card">
            <p class="eyebrow">Explore</p>
            <h3>Khám phá thêm</h3>
            <p><a href="<?= pageUrl('dichvu/goi.php') ?>">Gói liệu trình Signature</a></p>
            <p><a href="<?= pageUrl('khampha/thanhvien.php') ?>">Thành viên Lotus Gold</a></p>
            <p><a href="<?= pageUrl('khampha/quatang.php') ?>">Gửi thẻ quà</a></p>
            <p><a href="<?= pageUrl('nhatky/') ?>">Nhật ký sắc đẹp</a></p>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
