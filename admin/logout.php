<?php
require_once __DIR__ . '/../config/config.php';
session_destroy();
redirect(SITE_URL . '/admin/login.php');
