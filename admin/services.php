<?php
$pageTitle = 'Dịch vụ';
require_once __DIR__ . '/includes/admin_layout_top.php';

$error = '';
$editService = null;

// Xóa dịch vụ
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM services WHERE id = ?")->execute([(int) $_GET['delete']]);
    redirect(SITE_URL . '/admin/services.php');
}

// Thêm / cập nhật dịch vụ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $name = clean($_POST['name'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0) ?: null;
    $description = clean($_POST['description'] ?? '');
    $duration = (int) ($_POST['duration_minutes'] ?? 60);
    $price = (float) ($_POST['price'] ?? 0);
    $status = $_POST['status'] === 'inactive' ? 'inactive' : 'active';
    $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', remove_vietnamese_tones($name)), '-'));

    if (!$name || $price < 0 || $duration <= 0) {
        $error = 'Vui lòng nhập thông tin hợp lệ';
    } elseif ($id) {
        $stmt = $pdo->prepare("UPDATE services SET category_id=?, name=?, slug=?, description=?, duration_minutes=?, price=?, status=? WHERE id=?");
        $stmt->execute([$categoryId, $name, $slug . '-' . $id, $description, $duration, $price, $status, $id]);
        redirect(SITE_URL . '/admin/services.php');
    } else {
        $stmt = $pdo->prepare("INSERT INTO services (category_id, name, slug, description, duration_minutes, price, status) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$categoryId, $name, $slug . '-' . time(), $description, $duration, $price, $status]);
        redirect(SITE_URL . '/admin/services.php');
    }
}

function remove_vietnamese_tones($str) {
    $str = preg_replace(
        ['/(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)/u','/(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)/u','/(ì|í|ị|ỉ|ĩ)/u',
         '/(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)/u','/(ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ)/u','/(ỳ|ý|ỵ|ỷ|ỹ)/u','/(đ)/u'],
        ['a','e','i','o','u','y','d'], mb_strtolower($str)
    );
    return $str;
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $editService = $stmt->fetch();
}

$categories = $pdo->query("SELECT * FROM service_categories")->fetchAll();
$services = $pdo->query("SELECT s.*, sc.name AS category_name FROM services s LEFT JOIN service_categories sc ON sc.id = s.category_id ORDER BY s.id DESC")->fetchAll();
?>
<h1>Quản lý dịch vụ</h1>

<div class="card" style="margin-bottom:24px;">
    <h3><?= $editService ? 'Sửa dịch vụ' : 'Thêm dịch vụ mới' ?></h3>
    <?php if ($error): ?><div class="alert alert-error"><?= clean($error) ?></div><?php endif; ?>
    <form method="post">
        <input type="hidden" name="id" value="<?= $editService['id'] ?? '' ?>">
        <div class="form-row">
            <div>
                <label>Tên dịch vụ</label>
                <input type="text" name="name" required value="<?= clean($editService['name'] ?? '') ?>">
            </div>
            <div>
                <label>Danh mục</label>
                <select name="category_id">
                    <option value="">-- Không danh mục --</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= ($editService['category_id'] ?? null) == $c['id'] ? 'selected' : '' ?>><?= clean($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <label>Mô tả</label>
        <textarea name="description" rows="2"><?= clean($editService['description'] ?? '') ?></textarea>
        <div class="form-row">
            <div><label>Thời gian (phút)</label><input type="number" name="duration_minutes" min="1" required value="<?= clean($editService['duration_minutes'] ?? 60) ?>"></div>
            <div><label>Giá (đ)</label><input type="number" name="price" min="0" required value="<?= clean($editService['price'] ?? 0) ?>"></div>
            <div>
                <label>Trạng thái</label>
                <select name="status">
                    <option value="active" <?= ($editService['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                    <option value="inactive" <?= ($editService['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Ngừng hoạt động</option>
                </select>
            </div>
        </div>
        <br>
        <button type="submit" class="btn-primary"><?= $editService ? 'Cập nhật' : 'Thêm mới' ?></button>
        <?php if ($editService): ?><a href="<?= SITE_URL ?>/admin/services.php" class="btn-secondary">Hủy</a><?php endif; ?>
    </form>
</div>

<table class="data-table">
    <thead><tr><th>Tên</th><th>Danh mục</th><th>Thời gian</th><th>Giá</th><th>Trạng thái</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($services as $s): ?>
        <tr>
            <td><?= clean($s['name']) ?></td>
            <td><?= clean($s['category_name'] ?? '-') ?></td>
            <td><?= $s['duration_minutes'] ?> phút</td>
            <td><?= formatMoney($s['price']) ?></td>
            <td><span class="badge badge-<?= $s['status'] === 'active' ? 'confirmed' : 'cancelled' ?>"><?= clean($s['status']) ?></span></td>
            <td>
                <a href="?edit=<?= $s['id'] ?>" class="btn-small btn-secondary">Sửa</a>
                <a href="?delete=<?= $s['id'] ?>" class="btn-small btn-danger" onclick="return confirm('Xóa dịch vụ này?');">Xóa</a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/admin_layout_bottom.php'; ?>
