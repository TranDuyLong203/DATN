<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

$user = $_SESSION['user'] ?? null;
if (!$user) {
  http_response_code(401);
  echo json_encode(['ok' => false, 'message' => 'LOGIN_REQUIRED']);
  exit;
}

$uid = (int)$user['id'];

$mid    = (int)($_POST['manga_id'] ?? 0);
$rating = (int)($_POST['rating'] ?? 0);

if ($mid <= 0 || $rating < 1 || $rating > 5) {
  http_response_code(422);
  echo json_encode(['ok' => false, 'message' => 'INVALID_INPUT']);
  exit;
}

try {
  $pdo->beginTransaction();

  // ✅ LƯU VÀO manga_ratings (đúng theo UNIQUE (manga_id,user_id))
  $st = $pdo->prepare("
    INSERT INTO manga_ratings (manga_id, user_id, rating, created_at, updated_at)
    VALUES (:mid, :uid, :r, NOW(), NOW())
    ON DUPLICATE KEY UPDATE rating = VALUES(rating), updated_at = NOW()
  ");
  $st->execute([':mid' => $mid, ':uid' => $uid, ':r' => $rating]);

  // cập nhật luôn rating_avg / rating_count trong bảng mangas (bảng của bạn có 2 cột này)
  $st = $pdo->prepare("SELECT ROUND(AVG(rating),1) AS avg_rating, COUNT(*) AS cnt FROM manga_ratings WHERE manga_id = :mid");
  $st->execute([':mid' => $mid]);
  $row = $st->fetch(PDO::FETCH_ASSOC) ?: ['avg_rating' => 0, 'cnt' => 0];

  $up = $pdo->prepare("UPDATE mangas SET rating_avg = :avg, rating_count = :cnt, updated_at = NOW() WHERE id = :mid");
  $up->execute([
    ':avg' => (float)($row['avg_rating'] ?? 0),
    ':cnt' => (int)($row['cnt'] ?? 0),
    ':mid' => $mid
  ]);

  $pdo->commit();

  echo json_encode([
    'ok' => true,
    'user_rating' => $rating,
    'avg' => (float)($row['avg_rating'] ?? 0),
    'count' => (int)($row['cnt'] ?? 0),
  ]);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  http_response_code(500);
  echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
}
