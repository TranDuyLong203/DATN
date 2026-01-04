<?php
// index.php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/Helper.php';

$pageTitle  = 'Trang chủ - Truyện R&E';
$bodyClass  = 'page-home';

// Gắn CSS/JS riêng cho trang chủ (tạo ở bước 3 & 4)
$extraCss = ['/assets/css/home-modern.css'];
$extraJs  = ['/assets/js/home-modern.js'];

// Lấy truyện HOT (theo lượt đọc 30 ngày)
$stmtHot = $pdo->query("
    SELECT 
        m.id, m.title, m.cover, m.cover_url, m.type,
        COALESCE(v30.views_30d, 0) AS views_30d
    FROM mangas m
    LEFT JOIN (
        SELECT manga_id, COUNT(*) AS views_30d
        FROM chapter_views
        WHERE created_at >= (NOW() - INTERVAL 30 DAY)
        GROUP BY manga_id
    ) v30 ON v30.manga_id = m.id
    WHERE m.is_hot = 1
    ORDER BY views_30d DESC, m.id DESC
    LIMIT 12
");
$hotMangas = $stmtHot->fetchAll();

// Lấy truyện mới cập nhật
$stmtNew = $pdo->query("
    SELECT 
        m.id, m.title, m.cover, m.cover_url, m.type, m.created_at,
        COALESCE(v30.views_30d, 0) AS views_30d
    FROM mangas m
    LEFT JOIN (
        SELECT manga_id, COUNT(*) AS views_30d
        FROM chapter_views
        WHERE created_at >= (NOW() - INTERVAL 30 DAY)
        GROUP BY manga_id
    ) v30 ON v30.manga_id = m.id
    ORDER BY m.created_at DESC
    LIMIT 12
");
$newMangas = $stmtNew->fetchAll();


include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/nav.php';
?>

<main class="container">

    <!-- HERO  -->
<section class="home-hero">
    <div class="hero-slider" data-interval="2500" aria-hidden="true">
        <div class="hero-slide is-active">
            <img src="<?= BASE_URL ?>/assets/image/banner 1.png" alt="">
        </div>
        <div class="hero-slide">
            <img loading="lazy" src="<?= BASE_URL ?>/assets/image/banner 2.png" alt="">
        </div>
        <div class="hero-slide">
            <img loading="lazy" src="<?= BASE_URL ?>/assets/image/banner 3.png" alt="">
        </div>
        <div class="hero-slide">
            <img loading="lazy" src="<?= BASE_URL ?>/assets/image/banner 4.png" alt="">
        </div>
        <div class="hero-slide">
            <img loading="lazy" src="<?= BASE_URL ?>/assets/image/banner 5.png" alt="">
        </div>
        <div class="hero-slide">
            <img loading="lazy" src="<?= BASE_URL ?>/assets/image/banner 6.png" alt="">
        </div>

        <div class="hero-slider__overlay"></div>

        <div class="hero-dots" aria-hidden="true">
            <button class="hero-dot is-active" type="button"></button>
            <button class="hero-dot" type="button"></button>
            <button class="hero-dot" type="button"></button>
            <button class="hero-dot" type="button"></button>
            <button class="hero-dot" type="button"></button>
            <button class="hero-dot" type="button"></button>
            
        </div>
    </div>

    <div class="home-hero__card">
        <div class="home-hero__content">
            <div class="home-hero__kicker">TRUYỆN R&amp;E</div>
            <h1 class="home-hero__title">Đọc truyện hay ngay tại đây.</h1>
            <p class="home-hero__desc">
                Cập nhập mỗi ngày
            </p>

            <div class="home-hero__actions">
                <a class="btn-modern btn-primary magnetic" href="<?= BASE_URL ?>/browse.php">Khám phá ngay</a>
                <a class="btn-modern btn-ghost" href="<?= BASE_URL ?>/ranking.php">Xem bảng xếp hạng</a>
            </div>
        </div>
    </div>
</section>


    <!-- TRUYỆN HAY -->
    <section class="home-section">
        <div class="section-header">
            <h2 class="section-title">Truyện Hay</h2>
        </div>

        <div class="manga-grid">
            <?php if ($hotMangas): ?>
                <?php foreach ($hotMangas as $m): ?>
                    <a href="manga.php?id=<?= (int)$m['id'] ?>" class="manga-card">
                        <div class="manga-thumbnail">
                            <?php
                            $src = !empty($m['cover'])
                                ? nqt_public_url($m['cover'])
                                : (!empty($m['cover_url']) ? $m['cover_url'] : 'https://via.placeholder.com/300x450/1D4ED8/FFFFFF?text=No+Cover');
                            ?>
                            <img
                                loading="lazy"
                                decoding="async"
                                src="<?= h($src) ?>"
                                alt="<?= h($m['title']) ?>"
                            >
                            <span class="badge badge-hot">HOT</span>
                        </div>

                        <div class="manga-info">
                            <div class="manga-title" title="<?= h($m['title']) ?>">
                                <?= h($m['title']) ?>
                            </div>
                            <div class="manga-meta">
                                <span class="manga-chapter">
                                    Lượt đọc tháng: <?= (int)$m['views_30d'] ?>
                                </span>

                                <span class="manga-tag">
                                    <?= strtoupper($m['type']) ?>
                                </span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Chưa có truyện hot.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- TRUYỆN MỚI CẬP NHẬT -->
    <section class="home-section">
        <div class="section-header">
            <h2 class="section-title section-title--new">Truyện Mới Cập Nhật</h2>
        </div>

        <div class="manga-grid">
            <?php if ($newMangas): ?>
                <?php foreach ($newMangas as $m): ?>
                    <a href="manga.php?id=<?= (int)$m['id'] ?>" class="manga-card">
                        <div class="manga-thumbnail">
                            <?php
                            $src = !empty($m['cover'])
                                ? nqt_public_url($m['cover'])
                                : (!empty($m['cover_url']) ? $m['cover_url'] : 'https://via.placeholder.com/300x450/6366F1/FFFFFF?text=New');
                            ?>
                            <img
                                loading="lazy"
                                decoding="async"
                                src="<?= h($src) ?>"
                                alt="<?= h($m['title']) ?>"
                            >
                            <span class="badge badge-new">Mới</span>
                        </div>

                        <div class="manga-info">
                            <div class="manga-title" title="<?= h($m['title']) ?>">
                                <?= h($m['title']) ?>
                            </div>
                            <div class="manga-meta">
                                <span class="manga-chapter">
                                    Cập nhật: <?= date('d/m', strtotime($m['created_at'])) ?>
                                </span>
                                <span class="manga-tag">
                                    <?= strtoupper($m['type']) ?>
                                </span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Chưa có truyện mới.</p>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php include 'partials/footer.php'; ?>
