<?php
// comment_add.php – Xử lý bình luận bằng AJAX
require_once __DIR__ . '/config/app.php';   // trong app.php nhớ có session_start()
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/Helper.php';

header('Content-Type: application/json; charset=utf-8');

// 1. Phải đăng nhập
if (empty($_SESSION['user'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Bạn cần đăng nhập'
    ]);
    exit;
}

$user = $_SESSION['user'];
$userId = (int)$user['id'];

// 2. Chỉ chấp nhận POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Phương thức không hợp lệ'
    ]);
    exit;
}

// 3. Lấy dữ liệu
$mangaId   = (int)($_POST['manga_id'] ?? 0);
$chapterId = (int)($_POST['chapter_id'] ?? 0);
$content   = trim($_POST['content'] ?? '');

if ($mangaId <= 0 || $chapterId <= 0 || $content === '') {
    echo json_encode([
        'success' => false,
        'message' => 'Dữ liệu bình luận không hợp lệ'
    ]);
    exit;
}

try {
    // Giả sử bảng comments có cấu trúc:
    // id, manga_id, chapter_id, user_id, content, created_at
    $stmt = $pdo->prepare("
        INSERT INTO comments (manga_id, chapter_id, user_id, content, created_at)
        VALUES (:manga_id, :chapter_id, :user_id, :content, NOW())
    ");
    $stmt->execute([
        'manga_id'   => $mangaId,
        'chapter_id' => $chapterId,
        'user_id'    => $userId,
        'content'    => $content,
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Bình luận thành công!'
    ]);
} catch (Exception $e) {
    // Nếu cần debug:
    // error_log($e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Có lỗi xảy ra, vui lòng thử lại sau.'
    ]);
}
