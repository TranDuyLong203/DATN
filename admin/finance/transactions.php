<?php
// admin/finance/transactions.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

if (empty($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit;
}

$pageTitle = 'Lịch sử giao dịch';

$type = $_GET['type'] ?? '';
$userId = (int)($_GET['user_id'] ?? 0);

$sql = "
  SELECT t.*, u.name AS user_name
  FROM wallet_transactions t
  JOIN users u ON u.id = t.user_id
";
$cond = [];
$params = [];

if ($type !== '' && in_array($type, ['topup','spend','reward','refund'], true)) {
    $cond[] = "t.type = :type";
    $params[':type'] = $type;
}
if ($userId) {
    $cond[] = "t.user_id = :uid";
    $params[':uid'] = $userId;
}
if ($cond) {
    $sql .= " WHERE " . implode(' AND ', $cond);
}
$sql .= " ORDER BY t.created_at DESC LIMIT 100";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/header.php';
?>

<main class="admin-main-content">
    <section class="section-block">
        <div class="section-head-row">
            <h2 class="section-title">Lịch sử giao dịch</h2>
        </div>

        <form class="admin-filter-row" method="get">
            <input type="number" name="user_id" class="admin-input" style="max-width:120px"
                   placeholder="User ID" value="<?= $userId ?: '' ?>">
            <select name="type" class="admin-input" style="max-width:160px">
                <option value="">-- Tất cả loại --</option>
                <option value="topup"  <?= $type === 'topup' ? 'selected' : '' ?>>Topup</option>
                <option value="spend"  <?= $type === 'spend' ? 'selected' : '' ?>>Chi tiêu</option>
                <option value="reward" <?= $type === 'reward' ? 'selected' : '' ?>>Thưởng</option>
                <option value="refund" <?= $type === 'refund' ? 'selected' : '' ?>>Hoàn xu</option>
            </select>
            <button class="btn btn-outline">Lọc</button>
        </form>

        <?php if ($rows): ?>
            <table class="admin-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Loại</th>
                    <th>Số xu</th>
                    <th>Mô tả</th>
                    <th>Thời gian</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $t): ?>
                    <tr>
                        <td>#<?= (int)$t['id'] ?></td>
                        <td><?= h($t['user_name']) ?> (ID <?= (int)$t['user_id'] ?>)</td>
                        <td><?= h($t['type']) ?></td>
                        <td><?= number_format((int)$t['amount'],0,',','.') ?> xu</td>
                        <td class="text-wrap"><?= h($t['description'] ?? '') ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty-text">Chưa có giao dịch phù hợp.</p>
        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/../partials/footer.php';
