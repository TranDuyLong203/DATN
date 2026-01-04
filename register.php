<?php
// register.php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/Helper.php';

if (!empty($_SESSION['user'])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$pageTitle = 'Đăng ký - TRUYỆN R&E';

$errors = [];
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$password2 = $_POST['password2'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($name === '' || $email === '' || $password === '' || $password2 === '') {
        $errors[] = 'Vui lòng nhập đầy đủ thông tin.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không hợp lệ.';
    } elseif ($password !== $password2) {
        $errors[] = 'Mật khẩu nhập lại không khớp.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Mật khẩu phải từ 6 ký tự trở lên.';
    } else {
        // Kiểm tra trùng email
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            $errors[] = 'Email đã tồn tại, hãy dùng email khác.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO users (email, password_hash, name, level, role, created_at)
                     VALUES (:email, :hash, :name, 1, "user", NOW())'
                );
                $stmt->execute([
                    'email' => $email,
                    'hash'  => $hash,
                    'name'  => $name,
                ]);

                $userId = (int)$pdo->lastInsertId();

                // Tạo ví xu trống
                $stmt2 = $pdo->prepare(
                    'INSERT INTO wallets (user_id, balance, total_recharge, total_spent, created_at)
                     VALUES (:uid, 0, 0, 0, NOW())'
                );
                $stmt2->execute(['uid' => $userId]);

                $pdo->commit();

                $_SESSION['user'] = [
                    'id'    => $userId,
                    'email' => $email,
                    'name'  => $name,
                    'level' => 1,
                    'role'  => 'user',
                ];

                header('Location: ' . BASE_URL . '/index.php');
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = 'Có lỗi xảy ra, vui lòng thử lại.';
            }
        }
    }
}

include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/header.php';
?>

<main class="container auth-page">
    <div class="auth-card">
        <h1>Đăng ký</h1>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $e): ?>
                    <p><?= h($e) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <label>
                Tên hiển thị
                <input type="text" name="name" value="<?= h($name) ?>" required>
            </label>

            <label>
                Email
                <input type="email" name="email" value="<?= h($email) ?>" required>
            </label>

            <label>
                Mật khẩu
                <input type="password" name="password" required>
            </label>

            <label>
                Nhập lại mật khẩu
                <input type="password" name="password2" required>
            </label>

            <button type="submit" class="btn btn-primary w-full">
                Tạo tài khoản
            </button>

            <p class="auth-switch">
                Đã có tài khoản?
                <a href="<?= BASE_URL ?>/login.php">Đăng nhập</a>
            </p>
        </form>
    </div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>
