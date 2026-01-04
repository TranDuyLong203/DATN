<?php
// library.php - Theo dõi / Tủ sách
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/Helper.php';

$user = $_SESSION['user'] ?? null;
if (!$user) {
    header('Location: ' . BASE_URL . '/login.php?redirect=library.php');
    exit;
}

$pageTitle = 'Tủ sách của bạn - TRUYỆN R&E';

$stmt = $pdo->prepare("
    SELECT 
        m.id,
        m.title,
        m.cover,
        m.cover_url,
        m.type,
        f.created_at AS follow_at,

        /* chap mới nhất */
        (
            SELECT MAX(c.chapter_number)
            FROM chapters c
            WHERE c.manga_id = m.id AND c.is_published = 1
        ) AS last_chapter,

        /* lượt xem tổng (đếm theo chapter_views) */
        (
            SELECT COUNT(*)
            FROM chapter_views v
            WHERE v.manga_id = m.id
        ) AS views_total

    FROM follows f
    INNER JOIN mangas m ON m.id = f.manga_id
    WHERE f.user_id = :uid
    ORDER BY f.created_at DESC
");
$stmt->execute(['uid' => (int)$user['id']]);
$mangas = $stmt->fetchAll();


include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/header.php';
?>

<main class="container">
    <section>
        <div class="section-header">
            <h2 class="section-title">Tủ sách / Theo dõi</h2>
        </div>

        <?php if (!$mangas): ?>
            <p>Bạn chưa theo dõi truyện nào. Hãy bấm nút <strong>Theo dõi</strong> tại trang truyện để lưu vào tủ sách.</p>
        <?php else: ?>
            <div class="manga-grid">
                <?php foreach ($mangas as $m): ?>
                    <a href="manga.php?id=<?= (int)$m['id'] ?>" class="manga-card">
                        <div class="manga-thumbnail">
                           <?php
                            $src = !empty($m['cover'])
                                ? nqt_public_url($m['cover'])
                                : (!empty($m['cover_url']) ? $m['cover_url'] : 'https://via.placeholder.com/300x450/22C55E/FFFFFF?text=Follow');
                            ?>
                            <img src="<?= h($src) ?>" alt="<?= h($m['title']) ?>">

                        </div>
                        <div class="manga-info">
                            <div class="manga-title" title="<?= h($m['title']) ?>">
                                <?= h($m['title']) ?>
                            </div>
                            <div class="manga-meta">
                                <span>Chap mới nhất: <?= (int)($m['last_chapter'] ?? 0) ?></span>
                                <span>Lượt đọc: <?= (int)$m['views_total'] ?></span>
                            </div>
                            <span class="manga-tag"><?= strtoupper($m['type']) ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>
