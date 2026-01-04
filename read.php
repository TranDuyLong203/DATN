<?php
// read.php
require_once 'config/app.php';
require_once 'config/db.php';
require_once 'core/Helper.php';

function nqt_update_read_missions(PDO $pdo, int $userId): void
{
    $today = date('Y-m-d');

    $stmt = $pdo->prepare("
        SELECT id, code
        FROM missions
        WHERE code IN ('read_1_chapter','read_3_chapters','read_5_chapters','read_10_chapters')
          AND is_active = 1
    ");
    $stmt->execute();
    $missions = $stmt->fetchAll();

    if (!$missions) return;

    foreach ($missions as $m) {
        $missionId = (int)$m['id'];

        $sql = "
            INSERT INTO mission_logs (user_id, mission_id, `date`, count_done, reward_claimed, created_at)
            VALUES (:uid, :mid, :d, 1, 0, NOW())
            ON DUPLICATE KEY UPDATE
                count_done = count_done + 1,
                updated_at = NOW()
        ";

        $up = $pdo->prepare($sql);
        $up->execute([
            ':uid' => $userId,
            ':mid' => $missionId,
            ':d'   => $today,
        ]);
    }
}

$user = $_SESSION['user'] ?? null;

$mangaId   = (int)($_GET['manga'] ?? 0);
$chapterId = (int)($_GET['chapter'] ?? 0);
if (!$mangaId || !$chapterId) {
    header('Location: index.php');
    exit;
}

// Lấy manga
$stmtM = $pdo->prepare("SELECT * FROM mangas WHERE id = :id");
$stmtM->execute([':id' => $mangaId]);
$manga = $stmtM->fetch();

// Lấy chapter hiện tại
$stmtC = $pdo->prepare("SELECT * FROM chapters WHERE id = :cid AND manga_id = :mid");
$stmtC->execute([':cid' => $chapterId, ':mid' => $mangaId]);
$chapter = $stmtC->fetch();

if (!$manga || !$chapter) {
    header('Location: error.php?code=404');
    exit;
}

// ===== LOCK / UNLOCK theo DB bạn =====
$priceXu = (int)($chapter['price'] ?? 0);
$isVip   = (int)($chapter['is_vip'] ?? 0) === 1;

// Khóa nếu VIP hoặc có giá
$isLocked = ($isVip || $priceXu > 0);

$uid = $user ? (int)$user['id'] : 0;

$isUnlocked = false;
if (!$isLocked) {
    $isUnlocked = true;
} elseif ($user) {
    $isUnlocked = nqt_is_chapter_unlocked($pdo, $uid, $chapterId);
}

$canRead = (!$isLocked) || ($user && $isUnlocked);

// ===== Handle POST mở khóa =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'unlock') {
    if (!$user) {
        $redirect = 'read.php?manga=' . $mangaId . '&chapter=' . $chapterId;
        header('Location: login.php?redirect=' . urlencode($redirect));
        exit;
    }

    if (!nqt_csrf_verify($_POST['_csrf'] ?? null)) {
        nqt_flash_set('error', 'Phiên không hợp lệ (CSRF). Vui lòng thử lại.');
        header('Location: read.php?manga=' . $mangaId . '&chapter=' . $chapterId);
        exit;
    }

    $postChapterId = (int)($_POST['chapter_id'] ?? 0);
    if ($postChapterId !== $chapterId) {
        nqt_flash_set('error', 'Yêu cầu không hợp lệ.');
        header('Location: read.php?manga=' . $mangaId . '&chapter=' . $chapterId);
        exit;
    }

    if ($priceXu <= 0) {
        nqt_flash_set('error', 'Chapter VIP chưa được cấu hình giá mở khóa.');
        header('Location: read.php?manga=' . $mangaId . '&chapter=' . $chapterId);
        exit;
    }

    try {
        nqt_unlock_chapter_by_xu($pdo, $uid, $mangaId, $chapterId, $priceXu);
        nqt_flash_set('success', 'Mở khóa chapter thành công!');
    } catch (Exception $e) {
        nqt_flash_set('error', $e->getMessage());
    }

    header('Location: read.php?manga=' . $mangaId . '&chapter=' . $chapterId);
    exit;
}

