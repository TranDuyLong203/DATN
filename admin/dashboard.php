<?php
// admin/dashboard.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../core/Helper.php';

if (empty($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

$pageTitle = 'Dashboard';

// Hàm nhỏ lấy COUNT/SUM an toàn
function nqt_fetch_scalar(PDO $pdo, string $sql) {
    $stmt = $pdo->query($sql);
    return (int)$stmt->fetchColumn();
}

/* =====================
 * 1. SỐ LIỆU TỔNG QUAN
 * ===================== */
$totalUsers    = nqt_fetch_scalar($pdo, "SELECT COUNT(*) FROM users");
$totalMangas   = nqt_fetch_scalar($pdo, "SELECT COUNT(*) FROM mangas");
$totalChapters = nqt_fetch_scalar($pdo, "SELECT COUNT(*) FROM chapters");
$totalComments = nqt_fetch_scalar($pdo, "SELECT COUNT(*) FROM comments");

$pendingTopups = nqt_fetch_scalar(
    $pdo,
    "SELECT COUNT(*) FROM wallet_topup_requests WHERE status = 'pending'"
);

$totalTopupXu  = nqt_fetch_scalar(
    $pdo,
    "SELECT COALESCE(SUM(amount),0) FROM wallet_transactions WHERE type = 'topup'"
);

$totalDonateXu = nqt_fetch_scalar(
    $pdo,
    "SELECT COALESCE(SUM(amount),0) FROM wallet_transactions WHERE type = 'spend'"
);

// Dữ liệu cho BIỂU ĐỒ XU
$totalXuRemain = max($totalTopupXu - $totalDonateXu, 0);

// Dữ liệu cho BIỂU ĐỒ TRẠNG THÁI YÊU CẦU NẠP
$approvedTopups = nqt_fetch_scalar(
    $pdo,
    "SELECT COUNT(*) FROM wallet_topup_requests WHERE status = 'approved'"
);
$rejectedTopups = nqt_fetch_scalar(
    $pdo,
    "SELECT COUNT(*) FROM wallet_topup_requests WHERE status = 'rejected'"
);

/* =====================
 * 2. YÊU CẦU NẠP GẦN ĐÂY
 * ===================== */
$stmtTopup = $pdo->query("
    SELECT r.*, u.name AS user_name
    FROM wallet_topup_requests r
    JOIN users u ON u.id = r.user_id
    ORDER BY r.created_at DESC
    LIMIT 5
");
$latestTopups = $stmtTopup->fetchAll();

/* =====================
 * 3. REPORT GẦN ĐÂY
 * ===================== */
$latestReports = [];
try {
    $stmtReports = $pdo->query("
        SELECT id, user_id, type, status, created_at
        FROM reports
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $latestReports = $stmtReports->fetchAll();
} catch (Exception $e) {
    // nếu chưa có bảng reports thì bỏ qua
}

/* =====================
 * 4. TRUYỆN / CHAPTER / COMMENT GẦN ĐÂY
 * ===================== */
$latestMangas = $pdo->query("
    SELECT id, title, slug, status, created_at
    FROM mangas
    ORDER BY created_at DESC
    LIMIT 5
")->fetchAll();

$latestChapters = $pdo->query("
    SELECT
        c.id,
        c.title,
        c.chapter_number,
        c.manga_id,
        c.created_at,
        m.title AS manga_title
    FROM chapters c
    LEFT JOIN mangas m ON m.id = c.manga_id
    ORDER BY c.created_at DESC
    LIMIT 5
")->fetchAll();

$latestComments = $pdo->query("
    SELECT
        c.id,
        c.user_id,
        c.manga_id,
        c.chapter_id,
        c.content,
        c.created_at,
        u.name  AS user_name,
        m.title AS manga_title
    FROM comments c
    LEFT JOIN users  u ON u.id = c.user_id
    LEFT JOIN mangas m ON m.id = c.manga_id
    ORDER BY c.created_at DESC
    LIMIT 5
")->fetchAll();

include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/sidebar.php';
include __DIR__ . '/partials/header.php';
?>

<main class="admin-main-content">
    <!-- Hàng thống kê nhanh -->
    <section class="section-block">
        <h2 class="section-title">Tổng quan hệ thống</h2>

        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-label">Tổng user</div>
                <div class="stat-value"><?= number_format($totalUsers) ?></div>
                <div class="stat-meta">Tất cả tài khoản đã đăng ký</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Tổng truyện</div>
                <div class="stat-value"><?= number_format($totalMangas) ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Tổng chapters</div>
                <div class="stat-value"><?= number_format($totalChapters) ?></div>
                <div class="stat-meta">Chapters đã tạo</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Bình luận</div>
                <div class="stat-value"><?= number_format($totalComments) ?></div>
                <div class="stat-meta">Tổng comment</div>
            </div>

            <div class="stat-card stat-card--accent">
                <div class="stat-label">Yêu cầu nạp đang chờ</div>
                <div class="stat-value"><?= number_format($pendingTopups) ?></div>
                <div class="stat-meta">Chờ duyệt</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Xu đã nạp(user)</div>
                <div class="stat-value"><?= number_format($totalTopupXu, 0, ',', '.') ?></div>
                <div class="stat-meta">Tổng xu đã nạp</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Tổng Thu</div>
                <div class="stat-value"><?= number_format($totalDonateXu, 0, ',', '.') ?></div>
                <div class="stat-meta">Bao gồm donate, mở VIP, ...</div>
            </div>
        </div>
    </section>

    <!-- BIỂU ĐỒ TỔNG QUAN -->
    <section class="section-grid-2">
        <!-- Biểu đồ xu -->
        <div class="section-block">
            <div class="section-head-row">
                <h2 class="section-title">Biểu đồ xu</h2>
            </div>
            <p class="section-subtitle">
                Xu đã nạp: <?= number_format($totalTopupXu, 0, ',', '.') ?> xu ·
                Xu đã chi: <?= number_format($totalDonateXu, 0, ',', '.') ?> xu ·
                Xu còn lại: <?= number_format($totalXuRemain, 0, ',', '.') ?> xu
            </p>
            <div style="height:260px">
                <canvas id="xuPieChart"></canvas>
            </div>
        </div>

        <!-- Biểu đồ trạng thái yêu cầu nạp -->
        <div class="section-block">
            <div class="section-head-row">
                <h2 class="section-title">Trạng thái yêu cầu nạp xu</h2>
            </div>
            <p class="section-subtitle">
                Pending: <?= $pendingTopups ?> ·
                Approved: <?= $approvedTopups ?> ·
                Rejected: <?= $rejectedTopups ?>
            </p>
            <div style="height:260px">
                <canvas id="topupStatusChart"></canvas>
            </div>
        </div>
    </section>

    <!-- Hàng 2: bảng -->
    <section class="section-grid-2">
        <!-- Bảng yêu cầu nạp -->
        <div class="section-block">
            <div class="section-head-row">
                <h2 class="section-title">Yêu cầu nạp gần đây</h2>
                <a href="topup_requests_list.php" class="section-link">Xem tất cả</a>
            </div>

            <?php if ($latestTopups): ?>
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Số xu</th>
                        <th>Phương thức</th>
                        <th>Trạng thái</th>
                        <th>Thời gian</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($latestTopups as $row): ?>
                        <?php
                        $status = $row['status'];
                        $statusClass = 'badge--pending';
                        $statusLabel = 'pending';
                        if ($status === 'approved') {
                            $statusClass = 'badge--success';
                            $statusLabel = 'approved';
                        } elseif ($status === 'rejected') {
                            $statusClass = 'badge--danger';
                            $statusLabel = 'rejected';
                        }
                        ?>
                        <tr>
                            <td>#<?= (int)$row['id'] ?></td>
                            <td><?= htmlspecialchars($row['user_name']) ?> (ID <?= (int)$row['user_id'] ?>)</td>
                            <td><?= number_format((int)$row['amount'], 0, ',', '.') ?> xu</td>
                            <td><?= htmlspecialchars($row['method']) ?></td>
                            <td><span class="badge <?= $statusClass ?>"><?= $statusLabel ?></span></td>
                            <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="empty-text">Chưa có yêu cầu nạp nào.</p>
            <?php endif; ?>
        </div>

        <!-- Bảng report -->
        <div class="section-block">
            <div class="section-head-row">
                <h2 class="section-title">Báo lỗi mới nhất</h2>
                <a href="reports/list.php" class="section-link">Quản lý report</a>
            </div>

            <?php if ($latestReports): ?>
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Loại</th>
                        <th>Trạng thái</th>
                        <th>Thời gian</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($latestReports as $r): ?>
                        <?php
                        $status = $r['status'] ?? 'pending';
                        $statusClass = ($status === 'done' || $status === 'resolved')
                            ? 'badge--success'
                            : 'badge--pending';
                        ?>
                        <tr>
                            <td>#<?= (int)$r['id'] ?></td>
                            <td>ID <?= (int)$r['user_id'] ?></td>
                            <td><?= htmlspecialchars($r['type'] ?? '-') ?></td>
                            <td><span class="badge <?= $statusClass ?>"><?= htmlspecialchars($status) ?></span></td>
                            <td><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="empty-text">Chưa có bảng reports hoặc chưa có dữ liệu.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- Hàng 3: nội dung gần đây -->
    <section class="section-grid-2">
        <!-- Truyện mới thêm -->
        <div class="section-block">
            <div class="section-head-row">
                <h2 class="section-title">Truyện mới</h2>
                <a href="manga/list.php" class="section-link">Xem tất cả</a>
            </div>

            <?php if ($latestMangas): ?>
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th width="60">ID</th>
                        <th>Tên</th>
                        <th width="120">Trạng thái</th>
                        <th width="160">Ngày tạo</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($latestMangas as $m): ?>
                        <?php
                        $status = $m['status'] ?? 'draft';
                        $statusClass = 'badge--pending';
                        if ($status === 'published') {
                            $statusClass = 'badge--success';
                        } elseif ($status === 'hidden') {
                            $statusClass = 'badge--danger';
                        }
                        ?>
                        <tr>
                            <td>#<?= (int)$m['id'] ?></td>
                            <td><?= htmlspecialchars($m['title']) ?></td>
                            <td><span class="badge <?= $statusClass ?>"><?= htmlspecialchars($status) ?></span></td>
                            <td><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="empty-text">Chưa có truyện mới.</p>
            <?php endif; ?>
        </div>

        <!-- Chapter mới thêm -->
        <div class="section-block">
            <div class="section-head-row">
                <h2 class="section-title">Chapter mới</h2>
                <a href="chapters/list.php" class="section-link">Quản lý chapters</a>
            </div>

            <?php if ($latestChapters): ?>
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th width="60">ID</th>
                        <th>Truyện</th>
                        <th width="90">Chap</th>
                        <th width="160">Ngày tạo</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($latestChapters as $c): ?>
                        <tr>
                            <td>#<?= (int)$c['id'] ?></td>
                            <td><?= htmlspecialchars($c['manga_title'] ?? ('ID ' . (int)$c['manga_id'])) ?></td>
                            <td>Ch. <?= (int)$c['chapter_number'] ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($c['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="empty-text">Chưa có chapter mới.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- Bình luận mới -->
    <section class="section-block">
        <div class="section-head-row">
            <h2 class="section-title">Bình luận mới</h2>
            <a href="comments/list.php" class="section-link">Quản lý bình luận</a>
        </div>

        <?php if ($latestComments): ?>
            <table class="admin-table">
                <thead>
                <tr>
                    <th width="60">ID</th>
                    <th>User</th>
                    <th>Truyện</th>
                    <th width="80">Chap</th>
                    <th>Nội dung</th>
                    <th width="160">Thời gian</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($latestComments as $c): ?>
                    <tr>
                        <td>#<?= (int)$c['id'] ?></td>
                        <td><?= htmlspecialchars($c['user_name'] ?? ('ID ' . (int)$c['user_id'])) ?></td>
                        <td><?= htmlspecialchars($c['manga_title'] ?? ('ID ' . (int)$c['manga_id'])) ?></td>
                        <td class="mono"><?= $c['chapter_id'] ? 'Ch. ' . (int)$c['chapter_id'] : '-' ?></td>
                        <td class="comment-content-cell"><?= nl2br(h($c['content'])) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($c['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty-text">Chưa có bình luận mới.</p>
        <?php endif; ?>
    </section>
</main>

<!-- Chart.js + dữ liệu cho admin.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Dữ liệu global cho biểu đồ
    window.nqtDashboardData = {
        xu: {
            topup:   <?= (int)$totalTopupXu ?>,
            spend:   <?= (int)$totalDonateXu ?>,
            remain:  <?= (int)$totalXuRemain ?>
        },
        topupStatus: {
            pending:  <?= (int)$pendingTopups ?>,
            approved: <?= (int)$approvedTopups ?>,
            rejected: <?= (int)$rejectedTopups ?>
        }
    };

    // Nếu admin.js đã load thì gọi vẽ chart luôn
    if (typeof window.nqtInitDashboardCharts === 'function') {
        window.nqtInitDashboardCharts();
    }
</script>
<?php
include __DIR__ . '/partials/footer.php';
