<?php
/**
 * Registration Process Script
 * 
 * Professional user registration with security-first approach
 * Handles both web form and API requests for user registration
 * 
 * @package RestaurantDelivery\auth
 * @author RestaurantDelivery Team
 * @version 1.0.0
 */

// Include required files
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../core/Auth.php';

// Ensure no output before headers
if (!ob_get_level()) {
    ob_start();
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Professional debug log (only log, no output)
error_log("REGISTRATION ATTEMPT: " . date('Y-m-d H:i:s') . " | Method: " . $_SERVER['REQUEST_METHOD'] . " | URI: " . $_SERVER['REQUEST_URI'] . " | IP: " . $_SERVER['REMOTE_ADDR']);

// Ensure no output before redirect processing
if (ob_get_level()) ob_clean();

try {
    // Method validation
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        $response = ['success' => false, 'error' => 'Method not allowed'];
        
        // Check if it's an API request
        if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
            header('Content-Type: application/json');
            echo json_encode($response);
    } else {
        // Clean any output before redirect
        if (ob_get_length()) ob_clean();
        
        header('Location: ' . BASE_URL . '/register?error=' . urlencode($error_message));
    }
    exit;
}
    
    // SENIOR MINDSET: Comprehensive input validation with multiple security layers
    $name = Security::sanitizeInput($_POST['name'] ?? '');
    $email = Security::sanitizeInput($_POST['email'] ?? '');
    $phone = Security::sanitizeInput($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirmation = $_POST['password_confirmation'] ?? '';
    $terms = isset($_POST['terms']) ? 1 : 0;
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    // Determine if this is an API request
    $isApiRequest = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false || 
                   strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false;
    
    if ($isApiRequest) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
    }
    
    // CSRF Token validation - critical security check
    if (!Security::validateCSRFToken($csrf_token)) {
        $error = 'Invalid request token. Please refresh page and try again.';
        if ($isApiRequest) {
            http_response_code(419);
            echo json_encode(['success' => false, 'error' => $error]);
        } else {
            header('Location: /tanone/register?error=' . urlencode($error));
        }
        exit;
    }
    
    // Rate limiting: 5 attempts per 15 minutes per IP
    $ip = $_SERVER['REMOTE_ADDR'];
    $rate_limit_key = 'register_attempts_' . md5($ip);
    $current_time = time();
    $attempts = $_SESSION[$rate_limit_key] ?? ['count' => 0, 'last_attempt' => 0];
    
    // Reset attempts if 15 minutes have passed
    if ($current_time - $attempts['last_attempt'] > 900) {
        $attempts = ['count' => 0, 'last_attempt' => $current_time];
    }
    
    // Check rate limit: 5 attempts per 15 minutes
    if ($attempts['count'] >= 5) {
        $wait_time = ceil((900 - ($current_time - $attempts['last_attempt'])) / 60);
        $error = "Too many attempts. Please wait {$wait_time} minutes before trying again.";
        if ($isApiRequest) {
            http_response_code(429);
            echo json_encode(['success' => false, 'error' => $error]);
        } else {
            // Clean any output before redirect
            if (ob_get_length()) ob_clean();
            
            header('Location: ' . BASE_URL . '/register?error=' . urlencode($error));
        }
        exit;
    }
    
    // Update rate limit tracking
    $_SESSION[$rate_limit_key] = [
        'count' => $attempts['count'] + 1,
        'last_attempt' => $current_time
    ];
    
    // SENIOR MINDSET: Comprehensive backend validation - trust nothing
    $validation_errors = [];
    
    // Name validation
    if (empty($name)) {
        $validation_errors['name'] = VALIDATION_REQUIRED;
    } elseif (strlen($name) < 2) {
        $validation_errors['name'] = 'Name must be at least 2 characters';
    } elseif (strlen($name) > NAME_MAX_LENGTH) {
        $validation_errors['name'] = 'Name cannot exceed ' . NAME_MAX_LENGTH . ' characters';
    } elseif (!preg_match('/^[a-zA-Z\s\-\'\.]+$/', $name)) {
        $validation_errors['name'] = 'Name can only contain letters, spaces, hyphens, apostrophes, and periods';
    }
    
    // Email validation
    if (empty($email)) {
        $validation_errors['email'] = VALIDATION_REQUIRED;
    } elseif (!Security::validateEmail($email)) {
        $validation_errors['email'] = VALIDATION_EMAIL;
    } elseif (strlen($email) > 254) {
        $validation_errors['email'] = 'Email cannot exceed 254 characters';
    }
    
    // Phone validation
    if (empty($phone)) {
        $validation_errors['phone'] = VALIDATION_REQUIRED;
    } elseif (!Security::validatePhone($phone)) {
        $validation_errors['phone'] = VALIDATION_PHONE;
    }
    
    // Password validation
    if (empty($password)) {
        $validation_errors['password'] = VALIDATION_REQUIRED;
    } elseif (strlen($password) < PASSWORD_MIN_LENGTH) {
        $validation_errors['password'] = VALIDATION_PASSWORD_MIN;
    } elseif (strlen($password) > PASSWORD_MAX_LENGTH) {
        $validation_errors['password'] = 'Password cannot exceed ' . PASSWORD_MAX_LENGTH . ' characters';
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$#&!])/', $password)) {
        $validation_errors['password'] = 'Password must contain at least one lowercase letter, one uppercase letter, one number, and one special character';
    }
    
    // Password confirmation
    if ($password !== $password_confirmation) {
        $validation_errors['password_confirmation'] = VALIDATION_PASSWORD_MATCH;
    }
    
    // Terms validation
    if (!$terms) {
        $validation_errors['terms'] = 'You must accept the terms and conditions';
    }
    
    if (!empty($validation_errors)) {
        if ($isApiRequest) {
            http_response_code(422);
            echo json_encode(['success' => false, 'errors' => $validation_errors]);
        } else {
            // Clean any output before redirect
            if (ob_get_length()) ob_clean();
            
            $error_string = implode(', ', $validation_errors);
            header('Location: ' . BASE_URL . '/register?error=' . urlencode($error_string));
        }
        exit;
    }
    
    // SENIOR MINDSET: Comprehensive duplicate checking with transaction safety
    $db = Database::getInstance();
    error_log("DATABASE: Connection established successfully");
    
    // Start transaction for data consistency
    $db->beginTransaction();
    error_log("DATABASE: Transaction started");
    
    try {
        // Log registration attempt
        error_log("Registration attempt: email=$email, phone=$phone, IP=" . $_SERVER['REMOTE_ADDR']);
        
        // Check if email already exists
        $email_check = $db->prepare("SELECT id FROM " . TABLE_USERS . " WHERE email = ?");
        $email_check->execute([$email]);
        if ($email_check->fetch()) {
            error_log("Registration failed: Email already exists - $email");
            $db->rollBack();
            $email_error = 'Email address is already registered';
            if ($isApiRequest) {
                http_response_code(409);
                echo json_encode(['success' => false, 'error' => $email_error]);
        } else {
            // Clean any output before redirect
            if (ob_get_length()) ob_clean();
            
            header('Location: ' . BASE_URL . '/register?error=' . urlencode($error));
        }
        exit;
        }
        
        // Check if phone already exists
        $phone_check = $db->prepare("SELECT id FROM " . TABLE_USERS . " WHERE phone = ?");
        $phone_check->execute([$phone]);
        if ($phone_check->fetch()) {
            error_log("Registration failed: Phone already exists - $phone");
            $db->rollBack();
            $phone_error = 'Phone number is already registered';
            if ($isApiRequest) {
                http_response_code(409);
                echo json_encode(['success' => false, 'error' => $phone_error]);
        } else {
            // Clean any output before redirect
            if (ob_get_length()) ob_clean();
            
            header('Location: ' . BASE_URL . '/register?error=' . urlencode($error));
        }
        exit;
        }
        
        // SENIOR MINDSET: Hash password using secure method
        $password_hash = password_hash($password, PASSWORD_ARGON2ID);
        
        // Generate professional OTP and hash it
        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otp_hash = password_hash($otp, PASSWORD_ARGON2ID);
        $otp_expires_at = date('Y-m-d H:i:s', time() + 900); // 15 minutes
        
        // Log OTP generation (without the actual OTP for security)
        error_log("OTP generated for user registration: email=$email, expires_at=$otp_expires_at");
        
        // Insert user with correct database structure
        $insert_user = $db->prepare("
            INSERT INTO " . TABLE_USERS . " 
            (name, email, phone, password_hash, account_status, email_verified, email_verification_token, email_verification_expires_at, created_at) 
            VALUES (?,?,?,?,?,?,?,?,NOW())
        ");
        
        $result = $insert_user->execute([
            $name,
            $email,
            $phone,
            $password_hash,
            STATUS_PENDING,
            0, // email_verified = false
            $otp_hash,
            $otp_expires_at
        ]);
        
        if (!$result) {
            $error_info = $insert_user->errorInfo();
            throw new Exception('Failed to create user account: ' . ($error_info[2] ?? 'Unknown error'));
        }
        
        $new_user_id = $db->lastInsertId();
        error_log("REGISTRATION SUCCESS: User ID $new_user_id created for email: $email");
        
        // Commit transaction
        $db->commit();
        error_log("DATABASE: Transaction committed successfully");
        
        // Include PHPMailer
        require_once __DIR__ . '/../lib/PHPMailer/send_mail.php';
        
        // SENIOR MINDSET: Send OTP via separate channel (email)
        $email_sent = sendOTP($email, $otp, $name);
        
        if (!$email_sent) {
            // Professional error handling - cleanup user if email fails
            error_log("CRITICAL: Registration email failed for $email from IP: $ip");
            $db->rollBack();
            
            // Delete user record since email verification failed
            $delete_user = $db->prepare("DELETE FROM " . TABLE_USERS . " WHERE id = ?");
            $delete_user->execute([$new_user_id]);
            
            $error = 'Failed to send verification email. Please check your email address and try again.';
            if ($isApiRequest) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $error]);
        } else {
            // Clean any output before redirect
            if (ob_get_length()) ob_clean();
            
            header('Location: ' . BASE_URL . '/register?error=' . urlencode($error));
        }
        exit;
        } else {
            error_log("SUCCESS: Registration email sent for User ID=" . $new_user_id . ", email=$email");
        }
        
        // Store OTP verification data in secure session
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $_SESSION['otp_verification'] = [
            'type' => 'email',
            'recipient' => $email,
            'sent_at' => time(),
            'user_id' => $new_user_id,
            'attempts_left' => 3,
            'expires_at' => time() + 900
        ];
        
        // Also store for verify_otp.php compatibility
        $_SESSION['email_verification'] = [
            'type' => 'email',
            'recipient' => $email,
            'sent_at' => time(),
            'user_id' => $new_user_id,
            'attempts_left' => 3,
            'expires_at' => time() + 900
        ];
        
        error_log("SESSION DATA: OTP verification stored for user ID: $new_user_id");
        
        // Clear rate limiting on successful registration
        unset($_SESSION[$rate_limit_key]);
        
        // Response based on request type
        if ($isApiRequest) {
            echo json_encode([
                'success' => true,
                'message' => 'Registration successful! Please check your email for verification code.',
                'user_id' => $new_user_id,
                'redirect' => BASE_URL . '/verify_otp'
            ]);
        } else {
            // Set flash message instead of URL parameter
            require_once __DIR__ . '/../core/Helpers.php';
            Helpers::setSuccessMessage('Registration successful! Please check your email for verification code.');
            
            // Clean any output before redirect
            if (ob_get_level()) ob_clean();
            
            header('Location: ' . BASE_URL . '/verify_otp');
        }
        exit;
        
    } catch (Exception $e) {
        if (isset($db)) {
            $db->rollBack();
        }
        error_log("Registration error for IP {$ip}: " . $e->getMessage());
        
        $error_message = IS_DEVELOPMENT ? $e->getMessage() : 'Registration failed. Please try again.';
        if ($isApiRequest) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => $error_message]);
    } else {
        // Clean any output before redirect
        if (ob_get_length()) ob_clean();
        
        header('Location: ' . BASE_URL . '/register?error=' . urlencode($error_message));
    }
    exit;
}
    
} catch (Exception $e) {
    error_log("REGISTRATION FATAL ERROR: " . $e->getMessage());
    $error_message = 'Registration service temporarily unavailable. Please try again later.';
    
    if ($isApiRequest) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $error_message]);
    } else {
        // Clean any output before redirect
        if (ob_get_length()) ob_clean();
        
        header('Location: ' . BASE_URL . '/register?error=' . urlencode($error_message));
    }
    exit;
}
?>