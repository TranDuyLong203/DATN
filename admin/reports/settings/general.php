<?php
// admin/settings/general.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

if (empty($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit;
}

$pageTitle = 'Cấu hình chung';

function get_setting(PDO $pdo, string $key, $default = '') {
    $stmt = $pdo->prepare("SELECT value FROM settings WHERE `key` = :k LIMIT 1");
    $stmt->execute([':k' => $key]);
    $v = $stmt->fetchColumn();
    return $v !== false ? $v : $default;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pairs = [
        'site_name'  => $_POST['site_name'] ?? '',
        'site_slogan'=> $_POST['site_slogan'] ?? '',
        'logo_url'   => $_POST['logo_url'] ?? '',
        'seo_title'  => $_POST['seo_title'] ?? '',
        'seo_desc'   => $_POST['seo_desc'] ?? '',
    ];

    foreach ($pairs as $k => $v) {
        $stmt = $pdo->prepare("
          INSERT INTO settings(`key`,`value`) VALUES(:k,:v)
          ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)
        ");
        $stmt->execute([':k' => $k, ':v' => $v]);
    }

    $_SESSION['admin_notice'] = 'Đã lưu cấu hình chung.';
    header('Location: general.php');
    exit;
}

$site_name   = get_setting($pdo, 'site_name', 'TRUYỆN R&E');
$site_slogan = get_setting($pdo, 'site_slogan', '');
$logo_url    = get_setting($pdo, 'logo_url', '');
$seo_title   = get_setting($pdo, 'seo_title', '');
$seo_desc    = get_setting($pdo, 'seo_desc', '');

$notice = $_SESSION['admin_notice'] ?? '';
unset($_SESSION['admin_notice']);

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/header.php';
?>

<main class="admin-main-content">
    <section class="section-block section-block--form">
        <h2 class="section-title">Cấu hình chung</h2>

        <?php if ($notice): ?>
            <div class="alert alert-success"><?= h($notice) ?></div>
        <?php endif; ?>

        <form method="post" class="admin-form">
            <div class="form-row">
                <label class="form-label">Tên website</label>
                <input type="text" name="site_name" class="admin-input"
                       value="<?= h($site_name) ?>">
            </div>
            <div class="form-row">
                <label class="form-label">Slogan</label>
                <input type="text" name="site_slogan" class="admin-input"
                       value="<?= h($site_slogan) ?>">
            </div>
            <div class="form-row">
                <label class="form-label">Logo URL</label>
                <input type="text" name="logo_url" class="admin-input"
                       value="<?= h($logo_url) ?>">
            </div>
            <div class="form-row">
                <label class="form-label">SEO Title</label>
                <input type="text" name="seo_title" class="admin-input"
                       value="<?= h($seo_title) ?>">
            </div>
            <div class="form-row">
                <label class="form-label">SEO Description</label>
                <textarea name="seo_desc" rows="3" class="admin-input"><?= h($seo_desc) ?></textarea>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Lưu cấu hình</button>
            </div>
        </form>
    </section>
</main>

<?php include __DIR__ . '/../partials/footer.php';
