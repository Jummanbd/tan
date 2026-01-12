<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/AuthAdmin.php';
require_once __DIR__ . '/../classes/Security.php';

// Start session with proper configuration for localhost
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', 0);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    error_log("Admin login attempt for email: $email");
    
    if (empty($email) || empty($password)) {
        header('Location: ../admin/login.php?error=' . urlencode('Email and password are required'));
        exit;
    }
    
    // CSRF validation
    if (!isset($_SESSION['csrf_token']) || $csrf_token !== $_SESSION['csrf_token']) {
        error_log("CSRF token mismatch for admin email: $email");
        header('Location: ../admin/login.php?error=' . urlencode('Invalid request - please refresh and try again'));
        exit;
    }
    
    try {
        // Use AuthAdmin class for login
        $authAdmin = new AuthAdmin();
        $result = $authAdmin->login($email, $password);
        
        error_log("Admin login result for email: $email - Success: " . ($result['success'] ? 'Yes' : 'No') . " Message: " . $result['message']);
        
        if (!$result['success']) {
            header('Location: ../admin/login.php?error=' . urlencode($result['message']));
            exit;
        }
        
        error_log("Admin login successful for email: $email, role: " . $result['admin']['role']);
        
        // Redirect to admin dashboard
        header('Location: ../admin/dashboard.php');
        exit;
        
    } catch (Exception $e) {
        error_log("Admin login error: " . $e->getMessage());
        header('Location: ../admin/login.php?error=' . urlencode('Admin login failed. Please try again.'));
        exit;
    }
}

header('Location: ../admin/login.php');
exit;
?>