<?php
// profile.php – Hồ sơ cá nhân
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/Helper.php';

if (empty($_SESSION['user'])) {
    header('Location: login.php?redirect=' . urlencode('profile.php'));
    exit;
}

$currentUser = $_SESSION['user'];
$userId      = (int)$currentUser['id'];
$pageTitle   = 'Hồ sơ cá nhân - TRUYỆN R&E';

$successMsg = '';
$errorMsg   = '';

// Hàm lấy user mới nhất từ DB
function getUserById(PDO $pdo, int $id) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $id]);
    return $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Cập nhật tên hiển thị + avatar (upload file)
    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');

        if ($name === '') {
            $errorMsg = 'Tên hiển thị không được để trống.';
        } else {
            // Mặc định giữ avatar cũ
            $newAvatarPath = $currentUser['avatar'] ?? null;

            // Nếu có upload file mới
            if (!empty($_FILES['avatar_file']['name'])) {
                $file      = $_FILES['avatar_file'];
                $err       = $file['error'];
                $tmpPath   = $file['tmp_name'];
                $fileName  = $file['name'];
                $fileSize  = (int)$file['size'];

                if ($err === UPLOAD_ERR_OK) {
                    // Giới hạn ~2MB
                    $maxSize = 2 * 1024 * 1024;

                    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                    $allowedExt = ['jpg', 'jpeg', 'png', 'gif'];

                    if (!in_array($ext, $allowedExt, true)) {
                        $errorMsg = 'Ảnh avatar chỉ chấp nhận JPG, PNG hoặc GIF.';
                    } elseif ($fileSize > $maxSize) {
                        $errorMsg = 'Ảnh avatar vượt quá dung lượng 2MB.';
                    } else {
                        $uploadDirFs = __DIR__ . '/uploads/avatars/';   // đường dẫn trên ổ đĩa
                        $uploadDirUrl = 'uploads/avatars/';             // đường dẫn lưu vào DB

                        if (!is_dir($uploadDirFs)) {
                            mkdir($uploadDirFs, 0777, true);
                        }

                        $newFileName = 'avatar_' . $userId . '_' . time() . '.' . $ext;
                        $destFs      = $uploadDirFs . $newFileName;
                        $destUrl     = $uploadDirUrl . $newFileName;

                        if (move_uploaded_file($tmpPath, $destFs)) {
                            // (tuỳ chọn) Xoá avatar cũ nếu là file local
                            if (!empty($currentUser['avatar'])
                                && str_starts_with($currentUser['avatar'], 'uploads/avatars/')
                            ) {
                                $oldFs = __DIR__ . '/' . $currentUser['avatar'];
                                if (is_file($oldFs)) {
                                    @unlink($oldFs);
                                }
                            }

                            $newAvatarPath = $destUrl;
                        } else {
                            $errorMsg = 'Không thể lưu file ảnh avatar. Vui lòng thử lại.';
                        }
                    }
                } elseif ($err !== UPLOAD_ERR_NO_FILE) {
                    // Có lỗi upload khác (không phải "không chọn file")
                    $errorMsg = 'Có lỗi xảy ra khi upload ảnh avatar. Mã lỗi: ' . $err;
                }
            }

            // Nếu không có lỗi nào thì update DB
            if ($errorMsg === '') {
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET name = :name,
                        avatar = :avatar,
                        updated_at = NOW()
                    WHERE id = :id
                ");
                $stmt->execute([
                    'name'   => $name,
                    'avatar' => $newAvatarPath,
                    'id'     => $userId,
                ]);

                $successMsg  = 'Cập nhật hồ sơ thành công.';
                $currentUser = getUserById($pdo, $userId);
                $_SESSION['user'] = $currentUser;
            }
        }
    }

    // Đổi mật khẩu
    if ($action === 'change_password') {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass     = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if ($newPass === '' || $confirmPass === '') {
            $errorMsg = 'Vui lòng nhập đầy đủ mật khẩu mới và xác nhận.';
        } elseif ($newPass !== $confirmPass) {
            $errorMsg = 'Mật khẩu mới và xác nhận không khớp.';
        } else {
            // Lấy hash hiện tại
            $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = :id");
            $stmt->execute(['id' => $userId]);
            $row = $stmt->fetch();

            if (!$row || !password_verify($currentPass, $row['password_hash'])) {
                $errorMsg = 'Mật khẩu hiện tại không chính xác.';
            } else {
                $newHash = password_hash($newPass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET password_hash = :hash, updated_at = NOW()
                    WHERE id = :id
                ");
                $stmt->execute([
                    'hash' => $newHash,
                    'id'   => $userId,
                ]);

                $successMsg = 'Đổi mật khẩu thành công.';
                // Lấy lại user mới (nếu sau này muốn dùng thêm thông tin)
                $currentUser = getUserById($pdo, $userId);
                $_SESSION['user'] = $currentUser;
            }
        }
    }
}

