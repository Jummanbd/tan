<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';

/**
 * Admin Authentication class for admin login using admin_users table
 */
class AuthAdmin {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Login admin with username/email and password using admin_users table
     */
    public function login($username, $password) {
        try {
            // Rate limiting check
            if (!Security::checkRateLimit('admin_login_attempts', LOGIN_ATTEMPTS_LIMIT, LOGIN_ATTEMPTS_TIME)) {
                return [
                    'success' => false,
                    'message' => 'Too many login attempts. Please try again later.'
                ];
            }
            
            // Find admin by username or email in admin_users table
            $sql = "SELECT * FROM admin_users WHERE (username = ? OR email = ?) AND is_active = 1";
            $admin = $this->db->fetch($sql, [$username, $username]);
            
            if (!$admin) {
                return [
                    'success' => false,
                    'message' => 'Invalid admin credentials'
                ];
            }
            
            // Verify password
            if (!Security::verifyPassword($password, $admin['password_hash'])) {
                return [
                    'success' => false,
                    'message' => 'Invalid admin credentials'
                ];
            }
            
            // Update last login
            $this->db->update('admin_users', [
                'last_login' => date('Y-m-d H:i:s')
            ], 'id = ?', [$admin['id']]);
            
            // Clear rate limiting
            unset($_SESSION['rate_limit']['admin_login_attempts']);
            
            // Set session data for admin
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_email'] = $admin['email'];
            $_SESSION['admin_role'] = $admin['role'];
            $_SESSION['admin_login_time'] = time();
            $_SESSION['admin_ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '';
            $_SESSION['is_admin'] = true;
            
            return [
                'success' => true,
                'message' => 'Admin login successful',
                'admin' => [
                    'id' => $admin['id'],
                    'username' => $admin['username'],
                    'email' => $admin['email'],
                    'role' => $admin['role']
                ]
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Admin login failed: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Logout admin
     */
    public function logout() {
        // Clear admin session data
        unset($_SESSION['admin_id']);
        unset($_SESSION['admin_username']);
        unset($_SESSION['admin_email']);
        unset($_SESSION['admin_role']);
        unset($_SESSION['admin_login_time']);
        unset($_SESSION['admin_ip_address']);
        unset($_SESSION['is_admin']);
        
        // Destroy session
        session_destroy();
        
        // Clear session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        return true;
    }
    
    /**
     * Check if admin is logged in
     */
    public function isLoggedIn() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Check required admin session variables
        if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_login_time'])) {
            return false;
        }
        
        // Check session timeout (24 hours)
        if (time() - $_SESSION['admin_login_time'] > 86400) {
            $this->logout();
            return false;
        }
        
        // Check IP address (optional security)
        if (isset($_SESSION['admin_ip_address']) && $_SESSION['admin_ip_address'] !== ($_SERVER['REMOTE_ADDR'] ?? '')) {
            $this->logout();
            return false;
        }
        
        return true;
    }
    
    /**
     * Get current admin information
     */
    public function getCurrentAdmin() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        try {
            $sql = "SELECT id, username, email, role, last_login, created_at 
                    FROM admin_users 
                    WHERE id = ? AND is_active = 1";
            return $this->db->fetch($sql, [$_SESSION['admin_id']]);
        } catch (Exception $e) {
            return null;
        }
    }
    
    /**
     * Check if current admin has specific role
     */
    public function hasRole($role) {
        $admin = $this->getCurrentAdmin();
        return $admin && $admin['role'] === $role;
    }
    
    /**
     * Check if current admin is super admin
     */
    public function isSuperAdmin() {
        return $this->hasRole('super_admin');
    }
    
    /**
     * Check if current admin is admin or higher
     */
    public function isAdmin() {
        $admin = $this->getCurrentAdmin();
        return $admin && in_array($admin['role'], ['super_admin', 'admin']);
    }
    
    /**
     * Update admin password
     */
    public function updatePassword($adminId, $currentPassword, $newPassword) {
        try {
            // Get current admin
            $sql = "SELECT password_hash FROM admin_users WHERE id = ? AND is_active = 1";
            $admin = $this->db->fetch($sql, [$adminId]);
            
            if (!$admin) {
                return [
                    'success' => false,
                    'message' => 'Admin not found'
                ];
            }
            
            // Verify current password
            if (!Security::verifyPassword($currentPassword, $admin['password_hash'])) {
                return [
                    'success' => false,
                    'message' => 'Current password is incorrect'
                ];
            }
            
            // Update password
            $hashedPassword = Security::hashPassword($newPassword);
            $this->db->update('admin_users', [
                'password_hash' => $hashedPassword,
                'updated_at' => date('Y-m-d H:i:s')
            ], 'id = ?', [$adminId]);
            
            return [
                'success' => true,
                'message' => 'Password updated successfully'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Password update failed: ' . $e->getMessage()
            ];
        }
    }
}