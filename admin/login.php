<?php
// admin/login.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../core/Helper.php';

// Nếu đã login admin rồi thì khỏi hiện lại form
if (!empty($_SESSION['admin'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ email và mật khẩu.';
    } else {
        // LẤY USER TỪ BẢNG users
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Email hoặc mật khẩu không đúng.';
        } elseif ($user['role'] !== 'admin') {
            // Có user nhưng không phải admin
            $error = 'Tài khoản này không có quyền truy cập trang quản trị.';
        } else {
            // OK -> set session admin
            $_SESSION['admin'] = [
                'id'    => (int)$user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
                'role'  => $user['role'],
            ];

            // Tuỳ bạn: nếu muốn dùng luôn session user ở ngoài site
            $_SESSION['user'] = $user;

            header('Location: dashboard.php');
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Đăng nhập Admin</title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <style>
        body {
            background:#020617;
            color:#e5e7eb;
            font-family: system-ui, sans-serif;
            display:flex;
            align-items:center;
            justify-content:center;
            min-height:100vh;
        }
        .admin-login-box {
            width:420px;
            background:#020617;
            border-radius:16px;
            padding:32px 32px 28px;
            box-shadow: 0 20px 60px rgba(0,0,0,.6);
            border:1px solid #1f2937;
        }
        .admin-login-title {
            font-size:22px;
            font-weight:600;
            margin-bottom:4px;
        }
        .admin-login-sub {
            font-size:13px;
            color:#9ca3af;
            margin-bottom:20px;
        }
        .admin-field-label {
            font-size:13px;
            margin-bottom:4px;
            display:block;
        }
        .admin-input {
            width:100%;
            padding:10px 12px;
            border-radius:10px;
            border:1px solid #1f2937;
            background:#020617;
            color:#e5e7eb;
            font-size:14px;
            margin-bottom:14px;
        }
        .admin-btn {
            width:100%;
            border:none;
            border-radius:999px;
            background:#f97316;
            padding:10px 12px;
            color:#111827;
            font-weight:600;
            cursor:pointer;
            margin-top:4px;
        }
        .admin-btn:hover { background:#fb923c; }
        .admin-error {
            background:rgba(248,113,113,.12);
            border:1px solid #f87171;
            color:#fecaca;
            font-size:13px;
            padding:8px 10px;
            border-radius:10px;
            margin-bottom:12px;
        }
    </style>
</head>
<body>
<div class="admin-login-box">
    <h1 class="admin-login-title">Đăng nhập admin</h1>
    <?php if ($error): ?>
        <div class="admin-error"><?= h($error) ?></div>
    <?php endif; ?>

    <form method="post">
        <label class="admin-field-label" for="email">Email</label>
        <input class="admin-input" type="email" id="email" name="email"
               value="<?= h($_POST['email'] ?? '') ?>" required>

        <label class="admin-field-label" for="password">Mật khẩu</label>
        <input class="admin-input" type="password" id="password" name="password" required>

        <button type="submit" class="admin-btn">Đăng nhập</button>
    </form>
</div>
</body>
</html>
