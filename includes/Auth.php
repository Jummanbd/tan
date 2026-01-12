<?php
// Authentication and session management

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    // Set secure session parameters BEFORE starting session
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
    ini_set('session.cookie_samesite', 'Strict');
    session_start();
}

// Include dependencies
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
        
        // Prevent session fixation
        if (!isset($_SESSION['initialized'])) {
            session_regenerate_id(true);
            $_SESSION['initialized'] = true;
        }
    }

    // Login user
    public function login($username, $password) {
        $errors = [];
        
        // Rate limiting check
        $ip = Security::getClientIP();
        if (!Security::checkRateLimit($ip)) {
            $errors[] = "Too many login attempts. Please try again later.";
            return ['success' => false, 'errors' => $errors];
        }

        // Validate input
        if (empty($username) || empty($password)) {
            $errors[] = "Username and password are required.";
            return ['success' => false, 'errors' => $errors];
        }

        try {
            // Get user from database
            $stmt = $this->db->prepare("SELECT id, username, password_hash, email, role, is_active FROM admin_users WHERE username = ? OR email = ? LIMIT 1");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();

            if (!$user) {
                $errors[] = "Invalid credentials.";
                return ['success' => false, 'errors' => $errors];
            }

            if (!$user['is_active']) {
                $errors[] = "Account is deactivated.";
                return ['success' => false, 'errors' => $errors];
            }

            // Verify password
            if (!Security::verifyPassword($password, $user['password_hash'])) {
                $errors[] = "Invalid credentials.";
                return ['success' => false, 'errors' => $errors];
            }

            // Successful login
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_email'] = $user['email'];
            $_SESSION['admin_role'] = $user['role'];
            $_SESSION['login_time'] = time();
            
            // Regenerate session ID to prevent fixation
            session_regenerate_id(true);

            // Update last login
            $updateStmt = $this->db->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
            $updateStmt->execute([$user['id']]);

            // Log successful login
            $this->logActivity('login', null, null, null, 'Login successful');

            return ['success' => true, 'message' => 'Login successful.'];

        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            $errors[] = "Login failed. Please try again.";
            return ['success' => false, 'errors' => $errors];
        }
    }

    // Logout user
    public function logout() {
        // Log logout
        if ($this->isLoggedIn()) {
            $this->logActivity('logout', null, null, null, 'Logout');
        }

        // Destroy session
        $_SESSION = [];
        session_destroy();
        
        // Clear session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
    }

    // Check if user is logged in
    public function isLoggedIn() {
        return isset($_SESSION['admin_id']) && 
               isset($_SESSION['login_time']) && 
               (time() - $_SESSION['login_time'] < 7200); // 2 hours session timeout
    }

    // Get current user
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }

        try {
            $stmt = $this->db->prepare("SELECT id, username, email, role, is_active FROM admin_users WHERE id = ? LIMIT 1");
            $stmt->execute([$_SESSION['admin_id']]);
            return $stmt->fetch();
        } catch (Exception $e) {
            return null;
        }
    }

    // Require authentication
    public function requireAuth() {
        if (!$this->isLoggedIn()) {
            header('HTTP/1.0 403 Forbidden');
            header('Location: ../login.php');
            exit();
        }

        // Extend session time
        $_SESSION['login_time'] = time();
    }

    // Check role permissions
    public function hasRole($requiredRole) {
        $user = $this->getCurrentUser();
        if (!$user) {
            return false;
        }

        $roles = ['admin', 'super_admin'];
        $userRoleIndex = array_search($user['role'], $roles);
        $requiredRoleIndex = array_search($requiredRole, $roles);

        return $userRoleIndex >= $requiredRoleIndex;
    }

    // Require specific role
    public function requireRole($requiredRole) {
        $this->requireAuth();
        
        if (!$this->hasRole($requiredRole)) {
            header('HTTP/1.0 403 Forbidden');
            echo 'Access denied. Insufficient permissions.';
            exit();
        }
    }

    // Log user activity
    private function logActivity($action, $tableName, $recordId, $oldData = null, $newData = null) {
        if (!$this->isLoggedIn()) {
            return;
        }

        try {
            $stmt = $this->db->prepare("
                INSERT INTO audit_log (admin_id, action, table_name, record_id, old_data, new_data, ip_address, user_agent)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $_SESSION['admin_id'],
                $action,
                $tableName,
                $recordId,
                $oldData ? json_encode($oldData) : null,
                $newData ? json_encode($newData) : null,
                Security::getClientIP(),
                $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
            ]);
        } catch (Exception $e) {
            error_log("Failed to log activity: " . $e->getMessage());
        }
    }
}
?>