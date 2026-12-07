<?php
$pageTitle = 'Nhân viên';
require_once __DIR__ . '/includes/admin_layout_top.php';

$error = '';
$editStaff = null;

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM staff WHERE id = ?")->execute([(int) $_GET['delete']]);
    redirect(SITE_URL . '/admin/staff.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $fullName = clean($_POST['full_name'] ?? '');
    $phone = clean($_POST['phone'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $bio = clean($_POST['bio'] ?? '');
    $status = $_POST['status'] === 'inactive' ? 'inactive' : 'active';
    $serviceIds = array_map('intval', $_POST['service_ids'] ?? []);

    if (!$fullName) {
        $error = 'Vui lòng nhập tên nhân viên';
    } else {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE staff SET full_name=?, phone=?, email=?, bio=?, status=? WHERE id=?");
            $stmt->execute([$fullName, $phone, $email, $bio, $status, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO staff (full_name, phone, email, bio, status) VALUES (?,?,?,?,?)");
            $stmt->execute([$fullName, $phone, $email, $bio, $status]);
            $id = $pdo->lastInsertId();
        }
        $pdo->prepare("DELETE FROM staff_services WHERE staff_id = ?")->execute([$id]);
        $stmt = $pdo->prepare("INSERT INTO staff_services (staff_id, service_id) VALUES (?,?)");
        foreach ($serviceIds as $sid) {
            if ($sid) $stmt->execute([$id, $sid]);
        }
        redirect(SITE_URL . '/admin/staff.php');
    }
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $editStaff = $stmt->fetch();
    if ($editStaff) {
        $stmt = $pdo->prepare("SELECT service_id FROM staff_services WHERE staff_id = ?");
        $stmt->execute([$editStaff['id']]);
        $editStaff['service_ids'] = array_column($stmt->fetchAll(), 'service_id');
    }
}

$allServices = $pdo->query("SELECT * FROM services WHERE status='active'")->fetchAll();
$staffList = $pdo->query("SELECT * FROM staff ORDER BY id DESC")->fetchAll();
?>
<h1>Quản lý nhân viên</h1>

<div class="card" style="margin-bottom:24px;">
    <h3><?= $editStaff ? 'Sửa nhân viên' : 'Thêm nhân viên mới' ?></h3>
    <?php if ($error): ?><div class="alert alert-error"><?= clean($error) ?></div><?php endif; ?>
    <form method="post">
        <input type="hidden" name="id" value="<?= $editStaff['id'] ?? '' ?>">
        <div class="form-row">
            <div><label>Họ tên</label><input type="text" name="full_name" required value="<?= clean($editStaff['full_name'] ?? '') ?>"></div>
            <div><label>Điện thoại</label><input type="text" name="phone" value="<?= clean($editStaff['phone'] ?? '') ?>"></div>
            <div><label>Email</label><input type="email" name="email" value="<?= clean($editStaff['email'] ?? '') ?>"></div>
        </div>
        <label>Giới thiệu</label>
        <textarea name="bio" rows="2"><?= clean($editStaff['bio'] ?? '') ?></textarea>

        <label>Dịch vụ có thể thực hiện</label>
        <div style="display:flex;flex-wrap:wrap;gap:10px;">
        <?php foreach ($allServices as $s): ?>
            <label style="display:flex;align-items:center;gap:4px;font-weight:normal;">
                <input type="checkbox" name="service_ids[]" value="<?= $s['id'] ?>"
                    <?= in_array($s['id'], $editStaff['service_ids'] ?? []) ? 'checked' : '' ?>>
                <?= clean($s['name']) ?>
            </label>
        <?php endforeach; ?>
        </div>

        <label>Trạng thái</label>
        <select name="status">
            <option value="active" <?= ($editStaff['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Đang làm việc</option>
            <option value="inactive" <?= ($editStaff['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Ngừng làm việc</option>
        </select>
        <br><br>
        <button type="submit" class="btn-primary"><?= $editStaff ? 'Cập nhật' : 'Thêm mới' ?></button>
        <?php if ($editStaff): ?><a href="<?= SITE_URL ?>/admin/staff.php" class="btn-secondary">Hủy</a><?php endif; ?>
    </form>
</div>

<table class="data-table">
    <thead><tr><th>Họ tên</th><th>Điện thoại</th><th>Email</th><th>Trạng thái</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($staffList as $s): ?>
        <tr>
            <td><?= clean($s['full_name']) ?></td>
            <td><?= clean($s['phone']) ?></td>
            <td><?= clean($s['email']) ?></td>
            <td><span class="badge badge-<?= $s['status'] === 'active' ? 'confirmed' : 'cancelled' ?>"><?= clean($s['status']) ?></span></td>
            <td>
                <a href="?edit=<?= $s['id'] ?>" class="btn-small btn-secondary">Sửa</a>
                <a href="?delete=<?= $s['id'] ?>" class="btn-small btn-danger" onclick="return confirm('Xóa nhân viên này?');">Xóa</a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/admin_layout_bottom.php'; ?>
