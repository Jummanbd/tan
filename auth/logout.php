<?php
/**
 * Logout Process
 * 
 * Professional logout with secure session destruction
 * Clears user session and redirects to login with success message
 * 
 * @package RestaurantDelivery\auth
 * @author RestaurantDelivery Team
 * @version 1.0.0
 */

// Include required files in correct order
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Helpers.php';

// Initialize session using Session class
Session::init();

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

// Professional logout process
try {
    $auth = new Auth();
    
    // Validate CSRF token for POST requests (more secure)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $csrf_token = $_POST['csrf_token'] ?? '';
        if (!$auth->validateCsrfToken($csrf_token)) {
            error_log("LOGOUT CSRF ERROR: Invalid CSRF token from IP: " . $_SERVER['REMOTE_ADDR']);
            header('Location: ' . BASE_URL . '/login?error=' . urlencode('Security token expired. Please try again.'));
            exit;
        }
    }
    // For GET requests, we'll allow logout for user convenience but log it
    elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
        error_log("LOGOUT INFO: GET request logout from IP: " . $_SERVER['REMOTE_ADDR'] . " | User-Agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'));
    }
    
    $result = $auth->logout();
    
    if ($result['success']) {
        // Log successful logout with user info if available
        $user_id = $_SESSION[SESSION_USER_ID] ?? 'Unknown';
        $user_email = $_SESSION[SESSION_USER_EMAIL] ?? 'Unknown';
        error_log("LOGOUT SUCCESS: User ID: {$user_id}, Email: {$user_email} logged out at " . date('Y-m-d H:i:s') . " | IP: " . $_SERVER['REMOTE_ADDR']);
        
        // Clear any remember me cookies
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, SESSION_PATH, SESSION_DOMAIN, SESSION_SECURE, SESSION_HTTPONLY);
        }
        
        // Clear any additional session cookies
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, SESSION_PATH, SESSION_DOMAIN, SESSION_SECURE, SESSION_HTTPONLY);
        }
        
        // Set flash message for better UX
        require_once __DIR__ . '/../core/Helpers.php';
        Helpers::setSuccessMessage('You have been logged out successfully.');
        header('Location: ' . BASE_URL . '/login');
    } else {
        // Log logout error with details
        $error_details = $result['error'] ?? 'Unknown error';
        error_log("LOGOUT ERROR: {$error_details} | IP: " . $_SERVER['REMOTE_ADDR'] . " | Time: " . date('Y-m-d H:i:s'));
        
        // Redirect to login with error message
        header('Location: ' . BASE_URL . '/login?error=' . urlencode('Logout failed. Please try again.'));
    }
    exit;
    
} catch (Exception $e) {
    // Log exception
    error_log("LOGOUT FATAL ERROR: " . $e->getMessage());
    
    // Redirect to login with error message
    header('Location: ' . BASE_URL . '/login?error=' . urlencode('An error occurred during logout. Please try again.'));
    exit;
}
?>