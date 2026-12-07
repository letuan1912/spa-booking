<?php
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Phương thức không hợp lệ'], 405);
}

requireCustomerLoginJson();

function requireCustomerLoginJson() {
    if (!isCustomerLoggedIn()) {
        jsonResponse(['error' => 'Vui lòng đăng nhập để đặt lịch', 'need_login' => true], 401);
    }
}

$serviceId = (int) ($_POST['service_id'] ?? 0);
$staffId = (int) ($_POST['staff_id'] ?? 0);
$date = clean($_POST['date'] ?? '');
$time = clean($_POST['time'] ?? '');
$note = clean($_POST['note'] ?? '');
$paymentMethod = clean($_POST['payment_method'] ?? 'cash');

if (!$serviceId || !$staffId || !parseAppointmentDate($date) || !preg_match('/^\d{2}:\d{2}$/D', $time)) {
    jsonResponse(['error' => 'Vui lòng điền đầy đủ thông tin đặt lịch'], 400);
}

$stmt = $pdo->prepare("SELECT * FROM services WHERE id = ? AND status = 'active'");
$stmt->execute([$serviceId]);
$service = $stmt->fetch();
if (!$service) {
    jsonResponse(['error' => 'Dịch vụ không hợp lệ'], 404);
}

$pdo->beginTransaction();
try {
    // Khóa nhân viên trước khi đọc lịch để các lượt đặt và dời lịch nối tiếp nhau.
    $staffExists = lockAppointmentStaff($pdo, $staffId);
    $stmt = $pdo->prepare("SELECT 1 FROM staff st JOIN staff_services ss ON ss.staff_id = st.id
        WHERE st.id = ? AND ss.service_id = ? AND st.status = 'active'");
    $stmt->execute([$staffId, $serviceId]);
    if (!$staffExists || !$stmt->fetchColumn()) {
        $pdo->rollBack();
        jsonResponse(['error' => 'Chuyên viên không nhận liệu trình này.'], 422);
    }
    if (!in_array($time, getAvailableSlots($pdo, $staffId, $date, $service['duration_minutes']), true)) {
        $pdo->rollBack();
        jsonResponse(['error' => 'Khung giờ này không còn trống. Vui lòng chọn giờ khác.'], 409);
    }
    $stmt = $pdo->prepare("INSERT INTO appointments
        (customer_id, service_id, staff_id, appointment_date, appointment_time, duration_minutes, note, status, payment_status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', 'unpaid')");
    $stmt->execute([
        currentCustomerId(), $serviceId, $staffId, $date, $time,
        $service['duration_minutes'], $note,
    ]);
    $appointmentId = $pdo->lastInsertId();
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log('Booking error: ' . $e->getMessage());
    jsonResponse(['error' => 'Có lỗi xảy ra, vui lòng thử lại'], 500);
}

// Gửi email xác nhận đặt lịch (không chặn luồng nếu lỗi)
try {
    $stmt = $pdo->prepare("SELECT c.full_name, c.email, st.full_name AS staff_name
        FROM customers c LEFT JOIN staff st ON st.id = ? WHERE c.id = ?");
    $stmt->execute([$staffId, currentCustomerId()]);
    $info = $stmt->fetch();
    if ($info) {
        notifyBookingCreated([
            'customer_id'      => currentCustomerId(),
            'full_name'        => $info['full_name'],
            'email'            => $info['email'],
            'staff_name'       => $info['staff_name'],
            'service_name'     => $service['name'],
            'appointment_date' => $date,
            'appointment_time' => $time,
            'payment_method'   => $paymentMethod,
        ]);
    }
} catch (Exception $e) {
    error_log('Booking mail error: ' . $e->getMessage());
}

if ($paymentMethod === 'vnpay') {
    jsonResponse([
        'success' => true,
        'appointment_id' => $appointmentId,
        'redirect' => SITE_URL . '/thanhtoan/vnpay.php?appointment_id=' . $appointmentId,
    ]);
}

jsonResponse([
    'success' => true,
    'appointment_id' => $appointmentId,
    'redirect' => SITE_URL . '/khachhang/lichhen.php?booked=1',
]);
