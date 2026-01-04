<?php
// admin/chapters/create.php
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
/* ===== end fallback ===== */

if (empty($_SESSION['admin'])) {
    header('Location: ' . admin_url('login.php'));
    exit;
}

/* ===== Detect cột để chạy được dù DB thiếu vài cột ===== */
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

/* ===== Upload helpers (PDF/ZIP/IMAGES) ===== */
function nqt_is_image_file(string $filename): bool {
    return (bool)preg_match('/\.(jpe?g|png|webp|gif)$/i', $filename);
}
function nqt_next_page_index(string $dir): int {
    return count(nqt_list_image_files($dir)) + 1;
}
function nqt_pdftoppm_bin(): string {
    // Bạn nên define trong config/app.php: define('POPPLER_PDFTOPPM', 'C:\\...\\pdftoppm.exe');
    if (defined('POPPLER_PDFTOPPM') && POPPLER_PDFTOPPM) return POPPLER_PDFTOPPM;
    $env = getenv('POPPLER_PDFTOPPM');
    if ($env) return $env;
    return 'pdftoppm';
}

/** Convert PDF -> JPG bằng pdftoppm */
function nqt_convert_pdf_pdftoppm(string $pdfPath, string $destDir, int $startIndex, int $dpi = 150): array {
    $bin = nqt_pdftoppm_bin();

    if ($bin !== 'pdftoppm' && !is_file($bin)) {
        return ['ok'=>false, 'error'=>'Không tìm thấy pdftoppm.exe. Hãy set POPPLER_PDFTOPPM trong config/app.php'];
    }

    $tmpPrefix = sys_get_temp_dir() . '/nqt_pdf_' . uniqid() . '_out';

    $binQ = str_replace('"', '\"', $bin);
    $pdfQ = str_replace('"', '\"', $pdfPath);
    $preQ = str_replace('"', '\"', $tmpPrefix);

    $cmd = 'cmd /c ""' . $binQ . '" -jpeg -r ' . (int)$dpi . ' "' . $pdfQ . '" "' . $preQ . '""';

    $out = [];
    $code = 0;
    @exec($cmd . ' 2>&1', $out, $code);

    if ($code !== 0) {
        return ['ok'=>false, 'error'=>"Convert PDF thất bại:\n" . implode("\n", $out)];
    }

    $generated = glob($tmpPrefix . '-*.jpg');
    if (!$generated) return ['ok'=>false, 'error'=>'Không tạo được ảnh từ PDF (glob rỗng).'];

    usort($generated, fn($a,$b)=> strnatcasecmp(basename($a), basename($b)));

    $saved = 0;
    foreach ($generated as $f) {
        $name = str_pad((string)$startIndex, 3, '0', STR_PAD_LEFT) . '.jpg';
        if (@rename($f, $destDir . '/' . $name)) { $saved++; $startIndex++; }
        else { @unlink($f); }
    }

    return ['ok'=>true, 'count'=>$saved];
}

/**
 * Upload vào uploads/chapters/{manga}/{chapter}/
 * Ưu tiên: PDF > ZIP > IMAGES
 */
