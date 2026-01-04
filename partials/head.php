<?php
// partials/head.php
$pageTitle  = $pageTitle  ?? 'Truyện R&E - Đọc truyện tranh online';
$bodyClass  = $bodyClass  ?? '';
$extraCss   = $extraCss   ?? []; // mảng link css bổ sung
$extraJs    = $extraJs    ?? []; // mảng link js bổ sung

// Chuẩn hoá URL asset: nếu bắt đầu bằng http(s) thì giữ nguyên, còn lại tự prefix BASE_URL
$asset_url = function ($path) {
    if (!$path) return '';
    if (preg_match('#^https?://#i', $path)) return $path;
    if ($path[0] !== '/') $path = '/' . $path;
    return BASE_URL . $path;
};
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <meta name="theme-color" content="#0b1220">
    
       <link rel="icon" type="image/png" href="<?= htmlspecialchars($asset_url('/assets/image/favicon.png'), ENT_QUOTES, 'UTF-8') ?>">


    <!-- CSS chung -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">

    <!-- CSS riêng từng trang (nếu có) -->
    <?php if (!empty($extraCss) && is_array($extraCss)): ?>
        <?php foreach ($extraCss as $css): ?>
            <?php $u = $asset_url($css); if ($u): ?>
                <link rel="stylesheet" href="<?= htmlspecialchars($u, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- JS chung -->
    <script src="<?= BASE_URL ?>/assets/js/main.js" defer></script>

    <!-- JS riêng từng trang (nếu có) -->
    <?php if (!empty($extraJs) && is_array($extraJs)): ?>
        <?php foreach ($extraJs as $js): ?>
            <?php $u = $asset_url($js); if ($u): ?>
                <script src="<?= htmlspecialchars($u, ENT_QUOTES, 'UTF-8') ?>" defer></script>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</head>

<body class="<?= htmlspecialchars($bodyClass, ENT_QUOTES, 'UTF-8') ?>">
