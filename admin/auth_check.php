<?php
require_once __DIR__ . '/../classes/AuthAdmin.php';

// Admin authentication check - DISABLED
function requireAdminAuth() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // DISABLED: No authentication required
    // $auth = new AuthAdmin();
    // if (!$auth->isLoggedIn()) {
    //     header('Location: login.php');
    //     exit;
    // }
    
    // Set default admin session variables if not set
    if (!isset($_SESSION['admin_id'])) {
        $_SESSION['admin_id'] = 1;
        $_SESSION['admin_username'] = 'admin';
        $_SESSION['admin_email'] = 'admin@restaurant.com';
        $_SESSION['admin_role'] = 'super_admin';
        $_SESSION['admin_login_time'] = time();
        $_SESSION['admin_ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '';
        $_SESSION['is_admin'] = true;
    }
}
?>