<?php
// ranking.php - Bảng xếp hạng
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/Helper.php';

$tab = $_GET['type'] ?? 'week'; // week | all
if (!in_array($tab, ['week', 'all'], true)) {
    $tab = 'week';
}

$pageTitle = 'Bảng xếp hạng - TRUYỆN R&E';

$orderBy = ($tab === 'week') ? 'views_30d DESC' : 'views_total DESC';

$stmt = $pdo->query("
    SELECT 
        m.id,
        m.title,
        m.cover,
        m.cover_url,
        m.type,
        COALESCE(v.views_total, 0) AS views_total,
        COALESCE(v.views_30d, 0)   AS views_30d,
        COALESCE(AVG(r.rating), 0) AS avg_rating,
        COUNT(r.id) AS rating_count
    FROM mangas m
    LEFT JOIN v_manga_view_stats v ON v.manga_id = m.id
    LEFT JOIN manga_ratings r ON r.manga_id = m.id
    GROUP BY m.id, m.title, m.cover, m.cover_url, m.type, v.views_total, v.views_30d
    ORDER BY {$orderBy}
    LIMIT 30
");
$mangas = $stmt->fetchAll();

include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/header.php';
?>

<main class="container">
    <section>
        <div class="section-header">
            <h2 class="section-title">Top Lượt Đọc</h2>

            <div class="ranking-tabs">
                <a href="ranking.php?type=week" class="<?= $tab === 'week' ? 'active' : '' ?>">
                    Top tháng
                </a>
                <a href="ranking.php?type=all" class="<?= $tab === 'all' ? 'active' : '' ?>">
                    Top all time
                </a>
            </div>
        </div>

        <?php if (!$mangas): ?>
            <p>Chưa có dữ liệu xếp hạng.</p>
        <?php else: ?>
            <ol class="ranking-list">
                <?php foreach ($mangas as $index => $m): ?>
                    <?php
                        $src = !empty($m['cover'])
                            ? nqt_public_url($m['cover'])
                            : (!empty($m['cover_url'])
                                ? $m['cover_url']
                                : 'https://via.placeholder.com/80x110/4F46E5/FFFFFF?text=Manga');

                        $viewsMonth = (int)($m['views_30d'] ?? 0);
                        $viewsTotal = (int)($m['views_total'] ?? 0);
                        $avgRating  = (float)($m['avg_rating'] ?? 0);
                        $rateCount  = (int)($m['rating_count'] ?? 0);
                        $type       = strtoupper($m['type'] ?? 'MANGA');
                    ?>

                    <li class="ranking-item">
                        <span class="rank-number"><?= $index + 1 ?></span>

                        <a href="manga.php?id=<?= (int)$m['id'] ?>" class="ranking-card">
                            <img class="ranking-thumb" src="<?= h($src) ?>" alt="<?= h($m['title']) ?>">

                            <div class="ranking-info">
                                <h3 class="ranking-title"><?= h($m['title']) ?></h3>

                                <div class="ranking-meta">
                                    <span><?= h($type) ?></span>

                                    <span>
                                        ⭐ <?= number_format($avgRating, 1) ?> / 5 (<?= $rateCount ?>)
                                    </span>

                                    <span>
                                        <?php if ($tab === 'week'): ?>
                                            Tháng: <?= number_format($viewsMonth) ?> lượt đọc
                                        <?php else: ?>
                                            Tổng: <?= number_format($viewsTotal) ?> lượt đọc
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>
