<?php
require_once __DIR__ . '/../config/config.php';
if (isCustomerLoggedIn()) redirect(SITE_URL . '/khachhang/taikhoan.php');
if (!googleIsConfigured()) {
    die('Google OAuth chua cau hinh. Vui long dien GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET trong config/config.php hoac bien moi truong.');
}
$url = googleBuildAuthUrl();
redirect($url);