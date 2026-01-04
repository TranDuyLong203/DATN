
<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../core/Helper.php';

if (empty($_SESSION['admin'])) {
    header('Location: ' . rtrim(BASE_URL, '/') . '/admin/login.php');
    exit;
}

$pageTitle = 'Tìm kiếm';
$q = trim($_GET['q'] ?? '');

$foundMangas = [];
$foundUsers = [];
$foundTx = [];

if ($q !== '') {
    // Manga
    $stm = $pdo->prepare("SELECT id, title, slug FROM mangas WHERE title LIKE :q ORDER BY id DESC LIMIT 10");
    $stm->execute(['q' => "%$q%"]);
    $foundMangas = $stm->fetchAll();

    // Users
    $stu = $pdo->prepare("SELECT id, name, email FROM users WHERE name LIKE :q OR email LIKE :q ORDER BY id DESC LIMIT 10");
    $stu->execute(['q' => "%$q%"]);
    $foundUsers = $stu->fetchAll();

    // Transactions: nếu nhập số thì tìm theo id
    if (ctype_digit($q)) {
        $stt = $pdo->prepare("SELECT id, user_id, amount, type, created_at FROM wallet_transactions WHERE id = :id LIMIT 10");
        $stt->execute(['id' => (int)$q]);
        $foundTx = $stt->fetchAll();
    }
}

include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/sidebar.php';
include __DIR__ . '/partials/header.php';
?>

<main class="admin-main-content">
    <section class="section-block">
        <h2 class="section-title">Kết quả tìm kiếm</h2>
        <p class="section-subtitle">Từ khoá: <strong><?= htmlspecialchars($q ?: '(trống)') ?></strong></p>

        <div class="section-grid-2">

            <div class="section-block">
                <h3 class="section-title">Truyện</h3>
                <?php if ($foundMangas): ?>
                    <ul class="admin-list">
                        <?php foreach ($foundMangas as $m): ?>
                            <li>
                                #<?= (int)$m['id'] ?> —
                                <?= htmlspecialchars($m['title']) ?>
                                <a class="section-link" href="<?= admin_url('manga/edit.php?id=' . (int)$m['id']) ?>">Sửa</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="empty-text">Không có kết quả.</p>
                <?php endif; ?>
            </div>

            <div class="section-block">
                <h3 class="section-title">User</h3>
                <?php if ($foundUsers): ?>
                    <ul class="admin-list">
                        <?php foreach ($foundUsers as $u): ?>
                            <li>
                                #<?= (int)$u['id'] ?> —
                                <?= htmlspecialchars($u['name']) ?> (<?= htmlspecialchars($u['email']) ?>)
                                <a class="section-link" href="<?= admin_url('users/edit.php?id=' . (int)$u['id']) ?>">Sửa</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="empty-text">Không có kết quả.</p>
                <?php endif; ?>
            </div>

        </div>

        <div class="section-block" style="margin-top:16px">
            <h3 class="section-title">Giao dịch</h3>
            <?php if ($foundTx): ?>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th><th>User</th><th>Số xu</th><th>Loại</th><th>Thời gian</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($foundTx as $t): ?>
                        <tr>
                            <td>#<?= (int)$t['id'] ?></td>
                            <td><?= (int)$t['user_id'] ?></td>
                            <td><?= number_format((int)$t['amount'], 0, ',', '.') ?></td>
                            <td><?= htmlspecialchars($t['type']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="empty-text">Nhập số ID giao dịch để tìm nhanh.</p>
            <?php endif; ?>
        </div>

    </section>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>
