<?php
$pageTitle = 'Khách hàng';
require_once __DIR__ . '/includes/admin_layout_top.php';

if (isset($_POST['toggle_status'])) {
    $id = (int) $_POST['customer_id'];
    $stmt = $pdo->prepare("SELECT status FROM customers WHERE id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetchColumn();
    $new = $current === 'active' ? 'blocked' : 'active';
    $pdo->prepare("UPDATE customers SET status = ? WHERE id = ?")->execute([$new, $id]);
    redirect(SITE_URL . '/admin/customers.php');
}

$search = clean($_GET['q'] ?? '');
$sql = "SELECT c.*, COUNT(a.id) AS total_appointments FROM customers c
        LEFT JOIN appointments a ON a.customer_id = c.id
        WHERE 1=1";
$params = [];
if ($search) {
    $sql .= " AND (c.full_name LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}
$sql .= " GROUP BY c.id ORDER BY c.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();
?>
<h1>Quản lý khách hàng</h1>

<form method="get" class="filter-bar">
    <div><label>Tìm kiếm</label><input type="text" name="q" placeholder="Tên, email, SĐT..." value="<?= clean($search) ?>"></div>
    <div><button type="submit" class="btn-primary">Tìm</button></div>
</form>

<table class="data-table">
    <thead><tr><th>Họ tên</th><th>Email</th><th>Điện thoại</th><th>Số lịch hẹn</th><th>Trạng thái</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($customers as $c): ?>
        <tr>
            <td><?= clean($c['full_name']) ?></td>
            <td><?= clean($c['email']) ?></td>
            <td><?= clean($c['phone']) ?></td>
            <td><?= $c['total_appointments'] ?></td>
            <td><span class="badge badge-<?= $c['status'] === 'active' ? 'confirmed' : 'cancelled' ?>"><?= $c['status'] === 'active' ? 'Hoạt động' : 'Đã khóa' ?></span></td>
            <td>
                <form method="post" style="display:inline">
                    <input type="hidden" name="customer_id" value="<?= $c['id'] ?>">
                    <button type="submit" name="toggle_status" class="btn-small <?= $c['status'] === 'active' ? 'btn-danger' : 'btn-primary' ?>"
                        onclick="return confirm('<?= $c['status'] === 'active' ? 'Khóa' : 'Mở khóa' ?> tài khoản này?');">
                        <?= $c['status'] === 'active' ? 'Khóa' : 'Mở khóa' ?>
                    </button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$customers): ?><tr><td colspan="6">Không tìm thấy khách hàng nào.</td></tr><?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/admin_layout_bottom.php'; ?>
