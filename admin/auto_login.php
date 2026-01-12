<?php
/**
 * Automated Admin Login Script
 * This script automatically logs in as admin without requiring manual form submission
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/AuthAdmin.php';

// Start session with proper configuration
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', 0);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

// Initialize AuthAdmin
$auth = new AuthAdmin();

// Auto-login credentials (you can modify these)
$autoLoginUsername = 'admin';
$autoLoginPassword = 'admin123';

// Check if already logged in
if ($auth->isLoggedIn()) {
    echo json_encode([
        'success' => true,
        'message' => 'Already logged in as admin',
        'redirect' => 'dashboard.php'
    ]);
    exit;
}

// Perform automatic login
$result = $auth->login($autoLoginUsername, $autoLoginPassword);

if ($result['success']) {
    // Generate CSRF token for the session
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Automatic admin login successful',
        'admin' => $result['admin'],
        'redirect' => 'dashboard.php'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => $result['message']
    ]);
}
?>