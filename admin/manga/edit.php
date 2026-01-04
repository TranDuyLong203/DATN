<?php
// admin/manga/edit.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

if (!function_exists('h')) {
    function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('admin_url')) {
    function admin_url(string $path=''): string {
        $base = defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';
        return $base . '/admin/' . ltrim($path, '/');
    }
}
if (!function_exists('nqt_flash_set')) {
    function nqt_flash_set(string $type, string $message): void {
        $_SESSION['_flash'] = ['type'=>$type, 'message'=>$message];
    }
}

/* ========= Fallback nếu Helper.php chưa có slugify ========= */
if (!function_exists('nqt_slugify')) {
    function nqt_slugify(string $text): string {
        $text = trim($text);
        if ($text === '') return 'n-a';

        $text = mb_strtolower($text, 'UTF-8');

        $map = [
            'a' => 'áàảãạăắằẳẵặâấầẩẫậ',
            'e' => 'éèẻẽẹêếềểễệ',
            'i' => 'íìỉĩị',
            'o' => 'óòỏõọôốồổỗộơớờởỡợ',
            'u' => 'úùủũụưứừửữự',
            'y' => 'ýỳỷỹỵ',
            'd' => 'đ',
        ];
        foreach ($map as $non => $uni) {
            $text = preg_replace('/[' . $uni . ']/u', $non, $text);
        }

        $text = preg_replace('/[^a-z0-9]+/u', '-', $text);
        $text = trim($text, '-');

        return $text !== '' ? $text : 'n-a';
    }
}

if (!function_exists('nqt_unique_slug_ignore_id')) {
    function nqt_unique_slug_ignore_id(PDO $pdo, string $slug, int $ignoreId): string {
        $base = $slug ?: 'n-a';
        $slug = $base;
        $i = 1;

        while (true) {
            $st = $pdo->prepare("SELECT COUNT(*) FROM mangas WHERE slug = :slug AND id != :id");
            $st->execute(['slug' => $slug, 'id' => $ignoreId]);
            if ((int)$st->fetchColumn() === 0) return $slug;

            $i++;
            $slug = $base . '-' . $i;
        }
    }
}
/* ========================================================== */

