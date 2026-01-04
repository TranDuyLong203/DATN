<?php
require_once __DIR__ . '/../config/app.php';

// Xoá session admin
unset($_SESSION['admin']);

// Nếu bạn có set user ở login admin thì xoá luôn
unset($_SESSION['user']);

session_regenerate_id(true);

header('Location: ' . rtrim(BASE_URL, '/') . '/admin/login.php');
exit;
