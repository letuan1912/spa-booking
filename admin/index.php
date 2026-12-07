<?php
require_once __DIR__ . '/../config/config.php';
requireAdminLogin();

$pageTitle = 'Tổng quan';
$periodLabels = ['day' => 'Ngày', 'month' => 'Tháng', 'year' => 'Năm', 'range' => 'Ngày'];
$reportType = $_GET['report_type'] ?? 'month';
if (!is_string($reportType) || !isset($periodLabels[$reportType])) {
    $reportType = 'month';
}
$currentYear = (int) date('Y');
$selectedYear = min($currentYear, max(2020, (int) ($_GET['year'] ?? $currentYear)));
$selectedMonth = min(12, max(1, (int) ($_GET['month'] ?? date('n'))));
$fromInput = clean($_GET['date_from'] ?? date('Y-m-01'));
$toInput = clean($_GET['date_to'] ?? date('Y-m-d'));
$reportError = '';
$bounds = [];

switch ($reportType) {
    case 'range':
        $from = parseAppointmentDate($fromInput);
        $to = parseAppointmentDate($toInput);
        if (!$from || !$to || $from > $to || $toInput > '9999-12-30') {
            $reportError = 'Chọn khoảng ngày hợp lệ, với ngày bắt đầu không muộn hơn ngày kết thúc.';
        } else {
            $bounds = [$fromInput, $to->modify('+1 day')->format('Y-m-d')];
        }
        break;
    case 'day':
        $monthStart = new DateTimeImmutable(sprintf('%04d-%02d-01', $selectedYear, $selectedMonth));
        $bounds = [$monthStart->format('Y-m-d'), $monthStart->modify('+1 month')->format('Y-m-d')];
        break;
    case 'month':
        $bounds = [sprintf('%04d-01-01', $selectedYear), sprintf('%04d-01-01', $selectedYear + 1)];
        break;
}

$period = match ($reportType) {
    'day', 'range' => 'DATE(p.paid_at)',
    'month' => "DATE_FORMAT(p.paid_at, '%Y-%m')",
    'year' => 'YEAR(p.paid_at)',
};
$revenueData = $serviceRevenue = [];
if (!$reportError) {
    $where = "WHERE p.status = 'success' AND p.paid_at IS NOT NULL";
    if ($bounds) {
        $where .= ' AND p.paid_at >= ? AND p.paid_at < ?';
    }
    $stmt = $pdo->prepare("SELECT $period AS period, COUNT(*) AS count, SUM(p.amount) AS total
        FROM payments p $where GROUP BY period ORDER BY period DESC");
    $stmt->execute($bounds);
    $revenueData = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT s.name AS service_name, COUNT(*) AS count, SUM(p.amount) AS total
        FROM payments p
        JOIN appointments a ON a.id = p.appointment_id
        JOIN services s ON s.id = a.service_id
        $where GROUP BY s.id, s.name ORDER BY total DESC, s.name, s.id");
    $stmt->execute($bounds);
    $serviceRevenue = $stmt->fetchAll();
}

$revenueTotal = array_sum(array_column($revenueData, 'total'));
$revenueCount = array_sum(array_column($revenueData, 'count'));
$exportQuery = http_build_query([
    'report_type' => $reportType, 'year' => $selectedYear, 'month' => $selectedMonth,
    'date_from' => $fromInput, 'date_to' => $toInput, 'export' => 'csv',
]);

if (($_GET['export'] ?? '') === 'csv') {
    if ($reportError) {
        http_response_code(400);
        header('Content-Type: text/plain; charset=UTF-8');
        exit($reportError);
    }

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="doanh-thu.csv"');
    header('Cache-Control: no-store');
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['Phân nhóm', 'Kỳ báo cáo hoặc dịch vụ', 'Số giao dịch', 'Doanh thu (VND)'], ',', '"', '');
    foreach ($revenueData as $row) {
        fputcsv($output, [$periodLabels[$reportType], $row['period'], $row['count'], $row['total']], ',', '"', '');
    }
    foreach ($serviceRevenue as $row) {
        $name = $row['service_name'];
        if (preg_match('/^[\s\x00-\x1f]*[=+@-]|^[\t\r\n]/', $name)) {
            $name = "'" . $name;
        }
        fputcsv($output, ['Dịch vụ', $name, $row['count'], $row['total']], ',', '"', '');
    }
    exit;
}


$chartRows = array_values(array_filter($serviceRevenue, static fn ($row) => $row['total'] > 0));
$chartTotal = array_sum(array_column($chartRows, 'total'));
$chartColors = ['#245e73', '#ad4c34', '#527334', '#75529d', '#936812', '#31776b', '#525a66'];
if (count($chartRows) > count($chartColors)) {
    $otherRows = array_splice($chartRows, count($chartColors) - 1);
    $chartRows[] = [
        'service_name' => 'Dịch vụ khác',
        'total' => array_sum(array_column($otherRows, 'total')),
    ];
}

