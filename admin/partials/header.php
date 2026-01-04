<?php
// admin/partials/header.php
$admin = $_SESSION['admin'] ?? null;
$adminName = $admin['name'] ?? 'Admin';

if (!function_exists('h')) {
    function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('admin_url')) {
    function admin_url(string $path=''): string {
        $base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
        return $base . '/admin/' . ltrim($path, '/');
    }
}

/* ===== FLASH MESSAGE (fallback nếu Helper chưa có) ===== */
if (!function_exists('nqt_flash_set')) {
    function nqt_flash_set(string $type, string $message): void {
        $_SESSION['_flash'] = ['type'=>$type, 'message'=>$message];
    }
}
if (!function_exists('nqt_flash_get')) {
    function nqt_flash_get(): ?array {
        if (empty($_SESSION['_flash'])) return null;
        $f = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $f;
    }
}
/* ====================================================== */

$flash = nqt_flash_get();
// fallback cho các trang cũ vẫn dùng ?msg=
if (!$flash && isset($_GET['msg']) && trim((string)$_GET['msg']) !== '') {
    $flash = ['type' => 'info', 'message' => (string)$_GET['msg']];
}

$typeClass = [
    'success' => 'alert-success',
    'error'   => 'alert-error',
    'warning' => 'alert-warning',
    'info'    => 'alert-info',
];
?>
<header class="admin-header">
    <div class="admin-header__left">
        <button class="btn-sidebar-toggle" id="btn-sidebar-toggle" aria-label="Toggle menu">☰</button>
        <span class="admin-header__title"><?= h($pageTitle ?? 'Dashboard') ?></span>
    </div>

    <div class="admin-header__right">
        <form class="admin-search" method="get" action="<?= admin_url('search.php') ?>">
            <input
                type="text"
                name="q"
                class="admin-search__input"
                placeholder="Tìm truyện, user, id giao dịch..."
                value="<?= h($_GET['q'] ?? '') ?>"
            >
        </form>

        <div class="admin-header__userbox">
            <div class="userbox-text">
                <span class="userbox-name"><?= h($adminName) ?></span>
                <span class="userbox-meta">Online</span>
            </div>
            <div class="userbox-avatar"><?= mb_substr($adminName, 0, 1, 'UTF-8') ?></div>
        </div>
    </div>
</header>

<?php if ($flash && !empty($flash['message'])): ?>
    <div style="padding:12px 18px;">
        <div class="alert <?= $typeClass[$flash['type']] ?? 'alert-info' ?>" style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start;">
            <div><?= h($flash['message']) ?></div>
            <button type="button" class="btn btn-outline" style="padding:6px 10px;" onclick="this.parentElement.style.display='none'">×</button>
        </div>
    </div>
<?php endif; ?>
