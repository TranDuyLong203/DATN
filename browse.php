<?php
// browse.php - Thể loại
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/Helper.php';

$pageTitle = 'Thể loại - TRUYỆN R&E';

// Lấy danh sách thể loại
$stmtGenres = $pdo->query('SELECT id, name, slug FROM genres ORDER BY name');
$genres = $stmtGenres->fetchAll();

// Thể loại đang chọn
$currentGenreId = isset($_GET['genre']) ? (int)$_GET['genre'] : 0;
$currentGenre = null;
$mangas = [];

// Subquery tính views_total từ chapter_views (lượt đọc thật)
$viewsJoinSql = "
    LEFT JOIN (
        SELECT manga_id, COUNT(*) AS views_total
        FROM chapter_views
        GROUP BY manga_id
    ) vt ON vt.manga_id = m.id
";

if ($currentGenreId > 0) {
    $stmt = $pdo->prepare('SELECT id, name FROM genres WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $currentGenreId]);
    $currentGenre = $stmt->fetch();

    // Lấy truyện theo thể loại + lượt đọc thật
    $sql = "
        SELECT
            m.id, m.title, m.cover, m.cover_url, m.type,
            COALESCE(vt.views_total, 0) AS views_total
        FROM mangas m
        INNER JOIN manga_genres mg ON mg.manga_id = m.id
        {$viewsJoinSql}
        WHERE mg.genre_id = :gid
        ORDER BY views_total DESC, m.id DESC
        LIMIT 50
    ";
    $stmtM = $pdo->prepare($sql);
    $stmtM->execute(['gid' => $currentGenreId]);
    $mangas = $stmtM->fetchAll();
} else {
    // Nếu chưa chọn thể loại, hiển thị truyện nổi bật + lượt đọc thật
    $sql = "
        SELECT
            m.id, m.title, m.cover, m.cover_url, m.type,
            COALESCE(vt.views_total, 0) AS views_total
        FROM mangas m
        {$viewsJoinSql}
        ORDER BY views_total DESC, m.id DESC
        LIMIT 24
    ";
    $mangas = $pdo->query($sql)->fetchAll();
}

include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/header.php';
?>

<main class="container">
    <section class="genre-layout">
        <aside class="genre-sidebar">
            <h2 class="section-title">Thể loại</h2>
            <ul class="genre-list">
                <?php foreach ($genres as $g): ?>
                    <li class="<?= $currentGenreId === (int)$g['id'] ? 'is-active' : '' ?>">
                        <a href="browse.php?genre=<?= (int)$g['id'] ?>">
                            <?= h($g['name']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </aside>

        <div class="genre-main">
            <div class="section-header">
                <h2 class="section-title">
                    <?php if ($currentGenre): ?>
                        <?= h($currentGenre['name']) ?>
                    <?php else: ?>
                        Tất cả truyện nổi bật
                    <?php endif; ?>
                </h2>
            </div>

            <div class="manga-grid">
                <?php if ($mangas): ?>
                    <?php foreach ($mangas as $m): ?>
                        <a href="manga.php?id=<?= (int)$m['id'] ?>" class="manga-card">
                            <div class="manga-thumbnail">
                                <?php
                                $src = !empty($m['cover'])
                                    ? nqt_public_url($m['cover'])
                                    : (!empty($m['cover_url']) ? $m['cover_url'] : 'https://via.placeholder.com/300x450/6366F1/FFFFFF?text=Manga');
                                ?>
                                <img src="<?= h($src) ?>" alt="<?= h($m['title']) ?>">
                            </div>

                            <div class="manga-info">
                                <div class="manga-title" title="<?= h($m['title']) ?>">
                                    <?= h($m['title']) ?>
                                </div>
                                <div class="manga-meta">
                                    <span class="manga-chapter">
                                        Lượt đọc: <?= number_format((int)($m['views_total'] ?? 0)) ?>
                                    </span>
                                    <span class="manga-tag"><?= strtoupper($m['type'] ?? 'MANGA') ?></span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>Chưa có truyện trong thể loại này.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>
