<?php
// admin/partials/sidebar.php
$admin = $_SESSION['admin'] ?? null;
$adminName = $admin['name'] ?? 'Admin';

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';

// Active theo đường dẫn /admin/...
if (!function_exists('adminActive')) {
    function adminActive(string $needle): string {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
        return (strpos($path, '/admin/' . ltrim($needle, '/')) !== false) ? 'is-active' : '';
    }
}
?>
<aside class="admin-sidebar">
    <div class="admin-sidebar__brand">
        <div class="brand-logo">R&E</div>
        <div class="brand-text">
            <span class="brand-title">TRUYỆN R&E</span>
            <span class="brand-subtitle">Admin Panel</span>
        </div>
    </div>

    <div class="admin-sidebar__user">
        <div class="user-avatar"><?= mb_substr($adminName, 0, 1, 'UTF-8') ?></div>
        <div class="user-info">
            <span class="user-name"><?= htmlspecialchars($adminName) ?></span>
            <span class="user-role">Quản trị viên</span>
        </div>
    </div>

    <nav class="admin-sidebar__nav">
        <div class="nav-section">
            <div class="nav-section-title">Tổng quan</div>
            <a href="<?= admin_url('dashboard.php') ?>" class="nav-item <?= adminActive('dashboard.php') ?>">
                <span class="nav-icon"></span>
                <span>Dashboard</span>
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">Truyện & Chapters</div>

            <!-- Quản lý truyện -->
            <a href="<?= admin_url('manga/list.php') ?>" class="nav-item <?= adminActive('manga/list.php') ?>">
                <span class="nav-icon"></span>
                <span>Quản lý truyện</span>
            </a>

            <!-- Thêm truyện -->
            <a href="<?= admin_url('manga/create.php') ?>" class="nav-item <?= adminActive('manga/create.php') ?>">
                <span class="nav-icon"></span>
                <span>Thêm truyện mới</span>
            </a>

            <!-- Quản lý chapter (tất cả) -->
            <a href="<?= admin_url('chapters/index.php') ?>" class="nav-item <?= adminActive('chapters/index.php') ?>">
                <span class="nav-icon"></span>
                <span>Quản lý chapters</span>
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">Người dùng & Nội dung</div>
            <a href="<?= admin_url('users/list.php') ?>" class="nav-item <?= adminActive('users/list.php') ?>">
                <span class="nav-icon"></span>
                <span>Danh sách user</span>
            </a>
            <a href="<?= admin_url('comments/list.php') ?>" class="nav-item <?= adminActive('comments/list.php') ?>">
                <span class="nav-icon"></span>
                <span>Quản lý bình luận</span>
            </a>
            <a href="<?= admin_url('reports/list.php') ?>" class="nav-item <?= adminActive('reports/list.php') ?>">
                <span class="nav-icon"></span>
                <span>Báo lỗi / Report</span>
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">Tài chính</div>
            <a href="<?= admin_url('finance/overview.php') ?>" class="nav-item <?= adminActive('finance/overview.php') ?>">
                <span class="nav-icon"></span>
                <span>Tổng quan ví</span>
            </a>
            <a href="<?= admin_url('topup_requests_list.php') ?>" class="nav-item <?= adminActive('topup_requests_list.php') ?>">
                <span class="nav-icon"></span>
                <span>Yêu cầu nạp xu</span>
            </a>
            <a href="<?= admin_url('finance/transactions.php') ?>" class="nav-item <?= adminActive('finance/transactions.php') ?>">
                <span class="nav-icon"></span>
                <span>Lịch sử giao dịch</span>
            </a>
        </div>
    </nav>

    <div class="admin-sidebar__footer">
        <a href="<?= admin_url('logout.php') ?>" class="nav-item nav-item--danger">
            <span class="nav-icon"></span>
            <span>Đăng xuất</span>
        </a>
    </div>
</aside>

<div class="admin-main">
