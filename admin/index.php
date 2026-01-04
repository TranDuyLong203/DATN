<?php
require_once __DIR__ . '/../config/app.php';

if (!empty($_SESSION['admin'])) {
    header('Location: ' . rtrim(BASE_URL, '/') . '/admin/dashboard.php');
} else {
    header('Location: ' . rtrim(BASE_URL, '/') . '/admin/login.php');
}
exit;
