<?php
// history.php - Lịch sử đọc
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/Helper.php';

$user = $_SESSION['user'] ?? null;
if (!$user) {
    header('Location: ' . BASE_URL . '/login.php?redirect=history.php');
    exit;
}

$pageTitle = 'Lịch sử đọc - TRUYỆN R&E';

$stmt = $pdo->prepare(
    'SELECT 
        rh.id,
        rh.manga_id,
        rh.chapter_id,
        rh.last_page,
        rh.updated_at,
        m.title AS manga_title,
        m.cover,
        m.cover_url,
        c.chapter_number
     FROM reading_history rh
     INNER JOIN mangas m ON m.id = rh.manga_id
     INNER JOIN chapters c ON c.id = rh.chapter_id
     WHERE rh.user_id = :uid
     ORDER BY rh.updated_at DESC, rh.created_at DESC'
);
$stmt->execute(['uid' => $user['id']]);
$items = $stmt->fetchAll();

include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/header.php';
?>

<main class="container">
    <section>
        <div class="section-header">
            <h2 class="section-title">Lịch sử đọc</h2>
        </div>

        <?php if (!$items): ?>
            <p>Bạn chưa đọc truyện nào. Hãy bắt đầu tại <a href="<?= BASE_URL ?>/index.php">Trang chủ</a>.</p>
        <?php else: ?>
            <div class="history-list">
                <?php foreach ($items as $item): ?>
                    <a href="read.php?manga=<?= (int)$item['manga_id'] ?>&chapter=<?= (int)$item['chapter_id'] ?>"
                       class="history-card">
                        <div class="history-thumb">
                            <?php
                                $src = !empty($item['cover'])
                                    ? nqt_public_url($item['cover'])
                                    : (!empty($item['cover_url']) ? $item['cover_url'] : 'https://via.placeholder.com/80x110/0F172A/FFFFFF?text=Manga');
                                ?>
                                <img src="<?= h($src) ?>" alt="<?= h($item['manga_title']) ?>">

                        </div>
                        <div class="history-info">
                            <h3><?= h($item['manga_title']) ?></h3>
                            <p>
                                Đang đọc: Chương <?= (int)$item['chapter_number'] ?>,
                                trang <?= (int)$item['last_page'] ?>
                            </p>
                            <span class="history-time">
                                Cập nhật: <?= date('H:i d/m/Y', strtotime($item['updated_at'])) ?>
                            </span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>
