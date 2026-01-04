<?php
// api/follow_toggle.php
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

$mangaId = (int)($_POST['manga_id'] ?? 0);
if ($mangaId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Thiếu manga_id']);
    exit;
}

$userId = (int)$user['id'];

// Đã theo dõi chưa?
$stmt = $pdo->prepare("SELECT 1 FROM follows WHERE user_id = :uid AND manga_id = :mid LIMIT 1");
$stmt->execute([':uid' => $userId, ':mid' => $mangaId]);
$exists = (bool)$stmt->fetchColumn();

if ($exists) {
    $del = $pdo->prepare("DELETE FROM follows WHERE user_id = :uid AND manga_id = :mid");
    $del->execute([':uid' => $userId, ':mid' => $mangaId]);
    echo json_encode(['success' => true, 'followed' => false]);
} else {
    $ins = $pdo->prepare("INSERT INTO follows (user_id, manga_id, created_at) VALUES (:uid, :mid, NOW())");
    $ins->execute([':uid' => $userId, ':mid' => $mangaId]);
    echo json_encode(['success' => true, 'followed' => true]);
}
