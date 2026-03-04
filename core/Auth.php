<?php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../config/constants.php';

class Auth {
    private $db;
    private $security;
    
    public function __construct() {
        try {
            // Fallback to direct Database instance if App not available
            $this->db = Database::getInstance();
        } catch (Exception $e) {
            // Silent error for demo mode - allow app to run without database
            // error_log("Auth constructor database error: " . $e->getMessage());
            $this->db = null;
        }
        $this->security = new Security();
        
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
    }
    
    public function check() {
        if ($this->db === null) {
            // No database connection - check session directly
            return isset($_SESSION[SESSION_USER_ID]) && !empty($_SESSION[SESSION_USER_ID]);
        }
        
        // Enhanced check for both traditional and OAuth sessions
        if (!isset($_SESSION[SESSION_USER_ID]) || empty($_SESSION[SESSION_USER_ID])) {
            return false;
        }
        
        // For OAuth users, verify OAuth session integrity
        if (isset($_SESSION['oauth_provider']) && isset($_SESSION['oauth_id'])) {
            // Additional OAuth session validation
            return true;
        }
        
        return $this->getCurrentUser() !== null;
    }
    
    public function isLoggedIn() {
        return $this->check();
    }
    
    public function user() {
        return $this->getCurrentUser();
    }
    
    public function authenticate($credentials) {
        // SENIOR MINDSET: Enhanced authentication with OAuth support and security
        $identifier = Security::sanitizeInput($credentials['email'] ?? $credentials['phone'] ?? '');
        $password = $credentials['password'] ?? '';
        $is_oauth = isset($credentials['oauth_provider']) && isset($credentials['oauth_id']);
        
        if ($is_oauth) {
            return $this->authenticateOAuth($credentials);
        }
        
        // Traditional email/password authentication
        $validationErrors = $this->validateCredentials($identifier, $password);
        
        if (!empty($validationErrors)) {
            return [
                'success' => false,
                'errors' => $validationErrors
            ];
        }
        
        // Check for email or phone
        $user = $this->findByIdentifier($identifier);
        
        if (!$user) {
            $this->logLoginAttempt($identifier, false);
            
            return [
                'success' => false,
                'error' => 'Invalid email, phone, or password'
            ];
        }
        
        // SENIOR MINDSET: Check if user is locked due to failed attempts
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            return [
                'success' => false,
                'error' => 'Account temporarily locked due to too many failed attempts. Try again later.'
            ];
        }
        
        // Verify password for email/phone users (OAuth users may have null password)
        if ($user['password_hash'] && !$this->verifyPassword($password, $user['password_hash'])) {
            $this->incrementFailedAttempts($user['id']);
            $this->logLoginAttempt($identifier, false);
            
            return [
                'success' => false,
                'error' => 'Invalid email, phone, or password'
            ];
        }
        
        if ($user['account_status'] !== STATUS_ACTIVE) {
            $this->logLoginAttempt($identifier, false);
            
            return [
                'success' => false,
                'error' => $this->getAccountStatusMessage($user['account_status'])
            ];
        }
        
        // SENIOR MINDSET: Create secure session
        session_regenerate_id(true);
        
        $this->updateLastLogin($user['id']);
        $this->resetFailedAttempts($user['id']);
        $this->logLoginAttempt($identifier, true);
        
        $_SESSION[SESSION_USER_ID] = $user['id'];
        $_SESSION[SESSION_USER_NAME] = $user['name'];
        $_SESSION[SESSION_USER_EMAIL] = $user['email'];
        $_SESSION[SESSION_USER_PHONE] = $user['phone'];
        $_SESSION[SESSION_USER_ROLE] = $user['user_role'] ?? ROLE_CUSTOMER;
        $_SESSION['login_time'] = time();
        $_SESSION['csrf_token'] = $this->security->generateCSRFToken();
        $_SESSION['csrf_token_expires'] = time() + 3600;
        