// ====== COVER UPLOAD HELPERS ======
if (!function_exists('nqt_public_url')) {
    function nqt_public_url(string $path): string {
        $base = defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';
        return ($base !== '' ? $base . '/' : '/') . ltrim($path, '/');
    }
}
if (!function_exists('nqt_try_delete_cover')) {
    function nqt_try_delete_cover(string $coverPath): void {
        $coverPath = trim($coverPath);
        if ($coverPath === '') return;
        if (strpos($coverPath, 'uploads/covers/') !== 0) return;

        $abs  = realpath(__DIR__ . '/../../' . $coverPath);
        $root = realpath(__DIR__ . '/../../');
        if (!$abs || !$root) return;
        if (strpos($abs, $root) !== 0) return;

        if (is_file($abs)) @unlink($abs);
    }
}
if (!function_exists('nqt_save_cover_upload')) {
    function nqt_save_cover_upload(string $slugForName, array &$errors): ?string {
        if (empty($_FILES['cover_file']) || !is_array($_FILES['cover_file'])) return null;

        $f = $_FILES['cover_file'];
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;

        if (($f['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $errors[] = 'Upload ảnh bìa thất bại (error code: ' . (int)$f['error'] . ').';
            return null;
        }

        $maxSize = 5 * 1024 * 1024;
        if (!empty($f['size']) && (int)$f['size'] > $maxSize) {
            $errors[] = 'Ảnh bìa tối đa 5MB.';
            return null;
        }

        $ext = strtolower(pathinfo((string)($f['name'] ?? ''), PATHINFO_EXTENSION));
        $allow = ['jpg','jpeg','png','gif','webp'];
        if (!in_array($ext, $allow, true)) {
            $errors[] = 'Ảnh bìa chỉ hỗ trợ: JPG, JPEG, PNG, GIF, WEBP.';
            return null;
        }

        if (!empty($f['tmp_name'])) {
            $info = @getimagesize($f['tmp_name']);
            if ($info === false) {
                $errors[] = 'File upload không phải ảnh hợp lệ.';
                return null;
            }
        }

        $dir = __DIR__ . '/../../uploads/covers';
        if (!is_dir($dir)) {
            if (!@mkdir($dir, 0775, true) && !is_dir($dir)) {
                $errors[] = 'Không tạo được thư mục uploads/covers. Kiểm tra quyền ghi.';
                return null;
            }
        }

        $base = preg_replace('/[^a-z0-9\-]+/i', '-', $slugForName);
        $base = trim((string)$base, '-');
        if ($base === '') $base = 'cover';

        try { $rand = bin2hex(random_bytes(4)); }
        catch (Exception $e) { $rand = (string)mt_rand(100000, 999999); }

        $filename = $base . '-' . date('YmdHis') . '-' . $rand . '.' . $ext;
        $destAbs  = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $filename;

        if (!is_uploaded_file($f['tmp_name'])) {
            $errors[] = 'File upload không hợp lệ.';
            return null;
        }

        if (!@move_uploaded_file($f['tmp_name'], $destAbs)) {
            $errors[] = 'Không lưu được ảnh vào uploads/covers. Kiểm tra quyền ghi.';
            return null;
        }

        return 'uploads/covers/' . $filename;
    }
}

if (empty($_SESSION['admin'])) {
    header('Location: ' . admin_url('login.php'));
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    nqt_flash_set('error', 'ID không hợp lệ.');
    header('Location: ' . admin_url('manga/list.php'));
    exit;
}

// Lấy dữ liệu truyện
$stmt = $pdo->prepare("SELECT * FROM mangas WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $id]);
$manga = $stmt->fetch();

if (!$manga) {
    nqt_flash_set('error', 'Không tìm thấy truyện.');
    header('Location: ' . admin_url('manga/list.php'));
    exit;
}

$pageTitle = 'Sửa truyện #' . $id;
$errors = [];

// genres
$allGenres = [];
try {
    $allGenres = $pdo->query("SELECT id, name FROM genres ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $allGenres = [];
}

$genreIds = [];
try {
    $stG = $pdo->prepare("SELECT genre_id FROM manga_genres WHERE manga_id = :mid");
    $stG->execute(['mid' => $id]);
    $genreIds = array_map('intval', $stG->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) {
    $genreIds = [];
}

// Prefill
$title = (string)($manga['title'] ?? '');
$slug  = (string)($manga['slug'] ?? '');
$cover = (string)($manga['cover'] ?? '');
$cover_url = (string)($manga['cover_url'] ?? '');
$author = (string)($manga['author'] ?? '');
$translator_group = (string)($manga['translator_group'] ?? '');
$description = (string)($manga['description'] ?? '');
$type = (string)($manga['type'] ?? 'manga');
$status = (string)($manga['status'] ?? 'ongoing');
$is_hot = (int)($manga['is_hot'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string)($_POST['title'] ?? ''));
    $slugInput = trim((string)($_POST['slug'] ?? ''));
    $cover_url = trim((string)($_POST['cover_url'] ?? ''));
    $author = trim((string)($_POST['author'] ?? ''));
    $translator_group = trim((string)($_POST['translator_group'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $type = trim((string)($_POST['type'] ?? 'manga'));
    $status = trim((string)($_POST['status'] ?? 'ongoing'));
    $is_hot = isset($_POST['is_hot']) ? 1 : 0;

    // genres
    $genreIds = $_POST['genres'] ?? [];
    if (!is_array($genreIds)) $genreIds = [];
    $genreIds = array_map('intval', $genreIds);
    $genreIds = array_values(array_unique(array_filter($genreIds, fn($x) => $x > 0)));

    if ($allGenres) {
        $valid = [];
        foreach ($allGenres as $g) $valid[(int)$g['id']] = true;
        $genreIds = array_values(array_filter($genreIds, fn($gid) => isset($valid[$gid])));
    }

    if ($title === '') $errors[] = 'Vui lòng nhập tên truyện.';

    $slug = ($slugInput === '') ? nqt_slugify($title) : nqt_slugify($slugInput);

    $allowedTypes = ['manga', 'manhwa', 'manhua', 'novel', 'comic'];
    if (!in_array($type, $allowedTypes, true)) $type = 'manga';

    $allowedStatus = ['ongoing', 'completed', 'hiatus', 'dropped', 'draft', 'published', 'hidden'];
    if (!in_array($status, $allowedStatus, true)) $status = 'ongoing';

    if (!$errors) {
        $slug = nqt_unique_slug_ignore_id($pdo, $slug, $id);

        // ====== COVER: upload nếu có (không xóa cover cũ trước khi commit) ======
        $oldCover = (string)($manga['cover'] ?? '');
        $newUploadedCover = nqt_save_cover_upload($slug, $errors);

        $coverToDeleteAfterCommit = '';
        if ($newUploadedCover) {
            $cover = $newUploadedCover;
            $cover_url = ''; // upload từ máy thì ưu tiên local
            if ($oldCover !== '' && $oldCover !== $newUploadedCover) {
                $coverToDeleteAfterCommit = $oldCover;
            }
        } else {
            // không upload thì giữ cover cũ (trừ khi bạn muốn tự clear)
            $cover = (string)($manga['cover'] ?? '');
        }

        if (!$errors) {
            try {
                $pdo->beginTransaction();

                $upd = $pdo->prepare("
                    UPDATE mangas
                    SET title = :title,
                        slug = :slug,
                        cover = :cover,
                        cover_url = :cover_url,
                        author = :author,
                        translator_group = :translator_group,
                        description = :description,
                        type = :type,
                        status = :status,
                        is_hot = :is_hot,
                        updated_at = NOW()
                    WHERE id = :id
                    LIMIT 1
                ");
                $upd->execute([
                    'title' => $title,
                    'slug' => $slug,
                    'cover' => $cover !== '' ? $cover : null,
                    'cover_url' => $cover_url !== '' ? $cover_url : null,
                    'author' => $author !== '' ? $author : null,
                    'translator_group' => $translator_group !== '' ? $translator_group : null,
                    'description' => $description !== '' ? $description : null,
                    'type' => $type,
                    'status' => $status,
                    'is_hot' => $is_hot,
                    'id' => $id,
                ]);

                // update genres
                $pdo->prepare("DELETE FROM manga_genres WHERE manga_id = :mid")->execute(['mid' => $id]);
                if ($genreIds) {
                    $ins = $pdo->prepare("INSERT INTO manga_genres (manga_id, genre_id) VALUES (:mid, :gid)");
                    foreach ($genreIds as $gid) {
                        $ins->execute(['mid' => $id, 'gid' => (int)$gid]);
                    }
                }

                $pdo->commit();

                // commit xong mới xóa cover cũ
                if ($coverToDeleteAfterCommit !== '') {
                    nqt_try_delete_cover($coverToDeleteAfterCommit);
                }

                nqt_flash_set('success', 'Đã cập nhật truyện #' . $id);
                header('Location: ' . admin_url('manga/list.php'));
                exit;

            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();

                // nếu update fail mà vừa upload cover mới -> xóa cover mới
                if (!empty($newUploadedCover)) {
                    nqt_try_delete_cover($newUploadedCover);
                }

                $errors[] = 'Cập nhật thất bại. Vui lòng thử lại.';
            }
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
            <h2 class="section-title">Sửa truyện #<?= (int)$id ?></h2>
            <a class="section-link" href="<?= admin_url('manga/list.php') ?>">← Quay lại danh sách</a>
        </div>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <?= implode('<br>', array_map('h', $errors)) ?>
            </div>
        <?php endif; ?>

        <form method="post" class="admin-form" enctype="multipart/form-data">
            <div class="form-row">
                <label class="form-label">Tên truyện <span class="form-required">*</span></label>
                <input type="text" name="title" class="admin-input" value="<?= h($title) ?>" required>
            </div>

            <div class="form-row">
                <label class="form-label">Slug</label>
                <input type="text" name="slug" class="admin-input" value="<?= h($slug) ?>" placeholder="auto từ tên nếu để trống">
            </div>

            <!-- ✔ COVER: upload hoặc URL -->
            <div class="form-row">
                <label class="form-label">Ảnh bìa ( tải ảnh lên )</label>
                <input type="file" name="cover_file" class="admin-input" accept=".jpg,.jpeg,.png,.gif,.webp">

                <?php
                    $preview = '';
                    if ($cover_url !== '') $preview = $cover_url;
                    else if ($cover !== '') $preview = nqt_public_url($cover);
                ?>
                <?php if ($preview): ?>
                    <div style="margin-top:10px;">
                        <img src="<?= h($preview) ?>" alt="cover" style="max-width:180px;border-radius:12px;border:1px solid #1f2937;">
                    </div>
                <?php endif; ?>

                <?php if ($cover): ?>
                    <div class="form-hint" style="margin-top:6px;">
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-row">
                <label class="form-label">Hoặc Cover URL (ảnh online)</label>
                <input type="url" name="cover_url" class="admin-input" value="<?= h($cover_url) ?>" placeholder="https://...">
            </div>

            <div class="form-row">
                <label class="form-label">Tác giả</label>
                <input type="text" name="author" class="admin-input" value="<?= h($author) ?>">
            </div>

            <div class="form-row">
                <label class="form-label">Nhóm dịch</label>
                <input type="text" name="translator_group" class="admin-input" value="<?= h($translator_group) ?>">
            </div>

            <div class="form-row">
                <label class="form-label">Mô tả</label>
                <textarea name="description" class="admin-input" rows="6" placeholder="Nội dung truyện..."><?= h($description) ?></textarea>
            </div>

            <!-- ✔ THỂ LOẠI -->
            <div class="form-row">
                <label class="form-label">Thể loại</label>

                <?php if (!$allGenres): ?>
                    <div class="alert alert-error" style="margin-top:6px;">
                        Không load được danh sách thể loại (bảng <b>genres</b>). Hãy kiểm tra tên bảng/column.
                    </div>
                <?php else: ?>
                    <div style="display:flex; flex-wrap:wrap; gap:10px; padding-top:6px;">
                        <?php foreach ($allGenres as $g): ?>
                            <?php $gid = (int)$g['id']; ?>
                            <label style="display:flex; align-items:center; gap:6px; padding:6px 10px; border:1px solid #1f2937; border-radius:10px;">
                                <input type="checkbox" name="genres[]" value="<?= $gid ?>" <?= in_array($gid, $genreIds, true) ? 'checked' : '' ?>>
                                <?= h($g['name']) ?> <span style="opacity:.6;">(#<?= $gid ?>)</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-row">
                <label class="form-label">Trạng thái</label>
                <select name="status" class="admin-input">
                    <?php
                    $statuses = [
                        'ongoing' => 'Ongoing (Đang ra)',
                        'completed' => 'Completed (Hoàn thành)',
                    ];
                    foreach ($statuses as $k => $label):
                    ?>
                        <option value="<?= h($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= h($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <label class="form-label">
                    <input type="checkbox" name="is_hot" value="1" <?= $is_hot ? 'checked' : '' ?>>
                    Đánh dấu HOT
                </label>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                <a href="<?= admin_url('manga/list.php') ?>" class="btn btn-outline">Quay Lại</a>
            </div>
        </form>
    </section>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
