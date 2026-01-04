<?php
// donate.php - Ủng hộ nhóm dịch / Donate

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/Helper.php';

if (!function_exists('h')) {
  function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}

function base_url_trim(): string {
  return defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';
}
function public_url(string $path): string {
  $base = base_url_trim();
  return ($base !== '' ? $base . '/' : '/') . ltrim($path, '/');
}

$pageTitle = 'Ủng hộ nhóm dịch - Truyện R&E';

$user = $_SESSION['user'] ?? null;
$walletBalance = null;

if ($user) {
  try {
    $stmtW = $pdo->prepare("SELECT balance FROM wallets WHERE user_id = :uid LIMIT 1");
    $stmtW->execute(['uid' => (int)$user['id']]);
    $rowW = $stmtW->fetch();
    if ($rowW) $walletBalance = (int)$rowW['balance'];
  } catch (Exception $e) {
    $walletBalance = null;
  }
}

// Lấy list truyện để chọn donate (và hiển thị)
$mangas = [];
try {
  $stmtM = $pdo->query("
    SELECT id, title, cover, cover_url, type, views_total
    FROM mangas
    ORDER BY views_total DESC, id DESC
    LIMIT 60
  ");
  $mangas = $stmtM->fetchAll();
} catch (Exception $e) {
  $mangas = [];
}

$selectedMangaId = isset($_GET['manga']) ? (int)$_GET['manga'] : 0;

include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/nav.php';
?>

<main class="container" style="padding-top:18px; padding-bottom:30px;">
  <section class="section-header" style="margin-bottom:14px;">
    <h2 class="section-title">Ủng hộ nhóm dịch</h2>
  </section>

  <!-- ====== Donate bằng xu ====== -->
  <section style="background: rgba(255,255,255,.03); border:1px solid rgba(148,163,184,.25); border-radius:16px; padding:16px; margin-bottom:16px;">
    <h3 style="margin:0 0 10px 0;">1) Donate bằng xu trong ví</h3>

    <?php if (!$user): ?>
      <p>
        Bạn cần <a href="<?= base_url_trim() ?>/login.php?redirect=donate.php">đăng nhập</a> để donate bằng xu.
      </p>
    <?php else: ?>
      <p style="margin-top:0;">
        Số dư ví hiện tại: <b><?= number_format((int)$walletBalance, 0, ',', '.') ?> xu</b>
      </p>

      <form action="<?= base_url_trim() ?>/donate_xu.php" method="post" style="display:grid; gap:10px; max-width:520px;">
        <div>
          <label style="display:block; margin-bottom:6px;">Chọn truyện muốn ủng hộ</label>
          <select name="manga_id" class="admin-input" required>
            <option value="">-- Chọn truyện --</option>
            <?php foreach ($mangas as $m): ?>
              <option value="<?= (int)$m['id'] ?>" <?= ($selectedMangaId === (int)$m['id']) ? 'selected' : '' ?>>
                #<?= (int)$m['id'] ?> - <?= h($m['title']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label style="display:block; margin-bottom:6px;">Số xu muốn ủng hộ</label>
          <input
            type="number"
            name="amount"
            min="1000"
            step="1000"
            class="admin-input"
            placeholder="Ví dụ: 50"
            required
          >
        </div>

        <button type="submit" class="btn btn-primary" style="width:max-content;">
          ✅ Xác nhận donate bằng xu
        </button>

        <p style="margin:0; opacity:.8; font-size:14px;">
          * Sau khi xác nhận, hệ thống sẽ trừ xu trong ví và ghi vào lịch sử ủng hộ.
        </p>
      </form>
    <?php endif; ?>
  </section>

  <!-- ====== Donate chuyển khoản ====== -->
  <section style="background: rgba(255,255,255,.03); border:1px solid rgba(148,163,184,.25); border-radius:16px; padding:16px; margin-bottom:16px;">
    <h3 style="margin:0 0 10px 0;">2) Chuyển khoản ngân hàng</h3>

    <div style="display:flex; gap:18px; flex-wrap:wrap; align-items:flex-start;">
      <div style="min-width:260px;">
        <p style="margin:0 0 6px 0;"><b>Ngân hàng:</b> Vietcombank</p>
        <p style="margin:0 0 6px 0;"><b>Chủ tài khoản:</b> Trần Duy Long</p>
        <p style="margin:0 0 6px 0;"><b>Số tài khoản:</b> 9395483948</p>
        <p style="margin:0 0 6px 0;"><b>Nội dung:</b> Ung ho NQT Comics</p>
        
      </div>

      <div style="min-width:220px;">
        <img
          src="<?= public_url('assets/image/vietcombank.png') ?>"
          alt="QR Vietcombank"
          style="width:220px; max-width:100%; border-radius:14px; border:1px solid rgba(148,163,184,.35);"
          onerror="this.style.display='none';"
        >
      </div>
    </div>
  </section>

  <!-- ====== Danh sách truyện (bấm qua trang truyện) ====== -->
  <section>
    <div class="section-header" style="margin-bottom:10px;">
      <h2 class="section-title" style="color:#38bdf8;">Gợi ý truyện để ủng hộ</h2>
    </div>

    <div class="manga-grid">
      <?php if ($mangas): ?>
        <?php foreach ($mangas as $m): ?>
          <?php
            $coverSrc = '';
            if (!empty($m['cover'])) $coverSrc = public_url((string)$m['cover']);
            else if (!empty($m['cover_url'])) $coverSrc = (string)$m['cover_url'];
            else $coverSrc = 'https://via.placeholder.com/300x450/0EA5E9/FFFFFF?text=No+Cover';
          ?>
          <a href="manga.php?id=<?= (int)$m['id'] ?>" class="manga-card">
            <div class="manga-thumbnail">
              <img src="<?= h($coverSrc) ?>" alt="<?= h($m['title']) ?>">
            </div>
            <div class="manga-info">
              <div class="manga-title" title="<?= h($m['title']) ?>"><?= h($m['title']) ?></div>
              <div class="manga-meta">
                <span class="manga-chapter">Lượt đọc: <?= number_format((int)($m['views_total'] ?? 0)) ?></span>
                <span class="manga-tag"><?= strtoupper($m['type'] ?? 'MANGA') ?></span>
              </div>
            </div>
          </a>
        <?php endforeach; ?>
      <?php else: ?>
        <p>Chưa có dữ liệu truyện.</p>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>