// Lấy tất cả chapter để điều hướng + trạng thái khóa/mở
if ($user) {
    $stmtList = $pdo->prepare("
        SELECT c.id, c.chapter_number, c.is_vip, c.price,
               CASE WHEN cu.id IS NULL THEN 0 ELSE 1 END AS is_unlocked
        FROM chapters c
        LEFT JOIN chapter_unlocks cu
          ON cu.chapter_id = c.id AND cu.user_id = :uid
        WHERE c.manga_id = :mid AND c.is_published = 1
        ORDER BY c.chapter_number ASC
    ");
    $stmtList->execute([':mid' => $mangaId, ':uid' => $uid]);
    $allChapters = $stmtList->fetchAll();
} else {
    $stmtList = $pdo->prepare("
        SELECT id, chapter_number, is_vip, price, 0 AS is_unlocked
        FROM chapters
        WHERE manga_id = :mid AND is_published = 1
        ORDER BY chapter_number ASC
    ");
    $stmtList->execute([':mid' => $mangaId]);
    $allChapters = $stmtList->fetchAll();
}

// Tìm prev / next
$prevUrl = $nextUrl = null;
$currentIndex = null;
foreach ($allChapters as $index => $ch) {
    if ((int)$ch['id'] === $chapterId) {
        $currentIndex = $index;
        break;
    }
}
if ($currentIndex !== null) {
    if ($currentIndex > 0) {
        $prev = $allChapters[$currentIndex - 1];
        $prevUrl = 'read.php?manga=' . $mangaId . '&chapter=' . (int)$prev['id'];
    }
    if ($currentIndex < count($allChapters) - 1) {
        $next = $allChapters[$currentIndex + 1];
        $nextUrl = 'read.php?manga=' . $mangaId . '&chapter=' . (int)$next['id'];
    }
}

// ✔ Cập nhật lịch sử đọc + nhiệm vụ: chỉ khi đọc được
if ($user && $canRead) {
    $oldChapterId = 0;
    $chk = $pdo->prepare("SELECT chapter_id FROM reading_history WHERE user_id = :uid AND manga_id = :mid LIMIT 1");
    $chk->execute([':uid' => $uid, ':mid' => $mangaId]);
    $oldChapterId = (int)$chk->fetchColumn();

    $stmtH = $pdo->prepare("
        INSERT INTO reading_history (user_id, manga_id, chapter_id, last_page)
        VALUES (:uid, :mid, :cid, 1)
        ON DUPLICATE KEY UPDATE chapter_id = VALUES(chapter_id), updated_at = NOW()
    ");
    $stmtH->execute([
        ':uid' => $uid,
        ':mid' => $mangaId,
        ':cid' => $chapterId
    ]);

    if ($oldChapterId !== $chapterId) {
        nqt_update_read_missions($pdo, $uid);
    }

$cooldownMin = 5;

$st = $pdo->prepare("
    SELECT 1
    FROM chapter_views
    WHERE user_id = :uid
      AND chapter_id = :cid
      AND created_at >= (NOW() - INTERVAL {$cooldownMin} MINUTE)
    LIMIT 1
");
$st->execute([':uid' => $uid, ':cid' => $chapterId]);

if (!$st->fetchColumn()) {
    $ins = $pdo->prepare("
        INSERT INTO chapter_views (user_id, manga_id, chapter_id, created_at)
        VALUES (:uid, :mid, :cid, NOW())
    ");
    $ins->execute([':uid' => $uid, ':mid' => $mangaId, ':cid' => $chapterId]);

    $up = $pdo->prepare("
        UPDATE mangas
        SET views_total = views_total + 1,
            updated_at = NOW()
        WHERE id = :mid
        LIMIT 1
    ");
    $up->execute([':mid' => $mangaId]);
}


}

// ✔ Lấy list ảnh: chỉ khi đọc được
$images = [];
if ($canRead) {
    $folder = 'uploads/chapters/' . $mangaId . '/' . $chapterId;
    if (is_dir($folder)) {
        foreach (scandir($folder) as $file) {
            if (preg_match('/\.(jpe?g|png|gif)$/i', $file)) {
                $images[] = $folder . '/' . $file;
            }
        }
        sort($images);
    }
}

$pageTitle = h($manga['title']) . ' - Chapter ' . (int)$chapter['chapter_number'];

include 'partials/head.php';
include 'partials/header.php';
include 'partials/nav.php';

$flash = nqt_flash_get();
$walletBalance = $user ? nqt_wallet_get_balance($pdo, $uid) : 0;
?>

<main class="reader-container" id="reader-root">
    <div class="reader-top-bar">
        <h1><?= h($manga['title']) ?> · Chap <?= (int)$chapter['chapter_number'] ?></h1>

        <div class="reader-controls">
            <select id="theme-select">
                <option value="default">Nền tối</option>
                <option value="light">Nền sáng</option>
                <option value="warm">Nền vàng</option>
            </select>

            <select id="chapter-select" class="js-chapter-select">
    <?php foreach ($allChapters as $ch): ?>
        <?php
            $isLockedItem = (((int)$ch['is_vip'] === 1) || ((int)$ch['price'] > 0));
            $isUnlockedItem = ((int)$ch['is_unlocked'] === 1);
            $needUnlock = $isLockedItem && !$isUnlockedItem;

            $label = 'Chap ' . (int)$ch['chapter_number'];
            if ($needUnlock) {
                $label = '🔒 ' . $label;
                if ((int)$ch['price'] > 0) {
                    $label .= ' (' . nqt_format_xu((int)$ch['price']) . ' xu)';
                }
            } elseif ($isLockedItem && $isUnlockedItem) {
                $label .= ' ✔';
            }
        ?>
        <option
            value="read.php?manga=<?= $mangaId ?>&chapter=<?= (int)$ch['id'] ?>"
            <?= (int)$ch['id'] === $chapterId ? 'selected' : '' ?>
        >
            <?= h($label) ?>
        </option>
    <?php endforeach; ?>
</select>


            <button id="prev-chapter" class="js-prev-chapter" data-href="<?= $prevUrl ?? '' ?>" <?= $prevUrl ? '' : 'disabled' ?>>
                « Trước
            </button>

            <button id="next-chapter" class="js-next-chapter" data-href="<?= $nextUrl ?? '' ?>" <?= $nextUrl ? '' : 'disabled' ?>>
                Sau »
            </button>

            <button
                id="report-btn"
                class="js-report-btn"
                data-chapter="<?= $chapterId ?>"
                data-logged-in="<?= $user ? '1' : '0' ?>"
            >
                Báo lỗi
            </button>
        </div>
    </div>

    <?php if ($flash): ?>
        <div style="max-width:980px;margin:10px auto 0;padding:10px 12px;border-radius:10px;border:1px solid #1f2937;background:#0b1220;color:#e5e7eb;font-size:14px;">
            <strong style="text-transform:uppercase; font-size:12px; opacity:.8;"><?= h($flash['type']) ?>:</strong>
            <?= h($flash['message']) ?>
        </div>
    <?php endif; ?>

    <div style="max-width:980px;margin:10px auto 0;display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <?php if ($isLocked): ?>
            <?php if ($canRead): ?>
                <span style="display:inline-flex;gap:6px;align-items:center;padding:6px 10px;border-radius:999px;border:1px solid #1f2937;background:#071a12;color:#bbf7d0;font-size:13px;">
                    ✔ Đã mở khóa
                </span>
            <?php else: ?>
                <span style="display:inline-flex;gap:6px;align-items:center;padding:6px 10px;border-radius:999px;border:1px solid #1f2937;background:#1a1207;color:#fde68a;font-size:13px;">
                    🔒 Cần <?= nqt_format_xu($priceXu) ?> xu để mở khóa
                </span>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($user): ?>
            <span style="display:inline-flex;gap:6px;align-items:center;padding:6px 10px;border-radius:999px;border:1px solid #1f2937;background:#020617;color:#e5e7eb;font-size:13px;">
                Ví: <strong><?= nqt_format_xu((int)$walletBalance) ?></strong> xu
            </span>
        <?php endif; ?>
    </div>

    <?php if (!$canRead): ?>
        <div style="max-width:980px;margin:14px auto;padding:16px;border-radius:14px;border:1px solid #1f2937;background:#020617;color:#e5e7eb;">
            <h2 style="margin:0 0 8px;font-size:18px;">🔒 Chapter này đang bị khóa</h2>

            <?php if ($priceXu > 0): ?>
                <p style="margin:0 0 12px;color:#cbd5e1;">
                    Bạn cần <strong><?= nqt_format_xu($priceXu) ?> xu</strong> để mở khóa và đọc chapter này.
                </p>
            <?php else: ?>
                <p style="margin:0 0 12px;color:#cbd5e1;">
                    Chapter VIP chưa được cấu hình giá mở khóa.
                </p>
            <?php endif; ?>

            <?php if (!$user): ?>
                <?php $redirect = 'read.php?manga=' . $mangaId . '&chapter=' . $chapterId; ?>
                <a href="login.php?redirect=<?= urlencode($redirect) ?>"
                   style="display:inline-block;padding:10px 14px;border-radius:10px;background:#2563eb;color:#fff;text-decoration:none;">
                    Đăng nhập để mở khóa
                </a>
            <?php else: ?>
                <?php if ($priceXu > 0): ?>
                    <form method="post" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                        <input type="hidden" name="action" value="unlock">
                        <input type="hidden" name="chapter_id" value="<?= (int)$chapterId ?>">
                        <?= nqt_csrf_field() ?>
                        <button type="submit" style="padding:10px 14px;border-radius:10px;border:0;cursor:pointer;background:#16a34a;color:#fff;font-weight:600;">
                            Mở khóa bằng <?= nqt_format_xu($priceXu) ?> xu
                        </button>

                        <a href="wallet.php" style="padding:10px 14px;border-radius:10px;text-decoration:none;border:1px solid #1f2937;color:#e5e7eb;">
                            Nạp xu
                        </a>
                    </form>

                    <?php if ((int)$walletBalance < $priceXu): ?>
                        <p style="margin:10px 0 0;color:#fca5a5;">
                            Số dư không đủ. Bạn đang có <?= nqt_format_xu((int)$walletBalance) ?> xu.
                        </p>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="reader-pages vertical" id="reader-pages">
        <?php if ($canRead): ?>
            <?php if ($images): ?>
                <?php foreach ($images as $img): ?>
                    <div class="page">
                        <img src="<?= h($img) ?>" alt="">
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Chưa có ảnh cho chapter này.</p>
            <?php endif; ?>
        <?php else: ?>
            <p style="max-width:980px;margin:0 auto;color:#94a3b8;">Nội dung chapter bị khóa.</p>
        <?php endif; ?>
    </div>

    <div class="reader-bottom-bar" style="display:flex; justify-content:center; padding:12px 0; margin-top:6px;">
        <div class="reader-controls">
            <select class="js-chapter-select">
    <?php foreach ($allChapters as $ch): ?>
        <?php
            $isLockedItem = (((int)$ch['is_vip'] === 1) || ((int)$ch['price'] > 0));
            $isUnlockedItem = ((int)$ch['is_unlocked'] === 1);
            $needUnlock = $isLockedItem && !$isUnlockedItem;

            $label = 'Chap ' . (int)$ch['chapter_number'];
            if ($needUnlock) {
                $label = '🔒 ' . $label;
                if ((int)$ch['price'] > 0) {
                    $label .= ' (' . nqt_format_xu((int)$ch['price']) . ' xu)';
                }
            } elseif ($isLockedItem && $isUnlockedItem) {
                $label .= ' ✔';
            }
        ?>
        <option
            value="read.php?manga=<?= $mangaId ?>&chapter=<?= (int)$ch['id'] ?>"
            <?= (int)$ch['id'] === $chapterId ? 'selected' : '' ?>
        >
            <?= h($label) ?>
        </option>
    <?php endforeach; ?>
</select>


            <button type="button" class="js-prev-chapter" data-href="<?= $prevUrl ?? '' ?>" <?= $prevUrl ? '' : 'disabled' ?>>
                « Trước
            </button>

            <button type="button" class="js-next-chapter" data-href="<?= $nextUrl ?? '' ?>" <?= $nextUrl ? '' : 'disabled' ?>>
                Sau »
            </button>

            <button type="button" class="js-report-btn" data-chapter="<?= $chapterId ?>" data-logged-in="<?= $user ? '1' : '0' ?>">
                Báo lỗi
            </button>
        </div>
    </div>

    <!-- Comment -->
    <section class="comments" data-chapter="<?= (int)$chapterId ?>">
        <h2>Bình luận</h2>
        <div id="comment-list"></div>

        <?php if ($user): ?>
            <div id="comment-form-wrapper" style="margin-top:8px;">
                <textarea
                    id="comment-content-v2"
                    placeholder="Viết bình luận (nhấn Enter để xuống dòng)."
                    style="width:100%; min-height:70px; margin-bottom:6px; padding:8px; border-radius:8px; border:1px solid #1f2937; background:#020617; color:#e5e7eb;"
                    required
                ></textarea>

                <button type="button" id="comment-submit-v2" class="btn-chip primary">
                    Gửi bình luận
                </button>

                <p id="comment-status-v2" style="margin-top:6px; font-size:13px;"></p>
            </div>
        <?php else: ?>
            <p style="font-size:13px; color:#9ca3af; margin-top:8px;">
                <a href="login.php">Đăng nhập</a> để tham gia bình luận.
            </p>
        <?php endif; ?>
    </section>

    <!-- POPUP BÁO LỖI CHAPTER -->
    <div class="report-modal-backdrop" id="report-modal">
        <div class="report-modal">
            <button type="button" class="report-modal-close" aria-label="Đóng">✕</button>

            <h3 class="report-modal-title">Báo lỗi chapter</h3>
            <p class="report-modal-desc">
                Nếu ảnh lỗi, thiếu trang, nội dung sai... hãy báo để admin sửa nhé.
            </p>

            <form id="report-form">
                <input type="hidden" name="chapter_id" value="<?= (int)$chapterId ?>">

                <div class="report-field">
                    <label for="report-type" class="report-form-label">Loại lỗi</label>
                    <input
                        type="text"
                        id="report-type"
                        name="type"
                        placeholder="Ảnh lỗi / link hỏng / nội dung vi phạm / khác..."
                    >
                </div>

                <div class="report-field">
                    <label for="report-message" class="report-form-label">Mô tả chi tiết</label>
                    <textarea
                        id="report-message"
                        name="message"
                        placeholder="Mô tả lỗi bạn gặp phải..."
                    ></textarea>
                </div>

                <p class="report-form-note">
                    * Cảm ơn bạn đã giúp cải thiện chất lượng truyện 💖
                </p>

                <div class="report-modal-actions">
                    <button type="button" id="report-cancel">Hủy</button>
                    <button type="submit" class="report-submit-btn">Gửi báo lỗi</button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php include 'partials/footer.php'; ?>

<script src="assets/js/reader.js"></script>

<script>
  (function () {
    const commentsBox   = document.querySelector('.comments');
    const commentList   = document.getElementById('comment-list');
    const textarea      = document.getElementById('comment-content-v2');
    const submitBtn     = document.getElementById('comment-submit-v2');
    const statusEl      = document.getElementById('comment-status-v2');

    if (!commentsBox || !commentList) return;
    const chapterId = commentsBox.dataset.chapter || '';
    const mangaId   = <?= (int)$mangaId ?>;
    const isLogged  = <?= $user ? 'true' : 'false' ?>;

    function setStatus(text, type) {
      if (!statusEl) return;
      statusEl.textContent = text || '';
      statusEl.style.color = type === 'success' ? '#4ade80' : '#f87171';
    }

    async function loadCommentsV2() {
      if (!chapterId) return;
      try {
        const res  = await fetch('api/comment_list.php?chapter_id=' + encodeURIComponent(chapterId));
        const data = await res.json();

        commentList.innerHTML = '';
        if (!data.success || !Array.isArray(data.comments)) return;

        data.comments.forEach((c) => {
          const wrap = document.createElement('div');
          wrap.className = 'comment-item';

          const meta = document.createElement('div');
          meta.className = 'comment-meta';

          const strong = document.createElement('strong');
          strong.textContent = c.user_name || 'Ẩn danh';

          meta.appendChild(strong);
          meta.appendChild(document.createTextNode(' · ' + (c.created_at || '')));

          const body = document.createElement('div');
          body.textContent = c.content || '';

          wrap.appendChild(meta);
          wrap.appendChild(body);

          commentList.appendChild(wrap);
        });
      } catch (err) {
        console.error('Load comments error:', err);
      }
    }

    if (!isLogged || !textarea || !submitBtn) {
      loadCommentsV2();
      return;
    }

    submitBtn.addEventListener('click', async function () {
      const content = textarea.value.trim();
      if (!content) {
        setStatus('Vui lòng nhập nội dung bình luận.', 'error');
        return;
      }

      submitBtn.disabled = true;
      setStatus('', '');

      try {
        const body =
          'manga_id='   + encodeURIComponent(mangaId) +
          '&chapter_id=' + encodeURIComponent(chapterId) +
          '&content='   + encodeURIComponent(content);

        const res = await fetch('api/comment_add.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body,
        });

        let data;
        try {
          data = await res.json();
        } catch (err) {
          setStatus('Không đọc được phản hồi từ server.', 'error');
          return;
        }

        if (!data.success) {
          setStatus(data.message || 'Không gửi được bình luận.', 'error');
          if (data.message && data.message.indexOf('đăng nhập') !== -1) {
            window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.href);
          }
          return;
        }

        textarea.value = '';
        setStatus(data.message || 'Bình luận thành công!', 'success');
        await loadCommentsV2();
      } catch (err) {
        console.error(err);
        setStatus('Lỗi kết nối, vui lòng thử lại.', 'error');
      } finally {
        submitBtn.disabled = false;
      }
    });

    loadCommentsV2();
  })();
</script>
