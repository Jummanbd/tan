<?php
/**
 * Email Verification Handler
 * 
 * Simple email verification for user registration
 * 
 * @package RestaurantDelivery\auth
 * @author RestaurantDelivery Team
 * @version 1.0.0
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only handle POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/login');
    exit;
}

// Get POST data
$email = Security::sanitizeInput($_POST['email'] ?? '');
$token = Security::sanitizeInput($_POST['token'] ?? '');

if (empty($email) || empty($token)) {
    header('Location: ' . BASE_URL . '/verify_otp?error=' . urlencode('Invalid verification request'));
    exit;
}

try {
    $db = Database::getInstance();
    
    // Find user by email and verification token
    $sql = "SELECT id, name, email, token, token_expired_at FROM " . TABLE_USERS . " 
            WHERE email = ? AND account_status = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$email, STATUS_PENDING]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        header('Location: ' . BASE_URL . '/verify_otp?error=' . urlencode('Invalid verification link or account already verified'));
        exit;
    }
    
    // Check if token matches and hasn't expired
    if (!hash_equals($user['token'], $token) || strtotime($user['token_expired_at']) < time()) {
        header('Location: ' . BASE_URL . '/verify_otp?error=' . urlencode('Invalid or expired verification link'));
        exit;
    }
    
    // Activate account
    $updateSql = "UPDATE " . TABLE_USERS . " 
                  SET account_status = ?, verifiedEmail = ?, token = NULL, token_expired_at = NULL 
                  WHERE id = ?";
    $updateStmt = $db->prepare($updateSql);
    $result = $updateStmt->execute([STATUS_ACTIVE, 1, $user['id']]);
    
    if ($result) {
        // Clear verification session
        unset($_SESSION['email_verification']);
        
        // Create user session
        $_SESSION[SESSION_USER_ID] = $user['id'];
        $_SESSION[SESSION_USER_NAME] = $user['name'];
        $_SESSION[SESSION_USER_EMAIL] = $user['email'];
        $_SESSION[SESSION_USER_ROLE] = ROLE_CUSTOMER;
        $_SESSION['login_time'] = time();
        
        // Set flash message instead of URL parameter
        require_once __DIR__ . '/../core/Helpers.php';
        Helpers::setSuccessMessage('Account verified successfully! You can now login.');
        header('Location: ' . BASE_URL . '/');
        exit;
    } else {
        header('Location: ' . BASE_URL . '/verify_otp?error=' . urlencode('Verification failed. Please try again.'));
        exit;
    }
    
} catch (Exception $e) {
    error_log("Email verification error: " . $e->getMessage());
    header('Location: ' . BASE_URL . '/verify_otp?error=' . urlencode('An error occurred during verification'));
    exit;
}
?>