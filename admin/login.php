<?php
require_once __DIR__ . '/../config/config.php';
$error = '';

if (isAdminLoggedIn()) {
    redirect(SITE_URL . '/admin/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? OR LOWER(email) = LOWER(?)");
    $stmt->execute([$login, $login]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, $admin['password'])) {
        $error = 'Email hoặc mật khẩu không đúng';
    } else {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['full_name'];
        $_SESSION['admin_role'] = $admin['role'];
        redirect(SITE_URL . '/admin/index.php');
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Đăng nhập quản trị - <?= SITE_NAME ?></title>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css">
</head>
<body class="admin-login-body">
    <div class="admin-login-box">
        <h1>🔐 Đăng nhập quản trị</h1>
        <?php if ($error): ?><div class="alert alert-error"><?= clean($error) ?></div><?php endif; ?>
        <form method="post">
            <label>Email hoặc tên đăng nhập</label>
            <input type="text" name="email" required autofocus autocapitalize="none" spellcheck="false" autocomplete="username">
            <label>Mật khẩu</label>
            <input type="password" name="password" required>
            <button type="submit" class="btn-primary btn-lg">Đăng nhập</button>
        </form>
    </div>
</body>
</html>
