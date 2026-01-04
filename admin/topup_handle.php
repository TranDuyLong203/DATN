<?php
// admin/topup_handle.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../core/Helper.php';

if (empty($_SESSION['admin'])) {
    header('Location: ' . rtrim(BASE_URL, '/') . '/admin/login.php');
    exit;
}

// helper redirect về list
function nqt_admin_redirect_list(string $msg = ''): void {
    $url = rtrim(BASE_URL, '/') . '/admin/topup_requests_list.php';
    if ($msg !== '') $url .= '?msg=' . urlencode($msg);
    header('Location: ' . $url);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    nqt_admin_redirect_list();
}

$id     = (int)($_POST['id'] ?? 0);
$action = (string)($_POST['action'] ?? '');
$note   = trim((string)($_POST['note'] ?? ''));

if ($id <= 0 || !in_array($action, ['approve', 'reject'], true)) {
    nqt_admin_redirect_list('Tham số không hợp lệ.');
}

// Lấy yêu cầu nạp
$stmt = $pdo->prepare("SELECT * FROM wallet_topup_requests WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $id]);
$req = $stmt->fetch();

if (!$req) {
    nqt_admin_redirect_list('Không tìm thấy yêu cầu nạp.');
}

if (($req['status'] ?? '') !== 'pending') {
    nqt_admin_redirect_list('Yêu cầu này đã được xử lý trước đó.');
}

$userId = (int)$req['user_id'];
$amount = (int)$req['amount']; // số XU

/* ================== TỪ CHỐI ================== */
if ($action === 'reject') {
    if ($note === '') $note = 'Không có lý do cụ thể.';

    $pdo->prepare("
        UPDATE wallet_topup_requests
        SET status      = 'rejected',
            approved_at = NOW(),
            admin_id    = :admin_id,
            note        = :note
        WHERE id = :id
    ")->execute([
        'admin_id' => $_SESSION['admin']['id'] ?? null,
        'note'     => $note,
        'id'       => $id,
    ]);

    nqt_admin_redirect_list('Đã từ chối yêu cầu #' . $id);
}

/* ================== DUYỆT (APPROVE) ================== */
try {
    $pdo->beginTransaction();

    // 1) Đảm bảo user có ví
    $stmtW = $pdo->prepare("SELECT id FROM wallets WHERE user_id = :uid LIMIT 1");
    $stmtW->execute(['uid' => $userId]);
    $wallet = $stmtW->fetch();

    if (!$wallet) {
        $pdo->prepare("
            INSERT INTO wallets (user_id, balance, total_topup, total_recharge, total_spent, created_at, updated_at)
            VALUES (:uid, 0, 0, 0, 0, NOW(), NOW())
        ")->execute(['uid' => $userId]);
    }

    // 2) Cộng xu vào ví
    $pdo->prepare("
        UPDATE wallets
        SET balance        = balance + :amt,
            total_topup    = total_topup + :amt,
            total_recharge = total_recharge + :amt,
            updated_at     = NOW()
        WHERE user_id = :uid
    ")->execute([
        'amt' => $amount,
        'uid' => $userId,
    ]);

    // 3) Ghi lịch sử giao dịch
    $desc = 'Nạp xu qua ' . $req['method'] . ' (yêu cầu #' . $id . ')';
    $pdo->prepare("
        INSERT INTO wallet_transactions (user_id, request_id, type, amount, description, created_at)
        VALUES (:uid, :rid, 'topup', :amt, :desc, NOW())
    ")->execute([
        'uid'  => $userId,
        'rid'  => $id,
        'amt'  => $amount,
        'desc' => $desc,
    ]);

    // 4) Cập nhật trạng thái yêu cầu
    $pdo->prepare("
        UPDATE wallet_topup_requests
        SET status      = 'approved',
            approved_at = NOW(),
            admin_id    = :admin_id
        WHERE id = :id
    ")->execute([
        'admin_id' => $_SESSION['admin']['id'] ?? null,
        'id'       => $id,
    ]);

    $pdo->commit();

    nqt_admin_redirect_list(
        'Đã duyệt nạp #' . $id . ' (+' . number_format($amount, 0, ',', '.') . ' xu).'
    );

} catch (Exception $e) {
    $pdo->rollBack();
    nqt_admin_redirect_list('Có lỗi xảy ra khi duyệt nạp, vui lòng thử lại.');
}
