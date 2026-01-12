<?php
/**
 * Auto Login Redirect Page
 * This page automatically logs in the admin and redirects to dashboard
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

// Check if already logged in
if ($auth->isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// Perform automatic login
$autoLoginUsername = 'admin';
$autoLoginPassword = 'admin123';

$result = $auth->login($autoLoginUsername, $autoLoginPassword);

if ($result['success']) {
    // Generate CSRF token for the session
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    
    // Redirect to dashboard
    header('Location: dashboard.php');
    exit;
} else {
    // If auto login fails, show error or redirect to manual login
    echo "<h1>Auto Login Failed</h1>";
    echo "<p>Error: " . htmlspecialchars($result['message']) . "</p>";
    echo "<p><a href='login.php'>Click here to login manually</a></p>";
}
?>