<?php
// admin/partials/head.php
if (!isset($pageTitle)) $pageTitle = 'Admin Panel - TRUYỆN R&E';

// Helper URL (dùng BASE_URL trong config/app.php)
if (!function_exists('nqt_base_url')) {
    function nqt_base_url(): string {
        return rtrim(BASE_URL, '/');
    }
}
if (!function_exists('admin_url')) {
    function admin_url(string $path = ''): string {
        return nqt_base_url() . '/admin/' . ltrim($path, '/');
    }
}
if (!function_exists('asset_url')) {
    function asset_url(string $path = ''): string {
        return nqt_base_url() . '/' . ltrim($path, '/');
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- CSS admin (ABSOLUTE để không bị sai khi ở /admin/manga/...) -->
    <link rel="stylesheet" href="<?= asset_url('assets/css/admin.css') ?>">
</head>
<body class="admin-body">
<div class="admin-layout">
