<?php
/**
 * Resend Verification Email Handler
 * 
 * Resends verification email for user registration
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

// Get and validate CSRF token
$csrf_token = $_POST['csrf_token'] ?? '';
if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
    header('Location: ' . BASE_URL . '/verify_email?error=' . urlencode('Invalid security token'));
    exit;
}

// Get POST data
$email = Security::sanitizeInput($_POST['email'] ?? '');

if (empty($email) || !Security::validateEmail($email)) {
    header('Location: ' . BASE_URL . '/verify_email?error=' . urlencode('Valid email address is required'));
    exit;
}

try {
    $db = Database::getInstance();
    
    // Find user by email
    $sql = "SELECT id, name, email, account_status FROM " . TABLE_USERS . " WHERE email = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        header('Location: ' . BASE_URL . '/verify_email?error=' . urlencode('Email address not found'));
        exit;
    }
    
    if ($user['account_status'] === STATUS_ACTIVE) {
        header('Location: ' . BASE_URL . '/verify_email?error=' . urlencode('Account is already verified'));
        exit;
    }
    
    // Generate new verification token
    $token = bin2hex(random_bytes(32));
    $tokenExpiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));
    
    // Update user with new token
    $updateSql = "UPDATE " . TABLE_USERS . " 
                  SET token = ?, token_expired_at = ? 
                  WHERE id = ?";
    $updateStmt = $db->prepare($updateSql);
    $result = $updateStmt->execute([$token, $tokenExpiresAt, $user['id']]);
    
    if ($result) {
        // Store verification data in session
        $_SESSION['email_verification'] = [
            'user_id' => $user['id'],
            'type' => 'email',
            'recipient' => $email,
            'token' => $token,
            'sent_at' => time(),
            'expires_at' => $tokenExpiresAt
        ];
        
        // Send verification email (demo implementation)
        $verificationLink = APP_URL . "/auth/verify_email";
        $emailSubject = "Verify Your Email Address";
        $emailBody = "
        Hello {$user['name']},
        
        Thank you for registering with Restaurant Delivery!
        
        Please click the link below to verify your email address:
        $verificationLink
        
        Email: $email
        Token: $token
        
        This link will expire in 24 hours.
        
        If you didn't create an account, please ignore this email.
        
        Best regards,
        Restaurant Delivery Team
        ";
        
        // Log for demo (in production, use actual email service)
        error_log("Verification email sent to $email with token: $token");
        
        // Set flash message instead of URL parameter
        require_once __DIR__ . '/../core/Helpers.php';
        Helpers::setSuccessMessage('Verification email sent successfully. Please check your inbox.');
        header('Location: ' . BASE_URL . '/verify_email');
        exit;
    } else {
        header('Location: ' . BASE_URL . '/verify_email?error=' . urlencode('Failed to resend verification email'));
        exit;
    }
    
} catch (Exception $e) {
    error_log("Resend verification error: " . $e->getMessage());
    header('Location: ' . BASE_URL . '/verify_email?error=' . urlencode('An error occurred while resending verification email'));
    exit;
}
?>