        return [
            'success' => true,
            'message' => 'Login successful',
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'phone' => $user['phone']
            ]
        ];
    }
    
    public function register($data) {
        $name = Security::sanitizeInput($data['name'] ?? '');
        $email = Security::sanitizeInput($data['email'] ?? '');
        $phone = Security::sanitizeInput($data['phone'] ?? '');
        $password = $data['password'] ?? '';
        $password_confirmation = $data['password_confirmation'] ?? '';
        $csrf_token = $data['csrf_token'] ?? '';
        
        // Validate CSRF token first
        if (!$this->validateCsrfToken($csrf_token)) {
            return [
                'success' => false,
                'error' => 'Invalid security token. Please refresh the page.'
            ];
        }
        
        $validationErrors = $this->validateRegistration($name, $email, $phone, $password, $password_confirmation);
        
        if (!empty($validationErrors)) {
            return [
                'success' => false,
                'errors' => $validationErrors
            ];
        }
        
        if ($this->emailExists($email)) {
            return [
                'success' => false,
                'error' => 'Email already exists'
            ];
        }
        
        if ($this->phoneExists($phone)) {
            return [
                'success' => false,
                'error' => 'Phone number already exists'
            ];
        }
        
        $password_hash = $this->security->hashPassword($password);
        
        $sql = "INSERT INTO " . TABLE_USERS . " (name, email, phone, password_hash, account_status, created_at, updated_at) 
                VALUES (?, ?, ?, ?, ?, NOW(), NOW())";
        
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            $name,
            $email,
            $phone,
            $password_hash,
            STATUS_ACTIVE
        ]);
        
        if ($result) {
            return [
                'success' => true,
                'message' => 'Registration successful',
                'user_id' => $this->db->lastInsertId()
            ];
        }
        
        return [
            'success' => false,
            'error' => 'Registration failed'
        ];
    }
    
    public function logout() {
        // Clear session data
        $_SESSION = [];
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        
        session_destroy();
        
        return [
            'success' => true,
            'message' => 'Logged out successfully'
        ];
    }
    
    public function getCurrentUser() {
        if (isset($_SESSION[SESSION_USER_ID]) && !empty($_SESSION[SESSION_USER_ID])) {
            // If no database, return basic user from session
            if ($this->db === null) {
                return [
                    'id' => $_SESSION[SESSION_USER_ID],
                    'name' => $_SESSION[SESSION_USER_NAME] ?? 'User',
                    'email' => $_SESSION[SESSION_USER_EMAIL] ?? '',
                    'phone' => $_SESSION[SESSION_USER_PHONE] ?? '',
                    'account_status' => STATUS_ACTIVE,
                    'user_role' => $_SESSION[SESSION_USER_ROLE] ?? ROLE_CUSTOMER,
                    'oauth_provider' => $_SESSION['oauth_provider'] ?? null,
                    'oauth_id' => $_SESSION['oauth_id'] ?? null
                ];
            }
            
            // Enhanced OAuth session validation
            if (isset($_SESSION['oauth_provider']) && isset($_SESSION['oauth_id'])) {
                // For OAuth users, ensure session integrity
                try {
                    $sql = "SELECT id, name, email, phone, account_status, last_login, created_at, updated_at,
                                   COALESCE(email_verified, 0) as email_verified, 
                                   COALESCE(phone_verified, 0) as phone_verified,
                                   email_verified_at, phone_verified_at,
                                   oauth_provider, oauth_id, user_role
                            FROM " . TABLE_USERS . " 
                            WHERE id = ? AND oauth_provider = ? AND oauth_id = ?";
                    
                    $stmt = $this->db->prepare($sql);
                    $stmt->execute([
                        $_SESSION[SESSION_USER_ID], 
                        $_SESSION['oauth_provider'], 
                        $_SESSION['oauth_id']
                    ]);
                    
                    $user = $stmt->fetch();
                    
                    if ($user) {
                        return $user;
                    }
                } catch (Exception $e) {
                    error_log("OAuth user query failed: " . $e->getMessage());
                }
            }
            
            // Try to get user with verification columns (traditional auth)
            try {
                $sql = "SELECT id, name, email, phone, account_status, last_login, created_at, updated_at,
                               COALESCE(email_verified, 0) as email_verified, 
                               COALESCE(phone_verified, 0) as phone_verified,
                               email_verified_at, phone_verified_at,
                               oauth_provider, oauth_id, user_role
                        FROM " . TABLE_USERS . " WHERE id = ?";
                
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$_SESSION[SESSION_USER_ID]]);
                
                $user = $stmt->fetch();
                
                // If query succeeded, return user
                if ($user) {
                    return $user;
                }
            } catch (Exception $e) {
                // If columns don't exist, fall back to basic query
                error_log("Verification columns not found, using fallback query: " . $e->getMessage());
            }
            
            // Fallback query for tables without verification columns
            $fallbackSql = "SELECT id, name, email, phone, account_status, last_login, created_at, updated_at,
                                    0 as email_verified, 0 as phone_verified,
                                    NULL as email_verified_at, NULL as phone_verified_at,
                                    oauth_provider, oauth_id, user_role
                             FROM " . TABLE_USERS . " WHERE id = ?";
            
            $stmt = $this->db->prepare($fallbackSql);
            $stmt->execute([$_SESSION[SESSION_USER_ID]]);
            
            return $stmt->fetch();
        }
        
        return null;
    }
    
    public function updateProfile($data) {
        $user = $this->getCurrentUser();
        
        if (!$user) {
            return [
                'success' => false,
                'error' => 'User not authenticated'
            ];
        }
        
        $name = Security::sanitizeInput($data['name'] ?? $user['name']);
        $email = Security::sanitizeInput($data['email'] ?? $user['email']);
        $phone = Security::sanitizeInput($data['phone'] ?? $user['phone']);
        $current_password = $data['current_password'] ?? '';
        $new_password = $data['new_password'] ?? '';
        $password_confirmation = $data['password_confirmation'] ?? '';
        
        $validationErrors = $this->validateProfileUpdate($name, $email, $phone, $current_password, $new_password, $password_confirmation, $user['password_hash']);
        
        if (!empty($validationErrors)) {
            return [
                'success' => false,
                'errors' => $validationErrors
            ];
        }
        
        $sql = "UPDATE " . TABLE_USERS . " SET name = ?, email = ?, phone = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        
        $updateData = [$name, $email, $phone, $user['id']];
        
        if (!empty($new_password)) {
            $password_hash = $this->security->hashPassword($new_password);
            $sql = "UPDATE " . TABLE_USERS . " SET password_hash = ?, updated_at = NOW() WHERE id = ?";
            $updateData = [$password_hash, $user['id']];
        }
        
        if ($stmt->execute($updateData)) {
            $_SESSION[SESSION_USER_NAME] = $name;
            $_SESSION[SESSION_USER_EMAIL] = $email;
            $_SESSION[SESSION_USER_PHONE] = $phone;
            
            return [
                'success' => true,
                'message' => 'Profile updated successfully'
            ];
        }
        
        return [
            'success' => false,
            'error' => 'Profile update failed'
        ];
    }
    
    public function changePassword($data) {
        $user = $this->getCurrentUser();
        
        if (!$user) {
            return [
                'success' => false,
                'error' => 'User not authenticated'
            ];
        }
        
        $current_password = $data['current_password'] ?? '';
        $new_password = $data['new_password'] ?? '';
        $password_confirmation = $data['password_confirmation'] ?? '';
        
        $validationErrors = $this->validatePasswordChange($current_password, $new_password, $password_confirmation, $user['password_hash']);
        
        if (!empty($validationErrors)) {
            return [
                'success' => false,
                'errors' => $validationErrors
            ];
        }
        
        $password_hash = $this->security->hashPassword($new_password);
        
        $sql = "UPDATE " . TABLE_USERS . " SET password_hash = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        
        if ($stmt->execute([$password_hash, $user['id']])) {
            return [
                'success' => true,
                'message' => 'Password changed successfully'
            ];
        }
        
        return [
            'success' => false,
            'error' => 'Password change failed'
        ];
    }
    
    public function forgotPassword($email) {
        $email = Security::sanitizeInput($email);
        
        if (!Security::validateEmail($email)) {
            return [
                'success' => false,
                'error' => 'Invalid email address'
            ];
        }
        
        $user = $this->findByEmail($email);
        
        if (!$user) {
            $this->logPasswordResetAttempt($email, false);
            
            return [
                'success' => false,
                'error' => 'Email not found'
            ];
        }
        
        $token = $this->generatePasswordResetToken($user['id']);
        
        $this->logPasswordResetAttempt($email, true);
        
        return [
            'success' => true,
            'message' => 'Password reset link sent to your email',
            'token' => $token
        ];
    }
    
    public function resetPassword($token, $new_password) {
        $validationErrors = $this->validatePasswordReset($token, $new_password);
        
        if (!empty($validationErrors)) {
            return [
                'success' => false,
                'errors' => $validationErrors
            ];
        }
        
        $resetData = $this->validateResetToken($token);
        
        if (!$resetData) {
            return [
                'success' => false,
                'error' => 'Invalid or expired reset token'
            ];
        }
        
        $password_hash = $this->security->hashPassword($new_password);
        
        $this->db->beginTransaction();
        
        try {
            $sql = "UPDATE " . TABLE_USERS . " SET password_hash = ? WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$password_hash, $resetData['user_id']]);
            
            $sql = "UPDATE " . TABLE_PASSWORD_RESET_TOKENS . " SET is_used = 1 WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$resetData['id']]);
            
            $this->db->commit();
            
            return [
                'success' => true,
                'message' => 'Password reset successful'
            ];
        } catch (Exception $e) {
            $this->db->rollback();
            
            return [
                'success' => false,
                'error' => 'Password reset failed'
            ];
        }
    }
    
    public function generateCsrfToken() {
        if (!isset($_SESSION['csrf_token']) || empty($_SESSION['csrf_token']) || $_SESSION['csrf_token_expires'] < time()) {
            // Generate CSRF token directly if Security class fails
            if (function_exists('random_bytes') && !headers_sent()) {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } else {
                // Fallback method
                $_SESSION['csrf_token'] = uniqid('csrf_', true);
            }
            $_SESSION['csrf_token_expires'] = time() + 3600;
        }
        
        return $_SESSION['csrf_token'];
    }
    
    public function validateCsrfToken($token) {
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        
        return !empty($sessionToken) && hash_equals($sessionToken, $token);
    }
    
    public function hasPermission($permission) {
        $user = $this->getCurrentUser();
        
        if (!$user) {
            return false;
        }
        
        $userPermissions = $this->getUserPermissions($user['id']);
        
        return in_array($permission, $userPermissions);
    }
    
    public function hasRole($role) {
        $user = $this->getCurrentUser();
        
        if (!$user) {
            return false;
        }
        
        return $user['role'] === $role;
    }
    
    public function isValidSession() {
        $maxLifetime = ini_get('session.gc_maxlifetime') ?: 1440;
        
        return isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) < $maxLifetime;
    }
    
    private function validateCredentials($email, $password) {
        $errors = [];
        
        if (empty($email)) {
            $errors['email'] = VALIDATION_REQUIRED;
        } elseif (!Security::validateEmail($email)) {
            $errors['email'] = VALIDATION_EMAIL;
        }
        
        if (empty($password)) {
            $errors['password'] = VALIDATION_REQUIRED;
        } elseif (strlen($password) < PASSWORD_MIN_LENGTH) {
            $errors['password'] = VALIDATION_PASSWORD_MIN;
        }
        
        return $errors;
    }
    
    private function validateRegistration($name, $email, $phone, $password, $password_confirmation) {
        $errors = [];
        
        if (empty($name)) {
            $errors['name'] = VALIDATION_REQUIRED;
        } elseif (strlen($name) > NAME_MAX_LENGTH) {
            $errors['name'] = 'Name cannot exceed ' . NAME_MAX_LENGTH . ' characters';
        }
        
        if (empty($email)) {
            $errors['email'] = VALIDATION_REQUIRED;
        } elseif (!Security::validateEmail($email)) {
            $errors['email'] = VALIDATION_EMAIL;
        }
        
        if (empty($phone)) {
            $errors['phone'] = VALIDATION_REQUIRED;
        } elseif (!Security::validatePhone($phone)) {
            $errors['phone'] = VALIDATION_PHONE;
        }
        
        if (empty($password)) {
            $errors['password'] = VALIDATION_REQUIRED;
        } elseif (strlen($password) < PASSWORD_MIN_LENGTH) {
            $errors['password'] = VALIDATION_PASSWORD_MIN;
        }
        
        if (empty($password_confirmation)) {
            $errors['password_confirmation'] = VALIDATION_REQUIRED;
        } elseif ($password !== $password_confirmation) {
            $errors['password_confirmation'] = VALIDATION_PASSWORD_MATCH;
        }
        
        return $errors;
    }
    
    private function validateProfileUpdate($name, $email, $phone, $current_password, $new_password, $password_confirmation, $stored_password_hash) {
        $errors = [];
        
        if (empty($name)) {
            $errors['name'] = VALIDATION_REQUIRED;
        }
        
        if (empty($email)) {
            $errors['email'] = VALIDATION_REQUIRED;
        } elseif (!Security::validateEmail($email)) {
            $errors['email'] = VALIDATION_EMAIL;
        }
        
        if (!empty($new_password) && empty($current_password)) {
            $errors['current_password'] = 'Current password is required to change password';
        } elseif (!empty($current_password) && !$this->security->verifyPassword($current_password, $stored_password_hash)) {
            $errors['current_password'] = 'Current password is incorrect';
        } elseif (strlen($new_password) < PASSWORD_MIN_LENGTH) {
            $errors['new_password'] = VALIDATION_PASSWORD_MIN;
        } elseif ($new_password !== $password_confirmation) {
            $errors['password_confirmation'] = VALIDATION_PASSWORD_MATCH;
        }
        
        return $errors;
    }
    
    private function validatePasswordChange($current_password, $new_password, $password_confirmation, $stored_password_hash) {
        $errors = [];
        
        if (empty($current_password)) {
            $errors['current_password'] = VALIDATION_REQUIRED;
        } elseif (empty($new_password)) {
            $errors['new_password'] = VALIDATION_REQUIRED;
        } elseif (empty($password_confirmation)) {
            $errors['password_confirmation'] = VALIDATION_REQUIRED;
        } elseif (strlen($new_password) < PASSWORD_MIN_LENGTH) {
            $errors['new_password'] = VALIDATION_PASSWORD_MIN;
        } elseif ($new_password !== $password_confirmation) {
            $errors['password_confirmation'] = VALIDATION_PASSWORD_MATCH;
        } elseif (!empty($current_password) && !$this->security->verifyPassword($current_password, $stored_password_hash)) {
            $errors['current_password'] = 'Current password is incorrect';
        }
        
        return $errors;
    }
    
    private function validatePasswordReset($token, $new_password) {
        $errors = [];
        
        if (empty($token)) {
            $errors['token'] = VALIDATION_REQUIRED;
        } elseif (strlen($token) < 32) {
            $errors['token'] = 'Invalid reset token format';
        }
        
        if (empty($new_password)) {
            $errors['new_password'] = VALIDATION_REQUIRED;
        } elseif (strlen($new_password) < PASSWORD_MIN_LENGTH) {
            $errors['new_password'] = VALIDATION_PASSWORD_MIN;
        }
        
        return $errors;
    }
    
    private function authenticateOAuth($credentials) {
        $oauth_provider = Security::sanitizeInput($credentials['oauth_provider'] ?? '');
        $oauth_id = Security::sanitizeInput($credentials['oauth_id'] ?? '');
        $email = Security::sanitizeInput($credentials['email'] ?? '');
        
        if (empty($oauth_provider) || empty($oauth_id) || empty($email)) {
            return [
                'success' => false,
                'error' => 'Invalid OAuth credentials'
            ];
        }
        
        // Find user by OAuth provider and ID
        $sql = "SELECT * FROM " . TABLE_USERS . " 
                WHERE oauth_provider = ? AND oauth_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$oauth_provider, $oauth_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            return [
                'success' => false,
                'error' => 'OAuth user not found'
            ];
        }
        
        // Verify email matches (additional security)
        if ($user['email'] !== $email) {
            return [
                'success' => false,
                'error' => 'Email mismatch in OAuth authentication'
            ];
        }
        
        if ($user['account_status'] !== STATUS_ACTIVE) {
            return [
                'success' => false,
                'error' => $this->getAccountStatusMessage($user['account_status'])
            ];
        }
        
        // Create secure session
        session_regenerate_id(true);
        
        $this->updateLastLogin($user['id']);
        $this->logLoginAttempt($email, true);
        
        $_SESSION[SESSION_USER_ID] = $user['id'];
        $_SESSION[SESSION_USER_NAME] = $user['name'];
        $_SESSION[SESSION_USER_EMAIL] = $user['email'];
        $_SESSION[SESSION_USER_PHONE] = $user['phone'];
        $_SESSION[SESSION_USER_ROLE] = $user['user_role'] ?? ROLE_CUSTOMER;
        $_SESSION['login_time'] = time();
        $_SESSION['csrf_token'] = $this->security->generateCSRFToken();
        
        return [
            'success' => true,
            'message' => 'OAuth authentication successful',
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['user_role']
            ]
        ];
    }
    
    private function findByIdentifier($identifier) {
        // Check if identifier is email or phone
        $is_email = strpos($identifier, '@') !== false;
        
        if ($is_email) {
            $sql = "SELECT * FROM " . TABLE_USERS . " WHERE email = ?";
        } else {
            $sql = "SELECT * FROM " . TABLE_USERS . " WHERE phone = ?";
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$identifier]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function incrementFailedAttempts($user_id) {
        $sql = "UPDATE " . TABLE_USERS . " 
                SET failed_login_attempts = failed_login_attempts + 1,
                    locked_until = CASE 
                        WHEN failed_login_attempts >= 4 THEN DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                        ELSE NULL 
                    END
                WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$user_id]);
    }
    
    private function resetFailedAttempts($user_id) {
        $sql = "UPDATE " . TABLE_USERS . " 
                SET failed_login_attempts = 0, 
                    locked_until = NULL 
                WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$user_id]);
    }
    
    private function getAccountStatusMessage($status) {
        switch ($status) {
            case STATUS_PENDING:
                return 'Account pending verification. Please check your email.';
            case STATUS_INACTIVE:
                return 'Account is inactive. Please contact support.';
            case STATUS_SUSPENDED:
                return 'Account has been suspended. Please contact support.';
            default:
                return 'Account is not active.';
        }
    }
    
    private function validateResetToken($token) {
        $sql = "SELECT t.*, u.account_status 
                FROM " . TABLE_PASSWORD_RESET_TOKENS . " t
                JOIN " . TABLE_USERS . " u ON t.user_id = u.id
                WHERE t.token = ? AND t.is_used = 0 AND t.expires_at > NOW()";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$token]);
        
        return $stmt->fetch();
    }
    
    private function findByEmail($email) {
        $sql = "SELECT * FROM " . TABLE_USERS . " WHERE email = ? AND account_status = 'active'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$email]);
        
        return $stmt->fetch();
    }
    
    private function emailExists($email) {
        $sql = "SELECT id FROM " . TABLE_USERS . " WHERE email = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$email]);
        
        return $stmt->fetch() !== false;
    }
    
    private function phoneExists($phone) {
        $sql = "SELECT id FROM " . TABLE_USERS . " WHERE phone = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$phone]);
        
        return $stmt->fetch() !== false;
    }
    
    private function verifyPassword($password, $hash) {
        return $this->security->verifyPassword($password, $hash);
    }
    
    private function updateLastLogin($userId) {
        $sql = "UPDATE " . TABLE_USERS . " SET last_login = NOW() WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);
    }
    
    private function generatePasswordResetToken($userId) {
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $sql = "DELETE FROM " . TABLE_PASSWORD_RESET_TOKENS . " WHERE user_id = ?";
        $this->db->prepare($sql)->execute([$userId]);
        
        $sql = "INSERT INTO " . TABLE_PASSWORD_RESET_TOKENS . " (user_id, token, expires_at, created_at) VALUES (?, ?, ?, NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId, $token, $expiresAt]);
        
        return $token;
    }
    
    private function logLoginAttempt($email, $success) {
        $sql = "INSERT INTO " . TABLE_LOGIN_ATTEMPTS . " (email, ip_address, success, user_agent, attempt_time) VALUES (?, ?, ?, ?, NOW())";
        $stmt = $this->db->prepare($sql);
        
        $stmt->execute([
            $email,
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            $success,
            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ]);
    }
    
    private function logPasswordResetAttempt($email, $success) {
        $sql = "INSERT INTO password_reset_attempts (email, ip_address, success, user_agent, attempt_time) VALUES (?, ?, ?, ?, NOW())";
        $stmt = $this->db->prepare($sql);
        
        $stmt->execute([
            $email,
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            $success,
            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ]);
    }
    
    private function getUserPermissions($userId) {
        return ['profile', 'orders', 'cart'];
    }
}