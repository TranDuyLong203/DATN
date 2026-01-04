<?php
// admin/settings/ads.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

if (empty($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit;
}

$pageTitle = 'Quảng cáo';

function get_setting(PDO $pdo, string $key, $default = '') {
    $stmt = $pdo->prepare("SELECT value FROM settings WHERE `key` = :k LIMIT 1");
    $stmt->execute([':k' => $key]);
    $v = $stmt->fetchColumn();
    return $v !== false ? $v : $default;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $keys = ['ads_home_top','ads_home_bottom','ads_reader_sidebar'];

    foreach ($keys as $k) {
        $val = $_POST[$k] ?? '';
        $stmt = $pdo->prepare("
          INSERT INTO settings(`key`,`value`) VALUES(:k,:v)
          ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)
        ");
        $stmt->execute([':k' => $k, ':v' => $val]);
    }

    $_SESSION['admin_notice'] = 'Đã lưu cấu hình quảng cáo.';
    header('Location: ads.php');
    exit;
}

$ads_home_top       = get_setting($pdo, 'ads_home_top');
$ads_home_bottom    = get_setting($pdo, 'ads_home_bottom');
$ads_reader_sidebar = get_setting($pdo, 'ads_reader_sidebar');

$notice = $_SESSION['admin_notice'] ?? '';
unset($_SESSION['admin_notice']);

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/header.php';
?>

<main class="admin-main-content">
    <section class="section-block section-block--form">
        <h2 class="section-title">Quảng cáo</h2>
        <p class="section-subtitle">
            Dán mã HTML / script của nhà quảng cáo vào các vị trí tương ứng.
        </p>

        <?php if ($notice): ?>
            <div class="alert alert-success"><?= h($notice) ?></div>
        <?php endif; ?>

        <form method="post" class="admin-form">
            <div class="form-row">
                <label class="form-label">Home – vị trí trên</label>
                <textarea name="ads_home_top" rows="4" class="admin-input"><?= h($ads_home_top) ?></textarea>
            </div>
            <div class="form-row">
                <label class="form-label">Home – vị trí dưới</label>
                <textarea name="ads_home_bottom" rows="4" class="admin-input"><?= h($ads_home_bottom) ?></textarea>
            </div>
            <div class="form-row">
                <label class="form-label">Reader – sidebar</label>
                <textarea name="ads_reader_sidebar" rows="4" class="admin-input"><?= h($ads_reader_sidebar) ?></textarea>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Lưu quảng cáo</button>
            </div>
        </form>
    </section>
</main>

<?php include __DIR__ . '/../partials/footer.php';
