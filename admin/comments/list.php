<?php
// admin/comments/list.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

$msg = trim($_GET['msg'] ?? '');

if (empty($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit;
}

$pageTitle = 'Quản lý bình luận';

// ============ PHÂN TRANG ============
$currentPage = max((int)($_GET['page'] ?? 1), 1);
$perPage     = 30;
$offset      = ($currentPage - 1) * $perPage;

// Tổng số comment
$stmtTotal = $pdo->query("SELECT COUNT(*) FROM comments");
$totalComments = (int)$stmtTotal->fetchColumn();
$totalPages    = max((int)ceil($totalComments / $perPage), 1);

// Lấy danh sách comment
// KHÔNG dùng c.status nữa, chỉ select cột chắc chắn tồn tại
$stmt = $pdo->prepare("
    SELECT
        c.id,
        c.user_id,
        u.name     AS user_name,
        c.manga_id,
        m.title    AS manga_title,
        c.chapter_id,
        c.content,
        c.created_at
    FROM comments c
    LEFT JOIN users  u ON u.id = c.user_id
    LEFT JOIN mangas m ON m.id = c.manga_id
    ORDER BY c.created_at DESC
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
$stmt->execute();
$comments = $stmt->fetchAll();

// include layout admin
include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/header.php';
?>

<main class="admin-main-content">
    <section class="section-block">
        <div class="section-head-row">
            <h2 class="section-title">Quản lý bình luận</h2>
        </div>
        <?php if ($msg): ?>
        <div class="alert alert-success" style="margin:10px 0;">
            <?= h($msg) ?>
        </div>
        <?php endif; ?>

        <?php if ($comments): ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th width="60">ID</th>
                        <th>User</th>
                        <th>Truyện</th>
                        <th width="80">Chap ID</th>
                        <th>Nội dung</th>
                        <th width="160">Thời gian</th>
                        <th width="120">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($comments as $c): ?>
                    <tr class="fade-in-row">
                        <td>#<?= (int)$c['id'] ?></td>
                        <td>
                            <?= h($c['user_name'] ?: ('ID ' . (int)$c['user_id'])) ?>
                            (ID <?= (int)$c['user_id'] ?>)
                        </td>
                        <td>
                            <?= h($c['manga_title'] ?: ('ID ' . (int)$c['manga_id'])) ?>
                        </td>
                        <td class="mono">
                            <?= $c['chapter_id'] ? 'Ch. ' . (int)$c['chapter_id'] : '-' ?>
                        </td>
                        <td class="comment-content-cell">
                            <?= nl2br(h($c['content'])) ?>
                        </td>
                        <td><?= date('d/m/Y H:i', strtotime($c['created_at'])) ?></td>
                        <td>
                            <a class="btn btn-danger"
                            href="<?= admin_url('comments/delete.php?id=' . (int)$c['id']) ?>"
                            onclick="return confirm('Xoá bình luận #<?= (int)$c['id'] ?> ?');">Xoá
                            </a>

                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <!-- PHÂN TRANG -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($currentPage > 1): ?>
                        <a class="page-link" href="?page=<?= $currentPage - 1 ?>">&laquo; Trước</a>
                    <?php endif; ?>

                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <a class="page-link <?= $p === $currentPage ? 'is-active' : '' ?>"
                           href="?page=<?= $p ?>">
                            <?= $p ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($currentPage < $totalPages): ?>
                        <a class="page-link" href="?page=<?= $currentPage + 1 ?>">Sau &raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <p class="empty-text">Chưa có bình luận nào trong hệ thống.</p>
        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
