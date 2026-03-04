<?php
/**
 * User Login Process
 * 
 * Professional user authentication with comprehensive security
 * Handles both web form and API requests for user login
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
require_once __DIR__ . '/../core/Helpers.php';

// Initialize session using Session class
Session::init();

// Set security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Professional debug log
error_log("LOGIN ATTEMPT: " . date('Y-m-d H:i:s') . " | Method: " . $_SERVER['REQUEST_METHOD'] . " | URI: " . $_SERVER['REQUEST_URI'] . " | IP: " . $_SERVER['REMOTE_ADDR']);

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
            header('Location: ' . BASE_URL . '/login?error=' . urlencode($error));
        }
        exit;
    }
    
    // SENIOR MINDSET: Comprehensive input validation with multiple security layers
    $identifier = Security::sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';
    $remember = isset($_POST['remember']) ? 1 : 0;
    
    // Determine if this is an API request
    $isApiRequest = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false || 
                   strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false;
    
    // Set headers for API requests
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
            header('Location: ' . BASE_URL . '/login?error=' . urlencode($error));
        }
        exit;
    }
    
    // Rate limiting: 5 attempts per 15 minutes per IP
    $ip = $_SERVER['REMOTE_ADDR'];
    $rate_limit_key = 'login_attempts_' . md5($ip);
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
            header('Location: ' . BASE_URL . '/login?error=' . urlencode($error));
        }
        exit;
    }
    
    // Update rate limit tracking
    $_SESSION[$rate_limit_key] = [
        'count' => $attempts['count'] + 1,
        'last_attempt' => $current_time
    ];
    
    // SENIOR MINDSET: Comprehensive input validation
    $validation_errors = [];
    
    // Identifier validation (email or phone)
    if (empty($identifier)) {
        $validation_errors['identifier'] = VALIDATION_REQUIRED;
    } elseif (!filter_var($identifier, FILTER_VALIDATE_EMAIL) && !preg_match('/^[0-9]{10,15}$/', $identifier)) {
        $validation_errors['identifier'] = 'Please enter a valid email address or phone number';
    }
    
    // Password validation
    if (empty($password)) {
        $validation_errors['password'] = VALIDATION_REQUIRED;
    } elseif (strlen($password) < PASSWORD_MIN_LENGTH) {
        $validation_errors['password'] = VALIDATION_PASSWORD_MIN;
    } elseif (strlen($password) > PASSWORD_MAX_LENGTH) {
        $validation_errors['password'] = 'Password cannot exceed ' . PASSWORD_MAX_LENGTH . ' characters';
    }
    
    if (!empty($validation_errors)) {
        if ($isApiRequest) {
            http_response_code(422);
            echo json_encode(['success' => false, 'errors' => $validation_errors]);
        } else {
            $error_string = implode(', ', $validation_errors);
            header('Location: ' . BASE_URL . '/login?error=' . urlencode($error_string));
        }
        exit;
    }
    
    // SENIOR MINDSET: Professional authentication using Auth class
    $auth = new Auth();
    $result = $auth->authenticate([
        'email' => $identifier,
        'password' => $password
    ]);
    
    if (!$result['success']) {
        // Log failed login attempt
        error_log("LOGIN FAILED: Identifier=$identifier, IP=" . $_SERVER['REMOTE_ADDR'] . ", Reason=" . $result['error']);
        
        if ($isApiRequest) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => $result['error']]);
        } else {
            header('Location: ' . BASE_URL . '/login?error=' . urlencode($result['error']));
        }
        exit;
    }
    
    // SENIOR MINDSET: Check if user needs email verification
    if (isset($result['user']['account_status']) && $result['user']['account_status'] === STATUS_PENDING) {
        error_log("LOGIN PENDING: User needs verification - ID=" . $result['user']['id']);
        
        if ($isApiRequest) {
            http_response_code(403);
            echo json_encode([
                'success' => false, 
                'error' => 'Please verify your email address before logging in',
                'requires_verification' => true
            ]);
        } else {
            header('Location: ' . BASE_URL . '/verify_otp');
        }
        exit;
    }
    
    // SENIOR MINDSET: Successful login - create secure session
    $user = $result['user'];
    
    // Session management with remember me functionality
    $session_lifetime = $remember ? (30 * 24 * 60 * 60) : SESSION_LIFETIME; // 30 days if remember, else 2 hours
    
    // Only set session cookie parameters if headers haven't been sent and session isn't already active
    if (!headers_sent() && session_status() === PHP_SESSION_ACTIVE) {
        $session_params = session_get_cookie_params();
        $session_params['lifetime'] = $session_lifetime;
        $session_params['httponly'] = true;
        $session_params['samesite'] = 'Strict';
        
        if (!IS_DEVELOPMENT) {
            $session_params['secure'] = true;
        }
        
        session_set_cookie_params(
            $session_params['lifetime'],
            $session_params['path'],
            $session_params['domain'],
            $session_params['secure'],
            $session_params['httponly']
        );
    }
    
    // Regenerate session ID for security
    session_regenerate_id(true);
    
    // Set session data
    $_SESSION[SESSION_USER_ID] = $user['id'];
    $_SESSION[SESSION_USER_NAME] = $user['name'];
    $_SESSION[SESSION_USER_EMAIL] = $user['email'];
    $_SESSION[SESSION_USER_PHONE] = $user['phone'];
    $_SESSION[SESSION_USER_ROLE] = $user['user_role'] ?? ROLE_CUSTOMER;
    $_SESSION['login_time'] = time();
    $_SESSION['remember'] = $remember;
    
    // Generate new CSRF token for the session
    $_SESSION['csrf_token'] = Security::generateCSRFToken();
    $_SESSION['csrf_token_expires'] = time() + 3600;
    
    // Clear OTP session data after successful login as per flow requirements
    unset($_SESSION['otp_verified']);
    unset($_SESSION['otp_verified_user_id']);
    unset($_SESSION['otp_verified_email']);
    unset($_SESSION['otp_verification']);
    unset($_SESSION['otp_failed_attempts']);
    
    // Clear rate limiting on successful login
    unset($_SESSION[$rate_limit_key]);
    
    // Merge guest cart to user cart if exists
    if (isset($_SESSION['guest_cart']) && !empty($_SESSION['guest_cart'])) {
        require_once __DIR__ . '/../config/Cart.php';
        $cart = new Cart();
        foreach ($_SESSION['guest_cart'] as $item) {
            $cart->addToCart($user['id'], $item['item_id'], $item['quantity'], [], false);
        }
        unset($_SESSION['guest_cart']);
    }
    
    // Log successful login
    error_log("LOGIN SUCCESS: User ID=" . $user['id'] . ", Email=" . $user['email'] . ", IP=" . $_SERVER['REMOTE_ADDR']);
    
    // Success response
    if ($isApiRequest) {
        echo json_encode([
            'success' => true,
            'message' => 'Login successful',
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'phone' => $user['phone'],
                'role' => $user['user_role'] ?? ROLE_CUSTOMER
            ]
        ]);
    } else {
        // Redirect to /menu as per flow requirements after successful login
        $redirect_url = BASE_URL . '/menu';
        
        // Check if user was trying to access a specific page before login (override for OTP flow)
        $original_request = $_SESSION['login_redirect_url'] ?? null;
        if ($original_request && !isset($_SESSION['otp_verified'])) {
            $redirect_url = $original_request;
            unset($_SESSION['login_redirect_url']);
        }
        
        // Redirect based on user role for admin users (customers go to menu)
        switch ($user['user_role'] ?? ROLE_CUSTOMER) {
            case ROLE_ADMIN:
            case ROLE_SUPER_ADMIN:
                $redirect_url = BASE_URL . '/admin/dashboard';
                break;
            case ROLE_DELIVERY:
                $redirect_url = BASE_URL . '/delivery/dashboard';
                break;
            case ROLE_CUSTOMER:
            default:
                // Customer goes to menu page after successful login (OTP flow)
                $redirect_url = BASE_URL . '/menu';
                break;
        }
        
        // Set flash message instead of URL parameter
        require_once __DIR__ . '/../core/Helpers.php';
        Helpers::setSuccessMessage('Login successful! Welcome back, ' . $user['name'] . '!');
        header('Location: ' . $redirect_url);
    }
    exit;
    
} catch (Exception $e) {
    error_log("LOGIN FATAL ERROR: " . $e->getMessage());
    $error_message = IS_DEVELOPMENT ? $e->getMessage() : 'Login failed. Please try again.';
    
    if ($isApiRequest) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $error_message]);
    } else {
        header('Location: ' . BASE_URL . '/login?error=' . urlencode($error_message));
    }
    exit;
}
?>