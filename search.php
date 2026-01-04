<?php
// search.php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/Helper.php';

$q = trim($_GET['q'] ?? '');
$pageTitle = $q !== '' ? ('Kết quả tìm kiếm: ' . $q) : 'Tìm truyện - TRUYỆN R&E';

$results = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = $pdo->prepare(
        'SELECT id, title, cover_url, type, description
         FROM mangas
         WHERE title LIKE :q 
            OR author LIKE :q 
            OR translator_group LIKE :q
         ORDER BY created_at DESC
         LIMIT 50'
    );
    $stmt->execute(['q' => $like]);
    $results = $stmt->fetchAll();
}

include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/header.php';
?>

<main class="container">
    <section>
        <div class="section-header">
            <h2 class="section-title">Tìm truyện</h2>
        </div>

        <?php if ($q === ''): ?>
        <?php else: ?>
            <p>
                Kết quả cho:
                <strong><?= h($q) ?></strong>
                (<?= count($results) ?> truyện)
            </p>

            <div class="manga-grid" style="margin-top: 14px;">
                <?php if ($results): ?>
                    <?php foreach ($results as $m): ?>
                        <a href="manga.php?id=<?= (int)$m['id'] ?>" class="manga-card">
                            <div class="manga-thumbnail">
                                <img src="<?= h(nqt_manga_cover_src($m)) ?>" alt="">

                            </div>
                            <div class="manga-info">
                                <div class="manga-title" title="<?= h($m['title']) ?>">
                                    <?= h($m['title']) ?>
                                </div>
                                <div class="manga-meta">
                                    <span class="manga-tag"><?= strtoupper($m['type']) ?></span>
                                </div>
                                <?php if (!empty($m['description'])): ?>
                                    <p class="manga-desc">
                                        <?= h(mb_substr($m['description'], 0, 80, 'UTF-8')) ?>...
                                    </p>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>Không tìm thấy truyện phù hợp với từ khóa này.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>
