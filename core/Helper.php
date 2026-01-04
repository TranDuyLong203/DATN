<?php
// core/Helper.php

// Escape HTML
if (!function_exists('h')) {
    function h($str)
    {
        return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
    }
}

// Redirect nhanh
if (!function_exists('redirect')) {
    function redirect($url)
    {
        header('Location: ' . $url);
        exit;
    }
}

/**
 * Số EXP cần để lên level tiếp theo.
 */
if (!function_exists('nqt_required_exp_for_next')) {
    function nqt_required_exp_for_next(int $level): int
    {
        if ($level < 1) $level = 1;
        return 100 + ($level - 1) * 50;
    }
}

/**
 * Quy đổi xu -> EXP. Ví dụ: 10 xu = 1 EXP.
 */
if (!function_exists('nqt_xu_to_exp')) {
    function nqt_xu_to_exp(int $xu): int
    {
        if ($xu <= 0) return 0;
        return (int) floor($xu / 10);
    }
}

/**
 * Cộng EXP cho user, tự động xử lý lên level nếu đủ EXP.
 */
if (!function_exists('nqt_add_exp')) {
    function nqt_add_exp(PDO $pdo, int $userId, int $expToAdd): void
    {
        if ($expToAdd <= 0) return;

        $stmt = $pdo->prepare("SELECT level, exp FROM users WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch();
        if (!$user) return;

        $level = (int)($user['level'] ?? 1);
        $exp   = (int)($user['exp'] ?? 0);

        $exp += $expToAdd;

        while (true) {
            $need = nqt_required_exp_for_next($level);
            if ($exp < $need) break;
            $exp -= $need;
            $level++;
        }

        $up = $pdo->prepare("
            UPDATE users
            SET level = :level,
                exp   = :exp,
                updated_at = NOW()
            WHERE id = :id
        ");
        $up->execute([
            'level' => $level,
            'exp'   => $exp,
            'id'    => $userId,
        ]);
    }
}

// ===== SLUG =====
if (!function_exists('nqt_slugify')) {
    function nqt_slugify(string $text): string
    {
        $text = trim($text);
        if ($text === '') return 'n-a';

        $text = mb_strtolower($text, 'UTF-8');

        $map = [
            'a' => 'áàảãạăắằẳẵặâấầẩẫậ',
            'e' => 'éèẻẽẹêếềểễệ',
            'i' => 'íìỉĩị',
            'o' => 'óòỏõọôốồổỗộơớờởỡợ',
            'u' => 'úùủũụưứừửữự',
            'y' => 'ýỳỷỹỵ',
            'd' => 'đ',
        ];
        foreach ($map as $non => $uni) {
            $text = preg_replace('/[' . $uni . ']/u', $non, $text);
        }

        $text = preg_replace('/[^a-z0-9]+/u', '-', $text);
        $text = trim($text, '-');

        return $text !== '' ? $text : 'n-a';
    }
}

if (!function_exists('nqt_unique_slug')) {
    function nqt_unique_slug(PDO $pdo, string $slug, string $table = 'mangas', string $col = 'slug', ?int $ignoreId = null): string
    {
        $base = $slug ?: 'n-a';
        $slug = $base;
        $i = 1;

        while (true) {
            $sql = "SELECT COUNT(*) FROM {$table} WHERE {$col} = :slug";
            $params = ['slug' => $slug];

            if ($ignoreId !== null) {
                $sql .= " AND id != :id";
                $params['id'] = $ignoreId;
            }

            $st = $pdo->prepare($sql);
            $st->execute($params);
            $count = (int)$st->fetchColumn();

            if ($count === 0) return $slug;

            $i++;
            $slug = $base . '-' . $i;
        }
    }
}

// ===== FILE SYSTEM HELPERS =====
if (!function_exists('nqt_ensure_dir')) {
    function nqt_ensure_dir(string $dir): void
    {
        if (!is_dir($dir)) @mkdir($dir, 0777, true);
    }
}

if (!function_exists('nqt_rrmdir')) {
    function nqt_rrmdir(string $dir): void
    {
        if (!is_dir($dir)) return;
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() ? @rmdir($item->getRealPath()) : @unlink($item->getRealPath());
        }
        @rmdir($dir);
    }
}

if (!function_exists('nqt_list_image_files')) {
    function nqt_list_image_files(string $dir): array
    {
        if (!is_dir($dir)) return [];
        $files = glob($dir . '/*.{jpg,jpeg,png,webp,gif,JPG,JPEG,PNG,WEBP,GIF}', GLOB_BRACE);
        if (!$files) return [];
        usort($files, fn($a, $b) => strnatcasecmp(basename($a), basename($b)));
        return array_map('basename', $files);
    }
}

// ===== FLASH =====
if (!function_exists('nqt_flash_set')) {
    function nqt_flash_set(string $type, string $message): void
    {
        $_SESSION['_flash'] = [
            'type' => $type, // success|error|warning|info
            'message' => $message,
        ];
    }
}

if (!function_exists('nqt_flash_get')) {
    function nqt_flash_get(): ?array
    {
        if (empty($_SESSION['_flash'])) return null;
        $f = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $f;
    }
}

// ===== URL =====
if (!function_exists('nqt_public_url')) {
    function nqt_public_url(string $path): string
    {
        $base = defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';
        return ($base !== '' ? $base . '/' : '/') . ltrim($path, '/');
    }
}

// ===== FORMAT XU =====
if (!function_exists('nqt_format_xu')) {
    function nqt_format_xu(int $xu): string
    {
        return number_format(max(0, (int)$xu), 0, ',', '.');
    }
}

// ===== CSRF =====
if (!function_exists('nqt_csrf_token')) {
    function nqt_csrf_token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(16));
        }
        return (string)$_SESSION['_csrf'];
    }
}

