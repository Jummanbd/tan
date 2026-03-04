<?php
/**
 * Resend OTP Process
 * 
 * Senior-level OTP resend with rate limiting and security
 * Prevents OTP spam and abuse
 * 
 * @package RestaurantDelivery\auth
 * @author RestaurantDelivery Team
 * @version 1.0.0
 */

// Include required files
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../core/Auth.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    // Rate limiting: 3 resend requests per 15 minutes
    $ip = $_SERVER['REMOTE_ADDR'];
    $rate_limit_key = 'resend_otp_' . md5($ip);
    $current_time = time();
    $attempts = $_SESSION[$rate_limit_key] ?? ['count' => 0, 'last_attempt' => 0];
    
    // Reset attempts if 15 minutes have passed
    if ($current_time - $attempts['last_attempt'] > 900) {
        $attempts = ['count' => 0, 'last_attempt' => $current_time];
    }
    
    // Check rate limit
    if ($attempts['count'] >= 3) {
        $wait_time = ceil((900 - ($current_time - $attempts['last_attempt'])) / 60);
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'error' => "Too many resend requests. Please wait {$wait_time} minutes before trying again."
        ]);
        exit;
    }
    
    // Get input data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid input data']);
        exit;
    }
    
    // CSRF Token validation
    $csrf_token = $input['csrf_token'] ?? '';
    if (!Security::validateCSRFToken($csrf_token)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
        exit;
    }
    
    $verification_type = isset($input['verification_type']) ? Security::sanitizeInput($input['verification_type']) : 'email';
    
    // Check if user has OTP session (not SESSION_USER_ID - that's for logged in users)
    if (!isset($_SESSION['otp_verification']) || !isset($_SESSION['otp_verification']['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'No active verification session. Please start a new verification.']);
        exit;
    }
    
    // Get user ID from OTP session
    $user_id = $_SESSION['otp_verification']['user_id'];
    
    if (!$user_id) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'User session not found']);
        exit;
    }
    
    // Get user data
    $db = Database::getInstance();
    $user_query = "SELECT id, name, email, phone FROM " . TABLE_USERS . " WHERE id = ?";
    $user_stmt = $db->prepare($user_query);
    $user_stmt->execute([$user_id]);
    $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'User not found']);
        exit;
    }
    
    // Generate new OTP and hash
    $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $otp_hash = password_hash($otp, PASSWORD_ARGON2ID);
    $otp_expires_at = date('Y-m-d H:i:s', time() + 300); // 5 minutes
    
    // Update user with new OTP
    $db->beginTransaction();
    
    try {
        if ($verification_type === 'email') {
            $update_query = "
                UPDATE " . TABLE_USERS . " 
                SET email_verification_token = ?, email_verification_expires_at = ? 
                WHERE id = ?
            ";
            $recipient = $user['email'];
        } else {
            $update_query = "
                UPDATE " . TABLE_USERS . " 
                SET phone_verification_code = ?, phone_verification_expires_at = ? 
                WHERE id = ?
            ";
            $recipient = $user['phone'];
        }

        $update_stmt = $db->prepare($update_query);
        $result = $update_stmt->execute([$otp_hash, $otp_expires_at, $user_id]);
        
        if (!$result) {
            throw new Exception('Failed to update OTP');
        }
        
        // Include PHPMailer
        require_once __DIR__ . '/../lib/PHPMailer/send_mail.php';
        
        // Send OTP via email
        $email_sent = sendOTP($user['email'], $otp, $user['name']);
        
        if (!$email_sent) {
            throw new Exception('Failed to send OTP email');
        }
        
        $db->commit();
        
        // Update rate limit tracking
        $_SESSION[$rate_limit_key] = [
            'count' => $attempts['count'] + 1,
            'last_attempt' => $current_time
        ];
        
        // Update session with new sent time
        $_SESSION['otp_verification']['sent_at'] = time();
        
        // Mask recipient for security
        $masked_recipient = $verification_type === 'email' 
            ? substr($recipient, 0, 3) . '***' . substr($recipient, strpos($recipient, '@'))
            : substr($recipient, 0, 3) . '******' . substr($recipient, -3);
        
        echo json_encode([
            'success' => true,
            'message' => 'New OTP sent successfully',
            'recipient' => $masked_recipient,
            'expires_in' => 300
        ]);
        
    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    error_log("Resend OTP error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to resend OTP']);
}
