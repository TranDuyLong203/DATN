<?php
// api/comment_add.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../core/Helper.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method không hợp lệ']);
    exit;
}

$user = $_SESSION['user'] ?? null;
if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Bạn cần đăng nhập', 'need_login' => true]);
    exit;
}

$chapterId = (int)($_POST['chapter_id'] ?? 0);
$content   = trim((string)($_POST['content'] ?? ''));

// giới hạn để tránh spam/đốt DB
if ($chapterId <= 0 || $content === '') {
    echo json_encode(['success' => false, 'message' => 'Thiếu dữ liệu']);
    exit;
}
if (mb_strlen($content, 'UTF-8') > 2000) {
    echo json_encode(['success' => false, 'message' => 'Bình luận tối đa 2000 ký tự']);
    exit;
}

// Lấy manga_id từ chapter
$stmt = $pdo->prepare("SELECT manga_id FROM chapters WHERE id = :cid LIMIT 1");
$stmt->execute([':cid' => $chapterId]);
$mangaId = (int)$stmt->fetchColumn();

if ($mangaId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Chapter không tồn tại']);
    exit;
}

$stmt = $pdo->prepare("
    INSERT INTO comments (user_id, manga_id, chapter_id, content)
    VALUES (:uid, :mid, :cid, :content)
");
$stmt->execute([
    ':uid'     => (int)$user['id'],
    ':mid'     => $mangaId,
    ':cid'     => $chapterId,
    ':content' => $content,
]);

echo json_encode(['success' => true, 'message' => 'Đã gửi bình luận.']);
