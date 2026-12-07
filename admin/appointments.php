<?php
require_once __DIR__ . '/../config/config.php';
requireAdminLogin();

$pageTitle = 'Lịch hẹn';
$statuses = ['pending', 'confirmed', 'completed', 'cancelled'];
$today = date('Y-m-d');
$selectedDate = parseAppointmentDate($_GET['date'] ?? '') ?? new DateTimeImmutable($today);
$view = ($_GET['view'] ?? '') === 'week' ? 'week' : 'day';
$filterStatus = $_GET['status'] ?? '';
if (!in_array($filterStatus, $statuses, true)) {
    $filterStatus = '';
}
$filterStaff = max(0, (int) ($_GET['staff_id'] ?? 0));
$days = $view === 'week' ? 7 : 1;
$start = $view === 'week' ? $selectedDate->modify('monday this week') : $selectedDate;
$end = $start->modify('+' . ($days - 1) . ' days');
$filters = ['view' => $view, 'date' => $selectedDate->format('Y-m-d'), 'status' => $filterStatus, 'staff_id' => $filterStaff];
$calendarUrl = static function (array $changes = []) use ($filters): string {
    return SITE_URL . '/admin/appointments.php?' . http_build_query(array_replace($filters, $changes));
};

$_SESSION['appointment_csrf'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['appointment_csrf'], (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.');
    }

    $id = (int) ($_POST['appointment_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $status = $_POST['status'] ?? '';
    $newDate = (string) ($_POST['new_date'] ?? '');
    $newTime = (string) ($_POST['new_time'] ?? '');
    $stmt = $pdo->prepare('SELECT staff_id FROM appointments WHERE id = ?');
    $stmt->execute([$id]);
    $staffId = $stmt->fetchColumn();
    $feedback = 'Lịch hẹn không còn tồn tại.';
    $success = false;
    $destination = [];

    if ($staffId !== false) {
        try {
            $pdo->beginTransaction();
            if ($staffId !== null) {
                lockAppointmentStaff($pdo, (int) $staffId);
            }
            $stmt = $pdo->prepare('SELECT * FROM appointments WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $appointment = $stmt->fetch();
            if (!$appointment) {
                $feedback = 'Lịch hẹn không còn tồn tại.';
            } elseif ($action === 'reschedule') {
                if (!in_array($appointment['status'], ['pending', 'confirmed'], true) || !$staffId) {
                    $feedback = 'Chỉ có thể dời lịch đang chờ hoặc đã xác nhận và có chuyên viên.';
                } elseif (!in_array($newTime, getAvailableSlots($pdo, $staffId, $newDate, $appointment['duration_minutes'], $id), true)) {
                    $feedback = 'Giờ mới đã qua, nằm ngoài ca làm hoặc trùng lịch. Hãy chọn khung giờ khác.';
                } else {
                    if ($newDate !== $appointment['appointment_date'] || $newTime !== substr($appointment['appointment_time'], 0, 5)) {
                        $pdo->prepare('UPDATE appointments SET appointment_date = ?, appointment_time = ?, reminder_sent = 0 WHERE id = ?')
                            ->execute([$newDate, $newTime, $id]);
                    }
                    $destination = ['date' => $newDate];
                    $feedback = 'Đã dời lịch hẹn.';
                    $success = true;
                }
            } elseif ($action === 'status' && in_array($status, $statuses, true)) {
                $restoring = $appointment['status'] === 'cancelled' && $status !== 'cancelled';
                if ($restoring && (!$staffId || !in_array(substr($appointment['appointment_time'], 0, 5),
                    getAvailableSlots($pdo, $staffId, $appointment['appointment_date'], $appointment['duration_minutes'], $id), true))) {
                    $feedback = 'Không thể mở lại vì khung giờ cũ không còn khả dụng.';
                } else {
                    $pdo->prepare('UPDATE appointments SET status = ? WHERE id = ?')->execute([$status, $id]);
                    if ($filterStatus && $filterStatus !== $status) {
                        $destination = ['status' => ''];
                    }
                    $feedback = 'Đã cập nhật trạng thái lịch hẹn.';
                    $success = true;
                }
            } else {
                $feedback = 'Thao tác không hợp lệ.';
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Admin appointment update: ' . $error->getMessage());
            $feedback = 'Không thể lưu thay đổi. Vui lòng thử lại.';
        }
    }

    $_SESSION['appointment_feedback'] = [$feedback, $success];
    redirect($calendarUrl($success ? $destination : []));
}

$feedback = $_SESSION['appointment_feedback'] ?? null;
unset($_SESSION['appointment_feedback']);

$staff = $pdo->query("SELECT id, full_name, status FROM staff ORDER BY full_name")->fetchAll();
$stmt = $pdo->prepare("SELECT a.*, c.full_name AS customer_name, c.phone, s.name AS service_name
    FROM appointments a
    JOIN customers c ON c.id = a.customer_id
    JOIN services s ON s.id = a.service_id
    WHERE a.appointment_date BETWEEN ? AND ?
    ORDER BY a.appointment_date, a.appointment_time, a.id");
$stmt->execute([$start->format('Y-m-d'), $end->format('Y-m-d')]);
$calendar = [];
foreach ($stmt->fetchAll() as $appointment) {
    $calendar[(int) $appointment['staff_id']][$appointment['appointment_date']][] = $appointment;
}
$shifts = [];
foreach ($pdo->query('SELECT staff_id, weekday, start_time, end_time FROM staff_schedule ORDER BY start_time')->fetchAll() as $shift) {
    $shifts[$shift['staff_id']][$shift['weekday']][] = $shift;
}

function calendarFreeRanges(string $day, array $shifts, array $appointments): array {
    $ranges = [];
    foreach ($shifts as $shift) {
        $cursor = max(time(), strtotime($day . ' ' . $shift['start_time']));
        $shiftEnd = strtotime($day . ' ' . $shift['end_time']);
        foreach ($appointments as $appointment) {
            if ($appointment['status'] === 'cancelled') continue;
            $start = strtotime($day . ' ' . $appointment['appointment_time']);
            if ($start >= $shiftEnd) break;
            if ($start > $cursor) {
                $ranges[] = date('H:i', $cursor) . '–' . date('H:i', $start);
            }
            $cursor = max($cursor, $start + $appointment['duration_minutes'] * 60);
        }
        if ($cursor < $shiftEnd) {
            $ranges[] = date('H:i', $cursor) . '–' . date('H:i', $shiftEnd);
        }
    }
    return $ranges;
}
if (isset($calendar[0])) {
    $staff[] = ['id' => 0, 'full_name' => 'Chưa có chuyên viên', 'status' => 'active'];
}
$visibleStaff = array_filter($staff, static function ($person) use ($filterStaff, $calendar) {
    return $filterStaff
        ? (int) $person['id'] === $filterStaff
        : $person['status'] === 'active' || isset($calendar[$person['id']]);
});

require_once __DIR__ . '/includes/admin_layout_top.php';
?>
<h1>Quản lý lịch hẹn</h1>
<?php if ($feedback): ?>
    <div role="status" class="alert <?= $feedback[1] ? 'alert-info' : 'alert-error' ?>"><?= clean($feedback[0]) ?></div>
<?php endif; ?>

<form method="get" class="filter-bar">
    <div>
        <label for="calendar-view">Chế độ xem</label>
        <select id="calendar-view" name="view">
            <option value="day" <?= $view === 'day' ? 'selected' : '' ?>>Ngày</option>
            <option value="week" <?= $view === 'week' ? 'selected' : '' ?>>Tuần</option>
        </select>
    </div>
    <div><label for="calendar-date">Ngày</label><input id="calendar-date" type="date" name="date" value="<?= $filters['date'] ?>" required></div>
    <div>
        <label for="calendar-staff">Chuyên viên</label>
        <select id="calendar-staff" name="staff_id">
            <option value="0">Tất cả</option>
            <?php foreach ($staff as $person): ?>
                <?php if (!(int) $person['id']) continue; ?>
                <option value="<?= (int) $person['id'] ?>" <?= $filterStaff === (int) $person['id'] ? 'selected' : '' ?>><?= clean($person['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="calendar-status">Trạng thái</label>
        <select id="calendar-status" name="status">
            <option value="">Tất cả</option>
            <?php foreach ($statuses as $status): ?>
                <option value="<?= $status ?>" <?= $filterStatus === $status ? 'selected' : '' ?>><?= statusLabel($status) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div><button type="submit" class="btn-primary">Xem lịch</button></div>
</form>

<nav class="appointment-navigation" aria-label="Điều hướng lịch">
    <a class="btn-secondary" href="<?= clean($calendarUrl(['date' => $start->modify("-$days days")->format('Y-m-d')])) ?>">← <?= $view === 'week' ? 'Tuần trước' : 'Ngày trước' ?></a>
    <a class="btn-secondary" href="<?= clean($calendarUrl(['date' => $today])) ?>">Hôm nay</a>
    <a class="btn-secondary" href="<?= clean($calendarUrl(['date' => $start->modify("+$days days")->format('Y-m-d')])) ?>"><?= $view === 'week' ? 'Tuần sau' : 'Ngày sau' ?> →</a>
</nav>

<div class="appointment-calendar">
    <table class="data-table">
        <thead><tr>
            <th scope="col">Chuyên viên</th>
            <?php for ($offset = 0; $offset < $days; $offset++): ?>
                <?php $columnDate = $start->modify("+$offset days"); ?>
                <th scope="col"><?= ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'][(int) $columnDate->format('w')] ?> · <?= $columnDate->format('d/m/Y') ?></th>
            <?php endfor; ?>
        </tr></thead>
        <tbody>
        <?php foreach ($visibleStaff as $person): ?>
            <tr>
                <th scope="row"><?= clean($person['full_name']) ?></th>
                <?php for ($offset = 0; $offset < $days; $offset++): ?>
                    <?php
                    $columnDate = $start->modify("+$offset days");
                    $day = $columnDate->format('Y-m-d');
                    $shift = $shifts[$person['id']][$columnDate->format('w')] ?? [];
                    $appointments = $calendar[$person['id']][$day] ?? [];
                    $shiftLabels = array_map(static fn ($item) => substr($item['start_time'], 0, 5) . '–' . substr($item['end_time'], 0, 5), $shift);
                    $freeRanges = $day >= $today ? calendarFreeRanges($day, $shift, $appointments) : [];
                    if ($filterStatus) {
                        $appointments = array_filter($appointments, static fn ($item) => $item['status'] === $filterStatus);
                    }
                    ?>
                    <td>
                        <small><?= $shiftLabels ? 'Ca ' . clean(implode(', ', $shiftLabels)) : 'Chưa có ca' ?></small>
                        <?php if ($shift && $day >= $today): ?>
                            <div><small><?= $freeRanges ? 'Trống ' . clean(implode(', ', $freeRanges)) : 'Không còn khoảng trống' ?></small></div>
                        <?php endif; ?>
                        <?php if (!$appointments): ?><p class="appointment-empty">Không có lịch<?= $filterStatus ? ' phù hợp' : '' ?>.</p><?php endif; ?>
                        <?php foreach ($appointments as $appointment): ?>
                            <?php
                            $time = substr($appointment['appointment_time'], 0, 5);
                            $endTime = date('H:i', strtotime($day . ' ' . $time) + $appointment['duration_minutes'] * 60);
                            $id = (int) $appointment['id'];
                            ?>
                            <article class="appointment-card">
                                <strong><?= $time ?>–<?= $endTime ?> · <?= clean($appointment['customer_name']) ?></strong>
                                <div><?= clean($appointment['service_name']) ?> · <?= clean($appointment['phone']) ?></div>
                                <span class="badge badge-<?= clean($appointment['status']) ?>"><?= statusLabel($appointment['status']) ?></span>
                                <span class="badge badge-<?= clean($appointment['payment_status']) ?>"><?= statusLabel($appointment['payment_status']) ?></span>
                                <?php if ($appointment['status'] === 'pending'): ?>
                                    <form method="post">
                                        <input type="hidden" name="csrf" value="<?= $_SESSION['appointment_csrf'] ?>">
                                        <input type="hidden" name="appointment_id" value="<?= $id ?>">
                                        <input type="hidden" name="status" value="confirmed">
                                        <button name="action" value="status" class="btn-primary">Xác nhận</button>
                                    </form>
                                <?php endif; ?>
                                <details>
                                    <summary>Cập nhật lịch #<?= $id ?></summary>
                                    <form method="post">
                                        <input type="hidden" name="csrf" value="<?= $_SESSION['appointment_csrf'] ?>">
                                        <input type="hidden" name="appointment_id" value="<?= $id ?>">
                                        <label>Trạng thái
                                            <select name="status">
                                                <?php foreach ($statuses as $status): ?>
                                                    <option value="<?= $status ?>" <?= $appointment['status'] === $status ? 'selected' : '' ?>><?= statusLabel($status) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </label>
                                        <button name="action" value="status" class="btn-secondary">Lưu trạng thái</button>
                                    </form>
                                    <?php if ($appointment['staff_id'] && in_array($appointment['status'], ['pending', 'confirmed'], true)): ?>
                                        <form method="post">
                                            <input type="hidden" name="csrf" value="<?= $_SESSION['appointment_csrf'] ?>">
                                            <input type="hidden" name="appointment_id" value="<?= $id ?>">
                                            <label>Ngày mới <input type="date" name="new_date" min="<?= $today ?>" value="<?= max($today, $day) ?>" required></label>
                                            <label>Giờ mới <input type="time" name="new_time" value="<?= $time ?>" required></label>
                                            <button name="action" value="reschedule" class="btn-secondary">Dời lịch</button>
                                        </form>
                                    <?php endif; ?>
                                </details>
                            </article>
                        <?php endforeach; ?>
                    </td>
                <?php endfor; ?>
            </tr>
        <?php endforeach; ?>
        <?php if (!$visibleStaff): ?><tr><td colspan="<?= $days + 1 ?>">Không có chuyên viên phù hợp.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/admin_layout_bottom.php'; ?>

