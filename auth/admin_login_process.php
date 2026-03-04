<?php
/**
 * Admin Login Process
 * 
 * Professional admin authentication with comprehensive security
 * Validates input, checks email exists, verifies password,
 * checks role = super_admin, checks status = active,
 * sets secure session, redirects to dashboard
 * 
 * @package RestaurantDelivery\auth
 * @version 1.0.0
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/AuthAdmin.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../core/Helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', 0);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

error_log("ADMIN LOGIN ATTEMPT: " . date('Y-m-d H:i:s') . " | IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/login');
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$csrf_token = $_POST['csrf_token'] ?? '';

error_log("ADMIN LOGIN: Email=$email, HasCSRFToken=" . (isset($_SESSION['csrf_token']) ? 'yes' : 'no'));

if (empty($email) || empty($password)) {
    Helpers::setErrorMessage('Email and password are required');
    header('Location: ' . BASE_URL . '/admin/login');
    exit;
}

if (!isset($_SESSION['csrf_token']) || empty($csrf_token) || $csrf_token !== $_SESSION['csrf_token']) {
    error_log("ADMIN LOGIN: CSRF token mismatch. Session: " . ($_SESSION['csrf_token'] ?? 'none') . " | Form: " . $csrf_token);
    Helpers::setErrorMessage('Invalid request token. Please refresh and try again');
    header('Location: ' . BASE_URL . '/admin/login');
    exit;
}

$ip = $_SERVER['REMOTE_ADDR'];
$rate_limit_key = 'admin_login_attempts_' . md5($ip);
$current_time = time();
$attempts = $_SESSION[$rate_limit_key] ?? ['count' => 0, 'last_attempt' => 0];

if ($current_time - $attempts['last_attempt'] > 900) {
    $attempts = ['count' => 0, 'last_attempt' => $current_time];
}

if ($attempts['count'] >= 5) {
    $wait_time = ceil((900 - ($current_time - $attempts['last_attempt'])) / 60);
    Helpers::setErrorMessage("Too many attempts. Please wait {$wait_time} minutes before trying again");
    header('Location: ' . BASE_URL . '/admin/login');
    exit;
}

$_SESSION[$rate_limit_key] = [
    'count' => $attempts['count'] + 1,
    'last_attempt' => $current_time
];

try {
    $authAdmin = new AuthAdmin();
    $result = $authAdmin->login($email, $password);
    
    if (!$result['success']) {
        error_log("ADMIN LOGIN FAILED: Email=$email, Reason=" . $result['message']);
        Helpers::setErrorMessage($result['message']);
        header('Location: ' . BASE_URL . '/admin/login');
        exit;
    }
    
    error_log("ADMIN LOGIN SUCCESS: Email=$email, Role=" . $result['admin']['role']);
    
    unset($_SESSION[$rate_limit_key]);
    
    $adminName = $result['admin']['name'];
    $adminRole = $result['admin']['role'] ?? 'admin';
    $roleLabel = ($adminRole === ROLE_SUPER_ADMIN) ? 'Super Admin' : ucfirst($adminRole);
    
    Helpers::setSuccessMessage('Welcome back, ' . $roleLabel . ' ' . $adminName . '!');
    header('Location: ' . BASE_URL . '/admin/dashboard');
    exit;
    
} catch (Exception $e) {
    error_log("ADMIN LOGIN ERROR: " . $e->getMessage());
    Helpers::setErrorMessage('Login failed. Please try again');
    header('Location: ' . BASE_URL . '/admin/login');
    exit;
}