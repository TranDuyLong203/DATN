<?php
// api/search_suggest.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
// core/Helper.php không cần thiết ở đây

header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');

if ($q === '' || mb_strlen($q, 'UTF-8') < 1) {
    echo json_encode([]);
    exit;
}

$prefix = $q . '%';

$stmt = $pdo->prepare(
    'SELECT id, title, cover_url
     FROM mangas
     WHERE title LIKE :prefix
     ORDER BY views_total DESC
     LIMIT 8'
);
$stmt->execute(['prefix' => $prefix]);
$suggestions = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($suggestions);
