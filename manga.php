<?php
// manga.php – Trang chi tiết truyện
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/Helper.php';

$user = $_SESSION['user'] ?? null;
$uid  = $user ? (int)$user['id'] : 0;

$mangaId = (int)($_GET['id'] ?? 0);
if (!$mangaId) {
    redirect('index.php');
}

/* ========= HANDLE MỞ KHÓA CHAPTER TẠI manga.php ========= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'unlock_chapter') {
    if (!$user) {
        header('Location: login.php?redirect=' . urlencode('manga.php?id=' . $mangaId));
        exit;
    }

    if (!nqt_csrf_verify($_POST['_csrf'] ?? null)) {
        nqt_flash_set('error', 'Phiên không hợp lệ (CSRF). Vui lòng thử lại.');
        header('Location: manga.php?id=' . $mangaId);
        exit;
    }

    $chapterId = (int)($_POST['chapter_id'] ?? 0);
    if ($chapterId <= 0) {
        nqt_flash_set('error', 'Chapter không hợp lệ.');
        header('Location: manga.php?id=' . $mangaId);
        exit;
    }

    // Lấy chapter & kiểm tra thuộc manga này
    $st = $pdo->prepare("
        SELECT id, manga_id, is_published, is_vip, price
        FROM chapters
        WHERE id = :cid
        LIMIT 1
    ");
    $st->execute([':cid' => $chapterId]);
    $chRow = $st->fetch();

    if (!$chRow || (int)$chRow['manga_id'] !== $mangaId) {
        nqt_flash_set('error', 'Chapter không thuộc truyện này.');
        header('Location: manga.php?id=' . $mangaId);
        exit;
    }

    if ((int)$chRow['is_published'] !== 1) {
        nqt_flash_set('error', 'Chapter chưa được xuất bản.');
        header('Location: manga.php?id=' . $mangaId);
        exit;
    }

    $priceXu = (int)($chRow['price'] ?? 0);
    if ($priceXu <= 0) {
        nqt_flash_set('error', 'Chapter VIP chưa được cấu hình giá mở khóa.');
        header('Location: manga.php?id=' . $mangaId);
        exit;
    }

    try {
        nqt_unlock_chapter_by_xu($pdo, $uid, $mangaId, $chapterId, $priceXu);
        nqt_flash_set('success', 'Mở khóa chapter thành công!');
    } catch (Exception $e) {
        nqt_flash_set('error', $e->getMessage());
    }

    header('Location: manga.php?id=' . $mangaId . '#chapter-list');
    exit;
}

/* ========= Lấy thông tin truyện ========= */
$stmt = $pdo->prepare("
    SELECT m.*
    FROM mangas m
    WHERE m.id = :id
    LIMIT 1
");
$stmt->execute(['id' => $mangaId]);
$manga = $stmt->fetch();

if (!$manga) {
    redirect('error.php?code=404');
}

// Thể loại của truyện
$stmtG = $pdo->prepare("
    SELECT g.id, g.name
    FROM manga_genres mg
    JOIN genres g ON g.id = mg.genre_id
    WHERE mg.manga_id = :id
    ORDER BY g.name
");
$stmtG->execute(['id' => $mangaId]);
$genres = $stmtG->fetchAll();

/* ===== FOLLOW: trạng thái theo dõi của user ===== */
$isFollowed = false;
if ($user) {
    $stF = $pdo->prepare("SELECT 1 FROM follows WHERE user_id = :uid AND manga_id = :mid LIMIT 1");
    $stF->execute([':uid' => $uid, ':mid' => $mangaId]);
    $isFollowed = (bool)$stF->fetchColumn();
}

/* ========= Danh sách chương (mới nhất ở trên) + trạng thái khóa/mở ========= */
if ($user) {
    $stmtCh = $pdo->prepare("
        SELECT c.id, c.chapter_number, c.title, c.created_at, c.is_vip, c.price,
               CASE WHEN cu.id IS NULL THEN 0 ELSE 1 END AS is_unlocked
        FROM chapters c
        LEFT JOIN chapter_unlocks cu
          ON cu.chapter_id = c.id AND cu.user_id = :uid
        WHERE c.manga_id = :id AND c.is_published = 1
        ORDER BY c.chapter_number DESC
    ");
    $stmtCh->execute(['id' => $mangaId, ':uid' => $uid]);
    $chapters = $stmtCh->fetchAll();
} else {
    $stmtCh = $pdo->prepare("
        SELECT id, chapter_number, title, created_at, is_vip, price, 0 AS is_unlocked
        FROM chapters
        WHERE manga_id = :id AND is_published = 1
        ORDER BY chapter_number DESC
    ");
    $stmtCh->execute(['id' => $mangaId]);
    $chapters = $stmtCh->fetchAll();
}

// ===== BXH: tháng (30 ngày) / all time =====
$topMonthly = $pdo->query("
    SELECT 
        m.id, m.title, m.cover, m.cover_url,
        COALESCE(v30.views_30d,0) AS views_30d
    FROM mangas m
    LEFT JOIN (
        SELECT manga_id, COUNT(*) AS views_30d
        FROM chapter_views
        WHERE created_at >= (NOW() - INTERVAL 30 DAY)
        GROUP BY manga_id
    ) v30 ON v30.manga_id = m.id
    ORDER BY views_30d DESC
    LIMIT 10
")->fetchAll();

$topDaily = $topMonthly;

$topAllTime = $pdo->query("
    SELECT 
        m.id, m.title, m.cover, m.cover_url,
        COALESCE(vt.views_total,0) AS views_total
    FROM mangas m
    LEFT JOIN (
        SELECT manga_id, COUNT(*) AS views_total
        FROM chapter_views
        GROUP BY manga_id
    ) vt ON vt.manga_id = m.id
    ORDER BY views_total DESC
    LIMIT 10
")->fetchAll();


/* ===== Top người ủng hộ cho truyện này ===== */
$topDonorsStmt = $pdo->prepare("
    SELECT u.name, SUM(d.amount) AS total_amount
    FROM donations d
    JOIN users u ON u.id = d.user_id
    WHERE d.manga_id = :mid
    GROUP BY d.user_id
    ORDER BY total_amount DESC
    LIMIT 10
");
$topDonorsStmt->execute(['mid' => $mangaId]);
$topDonors = $topDonorsStmt->fetchAll();

/* ===== Rating: sao trung bình + đánh giá của user ===== */
$avgRating    = 0;
$totalRatings = 0;
$userRating   = null;

// Thống kê chung
$stmtRatingStats = $pdo->prepare("
    SELECT AVG(rating) AS avg_rating, COUNT(*) AS total_ratings
    FROM manga_ratings
    WHERE manga_id = :mid
");
$stmtRatingStats->execute(['mid' => $mangaId]);
$ratingStats = $stmtRatingStats->fetch();
if ($ratingStats && (int)$ratingStats['total_ratings'] > 0) {
    $avgRating    = round((float)$ratingStats['avg_rating'], 1);
    $totalRatings = (int)$ratingStats['total_ratings'];
}

// Đánh giá của user hiện tại
if (!empty($_SESSION['user'])) {
    $currentUserId   = (int)$_SESSION['user']['id'];
    $stmtUserRating  = $pdo->prepare("
        SELECT rating
        FROM manga_ratings
        WHERE manga_id = :mid AND user_id = :uid
        LIMIT 1
    ");
    $stmtUserRating->execute([
        'mid' => $mangaId,
        'uid' => $currentUserId,
    ]);
    $rowUserRating = $stmtUserRating->fetch();
    if ($rowUserRating) {
        $userRating = (int)$rowUserRating['rating'];
    }
}

/* ===== Số dư ví để dùng donate + mở khóa ===== */
$walletBalance = null;
if ($user) {
    $walletBalance = nqt_wallet_get_balance($pdo, $uid);
}

/* ===== Flash message ủng hộ (từ donate_xu.php) ===== */
$donateSuccess = $_SESSION['donate_success'] ?? '';
$donateError   = $_SESSION['donate_error'] ?? '';
unset($_SESSION['donate_success'], $_SESSION['donate_error']);

/* ===== Flash mở khóa chapter (từ Helper) ===== */
$unlockFlash = nqt_flash_get();

$pageTitle = $manga['title'] . ' - TRUYỆN R&E';
$bodyClass = 'manga-detail-body';

include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/nav.php';
?>

<main class="manga-detail-page">
    <?php if ($unlockFlash): ?>
        <div class="alert <?= $unlockFlash['type'] === 'success' ? 'alert-success' : 'alert-error' ?>">
            <?= h($unlockFlash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if ($donateSuccess): ?>
        <div class="alert alert-success"><?= h($donateSuccess) ?></div>
    <?php endif; ?>

    <?php if ($donateError): ?>
        <div class="alert alert-error"><?= h($donateError) ?></div>
    <?php endif; ?>

    <div class="manga-detail-layout">
        <!-- CỘT TRÁI -->
        <section class="manga-main">
            <!-- Header truyện -->
            <header class="manga-header">
                <div class="manga-cover">
                    <?php
                    $coverSrc = !empty($manga['cover'])
                        ? nqt_public_url($manga['cover'])
                        : (!empty($manga['cover_url'])
                            ? $manga['cover_url']
                            : 'https://via.placeholder.com/300x450/0EA5E9/FFFFFF?text=Manga');
                    ?>
                    <img src="<?= h($coverSrc) ?>" alt="<?= h($manga['title']) ?>">
                </div>

                <div class="manga-info-block">
                    <h1 class="manga-title-big"><?= h($manga['title']) ?></h1>

                    <!-- ĐÁNH GIÁ SAO -->
                    <div class="manga-rating-wrapper">
                        <div class="manga-rating-summary">
                            <span class="manga-rating-score" data-rating-average>
                                <?= $avgRating ? number_format($avgRating, 1, ',', '.') : '0,0' ?>
                            </span>
                            <div class="manga-rating-stars-display">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <?php $isOn = ($avgRating >= $i - 0.25); ?>
                                    <span class="rating-star-display <?= $isOn ? 'is-on' : '' ?>">★</span>
                                <?php endfor; ?>
                            </div>
                            <span class="manga-rating-count" data-rating-count>
                                <?= $totalRatings ?> đánh giá
                            </span>
                        </div>

                        <div class="manga-rating-user">
                            <?php if (!empty($_SESSION['user'])): ?>
                                <div class="manga-rating-user-label">Đánh giá của bạn:</div>
                                <div
                                    class="manga-rating-stars-input"
                                    id="user-rating-stars"
                                    data-manga-id="<?= $mangaId ?>"
                                    data-current="<?= (int)($userRating ?? 0) ?>"
                                >
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <button
                                            type="button"
                                            class="rating-star-btn <?= ($userRating && $i <= $userRating) ? 'is-active' : '' ?>"
                                            data-value="<?= $i ?>"
                                        >★</button>
                                    <?php endfor; ?>
                                </div>
                                <div class="manga-rating-user-note" id="user-rating-note">
                                    <?= $userRating
                                        ? 'Bạn đã đánh giá ' . $userRating . '/5 sao.'
                                        : 'Bấm vào sao để đánh giá truyện này.' ?>
                                </div>
                            <?php else: ?>
                                <p class="manga-rating-login-note">
                                    <a href="login.php">Đăng nhập</a> để đánh giá truyện.
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <!-- /ĐÁNH GIÁ SAO --> 
                     <!-- NÚT THEO DÕI -->
                    <div class="manga-follow-row" style="margin: 10px 0 14px; display:flex; gap:10px; flex-wrap:wrap;">
                    <?php if ($user): ?>
                        <button
                        type="button"
                        id="btn-follow"
                        class="btn-follow <?= $isFollowed ? 'is-followed' : '' ?>"
                        data-manga-id="<?= (int)$mangaId ?>"
                        style="padding:10px 14px;border-radius:12px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;font-weight:600;"
                        >
                        <?= $isFollowed ? '✓ Đang theo dõi' : '+ Theo dõi' ?>
                        </button>
                    <?php else: ?>
                        <a
                        class="btn-follow"
                        href="login.php?redirect=<?= urlencode('manga.php?id=' . $mangaId) ?>"
                        style="padding:10px 14px;border-radius:12px;border:1px solid #e5e7eb;background:#fff;text-decoration:none;font-weight:600;"
                        >
                        Đăng nhập để theo dõi
                        </a>
                    <?php endif; ?>
                    </div>
                    <!-- /NÚT THEO DÕI -->
            
                    <dl class="manga-meta">
                        <div>
                            <dt>Tác giả</dt>
                            <dd><?= h($manga['author'] ?: 'Đang cập nhật') ?></dd>
                        </div>
                        <div>
                            <dt>Nhóm dịch</dt>
                            <dd><?= h($manga['translator_group'] ?? 'NQT Team') ?></dd>
                        </div>
                        <div>
                            <dt>Thể loại</dt>
                            <dd>
                                <?php if ($genres): ?>
                                    <?php foreach ($genres as $g): ?>
                                        <span class="manga-genre-tag"><?= h($g['name']) ?></span>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span>Đang cập nhật</span>
                                <?php endif; ?>
                            </dd>
                        </div>
                        <div>
                            <dt>Trạng thái</dt>
                            <dd><?= $manga['status'] === 'completed' ? 'Hoàn thành' : 'Đang ra' ?></dd>
                        </div>
                    </dl>
                </div>
            </header>

            <!-- Mô tả -->
            <section class="manga-description">
                <h2 class="manga-section-title">Giới thiệu truyện</h2>

                <?php
                $desc   = $manga['description'] ?? 'Chưa có mô tả cho truyện này.';
                $isLong = mb_strlen($desc, 'UTF-8') > 600;
                ?>
                <p id="manga-desc-short">
                    <?= nl2br(h($isLong ? mb_substr($desc, 0, 600, 'UTF-8') . '...' : $desc)) ?>
                </p>

                <?php if ($isLong): ?>
                    <p id="manga-desc-full" class="is-hidden">
                        <?= nl2br(h($desc)) ?>
                    </p>
                    <button type="button" class="btn-link" id="toggle-desc">
                        Xem thêm ▾
                    </button>
                <?php endif; ?>
            </section>

            <!-- Donate -->
            <section class="donate-box">
                <h2 class="manga-section-title">Ủng hộ truyện</h2>
                <p style="font-size: 14px; color: #6f5a45; margin-bottom: 10px;">
                    Nếu bạn yêu thích bộ truyện này, hãy ủng hộ để nhóm dịch có thêm động lực ra chap mới ❤️
                </p>

                <button type="button" class="btn-donate-open">
                    💝 Donate ngay
                </button>
            </section>

            <!-- Danh sách chương -->
            <section class="chapter-list-section" id="chapter-list">
                <div class="chapter-list-header">
                    <h2 class="manga-section-title">Danh sách chương</h2>
                    <div class="chapter-search">
                        <input type="text" id="chapter-search-input" placeholder="Tìm chapter theo số hoặc tên...">
                    </div>
                </div>

                <?php if ($user): ?>
                    <div style="margin: 8px 0; font-size: 14px; color: #6f5a45;">
                        Ví của bạn: <strong><?= nqt_format_xu((int)$walletBalance) ?></strong> xu
                    </div>
                <?php endif; ?>

                <?php if ($chapters): ?>
                    <ul class="chapter-list" id="chapter-list">
                        <?php foreach ($chapters as $ch): ?>
                            <?php
                            $isLocked = (((int)$ch['is_vip'] === 1) || ((int)$ch['price'] > 0));
                            $isUnlocked = ((int)$ch['is_unlocked'] === 1);
                            $needUnlock = $isLocked && !$isUnlocked;
                            $price = (int)$ch['price'];

                            $readUrl = "read.php?manga={$mangaId}&chapter=" . (int)$ch['id'];
                            ?>
                            <li class="chapter-item">
                                <div
                                    style="display:flex; align-items:center; justify-content:space-between; gap:12px; padding:10px; border-radius:12px;"
                                >
                                    <a
                                        href="<?= $needUnlock ? 'javascript:void(0)' : h($readUrl) ?>"
                                        class="chapter-link"
                                        style="flex:1; display:flex; gap:12px; text-decoration:none; color:inherit; opacity:<?= $needUnlock ? '0.85' : '1' ?>;"
                                        <?= $needUnlock ? 'onclick="return false;"' : '' ?>
                                    >
                                        <div class="chapter-number">
                                            <?= $needUnlock ? '🔒 ' : '' ?>Chap <?= (int)$ch['chapter_number'] ?>
                                            <?php if ($needUnlock && $price > 0): ?>
                                                <span style="font-weight:400; opacity:.85;">
                                                    (<?= nqt_format_xu($price) ?> xu)
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($isLocked && $isUnlocked): ?>
                                                <span style="margin-left:6px;">✔</span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="chapter-info-text">
                                            <div class="chapter-title">
                                                <?= h($ch['title'] ?: 'Chapter ' . (int)$ch['chapter_number']) ?>
                                            </div>
                                            <div class="chapter-meta">
                                                Ngày đăng:
                                                <?= $ch['created_at'] ? date('d/m/Y', strtotime($ch['created_at'])) : 'Đang cập nhật' ?>
                                            </div>
                                        </div>
                                    </a>

                                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                        <?php if (!$needUnlock): ?>
                                            <a href="<?= h($readUrl) ?>" class="chapter-read-btn">Đọc ngay</a>
                                        <?php else: ?>
                                            <?php if (!$user): ?>
                                                <a href="login.php?redirect=<?= urlencode('manga.php?id=' . $mangaId) ?>" class="chapter-read-btn">
                                                    Đăng nhập
                                                </a>
                                            <?php else: ?>
                                                <?php if ($price > 0): ?>
                                                    <form method="post" class="js-unlock-form" style="margin:0;">
                                                        <input type="hidden" name="action" value="unlock_chapter">
                                                        <input type="hidden" name="chapter_id" value="<?= (int)$ch['id'] ?>">
                                                        <?= nqt_csrf_field() ?>

                                                        <button
                                                            type="button"
                                                            class="chapter-read-btn js-unlock-btn"
                                                            data-chapter-id="<?= (int)$ch['id'] ?>"
                                                            data-chapter-number="<?= (int)$ch['chapter_number'] ?>"
                                                            data-price="<?= (int)$ch['price'] ?>"
                                                            style="border:0; cursor:pointer;"
                                                        >
                                                            Mở khóa
                                                        </button>
                                                    </form>

                                                <?php else: ?>
                                                    <span style="font-size:13px; color:#b91c1c;">VIP chưa có giá</span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>Chưa có chương nào cho truyện này.</p>
                <?php endif; ?>
            </section>
        </section>

        <!-- CỘT PHẢI -->
        <aside class="manga-side">
            <!-- TOP NGƯỜI ỦNG HỘ TRUYỆN -->
            <section class="donate-board">
                <h3 class="manga-section-title">Top ủng hộ truyện</h3>

                <?php if ($topDonors): ?>
                    <ul class="donor-list">
                        <?php foreach ($topDonors as $index => $donor): ?>
                            <li class="donor-item">
                                <span class="donor-rank">#<?= $index + 1 ?></span>
                                <span class="donor-name"><?= h($donor['name'] ?: 'Người dùng ẩn danh') ?></span>
                                <span class="donor-amount"><?= number_format($donor['total_amount'], 0, ',', '.') ?> xu</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="donate-empty">
                        Chưa có ai ủng hộ truyện này. Hãy là người đầu tiên nhé! 💖
                    </p>
                <?php endif; ?>
            </section>

            <!-- BXH -->
            <section class="ranking-box">
                <div class="ranking-tabs">
                    <button type="button" class="ranking-tab" data-target="#rank-month">Tháng</button>
                    <button type="button" class="ranking-tab" data-target="#rank-all">All time</button>
                </div>

                <ol class="ranking-list" id="rank-daily">
                    <?php foreach ($topDaily as $index => $m): ?>
                        <li class="ranking-item">
                            <span class="rank-num"><?= $index + 1 ?></span>
                            <a href="manga.php?id=<?= $m['id'] ?>" class="rank-title"><?= h($m['title']) ?></a>
                            <span class="rank-meta"><?= number_format((int)$m['views_30d']) ?> lượt/tháng</span>

                        </li>
                    <?php endforeach; ?>
                </ol>

                <ol class="ranking-list" id="rank-month" style="display:none;">
                    <?php foreach ($topMonthly as $index => $m): ?>
                        <li class="ranking-item">
                            <span class="rank-num"><?= $index + 1 ?></span>
                            <a href="manga.php?id=<?= $m['id'] ?>" class="rank-title"><?= h($m['title']) ?></a>
                            <span class="rank-meta"><?= number_format((int)$m['views_30d']) ?> lượt/tháng</span>

                        </li>
                    <?php endforeach; ?>
                </ol>

                <ol class="ranking-list" id="rank-all" style="display:none;">
                    <?php foreach ($topAllTime as $index => $m): ?>
                        <li class="ranking-item">
                            <span class="rank-num"><?= $index + 1 ?></span>
                            <a href="manga.php?id=<?= $m['id'] ?>" class="rank-title"><?= h($m['title']) ?></a>
                            <span class="rank-meta"><?= number_format((int)$m['views_total']) ?> lượt đọc</span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </section>
        </aside>
    </div>
</main>

<!-- POPUP DONATE -->
<div class="donate-modal-backdrop" id="donate-modal">
    <div class="donate-modal">
        <button class="donate-modal-close" type="button" aria-label="Đóng">✕</button>

        <h3 class="donate-modal-title">Ủng hộ bộ truyện này</h3>
        <p class="donate-modal-subtitle">Chọn một trong hai hình thức ủng hộ bên dưới nhé.</p>

        <div class="donate-tabs">
            <button class="donate-tab is-active" data-target="#donate-xu">1️. Dùng xu trong ví</button>
            <button class="donate-tab" data-target="#donate-bank">2️. Chuyển khoản ngân hàng</button>
        </div>

        <div class="donate-tab-content is-active" id="donate-xu">
            <?php if ($donateSuccess): ?>
                <div class="donate-inline-msg donate-inline-msg--success"><?= h($donateSuccess) ?></div>
            <?php elseif ($donateError): ?>
                <div class="donate-inline-msg donate-inline-msg--error"><?= h($donateError) ?></div>
            <?php endif; ?>

            <?php if ($walletBalance !== null): ?>
                <p class="donate-wallet-info">
                    Số dư ví hiện tại:
                    <strong><?= number_format((int)$walletBalance, 0, ',', '.') ?> xu</strong>
                </p>
            <?php else: ?>
                <p class="donate-wallet-info">
                    Bạn cần <a href="login.php">đăng nhập</a> để ủng hộ bằng xu.
                </p>
            <?php endif; ?>

            <form action="donate_xu.php" method="post" class="donate-xu-form">
                <input type="hidden" name="manga_id" value="<?= (int)$manga['id'] ?>">

                <label for="donate_amount" class="donate-label">Nhập số xu muốn ủng hộ:</label>
                <input type="number" min="1000" step="1000" name="amount" id="donate_amount" class="donate-input" placeholder="Ví dụ: 1000" required>
                <button type="submit" class="btn-donate-submit">✔ Xác nhận ủng hộ bằng xu</button>
            </form>
        </div>

        <div class="donate-tab-content" id="donate-bank">
            <p class="donate-bank-text">Bạn có thể chuyển khoản trực tiếp theo thông tin bên dưới.</p>

            <div class="donate-bank-box">
                <div class="donate-bank-left">
                    <p><strong>Ngân hàng:</strong> Vietcombank</p>
                    <p><strong>Chủ tài khoản:</strong> Trần Duy Long</p>
                    <p><strong>Số tài khoản:</strong> 9395483948</p>
                    <p><strong>Nội dung:</strong> Ủng hộ truyện <?= h($manga['title']) ?></p>
                </div>

                <div class="donate-bank-right">
                    <img src="assets/image/vietcombank.png" alt="QR ngân hàng" class="donate-qr">
                    <p class="donate-qr-caption">Quét mã QR để chuyển khoản nhanh</p>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- POPUP XÁC NHẬN MỞ KHÓA CHAPTER -->
<div id="unlock-modal" class="nqt-unlock-modal">
  <div class="nqt-unlock-backdrop"></div>

  <div class="nqt-unlock-card" role="dialog" aria-modal="true" aria-labelledby="unlock-title">
    <div class="nqt-unlock-head">
      <h3 id="unlock-title" class="nqt-unlock-title">Xác nhận mở khóa</h3>
      <button type="button" class="nqt-unlock-close" aria-label="Đóng">✕</button>
    </div>

    <div class="nqt-unlock-body">
      <p id="unlock-message" class="nqt-unlock-message">
        Bạn có muốn dùng xu để mở khóa chapter này không?
      </p>

      <?php if (!empty($_SESSION['user'])): ?>
        <p class="nqt-unlock-wallet">
          Số dư ví: <strong><?= nqt_format_xu((int)$walletBalance) ?></strong> xu
        </p>
      <?php endif; ?>

    </div>

    <div class="nqt-unlock-actions">
      <button type="button" class="nqt-unlock-cancel">Hủy</button>
      <button type="button" class="nqt-unlock-confirm">Xác nhận</button>
    </div>
  </div>
</div>

<style>
  .nqt-unlock-modal{position:fixed;inset:0;z-index:9999;display:none}
  .nqt-unlock-modal.is-open{display:block}
  .nqt-unlock-backdrop{position:absolute;inset:0;background:rgba(2,6,23,.65)}
  .nqt-unlock-card{
    position:relative;
    width:min(420px,92vw);
    margin:10vh auto 0;
    background:#0b1220;
    color:#e5e7eb;
    border:1px solid #1f2937;
    border-radius:16px;
    box-shadow:0 25px 70px rgba(0,0,0,.45);
    padding:14px 14px 12px;
  }
  .nqt-unlock-head{display:flex;align-items:center;justify-content:space-between;gap:10px}
  .nqt-unlock-title{margin:0;font-size:18px}
  .nqt-unlock-close{
    border:0;background:transparent;color:#e5e7eb;cursor:pointer;
    width:34px;height:34px;border-radius:10px;
  }
  .nqt-unlock-close:hover{background:rgba(148,163,184,.12)}
  .nqt-unlock-body{margin-top:8px}
  .nqt-unlock-message{margin:0 0 8px;color:#e2e8f0;line-height:1.35}
  .nqt-unlock-wallet{margin:0 0 8px;color:#cbd5e1;font-size:14px}
  .nqt-unlock-note{margin:0;color:#94a3b8;font-size:13px}
  .nqt-unlock-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:12px}
  .nqt-unlock-cancel{
    padding:9px 12px;border-radius:12px;border:1px solid #1f2937;
    background:transparent;color:#e5e7eb;cursor:pointer;
  }
  .nqt-unlock-confirm{
    padding:9px 12px;border-radius:12px;border:0;
    background:#16a34a;color:#fff;font-weight:600;cursor:pointer;
  }
  .nqt-unlock-confirm:disabled{opacity:.6;cursor:not-allowed}
</style>

<?php include __DIR__ . '/partials/footer.php'; ?>

<!-- Giữ nguyên toàn bộ JS bạn đang có -->
<script>
  // Toggle mô tả
  (function () {
    const btn = document.getElementById('toggle-desc');
    if (!btn) return;
    const shortEl = document.getElementById('manga-desc-short');
    const fullEl  = document.getElementById('manga-desc-full');

    btn.addEventListener('click', () => {
      shortEl.classList.toggle('is-hidden');
      fullEl.classList.toggle('is-hidden');
      btn.textContent = fullEl.classList.contains('is-hidden')
        ? 'Xem thêm ▾'
        : 'Thu gọn ▴';
    });
  })();

  // Tìm kiếm chapter
  (function () {
    const input = document.getElementById('chapter-search-input');
    const list  = document.getElementById('chapter-list');
    if (!input || !list) return;

    input.addEventListener('input', () => {
      const keyword = input.value.toLowerCase();
      list.querySelectorAll('.chapter-item').forEach(li => {
        const text = li.innerText.toLowerCase();
        li.style.display = text.includes(keyword) ? '' : 'none';
      });
    });
  })();

  // Popup Donate (mở / đóng + chuyển tab trong popup)
  (function () {
    const modalBackdrop = document.getElementById('donate-modal');
    const openBtn      = document.querySelector('.btn-donate-open');
    const closeBtn     = modalBackdrop ? modalBackdrop.querySelector('.donate-modal-close') : null;
    const tabs         = modalBackdrop ? modalBackdrop.querySelectorAll('.donate-tab') : [];
    const tabContents  = modalBackdrop ? modalBackdrop.querySelectorAll('.donate-tab-content') : [];

    if (!modalBackdrop || !openBtn) return;

    function openModal() { modalBackdrop.classList.add('is-open'); }
    function closeModal(){ modalBackdrop.classList.remove('is-open'); }

    openBtn.addEventListener('click', openModal);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);

    modalBackdrop.addEventListener('click', function (e) {
      if (e.target === modalBackdrop) closeModal();
    });

    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        const targetSelector = tab.getAttribute('data-target');
        const target = modalBackdrop.querySelector(targetSelector);

        tabs.forEach(t => t.classList.remove('is-active'));
        tabContents.forEach(c => c.classList.remove('is-active'));

        tab.classList.add('is-active');
        if (target) target.classList.add('is-active');
      });
    });

    const hasDonateMessage = <?= ($donateSuccess || $donateError) ? 'true' : 'false' ?>;
    if (hasDonateMessage) openModal();
  })();

  // BXH: chuyển tab
  (function () {
    const rankingBox = document.querySelector('.ranking-box');
    if (!rankingBox) return;

    const tabs  = rankingBox.querySelectorAll('.ranking-tab');
    const lists = rankingBox.querySelectorAll('.ranking-list');

    tabs.forEach(tab => {
      tab.addEventListener('click', () => {
        const targetSelector = tab.getAttribute('data-target');
        const targetList = rankingBox.querySelector(targetSelector);

        tabs.forEach(t => t.classList.remove('is-active'));
        lists.forEach(l => { l.style.display = 'none'; });

        tab.classList.add('is-active');
        if (targetList) targetList.style.display = '';
      });
    });
  })();

  // ===== POPUP XÁC NHẬN MỞ KHÓA CHAPTER (manga.php) =====
(function () {
  const modal = document.getElementById('unlock-modal');
  if (!modal) return;

  const backdrop = modal.querySelector('.nqt-unlock-backdrop');
  const btnClose = modal.querySelector('.nqt-unlock-close');
  const btnCancel = modal.querySelector('.nqt-unlock-cancel');
  const btnConfirm = modal.querySelector('.nqt-unlock-confirm');
  const msg = modal.querySelector('#unlock-message');

  let pendingForm = null;

  function openModal() {
    modal.classList.add('is-open');
    document.body.style.overflow = 'hidden';
  }
  function closeModal() {
    modal.classList.remove('is-open');
    document.body.style.overflow = '';
    pendingForm = null;
    btnConfirm.disabled = false;
    btnConfirm.textContent = 'Xác nhận';
  }

  function formatXu(x) {
    try { return Number(x).toLocaleString('vi-VN'); }
    catch(e){ return String(x); }
  }

  document.addEventListener('click', function (e) {
    const btn = e.target.closest('.js-unlock-btn');
    if (!btn) return;

    const form = btn.closest('form');
    if (!form) return;

    const chapNo = btn.getAttribute('data-chapter-number') || '';
    const price  = parseInt(btn.getAttribute('data-price') || '0', 10);

    pendingForm = form;

    msg.textContent = `Bạn có muốn dùng ${formatXu(price)} xu để mở khóa Chap ${chapNo} không?`;
    openModal();
  });

  btnConfirm.addEventListener('click', function () {
    if (!pendingForm) return;

    btnConfirm.disabled = true;
    btnConfirm.textContent = 'Đang xử lý...';
    pendingForm.submit();
  });

  [backdrop, btnClose, btnCancel].forEach(el => {
    if (!el) return;
    el.addEventListener('click', closeModal);
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && modal.classList.contains('is-open')) {
      closeModal();
    }
  });
  
})();


/* ===== RATING (bấm sao để đánh giá) ===== */
(function () {
  const wrap = document.getElementById('user-rating-stars');
  if (!wrap) return; // chưa login thì không có khối này

  const noteEl   = document.getElementById('user-rating-note');
  const avgEl    = document.querySelector('[data-rating-average]');
  const countEl  = document.querySelector('[data-rating-count]');

  // đảm bảo nút click được (tránh CSS nào đó vô tình chặn)
  wrap.querySelectorAll('.rating-star-btn').forEach(b => {
    b.disabled = false;
    b.style.pointerEvents = 'auto';
    b.style.cursor = 'pointer';
  });

  async function sendRating(value) {
    const mangaId = wrap.getAttribute('data-manga-id');
    const fd = new FormData();
    fd.append('manga_id', mangaId);
    fd.append('rating', value);

    const res = await fetch('api/rating_add.php', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin'
    });

    // Nếu API bạn trả JSON thì parse, không thì vẫn update UI local
    let data = null;
    try { data = await res.json(); } catch (e) {}

    if (!res.ok) throw new Error('HTTP ' + res.status);

    // Update UI local
    wrap.querySelectorAll('.rating-star-btn').forEach(btn => {
      const v = parseInt(btn.dataset.value || '0', 10);
      btn.classList.toggle('is-active', v <= value);
    });

    if (noteEl) noteEl.textContent = `Bạn đã đánh giá ${value}/5 sao.`;

    // Nếu API có trả lại thống kê (avg_rating, rating_count) thì cập nhật luôn
    if (data && typeof data === 'object') {
      if (avgEl && data.avg_rating !== undefined) {
        const a = Number(data.avg_rating) || 0;
        avgEl.textContent = a.toLocaleString('vi-VN', {minimumFractionDigits: 1, maximumFractionDigits: 1});
      }
      if (countEl && data.rating_count !== undefined) {
        countEl.textContent = `${parseInt(data.rating_count, 10) || 0} đánh giá`;
      }
    }
  }

  wrap.addEventListener('click', async (e) => {
    const btn = e.target.closest('.rating-star-btn');
    if (!btn) return;

    const value = parseInt(btn.dataset.value || '0', 10);
    if (!value) return;

    try {
      await sendRating(value);
    } catch (err) {
      alert('Không gửi được đánh giá. Kiểm tra api/rating_add.php');
      console.error(err);
    }
  });
})();

/* ===== FOLLOW TOGGLE ===== */
(function () {
  const btn = document.getElementById('btn-follow');
  if (!btn) return;

  const note = document.getElementById('follow-note');

  btn.addEventListener('click', async () => {
    const mangaId = btn.getAttribute('data-manga-id');
    btn.disabled = true;

    try {
      const fd = new FormData();
      fd.append('manga_id', mangaId);

      const res = await fetch('api/follow_toggle.php', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin'
      });

      const data = await res.json();

      if (!data.success) {
        if (data.need_login) {
          window.location.href = 'login.php?redirect=' + encodeURIComponent('manga.php?id=' + mangaId);
          return;
        }
        alert(data.message || 'Không theo dõi được.');
        return;
      }

      const followed = !!data.followed;
      btn.setAttribute('data-followed', followed ? '1' : '0');
      btn.textContent = followed ? '✓ Đang theo dõi' : '+ Theo dõi';

      if (note) {
        note.textContent = followed
          ? 'Truyện đã nằm trong Theo dõi / Tủ sách.'
          : 'Bấm để thêm vào Theo dõi / Tủ sách.';
      }
    } catch (e) {
      alert('Không gọi được API theo dõi.');
      console.error(e);
    } finally {
      btn.disabled = false;
    }
  });
})();

</script>