if (!function_exists('nqt_csrf_field')) {
    function nqt_csrf_field(): string
    {
        $t = nqt_csrf_token();
        return '<input type="hidden" name="_csrf" value="' . h($t) . '">';
    }
}

if (!function_exists('nqt_csrf_verify')) {
    function nqt_csrf_verify(?string $token): bool
    {
        if (empty($_SESSION['_csrf'])) return false;
        if ($token === null) return false;
        return hash_equals((string)$_SESSION['_csrf'], (string)$token);
    }
}

// ===== WALLET + UNLOCK =====
if (!function_exists('nqt_wallet_get_balance')) {
    function nqt_wallet_get_balance(PDO $pdo, int $userId): int
    {
        $st = $pdo->prepare("SELECT balance FROM wallets WHERE user_id = :uid LIMIT 1");
        $st->execute([':uid' => $userId]);
        $val = $st->fetchColumn();
        return $val === false || $val === null ? 0 : (int)$val;
    }
}

if (!function_exists('nqt_is_chapter_unlocked')) {
    function nqt_is_chapter_unlocked(PDO $pdo, int $userId, int $chapterId): bool
    {
        $st = $pdo->prepare("SELECT 1 FROM chapter_unlocks WHERE user_id = :uid AND chapter_id = :cid LIMIT 1");
        $st->execute([':uid' => $userId, ':cid' => $chapterId]);
        return (bool)$st->fetchColumn();
    }
}

