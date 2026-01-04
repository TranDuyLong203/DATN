<?php
// login.php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/Helper.php';

if (!empty($_SESSION['user'])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$pageTitle = 'Đăng nhập - TRUYỆN R&E';

$errors = [];
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$redirect = $_GET['redirect'] ?? ($_POST['redirect'] ?? 'index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($email === '' || $password === '') {
        $errors[] = 'Vui lòng nhập đầy đủ email và mật khẩu.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, email, password_hash, name, level, role 
             FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'Email hoặc mật khẩu không đúng.';
        } else {
            $_SESSION['user'] = [
                'id'    => $user['id'],
                'email' => $user['email'],
                'name'  => $user['name'],
                'level' => $user['level'],
                'role'  => $user['role'],
            ];
            header('Location: ' . BASE_URL . '/' . ltrim($redirect, '/'));
            exit;
        }
    }
}

include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/header.php';
?>

<main class="container auth-page">
    <div class="auth-card">
        <h1>Đăng nhập</h1>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $e): ?>
                    <p><?= h($e) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <input type="hidden" name="redirect" value="<?= h($redirect) ?>">

            <label>
                Email
                <input type="email" name="email" value="<?= h($email) ?>" required>
            </label>

            <label>
                Mật khẩu
                <input type="password" name="password" required>
            </label>

            <button type="submit" class="btn btn-primary w-full">
                Đăng nhập
            </button>

            <p class="auth-switch">
                Chưa có tài khoản?
                <a href="<?= BASE_URL ?>/register.php">Đăng ký ngay</a>
            </p>
        </form>
    </div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>
