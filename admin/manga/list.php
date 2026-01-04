<?php
// admin/manga/list.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

if (empty($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit;
}

$pageTitle = 'Danh sách truyện';

// ============ PHÂN TRANG ============
$currentPage = max((int)($_GET['page'] ?? 1), 1);
$perPage     = 20;
$offset      = ($currentPage - 1) * $perPage;

// Tổng số truyện (không cần cột cover)
$stmtTotal = $pdo->query("SELECT COUNT(*) FROM mangas");
$totalMangas = (int)$stmtTotal->fetchColumn();
$totalPages  = max((int)ceil($totalMangas / $perPage), 1);

// Lấy danh sách truyện (KHÔNG chọn cột cover nữa)
$stmt = $pdo->prepare("
    SELECT id, title, slug, status, created_at
    FROM mangas
    ORDER BY created_at DESC
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
$stmt->execute();
$mangas = $stmt->fetchAll();

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/header.php';
?>

<main class="admin-main-content">
    <section class="section-block">
        <div class="section-head-row">
            <h2 class="section-title">Danh sách truyện</h2>
            <a href="create.php" class="btn btn-primary">+ Thêm truyện mới</a>
        </div>

        <?php if ($mangas): ?>
            <table class="admin-table">
                <thead>
                <tr>
                    <th width="60">ID</th>
                    <th>Tên truyện</th>
                    <th>Slug</th>
                    <th width="120">Trạng thái</th>
                    <th width="160">Ngày tạo</th>
                    <th width="140">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($mangas as $m): ?>
                    <?php
                    // badge trạng thái
                    $status = $m['status'] ?? 'draft';
                    $statusClass = 'badge--pending';
                    if ($status === 'published') {
                        $statusClass = 'badge--success';
                    } elseif ($status === 'hidden') {
                        $statusClass = 'badge--danger';
                    }
                    ?>
                    <tr class="fade-in-row">
                        <td>#<?= (int)$m['id'] ?></td>
                        <td><?= htmlspecialchars($m['title']) ?></td>
                        <td class="mono"><?= htmlspecialchars($m['slug']) ?></td>
                        <td>
                            <span class="badge <?= $statusClass ?>">
                                <?= htmlspecialchars($status) ?>
                            </span>
                        </td>
                        <td><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></td>
                        <td>
                            <a class="table-action-link" href="edit.php?id=<?= (int)$m['id'] ?>">Sửa</a>
                            <span class="table-action-sep">·</span>
                            <a class="table-action-link table-action-link--danger"
                               href="delete.php?id=<?= (int)$m['id'] ?>"
                               onclick="return confirm('Xóa truyện #<?= (int)$m['id'] ?> ?');">
                                Xóa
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
            <p class="empty-text">Chưa có truyện nào trong hệ thống.</p>
        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
