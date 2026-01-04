<?php
// admin/chapters/index.php  (NEW: show all mangas, click "Xem thêm" to manage chapters)
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

if (!function_exists('h')) {
    function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('admin_url')) {
    function admin_url(string $path=''): string { return rtrim(BASE_URL,'/') . '/admin/' . ltrim($path,'/'); }
}

if (empty($_SESSION['admin'])) {
    header('Location: ' . admin_url('login.php'));
    exit;
}

$pageTitle = 'Quản lý Chapters';
$msg = $_GET['msg'] ?? '';

/* Lấy danh sách truyện + đếm chapter */
$stmt = $pdo->query("
    SELECT
        m.id,
        m.title,
        m.status,
        m.created_at,
        COALESCE(COUNT(c.id),0) AS chapters_count,
        MAX(c.created_at) AS last_chapter_at
    FROM mangas m
    LEFT JOIN chapters c ON c.manga_id = m.id
    GROUP BY m.id
    ORDER BY m.created_at DESC
");
$mangas = $stmt->fetchAll();

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/header.php';
?>

<main class="admin-main-content">
    <section class="section-block">
        <div class="section-head-row">
            <div>
                <h2 class="section-title">Quản lý chapters theo truyện</h2>
                <p class="section-subtitle">Chọn 1 truyện để xem/ quản lý chapter.</p>
            </div>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-success" style="margin-top:10px;"><?= h($msg) ?></div>
        <?php endif; ?>

        <?php if ($mangas): ?>
            <table class="admin-table" style="margin-top:12px;">
                <thead>
                <tr>
                    <th width="70">ID</th>
                    <th>Truyện</th>
                    <th width="140">Trạng thái</th>
                    <th width="120">Số chapters</th>
                    <th width="180">Chapter mới nhất</th>
                    <th width="180">Ngày tạo</th>
                    <th width="160">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($mangas as $m): ?>
                    <?php
                        $mid = (int)$m['id'];
                        $status = $m['status'] ?? 'draft';
                        $statusClass = 'badge--pending';
                        if ($status === 'published') $statusClass = 'badge--success';
                        if ($status === 'hidden') $statusClass = 'badge--danger';
                    ?>
                    <tr>
                        <td>#<?= $mid ?></td>
                        <td>
                            <strong><?= h($m['title']) ?></strong>
                        </td>
                        <td>
                            <span class="badge <?= $statusClass ?>"><?= h($status) ?></span>
                        </td>
                        <td class="mono"><?= (int)$m['chapters_count'] ?></td>
                        <td>
                            <?= $m['last_chapter_at'] ? date('d/m/Y H:i', strtotime($m['last_chapter_at'])) : '-' ?>
                        </td>
                        <td><?= $m['created_at'] ? date('d/m/Y H:i', strtotime($m['created_at'])) : '-' ?></td>
                        <td>
                            <a class="table-action-link" href="<?= admin_url('chapters/list.php?manga_id=' . $mid) ?>">
                                Xem thêm
                            </a>
                            <span class="table-action-sep"></span>
                            <a class="table-action-link" href="<?= admin_url('chapters/create.php?manga_id=' . $mid) ?>">
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty-text" style="margin-top:12px;">Chưa có truyện nào.</p>
        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
