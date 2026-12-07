<?php
require_once __DIR__ . '/khoitao.php';

if (empty($_SESSION['auth_otp'])) {
    header('Location: ' . SITE_URL);
    exit;
}

$error = '';
$action = $_SESSION['auth_otp']['action'];
$email = $_SESSION['auth_otp']['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputOtp = $_POST['otp'] ?? '';

    if (checkOTP($inputOtp, $email, $action)) {
        if ($action === 'register') {
            $reg = $_SESSION['temp_register_user'] ?? null;
            if ($reg) {
                global $pdo;
                $defaultAvatar = generateDefaultAvatar($reg['full_name']);
                $stmt = $pdo->prepare("INSERT INTO customers (full_name, email, phone, password, avatar) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$reg['full_name'], $reg['email'], $reg['phone'], $reg['password'], $defaultAvatar]);

                $_SESSION['customer_id'] = $pdo->lastInsertId();
                $_SESSION['customer_name'] = $reg['full_name'];
                unset($_SESSION['temp_register_user']);
            }
            redirect(SITE_URL . '/khachhang/taikhoan.php?msg=registered');

        } elseif ($action === 'login') {
            $user = $_SESSION['temp_login_user'] ?? null;
            if ($user) {
                $_SESSION['customer_id'] = $user['id'];
                $_SESSION['customer_name'] = $user['full_name'];
                unset($_SESSION['temp_login_user']);
            }
            $redirectTo = $_SESSION['login_redirect_to'] ?? (SITE_URL . '/khachhang/taikhoan.php');
            unset($_SESSION['login_redirect_to']);
            redirect($redirectTo);
        }
    } else {
        $error = 'Mã OTP không chính xác hoặc đã hết thời gian hiệu lực.';
    }
}

$pageTitle = 'Xác thực OTP';
require_once BASE_PATH . '/includes/header.php';
?>

<div class="container pad-page" style="max-width: 440px; margin: 40px auto;">
    <div style="background:#fffcf7; border:1px solid #e2c9a0; padding:32px; border-radius:4px; box-shadow: 0 4px 20px rgba(0,0,0,0.05);">
        <h2 style="font-family:Georgia,serif; font-size:24px; text-align:center; margin-bottom:12px; color:#101915;">Xác thực tài khoản</h2>
        <p style="font-size:14px; color:#7a7166; text-align:center; margin-bottom:24px;">
            Mã OTP gồm 6 chữ số đã được gửi đến hộp thư<br><strong style="color:#101915;"><?= htmlspecialchars($email) ?></strong>
        </p>

        <?php if ($error): ?>
            <div style="background:#fde8e8; color:#9b1c1c; padding:10px 14px; border-radius:4px; margin-bottom:16px; font-size:14px;">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div style="margin-bottom:20px;">
                <input type="text" name="otp" maxlength="6" pattern="[0-9]{6}" required autofocus
                       placeholder="· · · · · ·"
                       style="width:100%; font-size:26px; text-align:center; letter-spacing:10px; padding:12px; border:1px solid #d5c8b5; background:#fff; outline:none; box-sizing:border-box;">
            </div>
            <button type="submit" class="btn-gold" style="width:100%; border:none; padding:14px; font-weight:bold; cursor:pointer;">
                Xác thực & Hoàn tất
            </button>
        </form>
    </div>
</div>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>