<?php
require_once __DIR__ . '/../config/config.php';
if (isDemoCustomerSession()) {
    unset($_SESSION['demo_customer_id']);
    redirect(SITE_URL . '/admin/demo.php');
}
session_destroy();
redirect(SITE_URL . '/index.php');
