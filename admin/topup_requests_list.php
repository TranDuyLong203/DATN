<?php
// admin/topup_requests_list.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../core/Helper.php';

if (empty($_SESSION['admin'])) {
    header('Location: ' . rtrim(BASE_URL, '/') . '/admin/login.php');
    exit;
}

$pageTitle = 'Yêu cầu nạp xu';

// Query
$stmt = $pdo->query("
    SELECT r.*, u.name AS user_name
    FROM wallet_topup_requests r
    JOIN users u ON u.id = r.user_id
    ORDER BY r.created_at DESC
");
$rows = $stmt->fetchAll();

$msg = trim($_GET['msg'] ?? '');

// include layout
include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/sidebar.php';
include __DIR__ . '/partials/header.php';
?>

<main class="admin-main-content">
    <section class="section-block">
        <div class="section-head-row">
            <h2 class="section-title">Danh sách yêu cầu nạp xu</h2>
        </div>

        <?php if ($msg): ?>
            <div class="notice notice--success" style="margin-top:10px">
                <?= h($msg) ?>
            </div>
        <?php endif; ?>

        <?php if (!$rows): ?>
            <p class="empty-text">Chưa có yêu cầu nạp nào.</p>
        <?php else: ?>
            <table class="admin-table" style="margin-top:12px">
                <thead>
                <tr>
                    <th width="70">ID</th>
                    <th>User</th>
                    <th width="120">Số xu</th>
                    <th width="140">Phương thức</th>
                    <th width="120">Trạng thái</th>
                    <th width="170">Thời gian</th>
                    <th width="170">Lý do</th>
                    <th width="160">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <?php
                    $status = (string)($r['status'] ?? 'pending');
                    $badgeClass = 'badge--pending';
                    if ($status === 'approved') $badgeClass = 'badge--success';
                    if ($status === 'rejected') $badgeClass = 'badge--danger';

                    $created = $r['created_at'] ? date('d/m/Y H:i', strtotime($r['created_at'])) : '-';
                    ?>
                    <tr>
                        <td>#<?= (int)$r['id'] ?></td>
                        <td><?= h($r['user_name']) ?> (ID <?= (int)$r['user_id'] ?>)</td>
                        <td><?= number_format((int)$r['amount'], 0, ',', '.') ?> xu</td>
                        <td><span class="badge"><?= h($r['method']) ?></span></td>
                        <td><span class="badge <?= $badgeClass ?>"><?= h($status) ?></span></td>
                        <td><?= $created ?></td>
                        <td class="note-text"><?= $r['note'] ? h($r['note']) : '-' ?></td>
                        <td>
                            <?php if ($status === 'pending'): ?>
                                <!-- DUYỆT -->
                                <form method="post"
                                      action="<?= admin_url('topup_handle.php') ?>"
                                      style="display:inline-block"
                                      onsubmit="return confirm('Duyệt nạp #<?= (int)$r['id'] ?> ?');">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-primary">Duyệt</button>
                                </form>

                                <!-- TỪ CHỐI -->
                                <form method="post"
                                      action="<?= admin_url('topup_handle.php') ?>"
                                      style="display:inline-block;margin-left:6px"
                                      onsubmit="return nqtRejectPrompt(this, <?= (int)$r['id'] ?>);">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="note" value="">
                                    <button type="submit" class="btn btn-danger">Từ chối</button>
                                </form>
                            <?php else: ?>
                                <span class="empty-text">(đã xử lý)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</main>

<script>
function nqtRejectPrompt(form, id) {
    const reason = prompt(
        "Nhập lý do từ chối cho yêu cầu #" + id +
        ":\n(Ví dụ: chuyển thiếu tiền, sai nội dung, không tìm thấy giao dịch...)"
    );
    if (reason === null) return false;

    const trimmed = reason.trim();
    if (!trimmed) {
        alert("Bạn cần nhập lý do từ chối.");
        return false;
    }
    form.querySelector('input[name="note"]').value = trimmed;
    return true;
}
</script>

<?php include __DIR__ . '/partials/footer.php'; ?>
