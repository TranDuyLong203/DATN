<?php
// admin/chapters/edit.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

/* ===== Fallback nếu dự án thiếu helper ===== */
if (!function_exists('h')) {
    function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('admin_url')) {
    function admin_url(string $path=''): string {
        return rtrim(BASE_URL, '/') . '/admin/' . ltrim($path, '/');
    }
}
if (!function_exists('nqt_ensure_dir')) {
    function nqt_ensure_dir(string $dir): void { if (!is_dir($dir)) @mkdir($dir, 0777, true); }
}
if (!function_exists('nqt_rrmdir')) {
    function nqt_rrmdir(string $dir): void {
        if (!is_dir($dir)) return;
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $f) { $f->isDir() ? @rmdir($f->getRealPath()) : @unlink($f->getRealPath()); }
        @rmdir($dir);
    }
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
function nqt_is_image_file(string $filename): bool {
    return (bool)preg_match('/\.(jpe?g|png|webp|gif)$/i', $filename);
}
function nqt_next_page_index(string $dir): int {
    return count(nqt_list_image_files($dir)) + 1;
}

/**
 * Upload ảnh/zip vào uploads/chapters/{manga_id}/{chapter_id}/
 * @return array{ok:bool, count:int, error?:string}
 */
function nqt_save_uploaded_pages(int $mangaId, int $chapterId, bool $replace): array {
    $root = dirname(__DIR__, 2);
    $dest = $root . '/uploads/chapters/' . $mangaId . '/' . $chapterId;

    if ($replace) nqt_rrmdir($dest);
    nqt_ensure_dir($dest);

    $startIndex = nqt_next_page_index($dest);
    $saved = 0;

    // ZIP
    if (!empty($_FILES['zip_file']['name']) && ($_FILES['zip_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (!class_exists('ZipArchive')) return ['ok'=>false,'count'=>0,'error'=>'PHP chưa bật ZipArchive (extension zip).'];
        if (($_FILES['zip_file']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) return ['ok'=>false,'count'=>0,'error'=>'Upload file zip bị lỗi.'];

        $tmpZip = $_FILES['zip_file']['tmp_name'];
        $tmpDir = sys_get_temp_dir() . '/nqt_zip_' . uniqid();
        nqt_ensure_dir($tmpDir);

        $zip = new ZipArchive();
        if ($zip->open($tmpZip) !== true) { nqt_rrmdir($tmpDir); return ['ok'=>false,'count'=>0,'error'=>'Không mở được file zip.']; }
        $zip->extractTo($tmpDir);
        $zip->close();

        $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmpDir, FilesystemIterator::SKIP_DOTS));
        $paths = [];
        foreach ($rii as $f) {
            if ($f->isFile() && nqt_is_image_file($f->getFilename())) $paths[] = $f->getPathname();
        }
        if (!$paths) { nqt_rrmdir($tmpDir); return ['ok'=>false,'count'=>0,'error'=>'Trong zip không có ảnh (.jpg/.png/.webp/.gif).']; }

        sort($paths, SORT_NATURAL | SORT_FLAG_CASE);
        foreach ($paths as $p) {
            $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
            $name = str_pad((string)$startIndex, 3, '0', STR_PAD_LEFT) . '.' . $ext;
            if (@copy($p, $dest . '/' . $name)) { $saved++; $startIndex++; }
        }
        nqt_rrmdir($tmpDir);

        return ['ok'=>true,'count'=>$saved];
    }

    // IMAGES
if (isset($_FILES['images']) && is_array($_FILES['images']['name'] ?? null)) {
    $names = $_FILES['images']['name'];
    $tmps  = $_FILES['images']['tmp_name'];
    $errs  = $_FILES['images']['error'];

    // ✔ Nếu user KHÔNG chọn file nào => coi như không upload
    $hasAny = false;
    foreach ($names as $i => $n) {
        $err = $errs[$i] ?? UPLOAD_ERR_NO_FILE;
        if ($err !== UPLOAD_ERR_NO_FILE && trim((string)$n) !== '') {
            $hasAny = true;
            break;
        }
    }
    if (!$hasAny) {
        return ['ok' => true, 'count' => 0];
    }

    // có chọn file => xử lý bình thường
    $idx = [];
    foreach ($names as $i => $n) {
        $err = $errs[$i] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_NO_FILE) continue;
        $idx[] = $i;
    }

    usort($idx, fn($a, $b) => strnatcasecmp($names[$a], $names[$b]));

    $saved = 0;
    foreach ($idx as $i) {
        if (($errs[$i] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) continue;
        if (!nqt_is_image_file($names[$i])) continue;

        $ext = strtolower(pathinfo($names[$i], PATHINFO_EXTENSION));
        $newName = str_pad((string)$startIndex, 3, '0', STR_PAD_LEFT) . '.' . $ext;

        if (is_uploaded_file($tmps[$i]) && @move_uploaded_file($tmps[$i], $dest . '/' . $newName)) {
            $saved++;
            $startIndex++;
        }
    }

    if ($saved === 0) {
        return ['ok' => false, 'count' => 0, 'error' => 'Bạn đã chọn file nhưng không có ảnh hợp lệ (hoặc file quá lớn / lỗi upload).'];
    }

    return ['ok' => true, 'count' => $saved];
}

    return ['ok'=>true,'count'=>0];
}
/* ===== end helpers ===== */

if (empty($_SESSION['admin'])) {
    header('Location: ' . admin_url('login.php'));
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . admin_url('chapters/index.php'));
    exit;
}

