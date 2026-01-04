<?php
// admin/finance/overview.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

if (empty($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit;
}

$pageTitle = 'Tổng quan ví';

function scalar(PDO $pdo, string $sql) {
    $s = $pdo->query($sql);
    return (int)$s->fetchColumn();
}

$totalWallets   = scalar($pdo, "SELECT COUNT(*) FROM wallets");
$totalBalance   = scalar($pdo, "SELECT COALESCE(SUM(balance),0) FROM wallets");
$totalTopup     = scalar($pdo, "SELECT COALESCE(SUM(amount),0) FROM wallet_transactions WHERE type='topup'");
$totalSpend     = scalar($pdo, "SELECT COALESCE(SUM(amount),0) FROM wallet_transactions WHERE type='spend'");
$pendingTopups  = scalar($pdo, "SELECT COUNT(*) FROM wallet_topup_requests WHERE status='pending'");

// Top 10 user nhiều xu nhất
$stmt = $pdo->query("
    SELECT w.user_id, w.balance, u.name, u.email
    FROM wallets w
    JOIN users u ON u.id = w.user_id
    ORDER BY w.balance DESC
    LIMIT 10
");
$topWallets = $stmt->fetchAll();

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/header.php';
?>

<main class="admin-main-content">
    <section class="section-block">
        <h2 class="section-title">Tổng quan ví</h2>

        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-label">Tổng ví</div>
                <div class="stat-value"><?= number_format($totalWallets) ?></div>
                <div class="stat-meta">Số tài khoản ví đã được tạo</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Tổng số dư</div>
                <div class="stat-value"><?= number_format($totalBalance,0,',','.') ?> xu</div>
                <div class="stat-meta">Tổng xu hiện đang nằm trong ví user</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Tổng xu đã nạp</div>
                <div class="stat-value"><?= number_format($totalTopup,0,',','.') ?> xu</div>
                <div class="stat-meta">Tất cả giao dịch nạp (topup)</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Tổng xu đã chi</div>
                <div class="stat-value"><?= number_format($totalSpend,0,',','.') ?> xu</div>
                <div class="stat-meta">Donate, mở VIP, …</div>
            </div>
            <div class="stat-card stat-card--accent">
                <div class="stat-label">Yêu cầu nạp đang chờ</div>
                <div class="stat-value"><?= number_format($pendingTopups) ?></div>
                <div class="stat-meta">Cần admin duyệt</div>
            </div>
        </div>
    </section>

    <section class="section-block">
        <div class="section-head-row">
            <h2 class="section-title">Top 10 user nhiều xu nhất</h2>
        </div>

        <?php if ($topWallets): ?>
            <table class="admin-table">
                <thead>
                <tr>
                    <th>User</th>
                    <th>Email</th>
                    <th>Số dư</th>
                    <th>Tổng đã nạp</th>
                    <th>Tổng đã tiêu</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($topWallets as $w): ?>
                    <?php
                    $stmtW = $pdo->prepare("
                        SELECT total_topup, total_spent
                        FROM wallets
                        WHERE user_id = :uid LIMIT 1
                    ");
                    $stmtW->execute([':uid' => $w['user_id']]);
                    $info = $stmtW->fetch() ?: ['total_topup' => 0, 'total_spent' => 0];
                    ?>
                    <tr>
                        <td><?= h($w['name']) ?> (ID <?= (int)$w['user_id'] ?>)</td>
                        <td><?= h($w['email']) ?></td>
                        <td><?= number_format((int)$w['balance'],0,',','.') ?> xu</td>
                        <td><?= number_format((int)$info['total_topup'],0,',','.') ?> xu</td>
                        <td><?= number_format((int)$info['total_spent'],0,',','.') ?> xu</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty-text">Chưa có dữ liệu ví.</p>
        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/../partials/footer.php';
