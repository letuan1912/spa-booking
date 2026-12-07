<?php
require_once __DIR__ . '/../../config/config.php';
requireAdminLogin();
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? clean($pageTitle) . ' - Quản trị' : 'Quản trị' ?> - <?= SITE_NAME ?></title>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css">
</head>
<body>
<div class="admin-wrapper">
    <aside class="admin-sidebar">
        <div class="admin-logo"><?= SITE_NAME ?><br><small>Quản trị</small></div>
        <nav>
            <a href="<?= SITE_URL ?>/admin/index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">📊 Tổng quan</a>
            <a href="<?= SITE_URL ?>/admin/appointments.php" class="<?= $currentPage === 'appointments.php' ? 'active' : '' ?>">📅 Lịch hẹn</a>
            <a href="<?= SITE_URL ?>/admin/services.php" class="<?= $currentPage === 'services.php' ? 'active' : '' ?>">🧴 Dịch vụ</a>
            <a href="<?= SITE_URL ?>/admin/staff.php" class="<?= $currentPage === 'staff.php' ? 'active' : '' ?>">👩‍💼 Nhân viên</a>
            <a href="<?= SITE_URL ?>/admin/customers.php" class="<?= $currentPage === 'customers.php' ? 'active' : '' ?>">👥 Khách hàng</a>
            <a href="<?= SITE_URL ?>/admin/email_logs.php" class="<?= $currentPage === 'email_logs.php' ? 'active' : '' ?>">✉️ Nhật ký email</a>
            <?php if (isLocalDemoEnabled()): ?>
                <a href="<?= SITE_URL ?>/admin/demo.php" class="<?= $currentPage === 'demo.php' ? 'active' : '' ?>">Demo</a>
            <?php endif; ?>
            <a href="<?= SITE_URL ?>/admin/logout.php">🚪 Đăng xuất</a>
        </nav>
    </aside>
    <main class="admin-main">
        <div class="admin-topbar">
            <span>Xin chào, <strong><?= clean($_SESSION['admin_name']) ?></strong></span>
        </div>
        <div class="admin-content">
