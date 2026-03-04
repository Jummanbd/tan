<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../config/constants.php';

class AuthController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public function login() {
        // Handle both web form and API requests
        $isApiRequest = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false || 
                       strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false;
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            if ($isApiRequest) {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                return;
            } else {
                header('Location: ' . BASE_URL . '/register?error=' . urlencode('Method not allowed'));
                return;
            }
        }
        
        try {
            // Get input data from either JSON or form
            if ($isApiRequest) {
                header('Content-Type: application/json');
                header('Access-Control-Allow-Origin: *');
                header('Access-Control-Allow-Methods: POST, OPTIONS');
                header('Access-Control-Allow-Headers: Content-Type');
                
                $input = json_decode(file_get_contents('php://input'), true);
                if (!$input) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                    return;
                }
            } else {
                $input = $_POST;
            }
            
            // Get credentials (supports both email and phone)
            $email = Security::sanitizeInput($input['email'] ?? '');
            $phone = Security::sanitizeInput($input['phone'] ?? '');
            $password = $input['password'] ?? '';
            $identifier = $email ?: $phone;
            
            if (empty($identifier) || empty($password)) {
                if ($isApiRequest) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Email/Phone and password are required']);
                } else {
                    header('Location: ' . BASE_URL . '/login?error=' . urlencode('Email/Phone and password are required'));
                }
                return;
            }
            
            // Validate identifier (email or phone)
            if ($email && !Security::validateEmail($email)) {
                if ($isApiRequest) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => VALIDATION_EMAIL]);
                } else {
                    header('Location: ' . BASE_URL . '/login?error=' . urlencode(VALIDATION_EMAIL));
                }
                return;
            }
            
            if ($phone && !Security::validatePhone($phone)) {
                if ($isApiRequest) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => VALIDATION_PHONE]);
                } else {
                    header('Location: ' . BASE_URL . '/login?error=' . urlencode(VALIDATION_PHONE));
                }
                return;
            }
            
            if (strlen($password) < PASSWORD_MIN_LENGTH) {
                if ($isApiRequest) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => VALIDATION_PASSWORD_MIN]);
                } else {
                    header('Location: ' . BASE_URL . '/login?error=' . urlencode(VALIDATION_PASSWORD_MIN));
                }
                return;
            }
            
            // Authenticate
            $auth = new Auth();
            $result = $auth->authenticate(['email' => $identifier, 'password' => $password]);
            
            if ($result['success']) {
                if ($isApiRequest) {
                    echo json_encode([
                        'success' => true,
                        'message' => $result['message'],
                        'user' => $result['user']
                    ]);
                } else {
                    // Web redirect to profile page after successful login
                    header('Location: ' . BASE_URL . '/profile');
                    exit;
                }
            } else {
                if ($isApiRequest) {
                    http_response_code(401);
                    echo json_encode([
                        'success' => false,
                        'error' => $result['message']
                    ]);
                } else {
                    // Web redirect back to login with error
                    header('Location: ' . BASE_URL . '/login?error=' . urlencode($result['message']));
                    exit;
                }
        }
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            if ($isApiRequest) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Login failed. Please try again.']);
            } else {
                header('Location: ' . BASE_URL . '/login?error=' . urlencode('Login failed. Please try again.'));
                exit;
            }
        }
    }
    
    public function register() {
        // Handle both web form and API requests
        $isApiRequest = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false || 
                       strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false;
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            if ($isApiRequest) {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            } else {
                header('Location: ' . BASE_URL . '/register?error=' . urlencode('Method not allowed'));
            }
            return;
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
            if ($isApiRequest) {
                http_response_code(429);
                echo json_encode([
                    'success' => false,
                    'error' => "Too many attempts. Please wait {$wait_time} minutes before trying again."
                ]);
            } else {
                header('Location: ' . BASE_URL . '/register?error=' . urlencode("Too many attempts. Please wait {$wait_time} minutes before trying again."));
            }
            return;
        }
        
        // Update rate limit tracking
        $_SESSION[$rate_limit_key] = [
            'count' => $attempts['count'] + 1,
            'last_attempt' => $current_time
        ];
        
        try {
            // Get input data from either JSON or form
            if ($isApiRequest) {
                header('Content-Type: application/json');
                header('Access-Control-Allow-Origin: *');
                header('Access-Control-Allow-Methods: POST, OPTIONS');
                header('Access-Control-Allow-Headers: Content-Type');
                
                $input = json_decode(file_get_contents('php://input'), true);
                if (!$input) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                    return;
                }
            } else {
                $input = $_POST;
            }
            
            // SENIOR MINDSET: Comprehensive backend validation - trust nothing
            $name = Security::sanitizeInput($input['name'] ?? '');
            $email = Security::sanitizeInput($input['email'] ?? '');
            $phone = Security::sanitizeInput($input['phone'] ?? '');
            $password = $input['password'] ?? '';
            $password_confirmation = $input['password_confirmation'] ?? '';
            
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
            
            if (!empty($validation_errors)) {
                if ($isApiRequest) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'errors' => $validation_errors]);
                } else {
                    $error_string = implode(', ', $validation_errors);
                    header('Location: ' . BASE_URL . '/register?error=' . urlencode($error_string));
                }
                return;
            }
            
            // SENIOR MINDSET: Check for duplicates before creating user
            $db = Database::getInstance();
            
            // Check if email already exists
            $email_check = $db->prepare("SELECT id FROM " . TABLE_USERS . " WHERE email = ?");
            $email_check->execute([$email]);
            if ($email_check->fetch()) {
                $email_error = 'Email address is already registered';
                if ($isApiRequest) {
                    http_response_code(409);
                    echo json_encode(['success' => false, 'error' => $email_error]);
                } else {
                    header('Location: ' . BASE_URL . '/register?error=' . urlencode($email_error));
                }
                return;
            }
            
            // Check if phone already exists
            $phone_check = $db->prepare("SELECT id FROM " . TABLE_USERS . " WHERE phone = ?");
            $phone_check->execute([$phone]);
            if ($phone_check->fetch()) {
                $phone_error = 'Phone number is already registered';
                if ($isApiRequest) {
                    http_response_code(409);
                    echo json_encode(['success' => false, 'error' => $phone_error]);
                } else {
                    header('Location: ' . BASE_URL . '/register?error=' . urlencode($phone_error));
                }
                return;
            }
            
            // SENIOR MINDSET: Hash password using secure method
            $password_hash = password_hash($password, PASSWORD_ARGON2ID);
            
            // Generate OTP and hash it
            $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $otp_hash = password_hash($otp, PASSWORD_ARGON2ID);
            $otp_expires_at = date('Y-m-d H:i:s', time() + 300); // 5 minutes
            
            // Insert user with pending status
            $insert_user = $db->prepare("
                INSERT INTO " . TABLE_USERS . " 
                (name, email, phone, password_hash, account_status, email_verified, email_verification_token, email_verification_expires_at, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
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
                $error = 'Failed to create user account';
                if ($isApiRequest) {
                    http_response_code(500);
                    echo json_encode(['success' => false, 'error' => $error]);
                } else {
                    header('Location: /register?error=' . urlencode($error));
                }
                return;
            }
            
            // Include PHPMailer
            require_once __DIR__ . '/../lib/PHPMailer/send_mail.php';
            
            // SENIOR MINDSET: Send OTP via separate channel (email)
            $email_sent = sendOTP($email, $otp, $name);
            
            if (!$email_sent) {
                // Delete user if email failed to send
                $delete_user = $db->prepare("DELETE FROM " . TABLE_USERS . " WHERE email = ?");
                $delete_user->execute([$email]);
                
                $error = 'Failed to send verification email. Please try again.';
                if ($isApiRequest) {
                    http_response_code(500);
                    echo json_encode(['success' => false, 'error' => $error]);
                } else {
                    header('Location: /register?error=' . urlencode($error));
                }
                return;
            }
            
            // Store OTP verification data in session
            $_SESSION['otp_verification'] = [
                'type' => 'email',
                'recipient' => $email,
                'sent_at' => time(),
                'user_id' => $db->lastInsertId()
            ];
            
            if ($isApiRequest) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Registration successful. Please check your email for verification code.',
                    'redirect' => BASE_URL . '/verify_otp'
                ]);
            } else {
                // Set flash message instead of URL parameter
                require_once __DIR__ . '/../core/Helpers.php';
                Helpers::setSuccessMessage('Registration successful! Please check your email for verification code.');
                header('Location: ' . BASE_URL . '/verify_otp');
            }
            
        } catch (Exception $e) {
            error_log("Registration error: " . $e->getMessage());
            $error = 'Registration failed. Please try again.';
            if ($isApiRequest) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $error]);
            } else {
                header('Location: ' . BASE_URL . '/register?error=' . urlencode($error));
            }
        }
    }
    
    public function verifyOTP() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            return;
        }
        
        // SENIOR MINDSET: OTP verification with comprehensive security
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                // Handle form submission for web interface
                $input = $_POST;
            }
            
            $otp = Security::sanitizeInput($input['otp'] ?? '');
            $verification_type = Security::sanitizeInput($input['verification_type'] ?? 'email');
            
            // Validate OTP format
            if (empty($otp)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'OTP is required']);
                return;
            }
            
            if (!preg_match('/^\d{6}$/', $otp)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'OTP must be 6 digits']);
                return;
            }
            
            // Check OTP verification session
            if (!isset($_SESSION['otp_verification'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'No OTP verification session found']);
                return;
            }
            
            $otp_data = $_SESSION['otp_verification'];
            $user_id = $otp_data['user_id'];
            
            // SENIOR MINDSET: Verify OTP against database with proper security checks
            $db = Database::getInstance();
            
            if ($verification_type === 'email') {
                $query = "SELECT id, email_verification_token, email_verification_expires_at FROM " . TABLE_USERS . " WHERE id = ?";
            } else {
                $query = "SELECT id, phone_verification_code, phone_verification_expires_at FROM " . TABLE_USERS . " WHERE id = ?";
            }
            
            $stmt = $db->prepare($query);
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'User not found']);
                return;
            }
            
            // Check expiration
            $token_field = $verification_type === 'email' ? 'email_verification_expires_at' : 'phone_verification_expires_at';
            $expires_at = $user[$token_field];
            
            if (strtotime($expires_at) < time()) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'OTP has expired. Please request a new one.']);
                return;
            }
            
            // SENIOR MINDSET: Verify OTP hash (never stored in plaintext)
            $token_hash_field = $verification_type === 'email' ? 'email_verification_token' : 'phone_verification_code';
            $stored_hash = $user[$token_hash_field];
            
            if (!password_verify($otp, $stored_hash)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid OTP']);
                return;
            }
            
            // SENIOR MINDSET: Activate account and clear verification data
            $update_query = "
                UPDATE " . TABLE_USERS . " 
                SET account_status = ?, 
                    email_verified = ?, 
                    email_verification_token = NULL, 
                    email_verification_expires_at = NULL,
                    email_verified_at = NOW()
                WHERE id = ?
            ";
            
            $update_params = [STATUS_ACTIVE, 1, $user_id];
            
            if ($verification_type === 'phone') {
                $update_query = "
                    UPDATE " . TABLE_USERS . " 
                    SET account_status = ?, 
                        phone_verified = ?, 
                        phone_verification_code = NULL, 
                        phone_verification_expires_at = NULL,
                        phone_verified_at = NOW()
                    WHERE id = ?
                ";
                $update_params = [STATUS_ACTIVE, 1, $user_id];
            }
            
            $update_stmt = $db->prepare($update_query);
            $result = $update_stmt->execute($update_params);
            
            if (!$result) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to verify OTP']);
                return;
            }
            
            // Clear OTP session
            unset($_SESSION['otp_verification']);
            
            // Get updated user data for session
            $user_query = "SELECT id, name, email, phone, account_status, email_verified, phone_verified FROM " . TABLE_USERS . " WHERE id = ?";
            $user_stmt = $db->prepare($user_query);
            $user_stmt->execute([$user_id]);
            $verified_user = $user_stmt->fetch(PDO::FETCH_ASSOC);
            
            // SENIOR MINDSET: Create secure session
            session_regenerate_id(true);
            
            $_SESSION[SESSION_USER_ID] = $verified_user['id'];
            $_SESSION[SESSION_USER_NAME] = $verified_user['name'];
            $_SESSION[SESSION_USER_EMAIL] = $verified_user['email'];
            $_SESSION[SESSION_USER_PHONE] = $verified_user['phone'];
            $_SESSION[SESSION_USER_ROLE] = ROLE_CUSTOMER;
            
            echo json_encode([
                'success' => true,
                'message' => 'OTP verified successfully. Account activated.',
                'redirect' => '/profile'
            ]);
            
        } catch (Exception $e) {
            error_log("OTP verification error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'OTP verification failed']);
        }
    }
    
    public function resendOTP() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            return;
        }
        
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                $input = $_POST;
            }
            
            $verification_type = Security::sanitizeInput($input['verification_type'] ?? 'email');
            
            // Check if user is logged in
            if (!isset($_SESSION[SESSION_USER_ID])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Not authenticated']);
                return;
            }
            
            $user_id = $_SESSION[SESSION_USER_ID];
            
            // Get user data
            $db = Database::getInstance();
            $user_query = "SELECT id, name, email, phone FROM " . TABLE_USERS . " WHERE id = ?";
            $user_stmt = $db->prepare($user_query);
            $user_stmt->execute([$user_id]);
            $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'User not found']);
                return;
            }
            
            // Generate new OTP and hash
            $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $otp_hash = password_hash($otp, PASSWORD_ARGON2ID);
            $otp_expires_at = date('Y-m-d H:i:s', time() + 300); // 5 minutes
            
            // Update user with new OTP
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
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to generate new OTP']);
                return;
            }
            
            // Send OTP via email
            require_once __DIR__ . '/../lib/PHPMailer/send_mail.php';
            $email_sent = sendOTP($user['email'], $otp, $user['name']);
            
            if (!$email_sent) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to send OTP email']);
                return;
            }
            
            // Update session
            $_SESSION['otp_verification'] = [
                'type' => $verification_type,
                'recipient' => $recipient,
                'sent_at' => time(),
                'user_id' => $user_id
            ];
            
            echo json_encode([
                'success' => true,
                'message' => 'New OTP sent successfully',
                'recipient' => substr($recipient, 0, 3) . '***' . ($verification_type === 'email' ? substr($recipient, strpos($recipient, '@')) : substr($recipient, -3))
            ]);
            
        } catch (Exception $e) {
            error_log("Resend OTP error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to resend OTP']);
        }
    }
    
    public function googleOAuth() {
        // Professional Google OAuth implementation
        try {
            // Get authorization code from Google
            $code = $_GET['code'] ?? '';
            
            if (empty($code)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Authorization code required']);
                return;
            }
            
            // Exchange code for access token
            $tokenData = [
                'code' => $code,
                'client_id' => GOOGLE_CLIENT_ID,
                'client_secret' => GOOGLE_CLIENT_SECRET,
                'redirect_uri' => GOOGLE_REDIRECT_URI,
                'grant_type' => 'authorization_code'
            ];

            $ch = curl_init('https://oauth2.googleapis.com/token');
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($tokenData));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode !== 200) {
                error_log("Google OAuth Token Exchange Failed: " . $response);
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Failed to exchange authorization code']);
                return;
            }

            $tokenResponse = json_decode($response, true);
            if (!isset($tokenResponse['access_token'])) {
                error_log("Google OAuth Invalid Token Response");
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Failed to obtain access token']);
                return;
            }

            $accessToken = $tokenResponse['access_token'];

            // Get user information from Google
            $ch = curl_init('https://www.googleapis.com/oauth2/v2/userinfo');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $accessToken
            ]);

            $userResponse = curl_exec($ch);
            $userHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($userHttpCode !== 200) {
                error_log("Google OAuth User Info Failed: " . $userResponse);
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Failed to obtain user information']);
                return;
            }

            $googleUser = json_decode($userResponse, true);

            // Validate user data
            $googleId = $googleUser['id'] ?? '';
            $email = $googleUser['email'] ?? '';
            $name = Security::sanitizeInput($googleUser['name'] ?? '');
            $verifiedEmail = $googleUser['verified_email'] ?? false;

            if (empty($googleId) || empty($email) || empty($name)) {
                error_log("Google OAuth Incomplete Data");
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Incomplete user information from Google']);
                return;
            }

            if (!$verifiedEmail) {
                error_log("Google OAuth Unverified Email: " . $email);
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Email must be verified by Google']);
                return;
            }

            // Database operations
            $db = Database::getInstance();

            // Check for existing user with Google OAuth
            $existingUserQuery = "SELECT * FROM " . TABLE_USERS . " WHERE oauth_provider = 'google' AND oauth_id = ?";
            $existingUserStmt = $db->prepare($existingUserQuery);
            $existingUserStmt->execute([$googleId]);
            $existingOAuthUser = $existingUserStmt->fetch(PDO::FETCH_ASSOC);

            if ($existingOAuthUser) {
                // Existing user - validate status and login
                if ($existingOAuthUser['account_status'] !== STATUS_ACTIVE) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Account is not active']);
                    return;
                }

                // Update last login
                $updateQuery = "UPDATE " . TABLE_USERS . " SET last_login = NOW() WHERE id = ?";
                $updateStmt = $db->prepare($updateQuery);
                $updateStmt->execute([$existingOAuthUser['id']]);

                // Create session
                session_regenerate_id(true);
                
                $_SESSION[SESSION_USER_ID] = $existingOAuthUser['id'];
                $_SESSION[SESSION_USER_NAME] = $existingOAuthUser['name'];
                $_SESSION[SESSION_USER_EMAIL] = $existingOAuthUser['email'];
                $_SESSION[SESSION_USER_PHONE] = $existingOAuthUser['phone'];
                $_SESSION[SESSION_USER_ROLE] = $existingOAuthUser['user_role'] ?? ROLE_CUSTOMER;
                $_SESSION['oauth_provider'] = 'google';
                $_SESSION['oauth_id'] = $googleId;

                echo json_encode([
                    'success' => true,
                    'message' => 'Login successful',
                    'redirect' => 'http://localhost/tanone/profile'
                ]);

            } else {
                // Check if email exists with different auth method
                $emailUserQuery = "SELECT * FROM " . TABLE_USERS . " WHERE email = ?";
                $emailUserStmt = $db->prepare($emailUserQuery);
                $emailUserStmt->execute([$email]);
                $emailUser = $emailUserStmt->fetch(PDO::FETCH_ASSOC);

                if ($emailUser && $emailUser['oauth_provider'] !== 'google') {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Email already registered with different method']);
                    return;
                }

                // Create new user
                $insertQuery = "
                    INSERT INTO " . TABLE_USERS . " 
                    (name, email, phone, account_status, email_verified, oauth_provider, oauth_id, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                ";

                $insertStmt = $db->prepare($insertQuery);
                $result = $insertStmt->execute([
                    $name,
                    $email,
                    '', // Phone will be added later
                    STATUS_ACTIVE,
                    1, // Email verified
                    'google',
                    $googleId
                ]);

                if (!$result) {
                    error_log("Failed to create Google OAuth user");
                    http_response_code(500);
                    echo json_encode(['success' => false, 'error' => 'Failed to create account']);
                    return;
                }

                $newUserId = $db->lastInsertId();

                // Create session for new user
                session_regenerate_id(true);
                
                $_SESSION[SESSION_USER_ID] = $newUserId;
                $_SESSION[SESSION_USER_NAME] = $name;
                $_SESSION[SESSION_USER_EMAIL] = $email;
                $_SESSION[SESSION_USER_PHONE] = '';
                $_SESSION[SESSION_USER_ROLE] = ROLE_CUSTOMER;
                $_SESSION['oauth_provider'] = 'google';
                $_SESSION['oauth_id'] = $googleId;
                $_SESSION['new_oauth_user'] = true;

                echo json_encode([
                    'success' => true,
                    'message' => 'Account created successfully',
                    'redirect' => 'http://localhost/tanone/profile',
                    'new_user' => true
                ]);
            }

        } catch (Exception $e) {
            error_log("Google OAuth error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Authentication failed']);
        }
    }
    

    
    public function updateProfile() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: PUT, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            return;
        }
        
        // SENIOR MINDSET: Authenticate user first
        if (!isset($_SESSION[SESSION_USER_ID])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            return;
        }
        
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                return;
            }
            
            $user_id = $_SESSION[SESSION_USER_ID];
            $name = Security::sanitizeInput($input['name'] ?? '');
            $email = Security::sanitizeInput($input['email'] ?? '');
            $phone = Security::sanitizeInput($input['phone'] ?? '');
            
            // SENIOR MINDSET: Comprehensive validation
            $validation_errors = [];
            
            if (empty($name)) {
                $validation_errors['name'] = VALIDATION_REQUIRED;
            } elseif (strlen($name) > NAME_MAX_LENGTH) {
                $validation_errors['name'] = 'Name cannot exceed ' . NAME_MAX_LENGTH . ' characters';
            }
            
            if (empty($email)) {
                $validation_errors['email'] = VALIDATION_REQUIRED;
            } elseif (!Security::validateEmail($email)) {
                $validation_errors['email'] = VALIDATION_EMAIL;
            }
            
            if (empty($phone)) {
                $validation_errors['phone'] = VALIDATION_REQUIRED;
            } elseif (!Security::validatePhone($phone)) {
                $validation_errors['phone'] = VALIDATION_PHONE;
            }
            
            if (!empty($validation_errors)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'errors' => $validation_errors]);
                return;
            }
            
            $db = Database::getInstance();
            
            // Check if email is already taken by another user
            $email_check = "SELECT id FROM " . TABLE_USERS . " WHERE email = ? AND id != ?";
            $email_stmt = $db->prepare($email_check);
            $email_stmt->execute([$email, $user_id]);
            if ($email_stmt->fetch()) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Email already exists']);
                return;
            }
            
            // Check if phone is already taken by another user
            $phone_check = "SELECT id FROM " . TABLE_USERS . " WHERE phone = ? AND id != ?";
            $phone_stmt = $db->prepare($phone_check);
            $phone_stmt->execute([$phone, $user_id]);
            if ($phone_stmt->fetch()) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Phone number already exists']);
                return;
            }
            
            // Update user profile
            $update_query = "
                UPDATE " . TABLE_USERS . " 
                SET name = ?, email = ?, phone = ?, updated_at = NOW()
                WHERE id = ?
            ";
            
            $update_stmt = $db->prepare($update_query);
            $result = $update_stmt->execute([$name, $email, $phone, $user_id]);
            
            if (!$result) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update profile']);
                return;
            }
            
            // Update session data
            $_SESSION[SESSION_USER_NAME] = $name;
            $_SESSION[SESSION_USER_EMAIL] = $email;
            $_SESSION[SESSION_USER_PHONE] = $phone;
            
            // Get updated user data
            $user_query = "SELECT id, name, email, phone, account_status, email_verified, phone_verified, created_at, last_login FROM " . TABLE_USERS . " WHERE id = ?";
            $user_stmt = $db->prepare($user_query);
            $user_stmt->execute([$user_id]);
            $updated_user = $user_stmt->fetch(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => $updated_user
            ]);
            
        } catch (Exception $e) {
            error_log("Update profile error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to update profile']);
        }
    }
    
    public function changePassword() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            return;
        }
        
        // SENIOR MINDSET: Authenticate user first
        if (!isset($_SESSION[SESSION_USER_ID])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            return;
        }
        
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                $input = $_POST;
            }
            
            $current_password = $input['current_password'] ?? '';
            $new_password = $input['new_password'] ?? '';
            $confirm_password = $input['confirm_password'] ?? '';
            
            // SENIOR MINDSET: Comprehensive validation
            if (empty($current_password)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Current password is required']);
                return;
            }
            
            if (empty($new_password)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'New password is required']);
                return;
            }
            
            if (strlen($new_password) < PASSWORD_MIN_LENGTH) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => VALIDATION_PASSWORD_MIN]);
                return;
            }
            
            if (strlen($new_password) > PASSWORD_MAX_LENGTH) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Password cannot exceed ' . PASSWORD_MAX_LENGTH . ' characters']);
                return;
            }
            
            if ($new_password !== $confirm_password) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => VALIDATION_PASSWORD_MATCH]);
                return;
            }
            
            $user_id = $_SESSION[SESSION_USER_ID];
            $db = Database::getInstance();
            
            // Get current user password
            $user_query = "SELECT password FROM " . TABLE_USERS . " WHERE id = ?";
            $user_stmt = $db->prepare($user_query);
            $user_stmt->execute([$user_id]);
            $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'User not found']);
                return;
            }
            
            // Verify current password
            if (!password_verify($current_password, $user['password'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Current password is incorrect']);
                return;
            }
            
            // SENIOR MINDSET: Hash new password with strong algorithm
            $new_password_hash = password_hash($new_password, PASSWORD_ARGON2ID);
            
            // Update password
            $update_query = "
                UPDATE " . TABLE_USERS . " 
                SET password = ?, updated_at = NOW()
                WHERE id = ?
            ";
            
            $update_stmt = $db->prepare($update_query);
            $result = $update_stmt->execute([$new_password_hash, $user_id]);
            
            if (!$result) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update password']);
                return;
            }
            
            // Regenerate session ID for security
            session_regenerate_id(true);
            
            echo json_encode([
                'success' => true,
                'message' => 'Password updated successfully'
            ]);
            
        } catch (Exception $e) {
            error_log("Change password error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to change password']);
        }
    }
}