if (!function_exists('nqt_unlock_chapter_by_xu')) {
    
    function nqt_unlock_chapter_by_xu(PDO $pdo, int $userId, int $mangaId, int $chapterId, int $priceXu): void
    {
        if ($priceXu <= 0) return;

        // đã unlock -> không trừ lại
        if (nqt_is_chapter_unlocked($pdo, $userId, $chapterId)) return;

        $pdo->beginTransaction();
        try {
            // khóa ví user
            $st = $pdo->prepare("SELECT balance FROM wallets WHERE user_id = :uid FOR UPDATE");
            $st->execute([':uid' => $userId]);
            $balance = $st->fetchColumn();

            if ($balance === false || $balance === null) {
                throw new Exception("Không tìm thấy ví của bạn. Vui lòng liên hệ admin.");
            }

            $balance = (int)$balance;
            if ($balance < $priceXu) {
                throw new Exception("Số dư không đủ. Bạn cần {$priceXu} xu để mở khóa.");
            }

            // trừ xu + cộng total_spent
            $up = $pdo->prepare("
                UPDATE wallets
                SET balance = balance - :p,
                    total_spent = total_spent + :p,
                    updated_at = NOW()
                WHERE user_id = :uid
            ");
            $up->execute([':p' => $priceXu, ':uid' => $userId]);

            // ghi unlock
            $ins = $pdo->prepare("
                INSERT IGNORE INTO chapter_unlocks (user_id, manga_id, chapter_id, price, created_at)
                VALUES (:uid, :mid, :cid, :p, NOW())
            ");
            $ins->execute([
                ':uid' => $userId,
                ':mid' => $mangaId,
                ':cid' => $chapterId,
                ':p'   => $priceXu
            ]);

            // log giao dịch (amount UNSIGNED => dương)
            $tx = $pdo->prepare("
                INSERT INTO wallet_transactions (user_id, request_id, type, amount, description, created_at)
                VALUES (:uid, NULL, 'spend', :amount, :desc, NOW())
            ");
            $tx->execute([
                ':uid'    => $userId,
                ':amount' => $priceXu,
                ':desc'   => "Mở khóa chapter #{$chapterId} (manga #{$mangaId})"
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw new Exception($e->getMessage());
        }
    }
}

// ===== CHAPTER VIEWS (REAL VIEW, cooldown 10 phút, auto-detect cột thời gian) =====
if (!function_exists('nqt_table_has_column')) {
    function nqt_table_has_column(PDO $pdo, string $table, string $column): bool
    {
        $db = $pdo->query("SELECT DATABASE()")->fetchColumn();
        if (!$db) return false;

        $st = $pdo->prepare("
            SELECT 1
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = :db
              AND TABLE_NAME = :t
              AND COLUMN_NAME = :c
            LIMIT 1
        ");
        $st->execute([':db' => $db, ':t' => $table, ':c' => $column]);
        return (bool)$st->fetchColumn();
    }
}

if (!function_exists('nqt_detect_datetime_column')) {
    function nqt_detect_datetime_column(PDO $pdo, string $table, array $candidates): ?string
    {
        foreach ($candidates as $col) {
            if (nqt_table_has_column($pdo, $table, $col)) return $col;
        }
        return null;
    }
}

if (!function_exists('nqt_record_chapter_view')) {
    /**
     * Ghi lượt đọc thật theo user + cooldown (mặc định 10 phút).
     * Return:
     * - true  = có tính 1 lượt (insert mới)
     * - false = đang trong cooldown hoặc không đủ điều kiện
     */
    function nqt_record_chapter_view(PDO $pdo, int $userId, int $mangaId, int $chapterId, int $cooldownSeconds = 300): bool
    {
        if ($userId <= 0 || $chapterId <= 0) return false;

        $table = 'chapter_views';

        $hasMangaId = nqt_table_has_column($pdo, $table, 'manga_id');

        // dò cột thời gian để dùng cooldown
        $timeCol = nqt_detect_datetime_column($pdo, $table, [
            'viewed_at', 'created_at', 'updated_at', 'time', 'date'
        ]);

        // nếu có cột thời gian thì check cooldown
        if ($timeCol) {
            $st = $pdo->prepare("SELECT MAX($timeCol) FROM chapter_views WHERE user_id = :uid AND chapter_id = :cid");
            $st->execute([':uid' => $userId, ':cid' => $chapterId]);
            $last = $st->fetchColumn();

            if ($last) {
                $lastTs = strtotime((string)$last);
                if ($lastTs && (time() - $lastTs) < $cooldownSeconds) {
                    return false; // trong cooldown => không tính thêm
                }
            }
        }

        // insert view
        if ($hasMangaId) {
            if ($timeCol) {
                $ins = $pdo->prepare("
                    INSERT INTO chapter_views (user_id, manga_id, chapter_id, $timeCol)
                    VALUES (:uid, :mid, :cid, NOW())
                ");
                $ins->execute([':uid' => $userId, ':mid' => $mangaId, ':cid' => $chapterId]);
            } else {
                $ins = $pdo->prepare("
                    INSERT INTO chapter_views (user_id, manga_id, chapter_id)
                    VALUES (:uid, :mid, :cid)
                ");
                $ins->execute([':uid' => $userId, ':mid' => $mangaId, ':cid' => $chapterId]);
            }
        } else {
            if ($timeCol) {
                $ins = $pdo->prepare("
                    INSERT INTO chapter_views (user_id, chapter_id, $timeCol)
                    VALUES (:uid, :cid, NOW())
                ");
                $ins->execute([':uid' => $userId, ':cid' => $chapterId]);
            } else {
                $ins = $pdo->prepare("
                    INSERT INTO chapter_views (user_id, chapter_id)
                    VALUES (:uid, :cid)
                ");
                $ins->execute([':uid' => $userId, ':cid' => $chapterId]);
            }
        }

        return true;
    }
}
