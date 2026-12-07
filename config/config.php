<?php
session_start();

define('SITE_NAME', 'Lotus Spa');
define('SITE_URL', 'http://localhost/spa-booking');
define('BASE_PATH', dirname(__DIR__));


define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');
define('GEMINI_MODEL', 'gemini-3.6-flash');


define('MAIL_DRIVER', 'smtp');
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', getenv('SMTP_USER') ?: '');
define('SMTP_PASS', getenv('SMTP_PASS') ?: '');
define('SMTP_FROM_NAME', 'LOTUS SPA LUXURY');


define('VNPAY_MODE', 'mock');
define('VNPAY_TMN_CODE', 'LOTUSSPA01');
define('VNPAY_HASH_SECRET', getenv('VNPAY_HASH_SECRET') ?: '');
define('VNPAY_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html');
define('VNPAY_RETURN_URL', SITE_URL . '/thanhtoan/ketqua-vnpay.php');


define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: '');
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
define('GOOGLE_REDIRECT_URI', SITE_URL . '/khachhang/google_callback.php');

require_once __DIR__ . '/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/content.php';
require_once BASE_PATH . '/includes/vnpay.php';
require_once BASE_PATH . '/includes/mailer.php';
require_once BASE_PATH . '/includes/google_oauth.php';
