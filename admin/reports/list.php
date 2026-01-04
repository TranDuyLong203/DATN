<?php
// admin/reports/list.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

if (empty($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit;
}

$pageTitle = 'Báo lỗi / Report';

$status = $_GET['status'] ?? '';
$msg = trim($_GET['msg'] ?? '');

$sql = "
  SELECT r.id, r.user_id, r.chapter_id, r.type, r.status, r.message, r.created_at,
         u.name AS user_name,
         c.manga_id AS manga_id,
         c.chapter_number AS chapter_number,
         m.title AS manga_title
  FROM reports r
  LEFT JOIN users u ON u.id = r.user_id
  LEFT JOIN chapters c ON c.id = r.chapter_id
  LEFT JOIN mangas  m ON m.id = c.manga_id
";

$cond = [];
$params = [];

if ($status !== '' && in_array($status, ['pending','in_progress','done','resolved'], true)) {
    $cond[] = "r.status = :st";
    $params[':st'] = $status;
}

if ($cond) {
    $sql .= " WHERE " . implode(' AND ', $cond);
}
$sql .= " ORDER BY r.created_at DESC LIMIT 100";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/header.php';
?>

<main class="admin-main-content">
    <section class="section-block">
        <div class="section-head-row">
            <h2 class="section-title">Báo lỗi / Report</h2>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-success" style="margin-top:10px;"><?= h($msg) ?></div>
        <?php endif; ?>

        <form class="admin-filter-row" method="get">
            <select name="status" class="admin-input" style="max-width:200px">
                <option value="">-- Tất cả trạng thái --</option>
                <option value="pending"     <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="in_progress" <?= $status === 'in_progress' ? 'selected' : '' ?>>Đang xử lý</option>
                <option value="done"        <?= $status === 'done' ? 'selected' : '' ?>>Đã xử lý</option>
                <option value="resolved"    <?= $status === 'resolved' ? 'selected' : '' ?>>Đã giải quyết</option>
            </select>
            <button type="submit" class="btn btn-outline">Lọc</button>
        </form>

        <?php if ($reports): ?>
            <table class="admin-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Loại lỗi</th>
                    <th>Mô tả</th>
                    <th>Trạng thái lỗi</th>
                    <th>Thời gian</th>
                    <th>Update trạng thái</th>
                    <th>Tên Truyện</th>
                    <th>Chapter lỗi</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($reports as $r): ?>
                    <?php
                    $statusClass = in_array($r['status'], ['done','resolved'], true)
                        ? 'badge--success'
                        : 'badge--pending';
                    ?>
                    <tr>
                        <td>#<?= (int)$r['id'] ?></td>
                        <td><?= h($r['user_name'] ?? ('ID ' . (int)$r['user_id'])) ?></td>
                        <td><?= h($r['type'] ?? '-') ?></td>
                        <td class="text-wrap"><?= h($r['message'] ?? '') ?></td>
                        <td><span class="badge <?= $statusClass ?>"><?= h($r['status']) ?></span></td>
                        <td><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>

                        <td>
                            <form method="post"
                                  action="update_status.php"
                                  style="display:flex; gap:8px; align-items:center;">
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <select name="status" class="admin-input" style="max-width:160px">
                                    <option value="pending"     <?= $r['status']==='pending'?'selected':'' ?>>Pending</option>
                                    <option value="in_progress" <?= $r['status']==='in_progress'?'selected':'' ?>>Đang xử lý</option>
                                    <option value="done"        <?= $r['status']==='done'?'selected':'' ?>>Đã xử lý</option>
                                    <option value="resolved"    <?= $r['status']==='resolved'?'selected':'' ?>>Đã giải quyết</option>
                                </select>
                                <button type="submit" class="btn btn-outline">Lưu</button>
                            </form>
                        </td>
                        <td>
                            <?php if (!empty($r['manga_id'])): ?>
                                <a class="table-action-link" href="<?= admin_url('manga/edit.php?id=' . (int)$r['manga_id']) ?>">
                                #<?= (int)$r['manga_id'] ?> · <?= h($r['manga_title'] ?? '') ?>
                                </a>
                            <?php else: ?>
                                <span style="opacity:.7;">-</span>
                            <?php endif; ?>
                            </td>

                            <td>
                            <?php $cid = (int)($r['chapter_id'] ?? 0); ?>
                            <?php if ($cid > 0): ?>
                                <a class="table-action-link" href="<?= admin_url('chapters/edit.php?id=' . $cid) ?>">
                                #<?= $cid ?>
                                <?php if (!empty($r['chapter_number'])): ?>
                                    · Chap <?= (int)$r['chapter_number'] ?>
                                <?php endif; ?>
                                </a>
                                <?php if (empty($r['chapter_number'])): ?>
                                <span style="opacity:.65;">(có thể đã xoá)</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span style="opacity:.7;">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty-text">Chưa có report hoặc không khớp bộ lọc.</p>
        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
