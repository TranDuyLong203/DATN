<?php
// donate_xu.php – xử lý ủng hộ bằng xu
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/Helper.php';

/* ========== 1. BẮT BUỘC ĐĂNG NHẬP ========== */
if (empty($_SESSION['user'])) {
    $_SESSION['donate_error'] = 'Bạn cần đăng nhập để ủng hộ.';
    redirect('login.php');
}

$user   = $_SESSION['user'];
$userId = (int)$user['id'];

/* ========== 2. CHỈ NHẬN POST ========== */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$mangaId = (int)($_POST['manga_id'] ?? 0);
$amount  = (int)($_POST['amount'] ?? 0);

/* ========== 3. VALIDATE DỮ LIỆU ========== */
if ($mangaId <= 0) {
    $_SESSION['donate_error'] = 'Truyện không hợp lệ.';
    redirect('index.php');
}

if ($amount <= 0) {
    $_SESSION['donate_error'] = 'Số xu ủng hộ không hợp lệ.';
    redirect('manga.php?id=' . $mangaId);
}

// (không bắt buộc, nhưng tránh người ta nhập quá lớn)
if ($amount > 100000000) { // 100 triệu xu
    $_SESSION['donate_error'] = 'Số xu ủng hộ quá lớn, vui lòng nhập số nhỏ hơn.';
    redirect('manga.php?id=' . $mangaId);
}

/* ========== 4. KIỂM TRA TRUYỆN CÓ TỒN TẠI KHÔNG ========== */
$stmtM = $pdo->prepare("
    SELECT id, title
    FROM mangas
    WHERE id = :id
    LIMIT 1
");
$stmtM->execute(['id' => $mangaId]);
$manga = $stmtM->fetch();

if (!$manga) {
    $_SESSION['donate_error'] = 'Truyện bạn muốn ủng hộ không tồn tại.';
    redirect('index.php');
}

/* ========== 5. LẤY THÔNG TIN VÍ ========== */
$stmtW = $pdo->prepare("
    SELECT id, balance
    FROM wallets
    WHERE user_id = :uid
    LIMIT 1
");
$stmtW->execute(['uid' => $userId]);
$wallet = $stmtW->fetch();

if (!$wallet) {
    $_SESSION['donate_error'] = 'Ví của bạn không tồn tại, vui lòng vào trang Ví để khởi tạo.';
    redirect('wallet.php');
}

/* ========== 6. KIỂM TRA SỐ DƯ ========== */
if ($wallet['balance'] < $amount) {
    $_SESSION['donate_error'] = 'Số dư ví không đủ. Vui lòng nạp thêm.';
    redirect('manga.php?id=' . $mangaId);
}

/* ========== 7. TIẾN HÀNH TRỪ XU + GHI LỊCH SỬ ========== */
try {
    $pdo->beginTransaction();

    // 1. Trừ xu trong ví
    $pdo->prepare("
        UPDATE wallets
        SET balance     = balance - :amt,
            total_spent = total_spent + :amt,
            updated_at  = NOW()
        WHERE user_id = :uid
    ")->execute([
        'amt' => $amount,
        'uid' => $userId,
    ]);

    // 2. Ghi lịch sử giao dịch ví
    $pdo->prepare("
        INSERT INTO wallet_transactions (user_id, type, amount, description)
        VALUES (:uid, 'spend', :amt, :desc)
    ")->execute([
        'uid'  => $userId,
        'amt'  => $amount,
        'desc' => 'Ủng hộ truyện ID ' . $mangaId,
    ]);

    // 3. Ghi vào bảng donations (dùng để hiện top ủng hộ)
    $pdo->prepare("
        INSERT INTO donations (user_id, manga_id, amount, method, note)
        VALUES (:uid, :mid, :amt, 'wallet', 'Ủng hộ bằng xu')
    ")->execute([
        'uid' => $userId,
        'mid' => $mangaId,
        'amt' => $amount,
    ]);

    $pdo->commit();

    // thông báo thành công
    $_SESSION['donate_success'] =
        'Cảm ơn bạn đã ủng hộ ' . number_format($amount, 0, ',', '.') . ' xu cho truyện!';
} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['donate_error'] = 'Có lỗi xảy ra khi ủng hộ, vui lòng thử lại sau.';
    // echo $e->getMessage(); // bật khi debug
}

/* ========== 8. QUAY LẠI TRANG TRUYỆN ========== */
redirect('manga.php?id=' . $mangaId);
