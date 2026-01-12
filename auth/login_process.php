<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Security.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    // Debug logging
    error_log("Login attempt for email: $email");
    
    if (empty($email) || empty($password)) {
        header('Location: ../pages/login.php?error=' . urlencode('Email and password are required'));
        exit;
    }
    
    // CSRF validation
    if (!isset($_SESSION['csrf_token']) || $csrf_token !== $_SESSION['csrf_token']) {
        error_log("CSRF token mismatch for email: $email");
        header('Location: ../pages/login.php?error=' . urlencode('Invalid request - please refresh and try again'));
        exit;
    }
    
    try {
        $db = new Database();
        
        // Get user by email
        $stmt = $db->prepare("SELECT id, name, email, phone, password_hash, account_status FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        error_log("User found: " . ($user ? "Yes" : "No"));
        
        if (!$user) {
            header('Location: ../pages/login.php?error=' . urlencode('Invalid email or password'));
            exit;
        }
        
        if ($user['account_status'] !== 'active') {
            header('Location: ../pages/login.php?error=' . urlencode('Account is not active'));
            exit;
        }
        
        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            error_log("Password verification failed for email: $email");
            header('Location: ../pages/login.php?error=' . urlencode('Invalid email or password'));
            exit;
        }
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_phone'] = $user['phone'];
        $_SESSION['login_time'] = time();
        
        // Update last login
        $updateStmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $updateStmt->execute([$user['id']]);
        
        error_log("Login successful for email: $email");
        
        // Redirect to main page
        header('Location: ../pages/index.php');
        exit;
        
    } catch (Exception $e) {
        error_log("Login error: " . $e->getMessage());
        header('Location: ../pages/login.php?error=' . urlencode('Login failed. Please try again.'));
        exit;
    }
}

header('Location: ../pages/login.php');
exit;
?>