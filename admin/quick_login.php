<?php
/**
 * One-Click Auto Login
 * Simple URL: auto_login.php?token=your_secure_token
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/AuthAdmin.php';

// Define your secure auto-login token (change this for security!)
define('AUTO_LOGIN_TOKEN', 'admin_auto_login_2024_secure');

// Start session
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', 0);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

$auth = new AuthAdmin();

// Check if already logged in
if ($auth->isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// Verify auto-login token
$token = $_GET['token'] ?? '';
if ($token !== AUTO_LOGIN_TOKEN) {
    die('Invalid auto-login token');
}

// Perform auto login
$result = $auth->login('admin', 'admin123');

if ($result['success']) {
    // Generate CSRF token
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    
    // Redirect to dashboard
    header('Location: dashboard.php');
    exit;
} else {
    die('Auto login failed: ' . htmlspecialchars($result['message']));
}
?>