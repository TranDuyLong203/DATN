<?php
// admin/settings/image_server.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

if (empty($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit;
}

$pageTitle = 'Server ảnh';

function get_setting(PDO $pdo, string $key, $default = '') {
    $stmt = $pdo->prepare("SELECT value FROM settings WHERE `key` = :k LIMIT 1");
    $stmt->execute([':k' => $key]);
    $v = $stmt->fetchColumn();
    return $v !== false ? $v : $default;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pairs = [
        'img_base_url'   => $_POST['img_base_url'] ?? '',
        'img_backup_url' => $_POST['img_backup_url'] ?? '',
        'img_mode'       => $_POST['img_mode'] ?? 'local',
    ];

    foreach ($pairs as $k => $v) {
        $stmt = $pdo->prepare("
          INSERT INTO settings(`key`,`value`) VALUES(:k,:v)
          ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)
        ");
        $stmt->execute([':k' => $k, ':v' => $v]);
    }

    $_SESSION['admin_notice'] = 'Đã lưu cấu hình server ảnh.';
    header('Location: image_server.php');
    exit;
}

$img_base_url   = get_setting($pdo, 'img_base_url', '');
$img_backup_url = get_setting($pdo, 'img_backup_url', '');
$img_mode       = get_setting($pdo, 'img_mode', 'local');

$notice = $_SESSION['admin_notice'] ?? '';
unset($_SESSION['admin_notice']);

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/header.php';
?>

<main class="admin-main-content">
    <section class="section-block section-block--form">
        <h2 class="section-title">Server ảnh / CDN</h2>

        <?php if ($notice): ?>
            <div class="alert alert-success"><?= h($notice) ?></div>
        <?php endif; ?>

        <form method="post" class="admin-form">
            <div class="form-row">
                <label class="form-label">Chế độ ảnh</label>
                <select name="img_mode" class="admin-input">
                    <option value="local"  <?= $img_mode === 'local' ? 'selected' : '' ?>>Local (trên server)</option>
                    <option value="cdn"    <?= $img_mode === 'cdn' ? 'selected' : '' ?>>CDN / Proxy</option>
                </select>
            </div>

            <div class="form-row">
                <label class="form-label">Base URL ảnh chính</label>
                <input type="text" name="img_base_url" class="admin-input"
                       placeholder="https://cdn.example.com/"
                       value="<?= h($img_base_url) ?>">
            </div>

            <div class="form-row">
                <label class="form-label">Base URL ảnh dự phòng</label>
                <input type="text" name="img_backup_url" class="admin-input"
                       placeholder="(optional)" value="<?= h($img_backup_url) ?>">
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Lưu cấu hình</button>
            </div>
        </form>
    </section>
</main>

<?php include __DIR__ . '/../partials/footer.php';