function nqt_save_uploaded_pages(int $mangaId, int $chapterId, bool $replace, int $dpi = 150): array {
    $root = dirname(__DIR__, 2);
    $dest = $root . '/uploads/chapters/' . $mangaId . '/' . $chapterId;

    if ($replace) nqt_rrmdir($dest);
    nqt_ensure_dir($dest);

    $startIndex = nqt_next_page_index($dest);

    // PDF
    if (!empty($_FILES['pdf_file']['name']) && ($_FILES['pdf_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (($_FILES['pdf_file']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return ['ok'=>false,'count'=>0,'error'=>'Upload file PDF bị lỗi.'];
        }
        $res = nqt_convert_pdf_pdftoppm($_FILES['pdf_file']['tmp_name'], $dest, $startIndex, $dpi);
        if (!$res['ok']) return ['ok'=>false,'count'=>0,'error'=>$res['error'] ?? 'Convert PDF lỗi'];
        return ['ok'=>true,'count'=>(int)($res['count'] ?? 0)];
    }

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

        $saved = 0;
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
/* ===== end upload helpers ===== */

/* ===== Manga ===== */
$mangaId = (int)($_GET['manga_id'] ?? 0);
if (!$mangaId) { header('Location: ' . admin_url('manga/list.php')); exit; }

$stmtM = $pdo->prepare("SELECT id, title FROM mangas WHERE id = :id LIMIT 1");
$stmtM->execute([':id'=>$mangaId]);
$manga = $stmtM->fetch();
if (!$manga) { header('Location: ' . admin_url('manga/list.php')); exit; }

// next chap
$nextChap = 1;
try {
    $stMax = $pdo->prepare("SELECT MAX(chapter_number) FROM chapters WHERE manga_id = :mid");
    $stMax->execute([':mid'=>$mangaId]);
    $nextChap = (int)$stMax->fetchColumn() + 1;
    if ($nextChap < 1) $nextChap = 1;
} catch (Exception $e) { $nextChap = 1; }

$pageTitle = 'Thêm chapter - ' . ($manga['title'] ?? '');
$errors = [];

$chapter_number = $nextChap;
$title = '';
$is_published = 1;
$is_vip = 0;
$price = 0;
$scheduled_at = '';
$replace_pages = true;
$dpi = 150;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $next = $_POST['next'] ?? 'save'; // save | pdf_page

    $chapter_number = (int)($_POST['chapter_number'] ?? 0);
    $title          = trim((string)($_POST['title'] ?? ''));
    $replace_pages  = !empty($_POST['replace_pages']);
    $dpi            = (int)($_POST['dpi'] ?? 150);
    if ($dpi < 72) $dpi = 72;
    if ($dpi > 250) $dpi = 250;

    $is_published = $hasPublished ? (!empty($_POST['is_published']) ? 1 : 0) : 0;
    $is_vip       = $hasVip ? (!empty($_POST['is_vip']) ? 1 : 0) : 0;
    $price        = $hasPrice ? max((int)($_POST['price'] ?? 0), 0) : 0;
    $scheduled_at = $hasSched ? trim((string)($_POST['scheduled_at'] ?? '')) : '';

    if ($chapter_number <= 0) $errors[] = 'Vui lòng nhập số chapter hợp lệ.';
    if ($title === '') $title = 'Chapter ' . $chapter_number;
    if ($hasVip && $is_vip && $hasPrice && $price <= 0) $price = 100;

    // trùng chap
    if (!$errors) {
        $stDup = $pdo->prepare("SELECT COUNT(*) FROM chapters WHERE manga_id=:mid AND chapter_number=:num");
        $stDup->execute([':mid'=>$mangaId, ':num'=>$chapter_number]);
        if ((int)$stDup->fetchColumn() > 0) $errors[] = 'Chapter number đã tồn tại trong truyện này.';
    }

    if (!$errors) {
        try {
            // insert dynamic theo cột
            $cols = ['manga_id','chapter_number','title','created_at','updated_at'];
            $vals = [':mid',':num',':title','NOW()','NOW()'];
            $params = [':mid'=>$mangaId, ':num'=>$chapter_number, ':title'=>$title];

            if ($hasPublished) { $cols[]='is_published'; $vals[]=':pub'; $params[':pub']=$is_published; }
            if ($hasVip)       { $cols[]='is_vip';       $vals[]=':vip'; $params[':vip']=$is_vip; }
            if ($hasPrice)     { $cols[]='price';        $vals[]=':price'; $params[':price']=$price; }
            if ($hasSched) {
                $cols[]='scheduled_at';
                $vals[]=':sched';
                $params[':sched'] = ($scheduled_at !== '' ? (str_replace('T',' ', $scheduled_at) . ':00') : null);
            }

            $sql = "INSERT INTO chapters (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ")";
            $pdo->prepare($sql)->execute($params);

            $chapterId = (int)$pdo->lastInsertId();

            // Nếu bấm nút "Tạo & sang trang Upload PDF"
            if ($next === 'pdf_page') {
                header('Location: ' . admin_url('chapters/upload_pdf.php?id=' . $chapterId));
                exit;
            }

            // Upload ngay trong create (PDF/ZIP/IMAGES)
            $upload = nqt_save_uploaded_pages($mangaId, $chapterId, $replace_pages, $dpi);
            if (!$upload['ok']) {
                // xóa chapter + folder nếu upload fail
                $pdo->prepare("DELETE FROM chapters WHERE id=:id")->execute([':id'=>$chapterId]);
                $root = dirname(__DIR__, 2);
                nqt_rrmdir($root . '/uploads/chapters/' . $mangaId . '/' . $chapterId);
                $errors[] = $upload['error'] ?? 'Upload lỗi.';
            } else {
                $count = (int)($upload['count'] ?? 0);
                $msg = 'Đã tạo chapter.' . ($count ? (' (đã lưu ' . $count . ' trang)') : '');
                // redirect về edit để xem preview giống edit.php
                header('Location: ' . admin_url('chapters/edit.php?id=' . $chapterId . '&msg=' . urlencode($msg)));
                exit;
            }

        } catch (Exception $e) {
            $errors[] = 'Không thể tạo chapter. Vui lòng thử lại.';
        }
    }
}

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/header.php';
?>

