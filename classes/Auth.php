<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Security.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public function register($name, $email, $phone, $password) {
        $name = Security::sanitizeInput($name);
        $email = Security::sanitizeInput($email);
        $phone = Security::sanitizeInput($phone);
        
        if (!Security::validateEmail($email)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }
        
        if (!Security::validatePhone($phone)) {
            return ['success' => false, 'message' => 'Invalid phone number'];
        }
        
        if (strlen($password) < 8) {
            return ['success' => false, 'message' => 'Password must be at least 8 characters'];
        }
        
        try {
            $checkSql = "SELECT id FROM users WHERE email = :email OR phone = :phone";
            $checkStmt = $this->db->prepare($checkSql);
            $checkStmt->bindParam(':email', $email);
            $checkStmt->bindParam(':phone', $phone);
            $checkStmt->execute();
            
            if ($checkStmt->fetch()) {
                return ['success' => false, 'message' => 'Email or phone already exists'];
            }
            
            $passwordHash = Security::hashPassword($password);
            
            $sql = "INSERT INTO users (name, email, phone, password_hash) VALUES (:name, :email, :phone, :password_hash)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':password_hash', $passwordHash);
            
            if ($stmt->execute()) {
                return ['success' => true, 'message' => 'Registration successful'];
            } else {
                return ['success' => false, 'message' => 'Registration failed'];
            }
            
        } catch (PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Registration failed. Please try again.'];
        }
    }
    
    public function login($email, $password) {
        $email = Security::sanitizeInput($email);
        $ip = $_SERVER['REMOTE_ADDR'];
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        try {
            $this->logLoginAttempt($email, $ip, $userAgent, false);
            
            if ($this->isLoginBlocked($email, $ip)) {
                return ['success' => false, 'message' => 'Too many login attempts. Please try again later.'];
            }
            
            $sql = "SELECT id, name, email, phone, password_hash, account_status FROM users WHERE email = :email";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            $user = $stmt->fetch();
            
            if (!$user || $user['account_status'] !== 'active') {
                return ['success' => false, 'message' => 'Invalid credentials or account inactive'];
            }
            
            if (!Security::verifyPassword($password, $user['password_hash'])) {
                return ['success' => false, 'message' => 'Invalid credentials'];
            }
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_phone'] = $user['phone'];
            $_SESSION['login_time'] = time();
            
            $updateSql = "UPDATE users SET last_login = NOW() WHERE id = :id";
            $updateStmt = $this->db->prepare($updateSql);
            $updateStmt->bindParam(':id', $user['id']);
            $updateStmt->execute();
            
            $this->logLoginAttempt($email, $ip, $userAgent, true);
            
            return ['success' => true, 'message' => 'Login successful', 'user' => $user];
            
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Login failed. Please try again.'];
        }
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    public function logout() {
        $_SESSION = [];
        session_destroy();
        return ['success' => true, 'message' => 'Logged out successfully'];
    }
    
    public function getCurrentUser() {
        if ($this->isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'name' => $_SESSION['user_name'],
                'email' => $_SESSION['user_email'],
                'phone' => $_SESSION['user_phone']
            ];
        }
        return null;
    }
    
    private function logLoginAttempt($email, $ip, $userAgent, $success) {
        try {
            $sql = "INSERT INTO login_attempts (email, ip_address, success, user_agent) VALUES (:email, :ip, :success, :user_agent)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':ip', $ip);
            $stmt->bindValue(':success', $success, PDO::PARAM_BOOL);
            $stmt->bindParam(':user_agent', $userAgent);
            $stmt->execute();
        } catch (PDOException $e) {
            error_log("Failed to log login attempt: " . $e->getMessage());
        }
    }
    
    private function isLoginBlocked($email, $ip) {
        try {
            $sql = "SELECT COUNT(*) as attempts FROM login_attempts 
                    WHERE (email = :email OR ip_address = :ip) 
                    AND attempt_time > DATE_SUB(NOW(), INTERVAL :minutes MINUTE) 
                    AND success = FALSE";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':ip', $ip);
            $stmt->bindValue(':minutes', LOGIN_ATTEMPTS_TIME / 60, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch();
            return $result['attempts'] >= LOGIN_ATTEMPTS_LIMIT;
            
        } catch (PDOException $e) {
            error_log("Failed to check login attempts: " . $e->getMessage());
            return false;
        }
    }
    
    public function forgotPassword($email) {
        $email = Security::sanitizeInput($email);
        
        if (!Security::validateEmail($email)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }
        
        try {
            $sql = "SELECT id FROM users WHERE email = :email AND account_status = 'active'";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            $user = $stmt->fetch();
            
            if (!$user) {
                return ['success' => false, 'message' => 'Email not found'];
            }
            
            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $this->db->beginTransaction();
            
            $deleteSql = "DELETE FROM password_reset_tokens WHERE user_id = :user_id";
            $deleteStmt = $this->db->prepare($deleteSql);
            $deleteStmt->bindParam(':user_id', $user['id']);
            $deleteStmt->execute();
            
            $insertSql = "INSERT INTO password_reset_tokens (user_id, token, expires_at) VALUES (:user_id, :token, :expires_at)";
            $insertStmt = $this->db->prepare($insertSql);
            $insertStmt->bindParam(':user_id', $user['id']);
            $insertStmt->bindParam(':token', $token);
            $insertStmt->bindParam(':expires_at', $expiresAt);
            $insertStmt->execute();
            
            $this->db->commit();
            
            return ['success' => true, 'message' => 'Password reset link sent to your email', 'token' => $token];
            
        } catch (PDOException $e) {
            $this->db->rollback();
            error_log("Forgot password error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to process request. Please try again.'];
        }
    }
    
    public function resetPassword($token, $newPassword) {
        if (strlen($newPassword) < 8) {
            return ['success' => false, 'message' => 'Password must be at least 8 characters'];
        }
        
        try {
            $sql = "SELECT user_id FROM password_reset_tokens WHERE token = :token AND expires_at > NOW() AND is_used = FALSE";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':token', $token);
            $stmt->execute();
            
            $tokenData = $stmt->fetch();
            
            if (!$tokenData) {
                return ['success' => false, 'message' => 'Invalid or expired reset token'];
            }
            
            $passwordHash = Security::hashPassword($newPassword);
            
            $this->db->beginTransaction();
            
            $updateUserSql = "UPDATE users SET password_hash = :password_hash WHERE id = :user_id";
            $updateUserStmt = $this->db->prepare($updateUserSql);
            $updateUserStmt->bindParam(':password_hash', $passwordHash);
            $updateUserStmt->bindParam(':user_id', $tokenData['user_id']);
            $updateUserStmt->execute();
            
            $updateTokenSql = "UPDATE password_reset_tokens SET is_used = TRUE WHERE id = :token_id";
            $updateTokenStmt = $this->db->prepare($updateTokenSql);
            $updateTokenStmt->bindValue(':token_id', $tokenData['id']);
            $updateTokenStmt->execute();
            
            $this->db->commit();
            
            return ['success' => true, 'message' => 'Password reset successful'];
            
        } catch (PDOException $e) {
            $this->db->rollback();
            error_log("Reset password error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to reset password. Please try again.'];
        }
    }
}
?>