// Lấy lại thông tin user sau khi xử lý (đảm bảo luôn là bản mới nhất)
$currentUser = getUserById($pdo, $userId);

// ====== TÍNH TOÁN LEVEL / EXP ĐỂ VẼ THANH EXP ======
$level       = (int)($currentUser['level'] ?? 1);
$currentExp  = (int)($currentUser['exp']   ?? 0);
$needExp     = nqt_required_exp_for_next($level);
$expPercent  = $needExp > 0 ? min(100, round($currentExp / $needExp * 100)) : 0;

include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/nav.php';
?>

<main class="container">
    <div class="section-header">
        <h2 class="section-title">Hồ sơ cá nhân</h2>
    </div>

    <?php if ($successMsg): ?>
        <div class="alert alert-success"><?= h($successMsg) ?></div>
    <?php endif; ?>

    <?php if ($errorMsg): ?>
        <div class="alert alert-error"><?= h($errorMsg) ?></div>
    <?php endif; ?>

    <div class="profile-layout">
        <!-- Thông tin cơ bản -->
        <section class="profile-card">
            <div class="profile-header">
                <div class="profile-avatar">
                    <?php if (!empty($currentUser['avatar'])): ?>
                        <img src="<?= h($currentUser['avatar']) ?>"
                             alt="<?= h($currentUser['name']) ?>">
                    <?php else: ?>
                        <div class="profile-avatar-fallback">
                            <?= strtoupper(mb_substr($currentUser['name'], 0, 1, 'UTF-8')) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="profile-header-info">
                    <h3><?= h($currentUser['name']) ?></h3>
                    <p class="profile-email"><?= h($currentUser['email']) ?></p>

                    <p class="profile-level">
                        Cấp độ tài khoản: <strong>Lv.<?= $level ?></strong>
                    </p>

                    <!-- THANH EXP -->
                    <div class="profile-exp">
                        <div class="profile-exp-bar">
                            <div class="profile-exp-bar-fill"
                                 style="width: <?= $expPercent ?>%;"></div>
                        </div>
                        <div class="profile-exp-text">
                            EXP:
                            <?= number_format($currentExp, 0, ',', '.') ?>
                            /
                            <?= number_format($needExp, 0, ',', '.') ?>
                            (<?= $expPercent ?>%)
                        </div>
                    </div>
                    <!-- /THANH EXP -->

                    <p class="profile-meta">
                        Tham gia từ <?= h(date('d/m/Y', strtotime($currentUser['created_at']))) ?>
                    </p>
                </div>
            </div>

            <!-- form cập nhật profile: nhớ enctype để upload file -->
            <form method="post" class="profile-form" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_profile">

                <div class="form-group">
                    <label for="name">Tên hiển thị</label>
                    <input type="text" id="name" name="name"
                           value="<?= h($currentUser['name']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="avatar_file">Ảnh avatar (tải từ máy)</label>
                    <input type="file" id="avatar_file" name="avatar_file" accept="image/*">
                </div>

                <button type="submit" class="btn btn-primary w-full">
                    Lưu thay đổi
                </button>
            </form>
        </section>

        <!-- Đổi mật khẩu + thông tin thêm -->
        <aside class="profile-side">
            <section class="profile-password-card">
                <h3>Đổi mật khẩu</h3>
                <form method="post" class="profile-form">
                    <input type="hidden" name="action" value="change_password">

                    <div class="form-group">
                        <label for="current_password">Mật khẩu hiện tại</label>
                        <input type="password" id="current_password" name="current_password" required>
                    </div>

                    <div class="form-group">
                        <label for="new_password">Mật khẩu mới</label>
                        <input type="password" id="new_password" name="new_password" required>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Xác nhận mật khẩu mới</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>

                    <button type="submit" class="btn btn-outline w-full">
                        Cập nhật mật khẩu
                    </button>
                </form>
            </section>

            <section class="profile-side-card">
                <h3>Bảo mật tài khoản</h3>
                <p>
                    Không chia sẻ tài khoản hoặc mật khẩu cho người khác.
                </p>
            </section>
        </aside>
    </div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>
