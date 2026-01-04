<?php
// admin/users/edit.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

if (empty($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit;
}

$pageTitle = 'Sửa user';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: list.php?msg=' . urlencode('ID user không hợp lệ.'));
    exit;
}

// Lấy user
$stmt = $pdo->prepare("SELECT id, email, name, role, level, exp, created_at FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: list.php?msg=' . urlencode('Không tìm thấy user.'));
    exit;
}

$errors = [];
$msg = trim($_GET['msg'] ?? '');

// form values
$name  = (string)($user['name'] ?? '');
$email = (string)($user['email'] ?? '');
$role  = (string)($user['role'] ?? 'user');
$level = (int)($user['level'] ?? 1);
$exp   = (int)($user['exp'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim((string)($_POST['name'] ?? ''));
    $role  = (string)($_POST['role'] ?? 'user');
    $level = (int)($_POST['level'] ?? 1);
    $exp   = (int)($_POST['exp'] ?? 0);

    $newPassword = (string)($_POST['password'] ?? '');
    $confirm     = (string)($_POST['password_confirm'] ?? '');

    if ($name === '') $errors[] = 'Tên không được để trống.';
    if (!in_array($role, ['user', 'admin'], true)) $errors[] = 'Role không hợp lệ.';
    if ($level < 1) $level = 1;
    if ($exp < 0) $exp = 0;

    $changePass = false;
    if ($newPassword !== '' || $confirm !== '') {
        if (strlen($newPassword) < 6) $errors[] = 'Mật khẩu mới phải từ 6 ký tự.';
        if ($newPassword !== $confirm) $errors[] = 'Mật khẩu nhập lại không khớp.';
        $changePass = empty($errors);
    }

    if (!$errors) {
        try {
            // Detect cột mật khẩu đúng: ưu tiên password_hash (chuẩn), fallback password (nếu DB cũ)
            $passCol = null;
            try {
                $cols = $pdo->query("SHOW COLUMNS FROM `users`")->fetchAll(PDO::FETCH_ASSOC);
                $hasPasswordHash = false;
                $hasPassword = false;
                foreach ($cols as $c) {
                    $f = $c['Field'] ?? '';
                    if ($f === 'password_hash') $hasPasswordHash = true;
                    if ($f === 'password') $hasPassword = true;
                }
                if ($hasPasswordHash) $passCol = 'password_hash';
                else if ($hasPassword) $passCol = 'password';
            } catch (Exception $e) {
                // nếu không SHOW được: đoán theo chuẩn dự án
                $passCol = 'password_hash';
            }

            $sets = "name=:name, role=:role, level=:level, exp=:exp";
            $params = [
                ':name'  => $name,
                ':role'  => $role,
                ':level' => $level,
                ':exp'   => $exp,
                ':id'    => $id,
            ];

            if ($changePass) {
                if (!$passCol) {
                    $errors[] = 'Không tìm thấy cột mật khẩu (password_hash/password) trong bảng users.';
                } else {
                    $sets .= ", {$passCol}=:pass";
                    $params[':pass'] = password_hash($newPassword, PASSWORD_DEFAULT);
                }
            }

            if (!$errors) {
                $sql = "UPDATE users SET $sets WHERE id = :id";
                $pdo->prepare($sql)->execute($params);

                header('Location: edit.php?id=' . $id . '&msg=' . urlencode('Đã lưu thông tin user.'));
                exit;
            }
        } catch (Exception $e) {
            $errors[] = 'Không thể lưu user. Vui lòng thử lại.';
        }
    }
}

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/header.php';
?>

<main class="admin-main-content">
    <section class="section-block section-block--form">
        <div class="section-head-row">
            <div>
                <h2 class="section-title">Sửa user</h2>
                <p class="section-subtitle">
                    ID: <b>#<?= (int)$user['id'] ?></b> · Email: <b><?= h($email) ?></b> ·
                    <a class="section-link" href="list.php">← Quay lại danh sách</a>
                </p>
            </div>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-success" style="margin-top:10px;">
                <?= h($msg) ?>
            </div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="alert alert-error" style="margin-top:10px;">
                <?= implode('<br>', array_map('h', $errors)) ?>
            </div>
        <?php endif; ?>

        <form method="post" class="admin-form" style="margin-top:12px;">
            <div class="form-row">
                <label class="form-label">Tên</label>
                <input type="text" name="name" class="admin-input" value="<?= h($name) ?>" required>
            </div>

            <div class="form-row">
                <label class="form-label">Email (không sửa)</label>
                <input type="text" class="admin-input" value="<?= h($email) ?>" disabled>
            </div>

            <div class="form-row">
                <label class="form-label">Role</label>
                <select name="role" class="admin-input" style="max-width:220px">
                    <option value="user"  <?= $role === 'user' ? 'selected' : '' ?>>User</option>
                    <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>

            <div class="form-row" style="display:grid; grid-template-columns: 1fr 1fr; gap:12px;">
                <div>
                    <label class="form-label">Level</label>
                    <input type="number" min="1" name="level" class="admin-input" value="<?= (int)$level ?>">
                </div>
                <div>
                    <label class="form-label">EXP</label>
                    <input type="number" min="0" name="exp" class="admin-input" value="<?= (int)$exp ?>">
                </div>
            </div>

            <hr style="border:0;border-top:1px solid #1f2937;margin:16px 0;">

            <h3 style="margin:0 0 8px; font-size:16px;">Đổi mật khẩu (tuỳ chọn)</h3>
            <p class="section-subtitle" style="margin-top:4px;">
                Nếu không muốn đổi mật khẩu thì để trống 2 ô bên dưới.
            </p>

            <div class="form-row" style="display:grid; grid-template-columns: 1fr 1fr; gap:12px;">
                <div>
                    <label class="form-label">Mật khẩu mới</label>
                    <input type="password" name="password" class="admin-input" placeholder="Từ 6 ký tự">
                </div>
                <div>
                    <label class="form-label">Nhập lại</label>
                    <input type="password" name="password_confirm" class="admin-input" placeholder="Nhập lại mật khẩu">
                </div>
            </div>

            <div class="form-actions" style="margin-top:16px;">
                <button type="submit" class="btn btn-primary">Lưu</button>
                <a href="list.php" class="btn btn-outline">Quay lại</a>
            </div>
        </form>
    </section>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
