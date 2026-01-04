<?php
// admin/chapters/delete.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

if (empty($_SESSION['admin'])) {
    header('Location: ' . admin_url('login.php'));
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . admin_url('manga/list.php'));
    exit;
}

$stmt = $pdo->prepare("SELECT id, manga_id, title, chapter_number FROM chapters WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$chapter = $stmt->fetch();

if (!$chapter) {
    header('Location: ' . admin_url('manga/list.php'));
    exit;
}

$mangaId = (int)$chapter['manga_id'];

try {
    // Xóa DB trước
    $pdo->prepare("DELETE FROM chapters WHERE id = :id")->execute([':id' => $id]);

    // Xóa folder ảnh
    $root = dirname(__DIR__, 2);
    $chapterDir = $root . '/uploads/chapters/' . $mangaId . '/' . $id;
    nqt_rrmdir($chapterDir);

    $msg = 'Đã xóa chapter #' . $id . ' (Ch. ' . (int)$chapter['chapter_number'] . ').';
    header('Location: ' . admin_url('chapters/list.php?manga_id=' . $mangaId . '&msg=' . urlencode($msg)));
    exit;

} catch (Exception $e) {
    $msg = 'Không thể xóa chapter. Vui lòng thử lại.';
    header('Location: ' . admin_url('chapters/list.php?manga_id=' . $mangaId . '&msg=' . urlencode($msg)));
    exit;
}
