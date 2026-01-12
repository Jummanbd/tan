<?php
/**
 * Admin Index - Direct access to admin panel (no authentication required)
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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

// Redirect to dashboard
header('Location: dashboard.php');
exit;
?>