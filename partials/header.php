<?php
// partials/header.php
$user = $_SESSION['user'] ?? null;
?>
<header class="header">
    <div class="header-content">
        <a href="index.php" class="logo">
            <img
            src="https://png.pngtree.com/png-vector/20230803/ourmid/pngtree-lightning-bolt-vector-png-image_6886682.png"
            alt="Logo web truyện"
    >
            <div>
                <div class="logo-text-main">TRUYỆN R&E</div>
                <div class="logo-text-sub">READ AND ENJOY </div>
            </div>
        </a>

        <form class="search-box" action="<?= BASE_URL ?>/search.php" method="get">
        <input
        type="text"
        name="q"
        value="<?= isset($_GET['q']) ? h($_GET['q']) : '' ?>"
        placeholder="Tìm truyện"
        autocomplete="off"
        >
        <button type="submit" title="Tìm kiếm">
        🔍
         </button>
        </form>

        <div class="user-area">
            <?php if ($user): ?>
                <span style="font-size: 12px; color:#cbd5f5;">
                    Xin chào, <?= htmlspecialchars($user['name'] ?? 'Reader') ?>
                </span>
                <a href="wallet.php" class="btn-chip">💰 Wallet</a>
                <a href="library.php" class="btn-chip">📚 Tủ sách</a>
                <a href="profile.php" class="btn-chip">👤 Profile</a>
                <a href="logout.php" class="btn-chip primary">Thoát</a>
            <?php else: ?>
                <a href="login.php" class="btn-chip">Đăng nhập</a>
                <a href="register.php" class="btn-chip primary">Đăng ký</a>
            <?php endif; ?>
        </div>
    </div>
</header>
