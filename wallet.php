<?php
// wallet.php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/Helper.php';

// Đảm bảo đã login
if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$user   = $_SESSION['user'];
$userId = (int)$user['id'];
$pageTitle = 'Ví xu - TRUYỆN R&E';

/* ===========================
   1. FLASH MESSAGE (sau redirect)
=========================== */
$successMsg = $_SESSION['wallet_success'] ?? '';
$errorMsg   = $_SESSION['wallet_error'] ?? '';
unset($_SESSION['wallet_success'], $_SESSION['wallet_error']);

/* ===========================
   2. ĐẢM BẢO CÓ VÍ
=========================== */
$stmt = $pdo->prepare("
    SELECT id, balance, total_topup, total_spent, updated_at
    FROM wallets
    WHERE user_id = :uid
    LIMIT 1
");
$stmt->execute(['uid' => $userId]);
$wallet = $stmt->fetch();

if (!$wallet) {
    // Tạo ví mới nếu chưa có
    $pdo->prepare("
        INSERT INTO wallets (user_id, balance, total_topup, total_spent, updated_at)
        VALUES (:uid, 0, 0, 0, NOW())
    ")->execute(['uid' => $userId]);

    $stmt->execute(['uid' => $userId]);
    $wallet = $stmt->fetch();
}

/* ===========================
   3. XỬ LÝ TẠO YÊU CẦU NẠP XU (REAL)
   -> dùng modal, submit về chính trang này
=========================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'topup_request') {
    $amount = (int)($_POST['amount'] ?? 0);
    $method = $_POST['method'] ?? '';
    $validMethods = ['momo', 'zalopay'];

    if ($amount <= 0 || !in_array($method, $validMethods, true)) {
        $_SESSION['wallet_error'] = 'Dữ liệu nạp xu không hợp lệ.';
    } else {
        try {
            $stmtReq = $pdo->prepare("
                INSERT INTO wallet_topup_requests (user_id, amount, method, status, created_at)
                VALUES (:uid, :amount, :method, 'pending', NOW())
            ");
            $stmtReq->execute([
                ':uid'    => $userId,
                ':amount' => $amount,
                ':method' => $method,
            ]);

            $_SESSION['wallet_success'] =
                'Đã tạo yêu cầu nạp ' . number_format($amount, 0, ',', '.') .
                ' xu. Vui lòng quét QR và chờ admin duyệt.';
        } catch (Exception $e) {
            $_SESSION['wallet_error'] = 'Có lỗi xảy ra khi tạo yêu cầu nạp xu, vui lòng thử lại sau.';
        }
    }

    // POST-REDIRECT-GET
    header('Location: wallet.php');
    exit;
}

/* ===========================
   4. LẤY LỊCH SỬ NẠP / CHI
=========================== */
$stmtTopup = $pdo->prepare("
    SELECT amount, description, created_at
    FROM wallet_transactions
    WHERE user_id = :uid AND type = 'topup'
    ORDER BY created_at DESC
    LIMIT 10
");
$stmtTopup->execute(['uid' => $userId]);
$topupList = $stmtTopup->fetchAll();

$stmtSpend = $pdo->prepare("
    SELECT amount, description, created_at
    FROM wallet_transactions
    WHERE user_id = :uid AND type = 'spend'
    ORDER BY created_at DESC
    LIMIT 10
");
$stmtSpend->execute(['uid' => $userId]);
$spendList = $stmtSpend->fetchAll();

/* ===========================
   5. LỊCH SỬ YÊU CẦU NẠP XU
   -> LẤY CẢ NOTE (LÝ DO TỪ CHỐI)
=========================== */
$stmtReq = $pdo->prepare("
    SELECT id, amount, method, status, note, created_at
    FROM wallet_topup_requests
    WHERE user_id = :uid
    ORDER BY created_at DESC
    LIMIT 10
");
$stmtReq->execute(['uid' => $userId]);
$topupReqList = $stmtReq->fetchAll();

include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/nav.php';
?>
<main class="container">
    <section>
        <div class="section-header">
            <h2 class="section-title">Ví xu</h2>
            <span class="section-subtitle">
                Quản lý số dư, lịch sử nạp và chi tiêu xu của bạn
            </span>
        </div>

        <?php if ($successMsg): ?>
            <div class="alert alert-success">
                <?= h($successMsg) ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMsg): ?>
            <div class="alert alert-error">
                <?= h($errorMsg) ?>
            </div>
        <?php endif; ?>

        <!-- Khối trên: tổng quan ví + tips -->
        <div class="wallet-layout">
            <!-- Tóm tắt ví -->
            <div class="wallet-summary-card">
                <div class="wallet-summary-header">
                    <h3>Số dư tài khoản</h3>
                    <span class="wallet-updated">
                        Cập nhật lần cuối:
                        <?= $wallet['updated_at']
                            ? date('d/m/Y H:i', strtotime($wallet['updated_at']))
                            : 'Chưa có dữ liệu' ?>
                    </span>
                </div>

                <div class="wallet-balance">
                    <?= number_format((int)$wallet['balance'], 0, ',', '.') ?>
                    <span class="wallet-coin-label">xu</span>
                </div>

                <div class="wallet-summary-meta">
                    <div class="wallet-meta-item">
                        <div class="wallet-meta-label">Tổng đã nạp</div>
                        <div class="wallet-meta-value">
                            <?= number_format((int)$wallet['total_topup'], 0, ',', '.') ?> xu
                        </div>
                    </div>
                    <div class="wallet-meta-item">
                        <div class="wallet-meta-label">Tổng đã chi</div>
                        <div class="wallet-meta-value">
                            <?= number_format((int)$wallet['total_spent'], 0, ',', '.') ?> xu
                        </div>
                    </div>
                </div>

                <!-- Nút hành động -->
                <div class="wallet-actions">
                    <button
                        type="button"
                        id="btn-open-topup-modal"
                        class="btn btn-primary btn-wallet">
                        💳 Nạp xu
                    </button>

                    <a href="missions.php" class="btn btn-outline btn-wallet">
                        🎯 Làm nhiệm vụ nhận xu
                    </a>
                </div>
            </div>

            <!-- Tips sử dụng ví -->
            <aside class="wallet-side-card">
                <h3>Mẹo sử dụng ví hiệu quả</h3>
                <ul class="wallet-tips">
                    <li>Ưu tiên dùng xu để mở chapter VIP của bộ truyện bạn yêu thích.</li>
                    <li>Điểm danh và làm nhiệm vụ mỗi ngày để nhận thêm xu miễn phí.</li>
                    <li>Dùng xu để donate cho nhóm dịch ở trang chi tiết truyện.</li>
                </ul>
            </aside>
        </div>

        <!-- Khối dưới: lịch sử nạp / chi + yêu cầu nạp -->
        <div class="wallet-history-wrapper">

            <!-- Yêu cầu nạp xu gần đây -->
            <div class="wallet-history-card">
                <h3>Yêu cầu nạp xu gần đây</h3>

                <?php if ($topupReqList): ?>
                    <ul class="wallet-history-list">
                        <?php foreach ($topupReqList as $rq): ?>
                            <?php
                                $methodLabel = $rq['method'] === 'momo' ? 'MoMo' : 'ZaloPay';
                                $status = $rq['status'];
                                if ($status === 'approved') {
                                    $statusLabel = 'Đã duyệt';
                                    $statusClass = 'wh-status--approved';
                                } elseif ($status === 'rejected') {
                                    $statusLabel = 'Bị từ chối';
                                    $statusClass = 'wh-status--rejected';
                                } else {
                                    $statusLabel = 'Đang chờ duyệt';
                                    $statusClass = 'wh-status--pending';
                                }
                            ?>
                            <li class="wallet-history-item">
                                <span class="wh-amount">
                                    <?= number_format((int)$rq['amount'], 0, ',', '.') ?> xu
                                </span>
                                <span class="wh-method">
                                    <?= h($methodLabel) ?>
                                </span>
                                <span class="wh-time">
                                    <?= date('d/m/Y H:i', strtotime($rq['created_at'])) ?>
                                </span>
                                <span class="wh-status <?= $statusClass ?>">
                                    <?= $statusLabel ?>
                                </span>

                                <?php if ($status === 'rejected' && !empty($rq['note'])): ?>
                                    <div class="wh-note">
                                        Lý do: <?= h($rq['note']) ?>
                                    </div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="wallet-empty">Chưa có yêu cầu nạp xu nào.</p>
                <?php endif; ?>
            </div>

            <!-- Lịch sử nạp xu -->
            <div class="wallet-history-card">
                <h3>Lịch sử nạp xu</h3>

                <?php if ($topupList): ?>
                    <ul class="wallet-history-list">
                        <?php foreach ($topupList as $tx): ?>
                            <li class="wallet-history-item">
                                <span class="wh-amount">
                                    +<?= number_format((int)$tx['amount'], 0, ',', '.') ?> xu
                                </span>
                                <span class="wh-method">
                                    <?= h($tx['description'] ?: 'Nạp xu') ?>
                                </span>
                                <span class="wh-time">
                                    <?= date('d/m/Y H:i', strtotime($tx['created_at'])) ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="wallet-empty">Chưa có lịch sử nạp xu.</p>
                <?php endif; ?>
            </div>

            <!-- Lịch sử chi tiêu xu -->
            <div class="wallet-history-card">
                <h3>Lịch sử chi tiêu xu</h3>

                <?php if ($spendList): ?>
                    <ul class="wallet-history-list">
                        <?php foreach ($spendList as $tx): ?>
                            <li class="wallet-history-item wallet-history-item--spend">
                                <span class="wh-amount">
                                    -<?= number_format((int)$tx['amount'], 0, ',', '.') ?> xu
                                </span>
                                <span class="wh-method">
                                    <?= h($tx['description'] ?: 'Chi tiêu') ?>
                                </span>
                                <span class="wh-time">
                                    <?= date('d/m/Y H:i', strtotime($tx['created_at'])) ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="wallet-empty">Chưa có lịch sử chi tiêu xu.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<!-- Một chút CSS nhỏ cho lý do từ chối (nếu chưa có trong file CSS chung) -->
<style>
  .wh-note {
    margin-top: 2px;
    font-size: 12px;
    color: #f97373;
  }
</style>

<!-- MODAL NẠP XU -->
<div class="topup-modal-backdrop" id="topup-modal">
  <div class="topup-modal">
    <button type="button" class="topup-modal-close" aria-label="Đóng">✕</button>

    <h3 class="topup-title">Nạp xu vào ví</h3>
    <p class="topup-subtitle">
      Tỷ lệ quy đổi: <strong>1.000 xu = 1.000 VND</strong>
    </p>

    <!-- Bước 1: Chọn mệnh giá -->
    <div class="topup-step">
      <h4 class="topup-step-title">Bước 1 – Chọn mệnh giá</h4>
      <div class="topup-amount-grid">
        <button type="button" class="topup-amount-btn" data-amount="10000">10.000 xu</button>
        <button type="button" class="topup-amount-btn" data-amount="20000">20.000 xu</button>
        <button type="button" class="topup-amount-btn" data-amount="50000">50.000 xu</button>
        <button type="button" class="topup-amount-btn" data-amount="100000">100.000 xu</button>
        <button type="button" class="topup-amount-btn" data-amount="200000">200.000 xu</button>
        <button type="button" class="topup-amount-btn" data-amount="500000">500.000 xu</button>
      </div>
    </div>

    <!-- Bước 2: Chọn phương thức thanh toán -->
    <div class="topup-step topup-step--disabled" id="topup-step-method">
      <h4 class="topup-step-title">Bước 2 – Chọn phương thức thanh toán</h4>
      <div class="topup-methods">
        <button type="button" class="topup-method-btn" data-method="momo">
          <img src="https://cdn.haitrieu.com/wp-content/uploads/2022/10/Logo-MoMo-Square.png" alt="MoMo">
          <span>MoMo</span>
        </button>
        <button type="button" class="topup-method-btn" data-method="zalopay">
          <img src="https://cdn.haitrieu.com/wp-content/uploads/2022/10/Logo-ZaloPay-Square.png" alt="ZaloPay">
          <span>ZaloPay</span>
        </button>
      </div>
    </div>

    <!-- Bước 3: Hiển thị QR + gửi yêu cầu duyệt -->
    <div class="topup-step topup-step--disabled" id="topup-step-qr">
      <h4 class="topup-step-title">Bước 3 – Quét QR & bấm "Đã chuyển xong"</h4>

      <div class="topup-qr-box">
        <img id="topup-qr-img" src="" alt="QR thanh toán">
        <p id="topup-qr-hint">
          Hãy chọn mệnh giá & phương thức thanh toán để hiển thị mã QR.
        </p>
      </div>

      <p class="topup-note" id="topup-transfer-note"></p>

      <form method="post" id="topup-confirm-form">
        <input type="hidden" name="action" value="topup_request">
        <input type="hidden" name="amount" id="topup-input-amount">
        <input type="hidden" name="method" id="topup-input-method">

        <button type="submit" class="btn btn-primary" id="topup-confirm-btn" disabled>
          ✔ Đã chuyển tiền, gửi yêu cầu.
        </button>
      </form>
    </div>
  </div>
</div>

<script>
(function () {
  const openBtn   = document.getElementById('btn-open-topup-modal');
  const modalWrap = document.getElementById('topup-modal');
  if (!openBtn || !modalWrap) return;

  const modal       = modalWrap.querySelector('.topup-modal');
  const closeBtn    = modalWrap.querySelector('.topup-modal-close');
  const amountBtns  = modalWrap.querySelectorAll('.topup-amount-btn');
  const methodBtns  = modalWrap.querySelectorAll('.topup-method-btn');
  const stepMethod  = document.getElementById('topup-step-method');
  const stepQr      = document.getElementById('topup-step-qr');
  const qrImg       = document.getElementById('topup-qr-img');
  const qrHint      = document.getElementById('topup-qr-hint');
  const noteEl      = document.getElementById('topup-transfer-note');
  const inputAmount = document.getElementById('topup-input-amount');
  const inputMethod = document.getElementById('topup-input-method');
  const confirmBtn  = document.getElementById('topup-confirm-btn');

  let selectedAmount = null;
  let selectedMethod = null;

  const QR_BY_METHOD = {
    momo: 'assets/image/momo.png',
    zalopay: 'assets/image/zalopay.png'
  };

  const CURRENT_UID = <?= $userId ?>;

  function openModal() {
    modalWrap.classList.add('is-open');
  }
  function closeModal() {
    modalWrap.classList.remove('is-open');
    resetState();
  }

  function resetState() {
    selectedAmount = null;
    selectedMethod = null;
    amountBtns.forEach(b => b.classList.remove('is-active'));
    methodBtns.forEach(b => b.classList.remove('is-active'));
    stepMethod.classList.add('topup-step--disabled');
    stepQr.classList.add('topup-step--disabled');
    qrImg.style.display = 'none';
    qrImg.src = '';
    qrHint.textContent = 'Hãy chọn mệnh giá & phương thức thanh toán.';
    noteEl.textContent = '';
    inputAmount.value = '';
    inputMethod.value = '';
    confirmBtn.disabled = true;
  }

  function formatNumber(n) {
    return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function updateQr() {
    if (!selectedAmount || !selectedMethod) return;

    const src = QR_BY_METHOD[selectedMethod] || '';
    if (src) {
      qrImg.src = src;
      qrImg.style.display = 'block';
    }

    const vnd = selectedAmount; // 1.000 xu = 1.000 VND
    qrHint.textContent =
      'Quét mã bằng ' +
      (selectedMethod === 'momo' ? 'MoMo' : 'ZaloPay') +
      ' và nhập số tiền: ' +
      formatNumber(vnd) +
      ' VND = (' + formatNumber(selectedAmount) + ' xu).';

    noteEl.textContent =
      'Nội dung chuyển khoản : "NAPXU UID ' +
      CURRENT_UID +
      ' ' + formatNumber(selectedAmount) + '".';

    inputAmount.value = selectedAmount;
    inputMethod.value = selectedMethod;
    confirmBtn.disabled = false;
  }

  openBtn.addEventListener('click', openModal);

  closeBtn.addEventListener('click', closeModal);

  modalWrap.addEventListener('click', function (e) {
    if (e.target === modalWrap) {
      closeModal();
    }
  });

  amountBtns.forEach(btn => {
    btn.addEventListener('click', function () {
      amountBtns.forEach(b => b.classList.remove('is-active'));
      this.classList.add('is-active');
      selectedAmount = parseInt(this.dataset.amount || '0', 10) || 0;

      if (selectedAmount > 0) {
        stepMethod.classList.remove('topup-step--disabled');
      }
      updateQr();
    });
  });

  methodBtns.forEach(btn => {
    btn.addEventListener('click', function () {
      if (!selectedAmount) return;

      methodBtns.forEach(b => b.classList.remove('is-active'));
      this.classList.add('is-active');
      selectedMethod = this.dataset.method || '';

      if (selectedMethod) {
        stepQr.classList.remove('topup-step--disabled');
      }
      updateQr();
    });
  });
})();
</script>

<?php include __DIR__ . '/partials/footer.php'; ?>
