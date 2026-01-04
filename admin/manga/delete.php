<?php
// admin/manga/delete.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

if (!function_exists('admin_url')) {
    function admin_url(string $path=''): string {
        $base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
        return $base . '/admin/' . ltrim($path, '/');
    }
}
if (!function_exists('nqt_flash_set')) {
    function nqt_flash_set(string $type, string $message): void {
        $_SESSION['_flash'] = ['type'=>$type, 'message'=>$message];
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

$stm = $pdo->prepare("SELECT title FROM mangas WHERE id = :id LIMIT 1");
$stm->execute(['id' => $id]);
$manga = $stm->fetch();

if (!$manga) {
    nqt_flash_set('error', 'Không tìm thấy truyện.');
    header('Location: ' . admin_url('manga/list.php'));
    exit;
}

try {
    $pdo->beginTransaction();

    // dọn bảng không có FK (nếu có)
    try { $pdo->prepare("DELETE FROM manga_ratings WHERE manga_id = :id")->execute(['id' => $id]); } catch (Exception $e) {}
    try { $pdo->prepare("DELETE FROM reading_history WHERE manga_id = :id")->execute(['id' => $id]); } catch (Exception $e) {}

    // xóa truyện (các bảng có FK ON DELETE CASCADE sẽ tự xóa theo)
    $pdo->prepare("DELETE FROM mangas WHERE id = :id LIMIT 1")->execute(['id' => $id]);

    $pdo->commit();

    nqt_flash_set('success', 'Đã xoá truyện: ' . ($manga['title'] ?? ('#'.$id)));
    header('Location: ' . admin_url('manga/list.php'));
    exit;

} catch (Exception $e) {
    try { $pdo->rollBack(); } catch (Exception $e2) {}
    nqt_flash_set('error', 'Xoá truyện thất bại, vui lòng thử lại.');
    header('Location: ' . admin_url('manga/list.php'));
    exit;
}
