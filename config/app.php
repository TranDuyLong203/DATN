<?php
// config/app.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('APP_NAME', 'TRUYỆN R&E');
define('BASE_URL', 'http://localhost/nqt_comics'); // sửa theo XAMPP

// Cấu hình SEO mặc định
define('DEFAULT_TITLE', 'TRUYỆN R&E - Đọc truyện tranh online');
define('DEFAULT_DESC', 'Website đọc truyện tranh, manga, manhwa, manhua miễn phí.');

if (!function_exists('admin_url')) {
    function admin_url(string $path = ''): string
    {
        $base = rtrim(BASE_URL, '/');
        $path = ltrim($path, '/');
        return $base . '/admin/' . $path;
    }
}
