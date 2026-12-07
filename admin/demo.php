<?php
require_once __DIR__ . '/../config/config.php';
requireAdminLogin();
if (!isLocalDemoEnabled()) {
    http_response_code(404);
    exit;
}
require_once BASE_PATH . '/includes/demo.php';

$pageTitle = 'Kịch bản demo';
$adminId = (int) $_SESSION['admin_id'];
$demoUrl = SITE_URL . '/admin/demo.php';
$_SESSION['demo_csrf'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['demo_csrf'], (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.');
    }

    $action = $_POST['action'] ?? '';
    $next = $demoUrl;

    try {
        if ($action === 'exit_customer') {
            unset($_SESSION['demo_customer_id']);
            redirect($demoUrl);
        }

        if (in_array($action, ['create', 'delete'], true)) {
            $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT id FROM admins WHERE id = ? FOR UPDATE');
            $lock->execute([$adminId]);
            if (!$lock->fetchColumn()) {
                throw new DomainException('Phiên quản trị đã hết hạn.');
            }
            $customer = findDemoCustomer($pdo, $adminId);
            $files = [];
            if ($action === 'create' && !$customer) {
                createDemoScenario($pdo, $adminId);
            } elseif ($action === 'delete' && $customer) {
                $files = deleteDemoScenario($pdo, $customer);
            }
            $pdo->commit();

            if ($action === 'delete') {
                unset($_SESSION['demo_customer_id']);
                $filesFailed = 0;
                foreach ($files as $file) {
                    if (is_file($file) && !unlink($file)) {
                        $filesFailed++;
                    }
                }
                $message = $filesFailed
                    ? 'Đã xóa bản ghi demo. Một số tệp ảnh chưa thể xóa.'
                    : 'Đã dọn dữ liệu của kịch bản demo.';
            } else {
                $message = $customer ? 'Kịch bản demo đã có sẵn.' : 'Đã tạo kịch bản demo.';
            }
            $_SESSION['demo_feedback'] = [$message, true];
        } elseif (in_array($action, ['open_history', 'test_payment'], true)) {
            $customer = findDemoCustomer($pdo, $adminId);
            if (!$customer || $customer['status'] !== 'active') {
                throw new DomainException('Tạo hoặc mở khóa tài khoản demo trước khi chạy thử.');
            }

            $next = SITE_URL . '/khachhang/lichhen.php';
            if ($action === 'test_payment') {
                $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
                $stmt = $pdo->prepare("SELECT id FROM appointments
                    WHERE id = ? AND customer_id = ? AND payment_status = 'unpaid' AND status IN ('pending', 'confirmed')");
                $stmt->execute([$appointmentId, $customer['id']]);
                if (!$stmt->fetchColumn()) {
                    throw new DomainException('Lịch này không còn có thể thanh toán thử.');
                }
                $next = SITE_URL . '/thanhtoan/vnpay.php?appointment_id=' . $appointmentId;
            }
            $_SESSION['demo_customer_id'] = (int) $customer['id'];
        } else {
            throw new DomainException('Thao tác demo không hợp lệ.');
        }
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $next = $demoUrl;
        if (!$error instanceof DomainException) {
            error_log('Demo scenario: ' . $error->getMessage());
        }
        $_SESSION['demo_feedback'] = [
            $error instanceof DomainException ? $error->getMessage() : 'Không thể cập nhật kịch bản demo.',
            false,
        ];
    }
    redirect($next);
}

$feedback = $_SESSION['demo_feedback'] ?? null;
unset($_SESSION['demo_feedback']);
$customer = null;
$appointments = [];
$reportDates = ['date_from' => date('Y-m-d'), 'date_to' => date('Y-m-d')];
try {
    $customer = findDemoCustomer($pdo, $adminId);
} catch (DomainException $error) {
    $feedback = [$error->getMessage(), false];
}
if ($customer) {
    $stmt = $pdo->prepare("SELECT a.id, a.appointment_date, a.appointment_time, a.status, a.payment_status,
            a.note, s.name AS service_name
        FROM appointments a JOIN services s ON s.id = a.service_id
        WHERE a.customer_id = ? ORDER BY a.appointment_date DESC, a.appointment_time ASC");
    $stmt->execute([$customer['id']]);
    $appointments = $stmt->fetchAll();
    $stmt = $pdo->prepare("SELECT DATE(MIN(p.paid_at)) AS date_from, DATE(MAX(p.paid_at)) AS date_to
        FROM payments p JOIN appointments a ON a.id = p.appointment_id
        WHERE a.customer_id = ? AND p.status = 'success' AND p.paid_at IS NOT NULL");
    $stmt->execute([$customer['id']]);
    $reportDates = array_replace($reportDates, array_filter($stmt->fetch()));
}
$dashboardUrl = SITE_URL . '/admin/index.php?' . http_build_query(['report_type' => 'range'] + $reportDates);

require_once __DIR__ . '/includes/admin_layout_top.php';
?>
<h1>Kịch bản demo</h1>
<p>Tạo lịch mẫu để thử lịch ngày/tuần, cổng VNPay ảo, đánh giá và báo cáo doanh thu trên XAMPP.</p>

<?php if ($feedback): ?>
    <div role="status" class="alert <?= $feedback[1] ? 'alert-info' : 'alert-error' ?>"><?= clean($feedback[0]) ?></div>
<?php endif; ?>

<div class="filter-bar">
    <form method="post">
        <input type="hidden" name="csrf" value="<?= $_SESSION['demo_csrf'] ?>">
        <?php if (!$customer): ?>
            <button type="submit" name="action" value="create" class="btn-primary">Tạo kịch bản mẫu</button>
        <?php else: ?>
            <button type="submit" name="action" value="open_history" class="btn-primary">Mở lịch hẹn của khách demo</button>
            <?php if (isDemoCustomerSession()): ?>
                <button type="submit" name="action" value="exit_customer" class="btn-secondary">Thoát vai khách demo</button>
            <?php endif; ?>
        <?php endif; ?>
    </form>
    <?php if ($customer): ?>
        <a href="<?= clean($dashboardUrl) ?>" class="btn-secondary">Xem báo cáo doanh thu</a>
        <form method="post" onsubmit="return confirm('Xóa lịch hẹn, giao dịch và đánh giá của khách demo?');">
            <input type="hidden" name="csrf" value="<?= $_SESSION['demo_csrf'] ?>">
            <button type="submit" name="action" value="delete" class="btn-small btn-danger">Dọn dữ liệu demo</button>
        </form>
    <?php endif; ?>
</div>

<?php if ($customer): ?>
    <p>Chọn <strong>Thử thanh toán</strong> để mô phỏng kết quả VNPay. Mở lịch hẹn của khách demo để viết đánh giá cho một dịch vụ đã hoàn thành.</p>
    <?php if ($appointments): ?>
        <div class="appointment-calendar">
            <table class="data-table">
                <thead><tr><th>Kịch bản</th><th>Dịch vụ</th><th>Lịch hẹn</th><th>Trạng thái</th><th>Thanh toán</th><th>Thao tác</th></tr></thead>
                <tbody>
                <?php foreach ($appointments as $appointment): ?>
                    <tr>
                        <td><?= clean($appointment['note'] ?: 'Lịch do khách demo tạo') ?></td>
                        <td><?= clean($appointment['service_name']) ?></td>
                        <td><?= date('d/m/Y', strtotime($appointment['appointment_date'])) ?> · <?= substr($appointment['appointment_time'], 0, 5) ?></td>
                        <td><?= statusLabel($appointment['status']) ?></td>
                        <td><?= statusLabel($appointment['payment_status']) ?></td>
                        <td>
                            <a href="<?= SITE_URL ?>/admin/appointments.php?view=week&amp;date=<?= $appointment['appointment_date'] ?>">Xem lịch tuần</a>
                            <?php if ($appointment['payment_status'] === 'unpaid' && in_array($appointment['status'], ['pending', 'confirmed'], true)): ?>
                                <form method="post">
                                    <input type="hidden" name="csrf" value="<?= $_SESSION['demo_csrf'] ?>">
                                    <input type="hidden" name="appointment_id" value="<?= (int) $appointment['id'] ?>">
                                    <button name="action" value="test_payment" class="btn-small btn-primary">Thử thanh toán</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p>Khách demo chưa có lịch hẹn. Dọn dữ liệu và tạo lại kịch bản để bắt đầu.</p>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin_layout_bottom.php'; ?>

