<?php
// admin/reports/update_status.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../core/Helper.php';

if (empty($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: list.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);
$status = (string)($_POST['status'] ?? '');

$allowed = ['pending','in_progress','done','resolved'];

if ($id <= 0 || !in_array($status, $allowed, true)) {
    header('Location: list.php?msg=' . urlencode('Tham số không hợp lệ.'));
    exit;
}

// check tồn tại
$st = $pdo->prepare("SELECT id FROM reports WHERE id = :id LIMIT 1");
$st->execute([':id' => $id]);
if (!$st->fetchColumn()) {
    header('Location: list.php?msg=' . urlencode('Không tìm thấy report.'));
    exit;
}

// update
$pdo->prepare("UPDATE reports SET status = :st WHERE id = :id")->execute([
    ':st' => $status,
    ':id' => $id,
]);

header('Location: list.php?msg=' . urlencode("Đã cập nhật trạng thái report #$id → $status"));
exit;
