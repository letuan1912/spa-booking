<?php
require_once __DIR__ . '/../config/config.php';

if (isset($_GET['error'])) {
    $msg = clean($_GET['error_description'] ?? $_GET['error']);
    die('<meta charset="utf-8"><p>Dang nhap Google bi huy/tu choi: ' . $msg . '</p><p><a href="'.SITE_URL.'/khachhang/dangnhap.php">Quay lai dang nhap</a></p>');
}
$code  = $_GET['code'] ?? '';
$state = $_GET['state'] ?? '';
$expect = $_SESSION['google_oauth_state'] ?? null;

// CSRF check
if (!$code || !$expect || !hash_equals($expect, $state)) {
    die('<meta charset="utf-8"><p>Phien dang nhap khong hop le (state). Vui long thu lai.</p><p><a href="'.SITE_URL.'/khachhang/dangnhap.php">Quay lai</a></p>');
}

$token = googleExchangeCode($code);
if (!$token) {
    die('<meta charset="utf-8"><p>Khong doi duoc access token tu Google. Vui long thu lai.</p><p><a href="'.SITE_URL.'/khachhang/dangnhap.php">Quay lai</a></p>');
}
$gUser = googleFetchUserInfo($token['access_token']);
if (!$gUser) {
    die('<meta charset="utf-8"><p>Khong lay duoc thong tin Google. Vui long thu lai.</p><p><a href="'.SITE_URL.'/khachhang/dangnhap.php">Quay lai</a></p>');
}

$customer = googleFindOrCreateCustomer($pdo, $gUser);
if (!$customer) {
    die('<meta charset="utf-8"><p>Khong tao duoc tai khoan tu Google.</p>');
}
if (!empty($customer['blocked'])) {
    die('<meta charset="utf-8"><p>Tai khoan cua ban da bi khoa. Vui long lien he hotline.</p><p><a href="'.SITE_URL.'/khachhang/dangnhap.php">Quay lai</a></p>');
}

// Neu chua co so dien thoai, yeu cau nhap truoc khi hoan tat dang nhap
if (empty($customer['phone'])) {
    $_SESSION['google_pending_customer'] = $customer;
    redirect(SITE_URL . '/khachhang/google_setup_phone.php');
}

googleCompleteLogin($customer);