$chartStops = [];
$cumulativeRevenue = 0;
foreach ($chartRows as $index => &$slice) {
    $start = 100 * $cumulativeRevenue / $chartTotal;
    $cumulativeRevenue += $slice['total'];
    $end = $index === count($chartRows) - 1 ? 100 : 100 * $cumulativeRevenue / $chartTotal;
    $slice['color'] = $chartColors[$index];
    $slice['percentage'] = 100 * $slice['total'] / $chartTotal;
    $chartStops[] = sprintf('%s %.8F%% %.8F%%', $slice['color'], $start, $end);
}
unset($slice);

$totalCustomers = $pdo->query("SELECT COUNT(*) c FROM customers")->fetch()['c'];
$todayAppointments = $pdo->query("SELECT COUNT(*) c FROM appointments WHERE appointment_date = CURDATE() AND status != 'cancelled'")->fetch()['c'];
$pendingAppointments = $pdo->query("SELECT COUNT(*) c FROM appointments WHERE status = 'pending'")->fetch()['c'];
$monthRevenue = $pdo->query("SELECT COALESCE(SUM(amount),0) s FROM payments WHERE status='success' AND MONTH(paid_at) = MONTH(CURDATE()) AND YEAR(paid_at) = YEAR(CURDATE())")->fetch()['s'];

