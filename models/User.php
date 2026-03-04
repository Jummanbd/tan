<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../config/constants.php';

class User {
    private $db;
    private $id;
    private $name;
    private $email;
    private $phone;
    private $password_hash;
    private $email_verified;
    private $account_status;
    private $last_login;
    private $created_at;
    private $updated_at;

    public function __construct($data = []) {
        $this->db = Database::getInstance();
        
        if ($data) {
            $this->id = $data['id'] ?? null;
            $this->name = $data['name'] ?? '';
            $this->email = $data['email'] ?? '';
            $this->phone = $data['phone'] ?? '';
            $this->password_hash = $data['password_hash'] ?? '';
            $this->email_verified = $data['email_verified'] ?? 0;
            $this->account_status = $data['account_status'] ?? STATUS_ACTIVE;
            $this->last_login = $data['last_login'] ?? null;
            $this->created_at = $data['created_at'] ?? null;
            $this->updated_at = $data['updated_at'] ?? null;
        }
    }

    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getEmail() { return $this->email; }
    public function getPhone() { return $this->phone; }
    public function getPasswordHash() { return $this->password_hash; }
    public function getVerifiedEmail() { return $this->email_verified; }
    public function getAccountStatus() { return $this->account_status; }
    public function getLastLogin() { return $this->last_login; }
    public function getCreatedAt() { return $this->created_at; }
    public function getUpdatedAt() { return $this->updated_at; }

    public function setName($name) { 
        $this->name = Security::sanitizeInput($name); 
    }
    public function setEmail($email) { 
        $this->email = Security::sanitizeInput($email); 
    }
    public function setPhone($phone) { 
        $this->phone = Security::sanitizeInput($phone); 
    }
    public function setPasswordHash($password_hash) { 
        $this->password_hash = $password_hash; 
    }
    public function setVerifiedEmail($email_verified) { 
        $this->email_verified = $email_verified; 
    }
    public function setAccountStatus($account_status) { 
        $this->account_status = $account_status; 
    }

    public function toArray() {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'password_hash' => $this->password_hash,
            'email_verified' => $this->email_verified,
            'account_status' => $this->account_status,
            'last_login' => $this->last_login,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }

    public static function findByEmail($email) {
        $db = Database::getInstance();
        $email = Security::sanitizeInput($email);
        
        $sql = "SELECT * FROM " . TABLE_USERS . " WHERE email = :email";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    public static function findByPhone($phone) {
        $db = Database::getInstance();
        $phone = Security::sanitizeInput($phone);
        
        $sql = "SELECT * FROM " . TABLE_USERS . " WHERE phone = :phone";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':phone', $phone);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    public static function findById($id) {
        $db = Database::getInstance();
        $id = (int)$id;
        
        if ($id <= 0) {
            return null;
        }
        
        $sql = "SELECT * FROM " . TABLE_USERS . " WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$id]);
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    public function save() {
        if ($this->id) {
            $sql = "UPDATE " . TABLE_USERS . " SET name = :name, email = :email, phone = :phone, 
                    account_status = :account_status, email_verified = :email_verified, updated_at = NOW() WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':name', $this->name);
            $stmt->bindParam(':email', $this->email);
            $stmt->bindParam(':phone', $this->phone);
            $stmt->bindParam(':account_status', $this->account_status);
            $stmt->bindParam(':email_verified', $this->email_verified, PDO::PARAM_INT);
            $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
            
            return $stmt->execute();
        } else {
            $sql = "INSERT INTO " . TABLE_USERS . " (name, email, phone, password_hash, account_status, 
                    email_verified, created_at, updated_at) 
                    VALUES (:name, :email, :phone, :password_hash, :account_status, 
                    :email_verified, NOW(), NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':name', $this->name);
            $stmt->bindParam(':email', $this->email);
            $stmt->bindParam(':phone', $this->phone);
            $stmt->bindParam(':password_hash', $this->password_hash);
            $stmt->bindParam(':account_status', $this->account_status);
            $stmt->bindParam(':email_verified', $this->email_verified, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                $this->id = $this->db->lastInsertId();
                return true;
            }
            return false;
        }
    }

    public function updateLastLogin() {
        $sql = "UPDATE " . TABLE_USERS . " SET last_login = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function verifyPassword($password) {
        return Security::verifyPassword($password, $this->password_hash);
    }

    public function setPassword($password) {
        $this->password_hash = Security::hashPassword($password);
    }

    public function isActive() {
        return $this->account_status === STATUS_ACTIVE;
    }

    public function getOrders() {
        return [];
    }

    public function getCartItems() {
        return [];
    }

    // Dashboard User Statistics Methods
    public static function getCustomerStats() {
        $db = Database::getInstance();
        
        $stats = [
            'totalCustomers' => ['count' => 0],
            'newCustomers' => ['count' => 0],
            'inactiveCustomers' => ['count' => 0]
        ];
        
        try {
            // Total customers
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM " . TABLE_USERS);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['totalCustomers'] = $result ?: ['count' => 0];
            
            // New customers today
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM " . TABLE_USERS . " WHERE DATE(created_at) = CURDATE()");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['newCustomers'] = $result ?: ['count' => 0];
            
            // Inactive customers
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM " . TABLE_USERS . " WHERE account_status = :status");
            $stmt->bindValue(':status', STATUS_INACTIVE);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['inactiveCustomers'] = $result ?: ['count' => 0];
            
        } catch (Exception $e) {
            error_log("Customer stats error: " . $e->getMessage());
        }
        
        return $stats;
    }
    
    public static function getAllCustomers($search = '', $status = '', $page = 1, $limit = 50) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_USERS . " WHERE 1=1";
        $params = [];
        
        if (!empty($search)) {
            $sql .= " AND (name LIKE :search OR email LIKE :search OR phone LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }
        
        if (!empty($status)) {
            $sql .= " AND account_status = :status";
            $params[':status'] = $status;
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        if ($limit > 0) {
            $offset = ($page - 1) * $limit;
            $sql .= " LIMIT :limit OFFSET :offset";
        }
        
        $stmt = $db->prepare($sql);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        if ($limit > 0) {
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        
        $customers = [];
        while ($data = $stmt->fetch()) {
            $customers[] = new self($data);
        }
        
        return $customers;
    }
    
    public static function countCustomers($search = '', $status = '') {
        $db = Database::getInstance();
        
        $sql = "SELECT COUNT(*) as count FROM " . TABLE_USERS . " WHERE 1=1";
        $params = [];
        
        if (!empty($search)) {
            $sql .= " AND (name LIKE :search OR email LIKE :search OR phone LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }
        
        if (!empty($status)) {
            $sql .= " AND account_status = :status";
            $params[':status'] = $status;
        }
        
        $stmt = $db->prepare($sql);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return (int)($result['count'] ?? 0);
    }
}