// Detect cột để chạy được dù DB thiếu vài cột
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

$hasPublished = nqt_has_col($pdo, 'chapters', 'is_published');
$hasVip       = nqt_has_col($pdo, 'chapters', 'is_vip');
$hasPrice     = nqt_has_col($pdo, 'chapters', 'price');
$hasSched     = nqt_has_col($pdo, 'chapters', 'scheduled_at');

// Lấy chapter + manga
$sql = "
    SELECT c.*, m.title AS manga_title
    FROM chapters c
    JOIN mangas m ON m.id = c.manga_id
    WHERE c.id = :id
    LIMIT 1
";
$st = $pdo->prepare($sql);
$st->execute([':id'=>$id]);
$chapter = $st->fetch();

if (!$chapter) {
    header('Location: ' . admin_url('chapters/index.php?msg=' . urlencode('Không tìm thấy chapter.')));
    exit;
}

$mangaId = (int)$chapter['manga_id'];
$pageTitle = 'Sửa chapter - ' . ($chapter['manga_title'] ?? '');
$msg = $_GET['msg'] ?? '';
$errors = [];

// form values
$chapter_number = (int)($chapter['chapter_number'] ?? 1);
$title = (string)($chapter['title'] ?? '');
$is_published = $hasPublished ? (int)($chapter['is_published'] ?? 0) : 0;
$is_vip = $hasVip ? (int)($chapter['is_vip'] ?? 0) : 0;
$price = $hasPrice ? (int)($chapter['price'] ?? 0) : 0;

$scheduled_at = '';
if ($hasSched && !empty($chapter['scheduled_at'])) {
    // datetime-local format: YYYY-MM-DDTHH:MM
    $scheduled_at = date('Y-m-d\TH:i', strtotime($chapter['scheduled_at']));
}

$replace_pages = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $chapter_number = (int)($_POST['chapter_number'] ?? 0);
    $title = trim((string)($_POST['title'] ?? ''));
    $replace_pages = !empty($_POST['replace_pages']);

    $is_published = $hasPublished ? (!empty($_POST['is_published']) ? 1 : 0) : 0;
    $is_vip       = $hasVip ? (!empty($_POST['is_vip']) ? 1 : 0) : 0;
    $price        = $hasPrice ? max((int)($_POST['price'] ?? 0), 0) : 0;
    $scheduled_at = $hasSched ? trim((string)($_POST['scheduled_at'] ?? '')) : '';

    if ($chapter_number <= 0) $errors[] = 'Chapter number không hợp lệ.';
    if ($title === '') $title = 'Chapter ' . $chapter_number;

    // check trùng chapter_number trong cùng manga (trừ chính nó)
    $stDup = $pdo->prepare("SELECT COUNT(*) FROM chapters WHERE manga_id=:mid AND chapter_number=:num AND id<>:id");
    $stDup->execute([':mid'=>$mangaId, ':num'=>$chapter_number, ':id'=>$id]);
    if ((int)$stDup->fetchColumn() > 0) $errors[] = 'Chapter number đã tồn tại trong truyện này.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $sets = ["chapter_number=:num", "title=:title", "updated_at=NOW()"];
            $params = [':num'=>$chapter_number, ':title'=>$title, ':id'=>$id];

            if ($hasPublished) { $sets[] = "is_published=:pub"; $params[':pub'] = $is_published; }
            if ($hasVip)       { $sets[] = "is_vip=:vip"; $params[':vip'] = $is_vip; }
            if ($hasPrice)     { $sets[] = "price=:price"; $params[':price'] = $price; }
            if ($hasSched) {
                $sets[] = "scheduled_at=:sched";
                $params[':sched'] = ($scheduled_at !== '' ? (str_replace('T',' ', $scheduled_at) . ':00') : null);
            }

            $pdo->prepare("UPDATE chapters SET " . implode(',', $sets) . " WHERE id=:id")->execute($params);

            $pdo->commit();

            // Upload pages (nếu có)
            $upload = nqt_save_uploaded_pages($mangaId, $id, $replace_pages);
            if (!$upload['ok']) {
                $errors[] = $upload['error'] ?? 'Upload lỗi.';
            } else {
                $count = (int)$upload['count'];
                $msgOk = 'Đã lưu chapter.' . ($count ? (' (upload thêm ' . $count . ' ảnh)') : '');
                header('Location: ' . admin_url('chapters/edit.php?id=' . $id . '&msg=' . urlencode($msgOk)));
                exit;
            }

        } catch (Exception $e) {
            try { $pdo->rollBack(); } catch (Exception $e2) {}
            $errors[] = 'Không thể lưu chapter. Vui lòng thử lại.';
        }
    }
}

