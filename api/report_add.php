<?php
// api/report_add.php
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
$type      = trim((string)($_POST['type'] ?? ''));
$message   = trim((string)($_POST['message'] ?? ''));

if ($chapterId <= 0 || $type === '' || $message === '') {
    echo json_encode(['success' => false, 'message' => 'Thiếu dữ liệu']);
    exit;
}
if (mb_strlen($type, 'UTF-8') > 100) {
    echo json_encode(['success' => false, 'message' => 'Loại lỗi quá dài']);
    exit;
}
if (mb_strlen($message, 'UTF-8') > 2000) {
    echo json_encode(['success' => false, 'message' => 'Mô tả tối đa 2000 ký tự']);
    exit;
}

$stmt = $pdo->prepare("
    INSERT INTO reports (user_id, chapter_id, type, message)
    VALUES (:uid, :cid, :type, :msg)
");
$stmt->execute([
    ':uid'  => (int)$user['id'],
    ':cid'  => $chapterId,
    ':type' => $type,
    ':msg'  => $message,
]);

echo json_encode(['success' => true]);
