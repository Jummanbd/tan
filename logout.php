<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/AuthAdmin.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$auth = new AuthAdmin();

// Logout and redirect to login
$auth->logout();
header('Location: admin/login.php');
exit();
?>