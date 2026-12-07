<?php

function clean($str) {
    return htmlspecialchars(trim($str ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatMoney($amount) {
    return number_format($amount, 0, ',', '.') . ' đ';
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function isCustomerLoggedIn() {
    return currentCustomerId() !== null;
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function requireCustomerLogin() {
    if (!isCustomerLoggedIn()) {
        redirect(SITE_URL . '/khachhang/dangnhap.php');
    }
}

function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        redirect(SITE_URL . '/admin/login.php');
    }
}

function currentCustomerId() {
    if (isDemoCustomerSession()) {
        global $pdo;
        static $demoCustomerId;
        if ($demoCustomerId === null) {
            $stmt = $pdo->prepare("SELECT id FROM customers WHERE id = ? AND email = ? AND password = ? AND status = 'active'");
            $stmt->execute([$_SESSION['demo_customer_id'], demoCustomerEmail((int) $_SESSION['admin_id']), DEMO_CUSTOMER_MARKER]);
            $demoCustomerId = $stmt->fetchColumn();
        }
        return $demoCustomerId === false ? null : $demoCustomerId;
    }
    return $_SESSION['customer_id'] ?? null;
}

const DEMO_CUSTOMER_MARKER = '!lotus-demo-customer-v1';

function isLocalDemoEnabled(): bool {
    return VNPAY_MODE === 'mock'
        && in_array(parse_url(SITE_URL, PHP_URL_HOST), ['localhost', '127.0.0.1', '[::1]'], true)
        && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

function isDemoCustomerSession(): bool {
    return isLocalDemoEnabled() && isset($_SESSION['demo_customer_id'], $_SESSION['admin_id']);
}

function demoCustomerEmail(int $adminId): string {
    return "lotus-demo-admin-$adminId@demo.invalid";
}

function isDemoCustomerEmail(string $email): bool {
    return preg_match('/^lotus-demo-admin-[1-9][0-9]*@demo\.invalid$/iD', $email) === 1;
}

/**
 * Sinh mã giao dịch duy nhất cho thanh toán
 */
function generateTransactionCode() {
    return 'SPA' . date('YmdHis') . rand(100, 999);
}

function startEmailOTP($email, $action, $name = '') {
    $otp = (string) random_int(100000, 999999);
    $_SESSION['auth_otp'] = [
        'email' => $email,
        'action' => $action,
        'code_hash' => password_hash($otp, PASSWORD_DEFAULT),
        'expires_at' => time() + 600,
        'attempts' => 0,
    ];

    return sendAuthOtpMail($email, $otp, $action, $name);
}

function checkOTP($inputOtp, $email, $action) {
    $otp = $_SESSION['auth_otp'] ?? null;
    $inputOtp = trim((string) $inputOtp);

    if (!$otp || ($otp['email'] ?? '') !== $email || ($otp['action'] ?? '') !== $action) {
        return false;
    }
    if (($otp['expires_at'] ?? 0) < time()) {
        unset($_SESSION['auth_otp']);
        return false;
    }
    if (!preg_match('/^\d{6}$/', $inputOtp)) {
        $_SESSION['auth_otp']['attempts'] = ($otp['attempts'] ?? 0) + 1;
        return false;
    }

    $_SESSION['auth_otp']['attempts'] = ($otp['attempts'] ?? 0) + 1;
    if ($_SESSION['auth_otp']['attempts'] > 5) {
        unset($_SESSION['auth_otp']);
        return false;
    }

    if (!password_verify($inputOtp, $otp['code_hash'] ?? '')) {
        return false;
    }

    unset($_SESSION['auth_otp']);
    return true;
}

/**
 * Kiểm tra khung giờ có còn trống cho 1 nhân viên vào 1 ngày cụ thể không.
 * Trả về mảng các khung giờ rảnh (dạng "HH:MM") dựa trên lịch làm việc và
 * các lịch hẹn đã đặt, chia theo bước 30 phút.
 */
function parseAppointmentDate(string $date): ?DateTimeImmutable {
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $parsed && $parsed->format('Y-m-d') === $date ? $parsed : null;
}

function lockAppointmentStaff(PDO $pdo, int $staffId): bool {
    $stmt = $pdo->prepare("SELECT id FROM staff WHERE id = ? FOR UPDATE");
    $stmt->execute([$staffId]);
    return (bool) $stmt->fetchColumn();
}

function getAvailableSlots(PDO $pdo, $staffId, $date, $durationMinutes, $excludeAppointmentId = 0) {
    if (!parseAppointmentDate($date) || $date < date('Y-m-d') || $durationMinutes <= 0) {
        return [];
    }
    $weekday = (int) date('w', strtotime($date));

    $stmt = $pdo->prepare("SELECT start_time, end_time FROM staff_schedule WHERE staff_id = ? AND weekday = ?");
    $stmt->execute([$staffId, $weekday]);
    $schedules = $stmt->fetchAll();

    if (!$schedules) return [];

    // Lấy các lịch hẹn đã có trong ngày của nhân viên này (chưa bị hủy)
    $stmt = $pdo->prepare("SELECT appointment_time, duration_minutes FROM appointments
        WHERE staff_id = ? AND appointment_date = ? AND status != 'cancelled' AND id <> ?");
    $stmt->execute([$staffId, $date, $excludeAppointmentId]);
    $booked = $stmt->fetchAll();

    $bookedRanges = [];
    foreach ($booked as $b) {
        $start = strtotime($b['appointment_time']);
        $end = $start + $b['duration_minutes'] * 60;
        $bookedRanges[] = [$start, $end];
    }

    $slots = [];
    foreach ($schedules as $sch) {
        $cursor = strtotime($sch['start_time']);
        $endOfShift = strtotime($sch['end_time']);

        while ($cursor + $durationMinutes * 60 <= $endOfShift) {
            $slotEnd = $cursor + $durationMinutes * 60;
            $conflict = false;
            foreach ($bookedRanges as [$bStart, $bEnd]) {
                if ($cursor < $bEnd && $slotEnd > $bStart) {
                    $conflict = true;
                    break;
                }
            }
            // Không cho đặt giờ đã qua nếu là ngày hôm nay
            $isPast = ($date === date('Y-m-d') && $cursor <= time());

            if (!$conflict && !$isPast) {
                $slots[] = date('H:i', $cursor);
            }
            $cursor += 30 * 60; // bước nhảy 30 phút
        }
    }
    sort($slots);
    return array_values(array_unique($slots));
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function statusLabel($status) {
    $map = [
        'pending'   => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
        'unpaid'    => 'Chưa thanh toán',
        'paid'      => 'Đã thanh toán',
        'refunded'  => 'Hoàn tiền',
        'success'   => 'Thành công',
        'failed'    => 'Thất bại',
    ];
    return $map[$status] ?? $status;
}

function pageUrl($path = '') {
    return SITE_URL . '/trang/' . ltrim($path, '/');
}

function currentPagePath() {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $root = rtrim(str_replace('\\', '/', parse_url(SITE_URL, PHP_URL_PATH) ?: ''), '/');
    if ($root !== '' && strpos($script, $root) === 0) {
        return ltrim(substr($script, strlen($root)), '/');
    }
    return ltrim($script, '/');
}

function isActiveNav($files) {
    $current = currentPagePath();
    foreach ((array) $files as $file) {
        $file = ltrim(str_replace('\\', '/', $file), '/');
        if ($current === $file) return 'is-active';
        if (str_ends_with($file, '/') && str_starts_with($current, $file)) return 'is-active';
    }
    return '';
}

function spaImg($key, $w = 1600) {
    $url = SPA_IMG[$key] ?? SPA_IMG['hero'];
    if (str_contains($url, 'unsplash.com') && !str_contains($url, 'w=')) {
        $url .= (str_contains($url, '?') ? '&' : '?') . 'auto=format&fit=crop&w=' . (int)$w . '&q=80';
    }
    return $url;
}

function renderPageHero($title, $subtitle = '', $imageKey = 'hero_inner') {
    $image = spaImg($imageKey, 2000);
    ?>
    <section class="page-hero" style="background-image:url('<?= clean($image) ?>')">
        <div class="page-hero-veil"></div>
        <div class="container page-hero-inner">
            <p class="eyebrow">Maison de Beauté</p>
            <h1><?= clean($title) ?></h1>
            <?php if ($subtitle): ?>
                <p class="page-hero-sub"><?= clean($subtitle) ?></p>
            <?php endif; ?>
        </div>
    </section>
    <?php
}

function findJournal($slug) {
    foreach (JOURNAL_POSTS as $post) {
        if ($post['slug'] === $slug) return $post;
    }
    return null;
}

function generateDefaultAvatar($fullName) {
    $initials = '';
    $parts = explode(' ', trim($fullName));
    if (count($parts) >= 2) {
        $initials = mb_substr($parts[0], 0, 1) . mb_substr(end($parts), 0, 1);
    } else {
        $initials = mb_substr($fullName, 0, 2);
    }
    $initials = mb_strtoupper($initials);
    return 'https://ui-avatars.com/api/?name=' . urlencode($initials) . '&size=200&background=c9a961&color=fff&bold=true';
}

function getCustomerAvatarUrl($customer) {
    if (!empty($customer['avatar'])) {
        if (str_starts_with($customer['avatar'], 'http://') || str_starts_with($customer['avatar'], 'https://')) {
            return $customer['avatar'];
        }
        return SITE_URL . '/uploads/avatars/' . ltrim($customer['avatar'], '/');
    }
    return generateDefaultAvatar($customer['full_name'] ?? 'User');
}

function calculateRatingDistribution($serviceId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT overall_rating, COUNT(*) as count FROM service_reviews WHERE service_id = ? GROUP BY overall_rating ORDER BY overall_rating DESC");
    $stmt->execute([$serviceId]);
    $data = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $total = array_sum($data);
    $distribution = [];
    for ($star = 5; $star >= 1; $star--) {
        $count = $data[$star] ?? 0;
        $distribution[$star] = ['count' => $count, 'percentage' => $total > 0 ? round(($count / $total) * 100) : 0];
    }

    $avgStmt = $pdo->prepare("SELECT AVG(overall_rating) as avg_rating FROM service_reviews WHERE service_id = ?");
    $avgStmt->execute([$serviceId]);
    $avgRating = round($avgStmt->fetchColumn(), 1);

    return ['average' => $avgRating ?: 0, 'total' => $total, 'distribution' => $distribution];
}

function getServiceReviews($serviceId, $limit = 10, $offset = 0) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT sr.*, c.full_name, c.avatar,
            (SELECT COUNT(*) FROM review_likes WHERE review_id = sr.id) as like_count,
            (SELECT COUNT(*) FROM review_replies WHERE review_id = sr.id) as reply_count
        FROM service_reviews sr
        JOIN customers c ON c.id = sr.customer_id
        WHERE sr.service_id = ?
        ORDER BY sr.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$serviceId, $limit, $offset]);
    $reviews = $stmt->fetchAll();

    foreach ($reviews as &$review) {
        $criteriaStmt = $pdo->prepare("SELECT criterion_name, rating FROM review_criteria_ratings WHERE review_id = ?");
        $criteriaStmt->execute([$review['id']]);
        $review['criteria'] = $criteriaStmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $imgStmt = $pdo->prepare("SELECT image_url FROM review_images WHERE review_id = ? ORDER BY sort_order");
        $imgStmt->execute([$review['id']]);
        $review['images'] = $imgStmt->fetchAll(PDO::FETCH_COLUMN);
    }

    return $reviews;
}

function getReviewCriteria() {
    return [
        'chat_luong_dich_vu' => 'Chất lượng dịch vụ',
        'tay_nghe' => 'Tay nghề',
        'thai_do_phuc_vu' => 'Thái độ phục vụ',
        've_sinh' => 'Vệ sinh',
        'khong_gian' => 'Không gian',
        'gia_ca' => 'Giá cả',
        'hieu_qua_sau_lieu_trinh' => 'Hiệu quả sau liệu trình'
    ];
}

function isReviewVerified($customerId, $serviceId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE customer_id = ? AND service_id = ? AND status = 'completed'");
    $stmt->execute([$customerId, $serviceId]);
    return $stmt->fetchColumn() > 0;
}
