<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../core/AuthAdmin.php';
require_once __DIR__ . '/../core/Helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$authAdmin = new AuthAdmin();
$authAdmin->logout();

Helpers::setSuccessMessage('You have been logged out successfully');

$logoutUrl = BASE_URL . '/admin/login';
if (defined('URL_BASE') && URL_BASE !== '') {
    $logoutUrl = URL_BASE . '/admin/login';
}

header('Location: ' . $logoutUrl);
exit;