<main class="admin-main-content">
    <section class="section-block section-block--form">
        <div class="section-head-row">
            <div>
                <h2 class="section-title">Thêm chapter</h2>
                <p class="section-subtitle">
                    Truyện: <strong><?= h($manga['title']) ?></strong>
                    · <a class="section-link" href="<?= admin_url('chapters/list.php?manga_id=' . (int)$mangaId) ?>">← Quay về chapters của truyện</a>
                </p>
            </div>
        </div>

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
                <input type="text" name="title" class="admin-input" value="<?= h($title) ?>" placeholder="VD: Trận chiến bắt đầu...">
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

            <?php if ($hasSched): ?>
            <div class="form-row">
                <label class="form-label">Hẹn giờ (tuỳ chọn)</label>
                <input type="datetime-local" name="scheduled_at" class="admin-input" value="<?= h($scheduled_at) ?>">
            </div>
            <?php endif; ?>

            <hr style="border:0;border-top:1px solid #1f2937;margin:16px 0;">

            <h3 style="margin:0 0 8px; font-size:16px;">Nội dung chapter</h3>

            <div class="form-row">
                <label class="form-label">Chất lượng PDF → ảnh</label>
                <select name="dpi" class="admin-input">
                    <option value="120" <?= $dpi==120?'selected':'' ?>>120</option>
                    <option value="150" <?= $dpi==150?'selected':'' ?>>150</option>
                    <option value="200" <?= $dpi==200?'selected':'' ?>>200</option>
                    <option value="250" <?= $dpi==250?'selected':'' ?>>250</option>
                </select>
            </div>
            <div class="form-actions" style="display:flex; gap:10px; flex-wrap:wrap;">
                <button type="submit" name="next" value="pdf_page" class="btn btn-outline">Upload PDF</button>
            </div>
            <div class="form-row">
                <label class="form-label">Hoặc upload nhiều ảnh</label>
                <input type="file" name="images[]" class="admin-input" multiple accept="image/*">
            </div>

            <div class="form-row">
                <label style="display:flex; gap:10px; align-items:center;">
                    <input type="checkbox" name="replace_pages" value="1" <?= $replace_pages ? 'checked' : '' ?>>
                    <span>Ghi đè (nếu đã có ảnh)</span>
                </label>
            </div>

            <div class="form-actions" style="display:flex; gap:10px; flex-wrap:wrap;">
                <button type="submit" name="next" value="save" class="btn btn-primary">Tạo</button>
                <a href="<?= admin_url('chapters/list.php?manga_id=' . (int)$mangaId) ?>" class="btn btn-outline">Quay Lại</a>
            </div>

        </form>
    </section>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