// pages preview
$root = dirname(__DIR__, 2);
$dir = $root . '/uploads/chapters/' . $mangaId . '/' . $id;
$pages = nqt_list_image_files($dir);
$publicBase = rtrim(BASE_URL, '/') . '/uploads/chapters/' . $mangaId . '/' . $id;

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/header.php';
?>

<main class="admin-main-content">
    <section class="section-block section-block--form">
        <div class="section-head-row">
            <div>
                <h2 class="section-title">Sửa chapter - <?= h($chapter['manga_title']) ?></h2>
                <p class="section-subtitle">
                    Manga ID <?= (int)$mangaId ?> · Chapter ID <?= (int)$id ?>
                    · <a class="section-link" href="<?= admin_url('chapters/list.php?manga_id=' . $mangaId) ?>">← Quay về chapters của truyện</a>
                </p>
            </div>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-success" style="margin-top:10px;"><?= h($msg) ?></div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="alert alert-error" style="margin-top:10px;">
                <?= implode('<br>', array_map('h', $errors)) ?>
            </div>
        <?php endif; ?>

        <form method="post" class="admin-form" enctype="multipart/form-data" style="margin-top:12px;">
            <div class="form-row">
                <label class="form-label">Chapter number</label>
                <input type="number" min="1" name="chapter_number" class="admin-input" value="<?= (int)$chapter_number ?>" required>
            </div>

            <div class="form-row">
                <label class="form-label">Tiêu đề</label>
                <input type="text" name="title" class="admin-input" value="<?= h($title) ?>">
            </div>

            <?php if ($hasPublished): ?>
            <div class="form-row">
                <label class="form-label">Hiển thị</label>
                <label style="display:flex; gap:10px; align-items:center;">
                    <input type="checkbox" name="is_published" value="1" <?= $is_published ? 'checked' : '' ?>>
                    <span>Published</span>
                </label>
            </div>
            <?php endif; ?>

            <?php if ($hasVip): ?>
            <div class="form-row">
                <label class="form-label">VIP</label>
                <label style="display:flex; gap:10px; align-items:center;">
                    <input type="checkbox" name="is_vip" value="1" <?= $is_vip ? 'checked' : '' ?>>
                    <span>VIP chapter</span>
                </label>
            </div>
            <?php endif; ?>

            <?php if ($hasPrice): ?>
            <div class="form-row">
                <label class="form-label">Giá (xu)</label>
                <input type="number" min="0" name="price" class="admin-input" value="<?= (int)$price ?>">
            </div>
            <?php endif; ?>
            <hr style="border:0;border-top:1px solid #1f2937;margin:16px 0;">

            <h3 style="margin:0 0 8px; font-size:16px;">Ảnh của chapter</h3>
            <p style="margin:0 0 12px; color:#9ca3af; font-size:13px;">
                Thư mục: <code>uploads/chapters/<?= (int)$mangaId ?>/<?= (int)$id ?>/</code>
                · Hiện có: <strong><?= count($pages) ?></strong> trang
            </p>
            <div class="form-actions" style="margin-top:16px;">
                <a href="<?= admin_url('chapters/upload_pdf.php?id=' . (int)$id) ?>" class="btn btn-outline">Upload PDF</a>
            </div>
            <div class="form-row">
                <label class="form-label">Upload thêm ảnh</label>
                <input type="file" name="images[]" class="admin-input" multiple accept="image/*">
            </div>
            <div class="form-row">
                <label style="display:flex; gap:10px; align-items:center;">
                    <input type="checkbox" name="replace_pages" value="1" <?= $replace_pages ? 'checked' : '' ?>>
                    <span>Ghi đè (xóa ảnh cũ trước khi lưu)</span>
                </label>
            </div>

            <?php if ($pages): ?>
                <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(140px,1fr)); gap:10px; margin-top:10px;">
                    <?php foreach ($pages as $p): ?>
                        <div style="border:1px solid #1f2937; border-radius:10px; overflow:hidden; background:#0b1120;">
                            <div style="padding:8px; font-size:12px; color:#9ca3af; border-bottom:1px solid #1f2937;">
                                <?= h($p) ?>
                            </div>
                            <div style="padding:8px;">
                                <img src="<?= h($publicBase . '/' . $p) ?>" style="width:100%; height:160px; object-fit:cover; border-radius:8px;">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-text" style="margin-top:10px;">Chưa có ảnh cho chapter này.</p>
            <?php endif; ?>

            <div class="form-actions" style="margin-top:16px;">
                <button type="submit" class="btn btn-primary">Lưu</button>
                <a href="<?= admin_url('chapters/list.php?manga_id=' . $mangaId) ?>" class="btn btn-outline">Quay lại</a>
            </div>
        </form>
    </section>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
