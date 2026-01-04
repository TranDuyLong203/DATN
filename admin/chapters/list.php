<?php
// admin/chapters/list.php  (NEW: list chapters of a manga)
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

if (!function_exists('h')) {
    function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('admin_url')) {
    function admin_url(string $path=''): string { return rtrim(BASE_URL,'/') . '/admin/' . ltrim($path,'/'); }
}
if (!function_exists('nqt_list_image_files')) {
    function nqt_list_image_files(string $dir): array {
        if (!is_dir($dir)) return [];
        $files = glob($dir . '/*.{jpg,jpeg,png,webp,gif,JPG,JPEG,PNG,WEBP,GIF}', GLOB_BRACE);
        if (!$files) return [];
        usort($files, fn($a,$b)=> strnatcasecmp(basename($a), basename($b)));
        return array_map('basename', $files);
    }
}
function nqt_has_col(PDO $pdo, string $table, string $col): bool {
    static $cache = [];
    if (!isset($cache[$table])) {
        $cols = [];
        try {
            $st = $pdo->query("SHOW COLUMNS FROM `$table`");
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $cols[$r['Field']] = true;
        } catch (Exception $e) {}
        $cache[$table] = $cols;
    }
    return isset($cache[$table][$col]);
}

if (empty($_SESSION['admin'])) {
    header('Location: ' . admin_url('login.php'));
    exit;
}

$mangaId = (int)($_GET['manga_id'] ?? 0);
if ($mangaId <= 0) {
    header('Location: ' . admin_url('chapters/index.php?msg=' . urlencode('Vui lòng chọn truyện.')));
    exit;
}

$pageTitle = 'Quản lý chapters';
$msg = $_GET['msg'] ?? '';

$hasPublished = nqt_has_col($pdo, 'chapters', 'is_published');
$hasVip       = nqt_has_col($pdo, 'chapters', 'is_vip');
$hasPrice     = nqt_has_col($pdo, 'chapters', 'price');

$stM = $pdo->prepare("SELECT id, title FROM mangas WHERE id=:id LIMIT 1");
$stM->execute([':id'=>$mangaId]);
$manga = $stM->fetch();
if (!$manga) {
    header('Location: ' . admin_url('chapters/index.php?msg=' . urlencode('Không tìm thấy truyện.')));
    exit;
}

$select = "id, manga_id, chapter_number, title, created_at";
if ($hasPublished) $select .= ", is_published";
if ($hasVip)       $select .= ", is_vip";
if ($hasPrice)     $select .= ", price";

$st = $pdo->prepare("
    SELECT $select
    FROM chapters
    WHERE manga_id = :mid
    ORDER BY chapter_number DESC, created_at DESC
");
$st->execute([':mid'=>$mangaId]);
$chapters = $st->fetchAll();

$root = dirname(__DIR__, 2); // project root

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/header.php';
?>

<main class="admin-main-content">
    <section class="section-block">
        <div class="section-head-row">
            <div>
                <h2 class="section-title">Chapters - <?= h($manga['title']) ?></h2>
                <p class="section-subtitle">
                    Manga ID <?= (int)$mangaId ?> · Tổng <?= count($chapters) ?> chapter(s)
                </p>
            </div>

            <div style="display:flex; gap:10px; align-items:center;">
                <a class="btn btn-outline" href="<?= admin_url('chapters/index.php') ?>">← Danh sách truyện</a>
                <a class="btn btn-primary" href="<?= admin_url('chapters/create.php?manga_id=' . (int)$mangaId) ?>">+ Thêm chapter</a>
            </div>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-success" style="margin-top:10px;"><?= h($msg) ?></div>
        <?php endif; ?>

        <?php if ($chapters): ?>
            <table class="admin-table" style="margin-top:12px;">
                <thead>
                <tr>
                    <th width="70">ID</th>
                    <th width="90">Chap</th>
                    <th>Tiêu đề</th>
                    <th width="120">Hiển thị</th>
                    <th width="90">VIP</th>
                    <th width="100">Giá</th>
                    <th width="100">Số trang</th>
                    <th width="180">Ngày tạo</th>
                    <th width="170">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($chapters as $c): ?>
                    <?php
                        $cid = (int)$c['id'];
                        $dir = $root . '/uploads/chapters/' . $mangaId . '/' . $cid;
                        $pageCount = count(nqt_list_image_files($dir));

                        $pub = $hasPublished ? (int)($c['is_published'] ?? 0) : null;
                        $vip = $hasVip ? (int)($c['is_vip'] ?? 0) : null;
                        $price = $hasPrice ? (int)($c['price'] ?? 0) : null;

                        $pubClass = ($pub === 1) ? 'badge--success' : 'badge--pending';
                        $vipClass = ($vip === 1) ? 'badge--danger' : 'badge--pending';
                    ?>
                    <tr>
                        <td>#<?= $cid ?></td>
                        <td class="mono">Ch. <?= (int)$c['chapter_number'] ?></td>
                        <td><?= h($c['title']) ?></td>

                        <td>
                            <?php if ($hasPublished): ?>
                                <span class="badge <?= $pubClass ?>"><?= $pub ? 'published' : 'hidden' ?></span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if ($hasVip): ?>
                                <span class="badge <?= $vipClass ?>"><?= $vip ? 'vip' : 'free' ?></span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>

                        <td class="mono">
                            <?= $hasPrice ? number_format($price, 0, ',', '.') : '-' ?>
                        </td>

                        <td class="mono"><?= $pageCount ?></td>

                        <td><?= $c['created_at'] ? date('d/m/Y H:i', strtotime($c['created_at'])) : '-' ?></td>

                        <td>
                            <a class="table-action-link" href="<?= admin_url('chapters/edit.php?id=' . $cid) ?>">Sửa</a>
                            <span class="table-action-sep">·</span>
                            <a class="table-action-link table-action-link--danger"
                               href="<?= admin_url('chapters/delete.php?id=' . $cid) ?>"
                               onclick="return confirm('Xóa chapter #<?= $cid ?> ? (xóa cả ảnh)');">
                                Xóa
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty-text" style="margin-top:12px;">Truyện này chưa có chapter nào.</p>
        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
