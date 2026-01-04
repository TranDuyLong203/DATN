<?php
// missions.php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/Helper.php';

// Phải đăng nhập
if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$user    = $_SESSION['user'];
$userId  = (int)$user['id'];
$pageTitle = 'Nhiệm vụ nhận xu - TRUYỆN R&E';
$today   = date('Y-m-d');

$successMsg = '';
$errorMsg   = '';

/* =========================
   ĐẢM BẢO USER CÓ VÍ
========================= */
$stmtWallet = $pdo->prepare("
    SELECT id, balance, total_topup, total_spent, updated_at
    FROM wallets
    WHERE user_id = :uid
    LIMIT 1
");
$stmtWallet->execute(['uid' => $userId]);
$wallet = $stmtWallet->fetch();

if (!$wallet) {
    $pdo->prepare("
        INSERT INTO wallets (user_id, balance, total_topup, total_spent, updated_at)
        VALUES (:uid, 0, 0, 0, NOW())
    ")->execute(['uid' => $userId]);

    $stmtWallet->execute(['uid' => $userId]);
    $wallet = $stmtWallet->fetch();
}

/* =========================
   CẤU HÌNH NHIỆM VỤ
========================= */

$MISSION_CONFIG = [
    'daily_checkin' => [
        'target'        => 1,
        'progress_type' => 'checkin',      // chỉ cần bấm nút
    ],
    'read_1_chapter' => [
        'target'        => 1,
        'progress_type' => 'read_chapter', // dựa vào mission_logs.count_done
    ],
    'read_3_chapters' => [
        'target'        => 3,
        'progress_type' => 'read_chapter',
    ],
    'read_5_chapters' => [
        'target'        => 5,
        'progress_type' => 'read_chapter',
    ],
    'read_10_chapters' => [
        'target'        => 10,
        'progress_type' => 'read_chapter',
    ],
];

/* =========================
   XỬ LÝ NHẬN THƯỞNG
========================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'claim_mission') {
    $missionId = (int)($_POST['mission_id'] ?? 0);

    // Lấy info nhiệm vụ
    $stmt = $pdo->prepare("SELECT * FROM missions WHERE id = :id AND is_active = 1");
    $stmt->execute(['id' => $missionId]);
    $mission = $stmt->fetch();

    if (!$mission) {
        $errorMsg = 'Nhiệm vụ không tồn tại hoặc đã bị tắt.';
    } else {
        $code = $mission['code'];
        $cfg  = $MISSION_CONFIG[$code] ?? null;

        if (!$cfg) {
            $errorMsg = 'Nhiệm vụ này chưa được cấu hình.';
        } else {
            $target       = (int)$cfg['target'];
            $progressType = $cfg['progress_type'];

            // Lấy log hôm nay
            $stmtLog = $pdo->prepare("
                SELECT *
                FROM mission_logs
                WHERE user_id = :uid
                  AND mission_id = :mid
                  AND `date` = :d
                LIMIT 1
            ");
            $stmtLog->execute([
                'uid' => $userId,
                'mid' => $missionId,
                'd'   => $today,
            ]);
            $log = $stmtLog->fetch();

            $alreadyClaimed = $log && (int)$log['reward_claimed'] === 1;
            $current        = (int)($log['count_done'] ?? 0);

            if ($progressType === 'checkin') {
                if ($alreadyClaimed) {
                    $errorMsg = 'Hôm nay bạn đã điểm danh rồi.';
                } else {
                    // checkin thì coi như đã làm đủ
                    $current = max($current, 1);
                }
            } elseif ($progressType === 'read_chapter') {
                if ($alreadyClaimed) {
                    $errorMsg = 'Bạn đã nhận thưởng nhiệm vụ này hôm nay.';
                } elseif ($current < $target) {
                    $errorMsg = 'Bạn chưa đủ số chapter cần đọc để nhận thưởng.';
                }
            }

            if (empty($errorMsg)) {
                $reward = (int)$mission['reward'];

                try {
                    $pdo->beginTransaction();

                    // Cập nhật log nhiệm vụ (đánh dấu đã nhận)
                    $stmtUp = $pdo->prepare("
                        INSERT INTO mission_logs (user_id, mission_id, `date`, count_done, reward_claimed, created_at, updated_at)
                        VALUES (:uid, :mid, :d, :cnt, 1, NOW(), NOW())
                        ON DUPLICATE KEY UPDATE
                            count_done     = GREATEST(count_done, VALUES(count_done)),
                            reward_claimed = 1,
                            updated_at     = NOW()
                    ");
                    $stmtUp->execute([
                        'uid' => $userId,
                        'mid' => $missionId,
                        'd'   => $today,
                        'cnt' => max($current, 1),
                    ]);

                    // Cộng xu vào ví
                    $stmtUpdateWallet = $pdo->prepare("
                        UPDATE wallets
                        SET balance     = balance + :rw,
                            total_topup = total_topup + :rw,
                            updated_at  = NOW()
                        WHERE user_id = :uid
                    ");
                    $stmtUpdateWallet->execute([
                        'rw'  => $reward,
                        'uid' => $userId,
                    ]);

                    // Ghi lịch sử ví
                    $stmtTx = $pdo->prepare("
                        INSERT INTO wallet_transactions (user_id, type, amount, description)
                        VALUES (:uid, 'reward', :rw, :desc)
                    ");
                    $stmtTx->execute([
                        'uid'  => $userId,
                        'rw'   => $reward,
                        'desc' => 'Thưởng nhiệm vụ: ' . $mission['title'],
                    ]);

                    $pdo->commit();
                    $successMsg = 'Đã nhận ' . number_format($reward, 0, ',', '.') . ' xu từ nhiệm vụ "' . h($mission['title']) . '".';

                    // reload ví
                    $stmtWallet->execute(['uid' => $userId]);
                    $wallet = $stmtWallet->fetch();
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $errorMsg = 'Có lỗi xảy ra khi nhận thưởng, thử lại sau.';
                }
            }
        }
    }
}

/* =========================
   LẤY DANH SÁCH NHIỆM VỤ + TIẾN ĐỘ HÔM NAY
========================= */

$stmtMissions = $pdo->prepare("
    SELECT m.*,
           COALESCE(l.count_done, 0)  AS progress,
           COALESCE(l.reward_claimed, 0) AS claimed
    FROM missions m
    LEFT JOIN mission_logs l
      ON l.mission_id = m.id
     AND l.user_id    = :uid
     AND l.`date`     = CURDATE()
    WHERE m.is_active = 1
    ORDER BY m.type, m.id
");
$stmtMissions->execute(['uid' => $userId]);
$missions = $stmtMissions->fetchAll();

$totalMissions     = 0;
$doneMissions      = 0;
$claimableMissions = 0;
$totalReadFromLogs = 0;

include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/nav.php';
?>

<main class="container">
    <section class="missions-section">
        <div class="section-header">
            <h2 class="section-title">Nhiệm vụ hôm nay</h2>
            <span class="section-subtitle">
                Hoàn thành nhiệm vụ để nhận xu thưởng.
            </span>
        </div>

        <?php if ($successMsg): ?>
            <div class="alert alert-success"><?= h($successMsg) ?></div>
        <?php endif; ?>

        <?php if ($errorMsg): ?>
            <div class="alert alert-error"><?= h($errorMsg) ?></div>
        <?php endif; ?>

        <div class="missions-layout">
            <!-- LIST NHIỆM VỤ -->
            <div class="missions-list">
                <?php if (!$missions): ?>
                    <p>Hiện chưa có nhiệm vụ nào được bật.</p>
                <?php else: ?>
                    <?php foreach ($missions as $m): ?>
                        <?php
                        $code = $m['code'];
                        $cfg  = $MISSION_CONFIG[$code] ?? null;
                        if (!$cfg) continue;

                        $target       = (int)$cfg['target'];
                        $progressType = $cfg['progress_type'];
                        $reward       = (int)$m['reward'];

                        $current       = (int)$m['progress'];
                        $alreadyClaimed = (int)$m['claimed'] === 1;

                        $totalMissions++;

                        if ($progressType === 'read_chapter') {
                            $totalReadFromLogs += $current;
                        }

                        $statusText  = '';
                        $statusClass = '';
                        $btnLabel    = '';
                        $btnDisabled = false;

                        if ($progressType === 'checkin') {
                            if ($alreadyClaimed) {
                                $current     = max($current, 1);
                                $statusText  = 'Bạn đã điểm danh & nhận thưởng hôm nay.';
                                $statusClass = 'mission-card--done';
                                $btnLabel    = 'Đã nhận';
                                $btnDisabled = true;
                                $doneMissions++;
                            } else {
                                $statusText  = 'Bấm nút để điểm danh nhận xu.';
                                $statusClass = 'mission-card--ready';
                                $btnLabel    = 'Điểm danh nhận xu';
                                $claimableMissions++;
                            }
                        } else { // read_chapter
                            if ($alreadyClaimed) {
                                $statusText  = 'Bạn đã nhận thưởng nhiệm vụ này hôm nay.';
                                $statusClass = 'mission-card--done';
                                $btnLabel    = 'Đã nhận';
                                $btnDisabled = true;
                                $doneMissions++;
                            } elseif ($current >= $target) {
                                $statusText  = 'Đã đủ điều kiện, hãy nhận thưởng.';
                                $statusClass = 'mission-card--ready';
                                $btnLabel    = 'Nhận thưởng';
                                $claimableMissions++;
                            } else {
                                $statusText  = 'Đọc thêm chapter để hoàn thành nhiệm vụ.';
                                $statusClass = 'mission-card--locked';
                                $btnLabel    = 'Chưa đủ điều kiện';
                                $btnDisabled = true;
                            }
                        }

                        $displayCurrent = min($current, $target);
                        $percent = $target > 0 ? min(100, round($displayCurrent / $target * 100)) : 0;
                        ?>
                        <article class="mission-card <?= $statusClass ?>">
                            <div class="mission-header">
                                <div class="mission-info">
                                    <h3 class="mission-title"><?= h($m['title']) ?></h3>
                                    <?php if (!empty($m['description'])): ?>
                                        <p class="mission-desc"><?= h($m['description']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="mission-reward">
                                    <span class="mission-reward-label">Thưởng</span>
                                    <div class="mission-reward-value">
                                        +<?= number_format($reward, 0, ',', '.') ?><span> xu</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mission-progress-row">
                                <div class="mission-progress-text">
                                    Tiến độ: <?= $displayCurrent ?> / <?= $target ?>
                                </div>
                                <div class="mission-progress-bar">
                                    <div class="mission-progress-fill" style="width: <?= $percent ?>%;"></div>
                                </div>
                            </div>

                            <div class="mission-footer">
                                <div class="mission-status"><?= h($statusText) ?></div>
                                <form method="post">
                                    <input type="hidden" name="action" value="claim_mission">
                                    <input type="hidden" name="mission_id" value="<?= (int)$m['id'] ?>">
                                    <button
                                        type="submit"
                                        class="btn btn-primary mission-btn"
                                        <?= $btnDisabled ? 'disabled' : '' ?>
                                    >
                                        <?= h($btnLabel) ?>
                                    </button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- SIDEBAR TỔNG QUAN -->
            <aside class="missions-sidebar">
                <div class="missions-summary-card">
                    <h3>Tổng quan hôm nay</h3>
                    <ul>
                        <li><strong>Số dư hiện tại:</strong>
                            <?= number_format((int)$wallet['balance'], 0, ',', '.') ?> xu
                        </li>
                        <li><strong>Nhiệm vụ đã hoàn thành:</strong>
                            <?= $doneMissions ?> / <?= $totalMissions ?>
                        </li>
                        <li><strong>Nhiệm vụ có thể nhận thưởng:</strong>
                            <?= $claimableMissions ?>
                        </li>
                        <li><strong>Lượt đọc (tính theo nhiệm vụ):</strong>
                            <?= $totalReadFromLogs ?> lần
                        </li>
                    </ul>
                </div>

                <div class="missions-tip-card">
                    <h3>Mẹo kiếm xu nhanh</h3>
                    <ul>
                        <li>Điểm danh mỗi ngày để nhận xu miễn phí.</li>
                        <li>Đọc truyện đều đặn để hoàn thành nhiệm vụ đọc chapter.</li>
                        <li>Dùng xu mở chapter VIP hoặc donate nhóm dịch.</li>
                    </ul>
                    <a href="wallet.php" class="btn btn-outline w-full mission-link-wallet">
                        Xem ví xu
                    </a>
                </div>
            </aside>
        </div>
    </section>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>
