<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../config/constants.php';

class UserController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public function authenticate() {
        $auth = new Auth();
        $user = $auth->getCurrentUser();
        
        if (!$user) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            return false;
        }
        
        return $user;
    }
    
    public function index() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticate();
        if (!$currentUser) return;
        
        try {
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? PAGINATION_DEFAULT);
            $search = Security::sanitizeInput($_GET['search'] ?? '');
            $status = Security::sanitizeInput($_GET['status'] ?? '');
            
            if ($limit > PAGINATION_MAX) {
                $limit = PAGINATION_MAX;
            }
            
            $offset = ($page - 1) * $limit;
            
            $sql = "SELECT * FROM " . TABLE_USERS . " WHERE 1=1";
            $params = [];
            
            if (!empty($search)) {
                $sql .= " AND (name LIKE :search OR email LIKE :search OR phone LIKE :search)";
                $searchParam = '%' . $search . '%';
                $params[':search'] = $searchParam;
            }
            
            if (!empty($status)) {
                $sql .= " AND account_status = :status";
                $params[':status'] = $status;
            }
            
            $sql .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
            
            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $users = [];
            while ($data = $stmt->fetch()) {
                $user = new User($data);
                $users[] = $user->toArray();
            }
            
            $countSql = str_replace("SELECT *", "SELECT COUNT(*)", $sql);
            $countSql = preg_replace('/LIMIT.*$/', '', $countSql);
            
            $countStmt = $this->db->prepare($countSql);
            foreach ($params as $key => $value) {
                $countStmt->bindValue($key, $value);
            }
            $countStmt->execute();
            $totalUsers = $countStmt->fetchColumn();
            
            $totalPages = ceil($totalUsers / $limit);
            
            echo json_encode([
                'success' => true,
                'data' => $users,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => $totalPages,
                    'total_users' => $totalUsers,
                    'per_page' => $limit
                ]
            ]);
            
        } catch (Exception $e) {
            error_log("Get users error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch users']);
        }
    }
    
    public function show($id) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticate();
        if (!$currentUser) return;
        
        try {
            $id = (int)$id;
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
                return;
            }
            
            $user = User::findById($id);
            
            if (!$user) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'User not found']);
                return;
            }
            
            echo json_encode([
                'success' => true,
                'data' => $user->toArray()
            ]);
            
        } catch (Exception $e) {
            error_log("Get user error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch user']);
        }
    }
    
    public function store() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticate();
        if (!$currentUser) return;
        
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                return;
            }
            
            $name = Security::sanitizeInput($input['name'] ?? '');
            $email = Security::sanitizeInput($input['email'] ?? '');
            $phone = Security::sanitizeInput($input['phone'] ?? '');
            $password = $input['password'] ?? '';
            $account_status = Security::sanitizeInput($input['account_status'] ?? STATUS_ACTIVE);
            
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
            
            if (empty($password)) {
                $validation_errors['password'] = VALIDATION_REQUIRED;
            } elseif (strlen($password) < PASSWORD_MIN_LENGTH) {
                $validation_errors['password'] = VALIDATION_PASSWORD_MIN;
            } elseif (strlen($password) > PASSWORD_MAX_LENGTH) {
                $validation_errors['password'] = 'Password cannot exceed ' . PASSWORD_MAX_LENGTH . ' characters';
            }
            
            if (!in_array($account_status, [STATUS_ACTIVE, STATUS_INACTIVE, STATUS_SUSPENDED])) {
                $validation_errors['account_status'] = 'Invalid account status';
            }
            
            if (!empty($validation_errors)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'errors' => $validation_errors]);
                return;
            }
            
            $existingUser = User::findByEmail($email);
            if ($existingUser) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Email already exists']);
                return;
            }
            
            $existingPhone = User::findByPhone($phone);
            if ($existingPhone) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Phone number already exists']);
                return;
            }
            
            $user = new User();
            $user->setName($name);
            $user->setEmail($email);
            $user->setPhone($phone);
            $user->setPassword($password);
            $user->setAccountStatus($account_status);
            
            if ($user->save()) {
                http_response_code(201);
                echo json_encode([
                    'success' => true,
                    'message' => 'User created successfully',
                    'data' => $user->toArray()
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to create user']);
            }
            
        } catch (Exception $e) {
            error_log("Create user error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to create user']);
        }
    }
    
    public function update($id) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: PUT, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticate();
        if (!$currentUser) return;
        
        try {
            $id = (int)$id;
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
                return;
            }
            
            $user = User::findById($id);
            if (!$user) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'User not found']);
                return;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                return;
            }
            
            $name = Security::sanitizeInput($input['name'] ?? $user->getName());
            $email = Security::sanitizeInput($input['email'] ?? $user->getEmail());
            $phone = Security::sanitizeInput($input['phone'] ?? $user->getPhone());
            $account_status = Security::sanitizeInput($input['account_status'] ?? $user->getAccountStatus());
            $password = $input['password'] ?? '';
            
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
            
            if (!in_array($account_status, [STATUS_ACTIVE, STATUS_INACTIVE, STATUS_SUSPENDED])) {
                $validation_errors['account_status'] = 'Invalid account status';
            }
            
            if (!empty($password) && strlen($password) < PASSWORD_MIN_LENGTH) {
                $validation_errors['password'] = VALIDATION_PASSWORD_MIN;
            }
            
            if (!empty($validation_errors)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'errors' => $validation_errors]);
                return;
            }
            
            if ($email !== $user->getEmail()) {
                $existingUser = User::findByEmail($email);
                if ($existingUser && $existingUser->getId() != $id) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Email already exists']);
                    return;
                }
            }
            
            if ($phone !== $user->getPhone()) {
                $existingPhone = User::findByPhone($phone);
                if ($existingPhone && $existingPhone->getId() != $id) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Phone number already exists']);
                    return;
                }
            }
            
            $user->setName($name);
            $user->setEmail($email);
            $user->setPhone($phone);
            $user->setAccountStatus($account_status);
            
            if (!empty($password)) {
                $user->setPassword($password);
            }
            
            if ($user->save()) {
                echo json_encode([
                    'success' => true,
                    'message' => 'User updated successfully',
                    'data' => $user->toArray()
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update user']);
            }
            
        } catch (Exception $e) {
            error_log("Update user error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to update user']);
        }
    }
    
    public function destroy($id) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticate();
        if (!$currentUser) return;
        
        try {
            $id = (int)$id;
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
                return;
            }
            
            $user = User::findById($id);
            if (!$user) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'User not found']);
                return;
            }
            
            if ($user->getId() === $currentUser['id']) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Cannot delete your own account']);
                return;
            }
            
            $stmt = $this->db->prepare("DELETE FROM " . TABLE_USERS . " WHERE id = ?");
            $result = $stmt->execute([$id]);
            
            if ($result) {
                echo json_encode([
                    'success' => true,
                    'message' => 'User deleted successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to delete user']);
            }
            
        } catch (Exception $e) {
            error_log("Delete user error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to delete user']);
        }
    }
    
    public function getOrders($id) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticate();
        if (!$currentUser) return;
        
        try {
            $id = (int)$id;
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
                return;
            }
            
            $user = User::findById($id);
            if (!$user) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'User not found']);
                return;
            }
            
            $orders = $user->getOrders();
            
            $orderData = [];
            foreach ($orders as $order) {
                $orderData[] = $order->toArray();
            }
            
            echo json_encode([
                'success' => true,
                'data' => $orderData
            ]);
            
        } catch (Exception $e) {
            error_log("Get user orders error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch user orders']);
        }
    }
    
    public function updateStatus($id) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: PUT, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticate();
        if (!$currentUser) return;
        
        try {
            $id = (int)$id;
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
                return;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                return;
            }
            
            $status = Security::sanitizeInput($input['status'] ?? '');
            
            if (!in_array($status, [STATUS_ACTIVE, STATUS_INACTIVE, STATUS_SUSPENDED])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid status']);
                return;
            }
            
            $user = User::findById($id);
            if (!$user) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'User not found']);
                return;
            }
            
            $user->setAccountStatus($status);
            
            if ($user->save()) {
                echo json_encode([
                    'success' => true,
                    'message' => 'User status updated successfully',
                    'data' => $user->toArray()
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update user status']);
            }
            
        } catch (Exception $e) {
            error_log("Update user status error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to update user status']);
        }
    }
}