$stmt = $pdo->query("SELECT a.*, c.full_name AS customer_name, s.name AS service_name
    FROM appointments a
    JOIN customers c ON c.id = a.customer_id
    JOIN services s ON s.id = a.service_id
    WHERE a.appointment_date = CURDATE()
    ORDER BY a.appointment_time");
$todayList = $stmt->fetchAll();
require_once __DIR__ . '/includes/admin_layout_top.php';
?>
<h1>Tổng quan</h1>
<div class="stat-grid">
    <div class="stat-card"><div class="num"><?= $todayAppointments ?></div>Lịch hẹn hôm nay</div>
    <div class="stat-card"><div class="num"><?= $pendingAppointments ?></div>Đang chờ xác nhận</div>
    <div class="stat-card"><div class="num"><?= $totalCustomers ?></div>Tổng khách hàng</div>
    <div class="stat-card"><div class="num"><?= formatMoney($monthRevenue) ?></div>Doanh thu tháng này</div>
</div>

<h2>Thống kê doanh thu</h2>

<form method="get" style="display:flex; gap:12px; align-items:end; flex-wrap:wrap; margin-bottom:20px; background:#f9f9f9; padding:16px; border-radius:8px;">
    <label>Xem theo
        <select name="report_type" onchange="this.form.submit()" style="padding:6px 10px; border-radius:4px; border:1px solid #ccc;">
            <option value="day" <?= $reportType==='day'?'selected':'' ?>>Theo ngày</option>
            <option value="month" <?= $reportType==='month'?'selected':'' ?>>Theo tháng</option>
            <option value="year" <?= $reportType==='year'?'selected':'' ?>>Theo năm</option>
            <option value="range" <?= $reportType==='range'?'selected':'' ?>>Khoảng ngày</option>
        </select>
    </label>
    <?php if ($reportType === 'range'): ?>
        <label>Từ ngày <input type="date" name="date_from" value="<?= $fromInput ?>" required></label>
        <label>Đến ngày <input type="date" name="date_to" value="<?= $toInput ?>" required></label>
    <?php elseif ($reportType !== 'year'): ?>
    <label>Năm
        <select name="year" onchange="this.form.submit()" style="padding:6px 10px; border-radius:4px; border:1px solid #ccc;">
            <?php for($y=date('Y'); $y>=2020; $y--): ?>
                <option value="<?= $y ?>" <?= $selectedYear===$y?'selected':'' ?>><?= $y ?></option>
            <?php endfor; ?>
        </select>
    </label>
    <?php endif; ?>
    <?php if($reportType==='day'): ?>
    <label>Tháng
        <select name="month" onchange="this.form.submit()" style="padding:6px 10px; border-radius:4px; border:1px solid #ccc;">
            <?php for($m=1;$m<=12;$m++): ?>
                <option value="<?= $m ?>" <?= $selectedMonth===$m?'selected':'' ?>>Tháng <?= $m ?></option>
            <?php endfor; ?>
        </select>
    </label>
    <?php endif; ?>
    <button type="submit" class="btn-primary">Xem báo cáo</button>
    <?php if (!$reportError): ?>
        <a href="?<?= clean($exportQuery) ?>" class="btn-secondary">Xuất CSV</a>
    <?php endif; ?>
</form>

<?php if ($reportError): ?>
<div class="alert alert-error" role="alert"><?= clean($reportError) ?></div>
<?php else: ?>
<div style="display:flex; gap:16px; margin-bottom:16px;">
    <div style="flex:1; background:#e8f5e9; padding:16px; border-radius:8px; text-align:center;">
        <div style="font-size:22px; font-weight:700; color:#2e7d32;"><?= formatMoney($revenueTotal) ?></div>
        <div style="color:#555; font-size:13px;">Tổng doanh thu</div>
    </div>
    <div style="flex:1; background:#e3f2fd; padding:16px; border-radius:8px; text-align:center;">
        <div style="font-size:22px; font-weight:700; color:#1565c0;"><?= $revenueCount ?></div>
        <div style="color:#555; font-size:13px;">Tổng giao dịch thành công</div>
    </div>
</div>

<?php if(empty($revenueData)): ?>
    <p style="color:#888;">Chưa có dữ liệu doanh thu cho kỳ này.</p>
<?php else: ?>
<table class="data-table" style="margin-bottom:32px;">
    <thead><tr>
        <th><?= $periodLabels[$reportType] ?></th>
        <th style="text-align:right;">Số giao dịch</th>
        <th style="text-align:right;">Doanh thu</th>
    </tr></thead>
    <tbody>
    <?php foreach($revenueData as $row): ?>
        <tr>
            <td><strong><?= clean($row['period']) ?></strong></td>
            <td style="text-align:right;"><?= (int)$row['count'] ?></td>
            <td style="text-align:right; font-weight:600; color:#2e7d32;"><?= formatMoney($row['total']) ?></td>
        </tr>
    <?php endforeach; ?>
    <tr style="background:#f5f5f5; font-weight:700;">
        <td>Tổng cộng</td>
        <td style="text-align:right;"><?= $revenueCount ?></td>
        <td style="text-align:right; color:#2e7d32;"><?= formatMoney($revenueTotal) ?></td>
    </tr>
    </tbody>
</table>
<?php endif; ?>

<h3>Doanh thu theo dịch vụ</h3>
<?php if (!$serviceRevenue): ?>
    <p>Chưa có giao dịch thành công theo dịch vụ trong kỳ này.</p>
<?php else: ?>
    <?php if ($chartRows): ?>
        <figure class="revenue-chart">
            <figcaption>Tỷ trọng doanh thu theo dịch vụ</figcaption>
            <div class="revenue-chart-content">
                <div class="revenue-chart-pie" aria-hidden="true" style="background-image:conic-gradient(<?= implode(', ', $chartStops) ?>)"></div>
                <ul class="revenue-chart-legend">
                    <?php foreach ($chartRows as $slice): ?>
                        <li>
                            <span class="revenue-chart-color" aria-hidden="true" style="background-color:<?= $slice['color'] ?>"></span>
                            <span><?= clean($slice['service_name']) ?></span>
                            <strong><?= $slice['percentage'] < 0.1 ? '&lt;0,1' : number_format($slice['percentage'], 1, ',', '.') ?>%</strong>
                            <span class="revenue-chart-amount"><?= formatMoney($slice['total']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </figure>
    <?php endif; ?>
    <table class="data-table" style="margin-bottom:32px;">
        <thead><tr><th>Dịch vụ</th><th style="text-align:right;">Số giao dịch</th><th style="text-align:right;">Doanh thu</th></tr></thead>
        <tbody>
        <?php foreach ($serviceRevenue as $row): ?>
            <tr>
                <td><?= clean($row['service_name']) ?></td>
                <td style="text-align:right;"><?= (int) $row['count'] ?></td>
                <td style="text-align:right;"><?= formatMoney($row['total']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php endif; ?>

<h2>Lịch hẹn hôm nay</h2>
<?php if (!$todayList): ?>
    <p>Không có lịch hẹn nào hôm nay.</p>
<?php else: ?>
<table class="data-table">
    <thead><tr><th>Giờ</th><th>Khách hàng</th><th>Dịch vụ</th><th>Trạng thái</th></tr></thead>
    <tbody>
    <?php foreach ($todayList as $a): ?>
        <tr>
            <td><?= substr($a['appointment_time'],0,5) ?></td>
            <td><?= clean($a['customer_name']) ?></td>
            <td><?= clean($a['service_name']) ?></td>
            <td><span class="badge badge-<?= $a['status'] ?>"><?= clean($a['status']) ?></span></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin_layout_bottom.php'; ?>
