<?php
// api/comment_list.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

$chapterId = (int)($_GET['chapter_id'] ?? 0);
if ($chapterId <= 0) {
    echo json_encode(['success' => false, 'comments' => []]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT c.content, c.created_at, u.name AS user_name
    FROM comments c
    JOIN users u ON u.id = c.user_id
    WHERE c.chapter_id = :cid
    ORDER BY c.created_at DESC
    LIMIT 50
");
$stmt->execute([':cid' => $chapterId]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$comments = array_map(function ($r) {
    $name = (string)($r['user_name'] ?? '');
    $content = (string)($r['content'] ?? '');

    // chống XSS: bỏ hết tag
    $name = trim(strip_tags($name));
    $content = trim(strip_tags($content));

    return [
        'user_name'  => $name,
        'content'    => $content,
        'created_at' => date('d/m/Y H:i', strtotime((string)$r['created_at'])),
    ];
}, $rows);

echo json_encode(['success' => true, 'comments' => $comments]);
