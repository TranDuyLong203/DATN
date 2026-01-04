<?php
// admin/comments/delete.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

if (!function_exists('h')) {
    function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('admin_url')) {
    function admin_url(string $path=''): string {
        return rtrim(BASE_URL, '/') . '/admin/' . ltrim($path, '/');
    }
}

// check admin
if (empty($_SESSION['admin'])) {
    header('Location: ' . admin_url('login.php'));
    exit;
}

// nhận id
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . admin_url('comments/list.php?msg=' . urlencode('ID bình luận không hợp lệ.')));
    exit;
}

// lấy comment để biết redirect về đúng trang (manga_id/chapter_id nếu có)
$st = $pdo->prepare("SELECT id, manga_id, chapter_id FROM comments WHERE id = :id LIMIT 1");
$st->execute([':id' => $id]);
$cmt = $st->fetch(PDO::FETCH_ASSOC);

if (!$cmt) {
    header('Location: ' . admin_url('comments/list.php?msg=' . urlencode('Không tìm thấy bình luận.')));
    exit;
}

// xoá
try {
    $del = $pdo->prepare("DELETE FROM comments WHERE id = :id");
    $del->execute([':id' => $id]);

    // redirect về list (giữ filter nếu có)
    $back = admin_url('comments/list.php?msg=' . urlencode('Đã xoá bình luận #' . $id));

    // nếu list của bạn có filter theo manga_id/chapter_id thì giữ lại
    $qs = [];
    if (!empty($_GET['manga_id']))   $qs['manga_id']   = (int)$_GET['manga_id'];
    if (!empty($_GET['chapter_id'])) $qs['chapter_id'] = (int)$_GET['chapter_id'];

    if ($qs) {
        $back = admin_url('comments/list.php?' . http_build_query($qs) . '&msg=' . urlencode('Đã xoá bình luận #' . $id));
    }

    header('Location: ' . $back);
    exit;

} catch (Exception $e) {
    header('Location: ' . admin_url('comments/list.php?msg=' . urlencode('Không thể xoá bình luận. Vui lòng thử lại.')));
    exit;
}
