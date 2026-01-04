<?php
// admin/users/list.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

if (empty($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit;
}

$pageTitle = 'Danh sách user';

$role = $_GET['role'] ?? '';
$keyword = trim($_GET['q'] ?? '');

$sql = "SELECT id, email, name, role, level, exp, created_at FROM users";
$cond = [];
$params = [];

if ($role !== '' && in_array($role, ['user', 'admin'], true)) {
    $cond[] = "role = :role";
    $params[':role'] = $role;
}
if ($keyword !== '') {
    $cond[] = "(name LIKE :kw OR email LIKE :kw)";
    $params[':kw'] = '%' . $keyword . '%';
}

if ($cond) {
    $sql .= " WHERE " . implode(' AND ', $cond);
}
$sql .= " ORDER BY created_at DESC LIMIT 100";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/header.php';
?>

<main class="admin-main-content">
    <section class="section-block">
        <div class="section-head-row">
            <h2 class="section-title">Danh sách user</h2>
        </div>

        <form class="admin-filter-row" method="get">
            <input type="text" name="q" class="admin-input"
                   placeholder="Tìm theo tên hoặc email…"
                   value="<?= h($keyword) ?>">
            <select name="role" class="admin-input" style="max-width:160px">
                <option value="">-- Tất cả vai trò --</option>
                <option value="user"  <?= $role === 'user' ? 'selected' : '' ?>>User</option>
                <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
            <button class="btn btn-outline" type="submit">Lọc</button>
        </form>

        <?php if ($users): ?>
            <table class="admin-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Level</th>
                    <th>EXP</th>
                    <th>Ngày tạo</th>
                    <th>Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td>#<?= (int)$u['id'] ?></td>
                        <td><?= h($u['name']) ?></td>
                        <td><?= h($u['email']) ?></td>
                        <td>
                            <span class="badge <?= $u['role'] === 'admin' ? 'badge--warning' : 'badge--default' ?>">
                                <?= h($u['role']) ?>
                            </span>
                        </td>
                        <td>Lv <?= (int)$u['level'] ?></td>
                        <td><?= (int)$u['exp'] ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($u['created_at'])) ?></td>
                        <td>
                            <a href="edit.php?id=<?= (int)$u['id'] ?>" class="table-link">Sửa</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty-text">Không tìm thấy user phù hợp.</p>
        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/../partials/footer.php';
