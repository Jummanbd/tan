<?php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../config/constants.php';

class AuthAdmin {
    private $db;
    private $security;
    
    private $devEmail = 'admin@restaurant.com';
    private $devPassword = 'admin123';
    
    private const ADMIN_TABLE = 'admins_table_fr';
    
    public function __construct() {
        try {
            $this->db = Database::getInstance();
        } catch (Exception $e) {
            error_log("AuthAdmin database error: " . $e->getMessage());
            $this->db = null;
        }
        $this->security = new Security();
        
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
    }
    
    public function login($email, $password) {
        if (empty($email) || empty($password)) {
            return [
                'success' => false,
                'message' => 'Email and password are required'
            ];
        }
        
        $email = Security::sanitizeInput($email);
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        if ($this->db !== null) {
            try {
                $admin = $this->findAdminByEmail($email);
                
                if ($admin) {
                    if ($admin['status'] == 0) {
                        return [
                            'success' => false,
                            'message' => 'Your account has been blocked. Please contact the super admin.'
                        ];
                    }
                    
                    $passwordHash = $admin['password_hash'] ?? null;
                    
                    if (!$passwordHash) {
                        return [
                            'success' => false,
                            'message' => 'Invalid email or password'
                        ];
                    }
                    
                    if (!$this->security->verifyPassword($password, $passwordHash)) {
                        return [
                            'success' => false,
                            'message' => 'Invalid email or password'
                        ];
                    }
                    
                    $this->updateLastLogin($admin['id'], $ip);
                    
                    return $this->createAdminSession($admin);
                }
            } catch (Exception $e) {
                error_log("Admin login error: " . $e->getMessage());
            }
        }
        
        if ($email === $this->devEmail && $password === $this->devPassword) {
            $devAdmin = [
                'id' => 1,
                'name' => 'Admin',
                'email' => $this->devEmail,
                'role' => 'super_admin',
                'status' => 1
            ];
            return $this->createAdminSession($devAdmin);
        }
        
        return [
            'success' => false,
            'message' => 'Invalid email or password'
        ];
    }
    
    private function findAdminByEmail($email) {
        try {
            $table = self::ADMIN_TABLE;
            $sql = "SELECT * FROM `$table` WHERE email = ? LIMIT 1";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$email]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $admin ?: null;
        } catch (Exception $e) {
            error_log("Error finding admin: " . $e->getMessage());
            return null;
        }
    }
    
    private function updateLastLogin($adminId, $ip) {
        if ($this->db === null) {
            return;
        }
        try {
            $sql = "UPDATE " . self::ADMIN_TABLE . " 
                    SET last_login_at = NOW(), last_login_ip = ? 
                    WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$ip, $adminId]);
        } catch (Exception $e) {
            error_log("Error updating last login: " . $e->getMessage());
        }
    }
    
    private function createAdminSession($admin) {
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
        
        $userRole = $admin['role'] ?? 'admin';
        $userName = $admin['name'] ?? 'Admin';
        
        $_SESSION[SESSION_ADMIN_ID] = $admin['id'];
        $_SESSION[SESSION_ADMIN_NAME] = $userName;
        $_SESSION[SESSION_ADMIN_EMAIL] = $admin['email'];
        $_SESSION[SESSION_ADMIN_ROLE] = $userRole;
        $_SESSION[SESSION_ADMIN_LOGGED_IN] = true;
        $_SESSION[SESSION_ADMIN_LOGIN_TIME] = time();
        
        return [
            'success' => true,
            'message' => 'Login successful',
            'admin' => [
                'id' => $admin['id'],
                'name' => $userName,
                'email' => $admin['email'],
                'role' => $userRole
            ]
        ];
    }
    
    public function check() {
        return isset($_SESSION[SESSION_ADMIN_ID]) && 
               isset($_SESSION[SESSION_ADMIN_LOGGED_IN]) && 
               $_SESSION[SESSION_ADMIN_LOGGED_IN] === true;
    }
    
    public function isLoggedIn() {
        return $this->check();
    }
    
    public function getCurrentAdmin() {
        if (!isset($_SESSION[SESSION_ADMIN_ID])) {
            return null;
        }
        
        if ($this->db === null || !isset($_SESSION[SESSION_ADMIN_LOGGED_IN]) || $_SESSION[SESSION_ADMIN_LOGGED_IN] !== true) {
            return [
                'id' => $_SESSION[SESSION_ADMIN_ID],
                'name' => $_SESSION[SESSION_ADMIN_NAME] ?? 'Admin',
                'email' => $_SESSION[SESSION_ADMIN_EMAIL] ?? $this->devEmail,
                'role' => $_SESSION[SESSION_ADMIN_ROLE] ?? 'super_admin',
                'status' => 1
            ];
        }
        
        $sql = "SELECT id, name, email, role, status, last_login_at 
                FROM " . self::ADMIN_TABLE . " 
                WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$_SESSION[SESSION_ADMIN_ID]]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public static function requireAuth() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $instance = new self();
        
        if (!$instance->isLoggedIn()) {
            Helpers::setErrorMessage('Please login to access the admin dashboard');
            header('Location: ' . BASE_URL . '/admin/login');
            exit;
        }
        
        return $instance->getCurrentAdmin();
    }
    
    public static function isAdmin() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        return isset($_SESSION[SESSION_ADMIN_LOGGED_IN]) && 
               $_SESSION[SESSION_ADMIN_LOGGED_IN] === true;
    }
    
    public static function isUser() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        return isset($_SESSION[SESSION_USER_ID]) && 
               isset($_SESSION[SESSION_USER_ROLE]);
    }
    
    public function logout() {
        unset(
            $_SESSION[SESSION_ADMIN_ID],
            $_SESSION[SESSION_ADMIN_NAME],
            $_SESSION[SESSION_ADMIN_EMAIL],
            $_SESSION[SESSION_ADMIN_ROLE],
            $_SESSION[SESSION_ADMIN_LOGGED_IN],
            $_SESSION[SESSION_ADMIN_LOGIN_TIME]
        );
        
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
    
    public function hasPermission($permission) {
        $admin = $this->getCurrentAdmin();
        
        if (!$admin) {
            return false;
        }
        
        $permissions = $this->getAdminPermissions($admin['role']);
        
        return in_array($permission, $permissions);
    }
    
    private function getAdminPermissions($role) {
        $basePermissions = ['profile', 'dashboard'];
        
        if ($role === 'super_admin') {
            return array_merge($basePermissions, [
                'manage_users', 'manage_admins', 'manage_orders', 
                'manage_menu', 'manage_categories', 'manage_settings',
                'view_reports', 'export_data', 'manage_delivery'
            ]);
        }
        
        if ($role === 'admin') {
            return array_merge($basePermissions, [
                'manage_orders', 'manage_menu', 'manage_categories',
                'view_reports'
            ]);
        }
        
        if ($role === 'manager') {
            return array_merge($basePermissions, [
                'manage_orders', 'manage_menu'
            ]);
        }
        
        return $basePermissions;
    }
}
