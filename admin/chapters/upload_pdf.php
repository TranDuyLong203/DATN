<?php
// admin/chapters/upload_pdf.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

if (!function_exists('h')) { function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
if (!function_exists('admin_url')) {
  function admin_url(string $path=''): string { return rtrim(BASE_URL,'/') . '/admin/' . ltrim($path,'/'); }
}
if (!function_exists('nqt_ensure_dir')) {
  function nqt_ensure_dir(string $dir): void { if (!is_dir($dir)) @mkdir($dir, 0777, true); }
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
function nqt_next_page_index(string $dir): int { return count(nqt_list_image_files($dir)) + 1; }

if (empty($_SESSION['admin'])) { header('Location: ' . admin_url('login.php')); exit; }

$chapterId = (int)($_GET['id'] ?? 0);
if (!$chapterId) { header('Location: ' . admin_url('chapters/index.php')); exit; }

$st = $pdo->prepare("
  SELECT c.*, m.title AS manga_title
  FROM chapters c
  JOIN mangas m ON m.id = c.manga_id
  WHERE c.id = :id
  LIMIT 1
");
$st->execute([':id'=>$chapterId]);
$chapter = $st->fetch();
if (!$chapter) {
  header('Location: ' . admin_url('chapters/index.php?msg=' . urlencode('Không tìm thấy chapter.')));
  exit;
}

$mangaId = (int)$chapter['manga_id'];
$pageTitle = 'Upload PDF - ' . ($chapter['manga_title'] ?? '');

$root = dirname(__DIR__, 2);
$destDir = $root . '/uploads/chapters/' . $mangaId . '/' . $chapterId;
$publicDir = rtrim(BASE_URL,'/') . '/uploads/chapters/' . $mangaId . '/' . $chapterId;

$msg = $_GET['msg'] ?? '';
$errors = [];

/** Convert PDF -> JPG using Imagick (if available) */
function nqt_convert_pdf_imagick(string $pdfPath, string $destDir, int $startIndex, int $dpi = 150): int {
  $saved = 0;

  $im = new Imagick();
  // tăng chất lượng đọc PDF
  $im->setResolution($dpi, $dpi);

  // đọc toàn bộ trang
  $im->readImage($pdfPath);

  foreach ($im as $i => $page) {
    $page->setImageFormat('jpeg');
    $page->setImageCompression(Imagick::COMPRESSION_JPEG);
    $page->setImageCompressionQuality(85);

    $name = str_pad((string)$startIndex, 3, '0', STR_PAD_LEFT) . '.jpg';
    $ok = $page->writeImage($destDir . '/' . $name);
    if ($ok) { $saved++; $startIndex++; }
  }
  $im->clear();
  $im->destroy();

  return $saved;
}

/** Convert PDF -> JPG using pdftoppm command (Poppler) */
function nqt_convert_pdf_pdftoppm(string $pdfPath, string $destDir, int $startIndex, int $dpi = 150): int {
  $saved = 0;
  $tmpPrefix = sys_get_temp_dir() . '/nqt_pdf_' . uniqid() . '_out';

  // !!! DÁN ĐÚNG ĐƯỜNG DẪN where pdftoppm TRẢ VỀ !!!
  $bin = 'C:\Users\Long PC\Downloads\Release-25.12.0-0\poppler-25.12.0\Library\bin\pdftoppm.exe';

  $cmd = 'cmd /c ""' . $bin . '" -jpeg -r ' . (int)$dpi . ' "' . $pdfPath . '" "' . $tmpPrefix . '""';
  @exec($cmd, $out, $code);

  if ($code !== 0) return 0;

  $generated = glob($tmpPrefix . '-*.jpg');
  if (!$generated) return 0;

  usort($generated, fn($a,$b)=> strnatcasecmp(basename($a), basename($b)));

  foreach ($generated as $f) {
    $name = str_pad((string)$startIndex, 3, '0', STR_PAD_LEFT) . '.jpg';
    if (@rename($f, $destDir . '/' . $name)) { $saved++; $startIndex++; }
  }
  return $saved;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $replace = !empty($_POST['replace_pages']);
  $dpi = (int)($_POST['dpi'] ?? 150);
  if ($dpi < 72) $dpi = 72;
  if ($dpi > 250) $dpi = 250;

  if (empty($_FILES['pdf_file']['name'])) {
    $errors[] = 'Bạn chưa chọn file PDF.';
  } else {
    $err = $_FILES['pdf_file']['error'] ?? UPLOAD_ERR_OK;
    if ($err !== UPLOAD_ERR_OK) $errors[] = 'Upload PDF bị lỗi (code: ' . $err . ').';
    $name = $_FILES['pdf_file']['name'] ?? '';
    if (!preg_match('/\.pdf$/i', $name)) $errors[] = 'File phải là .pdf';
  }

  if (!$errors) {
    // chuẩn bị folder
    if ($replace && is_dir($destDir)) {
      // xóa ảnh cũ
      foreach (glob($destDir . '/*') as $f) @unlink($f);
    }
    nqt_ensure_dir($destDir);

    $startIndex = nqt_next_page_index($destDir);

    // lưu pdf tạm
    $tmpPdf = sys_get_temp_dir() . '/nqt_pdf_' . uniqid() . '.pdf';
    if (!move_uploaded_file($_FILES['pdf_file']['tmp_name'], $tmpPdf)) {
      $errors[] = 'Không thể lưu file PDF tạm (move_uploaded_file fail).';
    } else {
      $saved = 0;

      // 1) thử Imagick
      if (class_exists('Imagick')) {
        try {
          $saved = nqt_convert_pdf_imagick($tmpPdf, $destDir, $startIndex, $dpi);
        } catch (Exception $e) {
          // Imagick có thể thiếu Ghostscript delegate => saved = 0
          $saved = 0;
        }
      }

      // 2) nếu chưa được thì thử pdftoppm
      if ($saved === 0) {
        $saved = nqt_convert_pdf_pdftoppm($tmpPdf, $destDir, $startIndex, $dpi);
      }

      @unlink($tmpPdf);

      if ($saved <= 0) {
        $errors[] =
          "Không tách được ảnh từ PDF. Máy bạn chưa có Imagick+Ghostscript hoặc Poppler(pdftoppm).\n" .
          "Gợi ý nhanh:\n" .
          "• Cách A: cài Poppler, thêm pdftoppm vào PATH\n" .
          "• Cách B: cài Imagick extension + Ghostscript";
      } else {
        header('Location: ' . admin_url('chapters/edit.php?id=' . $chapterId . '&msg=' . urlencode("Đã tách PDF thành $saved trang.")));
        exit;
      }
    }
  }
}

$pages = nqt_list_image_files($destDir);

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/header.php';
?>

<main class="admin-main-content">
  <section class="section-block section-block--form">
    <div class="section-head-row">
      <div>
        <h2 class="section-title">Upload PDF → tách trang ảnh</h2>
        <p class="section-subtitle">
          Truyện: <b><?= h($chapter['manga_title']) ?></b> · Chapter ID <?= (int)$chapterId ?>
          · <a class="section-link" href="<?= admin_url('chapters/edit.php?id=' . $chapterId) ?>">← Quay lại sửa chapter</a>
        </p>
      </div>
    </div>

    <?php if ($msg): ?>
      <div class="alert alert-success" style="margin-top:10px;"><?= h($msg) ?></div>
    <?php endif; ?>

    <?php if ($errors): ?>
      <div class="alert alert-error" style="margin-top:10px; white-space:pre-line;">
        <?= implode("\n\n", array_map('h', $errors)) ?>
      </div>
    <?php endif; ?>

    <form method="post" class="admin-form" enctype="multipart/form-data" style="margin-top:12px;">
      <div class="form-row">
        <label class="form-label">Chọn file PDF</label>
        <input type="file" name="pdf_file" class="admin-input" accept="application/pdf,.pdf" required>
      </div>

      <div class="form-row">
        <label class="form-label">Chất lượng (DPI)</label>
        <select name="dpi" class="admin-input">
          <option value="120">120 (nhẹ)</option>
          <option value="150" selected>150 (khuyên dùng)</option>
          <option value="200">200 (nét hơn, nặng hơn)</option>
          <option value="250">250 (rất nặng)</option>
        </select>
      </div>

      <div class="form-row">
        <label style="display:flex; gap:10px; align-items:center;">
          <input type="checkbox" name="replace_pages" value="1">
          <span>Ghi đè (xóa ảnh cũ trước khi tách)</span>
        </label>
      </div>

      <div class="form-actions">
        <button class="btn btn-primary" type="submit">Tách PDF</button>
        <a class="btn btn-outline" href="<?= admin_url('chapters/edit.php?id=' . $chapterId) ?>">Hủy</a>
      </div>
    </form>

    <hr style="border:0;border-top:1px solid #1f2937;margin:16px 0;">

    <p style="margin:0 0 10px; color:#9ca3af;">
      Hiện có: <b><?= count($pages) ?></b> trang trong thư mục:
      <code>uploads/chapters/<?= (int)$mangaId ?>/<?= (int)$chapterId ?>/</code>
    </p>

    <?php if ($pages): ?>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:10px;">
        <?php foreach ($pages as $p): ?>
          <div style="border:1px solid #1f2937;border-radius:10px;overflow:hidden;background:#0b1120;">
            <div style="padding:8px;font-size:12px;color:#9ca3af;border-bottom:1px solid #1f2937;">
              <?= h($p) ?>
            </div>
            <div style="padding:8px;">
              <img src="<?= h($publicDir . '/' . $p) ?>" style="width:100%;height:160px;object-fit:cover;border-radius:8px;">
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="empty-text">Chưa có ảnh.</p>
    <?php endif; ?>

  </section>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
