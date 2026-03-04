<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../models/Delivery.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../config/constants.php';

class DeliveryController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public function authenticate() {
        if (!isset($_SESSION['delivery_staff_id']) || empty($_SESSION['delivery_staff_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            return false;
        }
        return true;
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
        
        $auth = $this->authenticate();
        if (!$auth) return;
        
        try {
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 10);
            $status = Security::sanitizeInput($_GET['status'] ?? '');
            
            if ($limit > 50) {
                $limit = 50;
            }
            
            $offset = ($page - 1) * $limit;
            
            $sql = "SELECT * FROM " . TABLE_ORDERS . " o WHERE 1=1";
            $params = [];
            
            if (!empty($status)) {
                $sql .= " AND o.status = :status";
                $params[':status'] = $status;
            }
            
            $sql .= " ORDER BY o.created_at DESC LIMIT :limit OFFSET :offset";
            
            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $orders = $stmt->fetchAll();
            
            $countSql = str_replace("SELECT *", "SELECT COUNT(*)", $sql);
            $countSql = preg_replace('/LIMIT.*$/', '', $countSql);
            
            $countStmt = $this->db->prepare($countSql);
            foreach ($params as $key => $value) {
                $countStmt->bindValue($key, $value);
            }
            $countStmt->execute();
            $totalOrders = $countStmt->fetchColumn();
            
            $totalPages = ceil($totalOrders / $limit);
            
            echo json_encode([
                'success' => true,
                'data' => $orders,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => $totalPages,
                    'total_orders' => $totalOrders,
                    'per_page' => $limit
                ]
            ]);
            
        } catch (Exception $e) {
            error_log("Get delivery orders error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch delivery orders']);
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
        
        $auth = $this->authenticate();
        if (!$auth) return;
        
        try {
            $id = (int)$id;
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid order ID']);
                return;
            }
            
            $sql = "SELECT o.*, u.name as customer_name, u.phone as customer_phone, u.email as customer_email
                    FROM " . TABLE_ORDERS . " o
                    LEFT JOIN " . TABLE_USERS . " u ON o.user_id = u.id
                    WHERE o.id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            
            $order = $stmt->fetch();
            
            if (!$order) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Order not found']);
                return;
            }
            
            $sql = "SELECT oi.*, mi.name as item_name, mi.image_url as item_image
                    FROM " . TABLE_ORDER_ITEMS . " oi
                    LEFT JOIN " . TABLE_MENU_ITEMS . " mi ON oi.item_id = mi.id
                    WHERE oi.order_id = :order_id
                    ORDER BY oi.created_at ASC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':order_id', $id, PDO::PARAM_INT);
            $stmt->execute();
            
            $order['items'] = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'data' => $order
            ]);
            
        } catch (Exception $e) {
            error_log("Get delivery order error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch delivery order']);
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
        
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            return;
        }
        
        $auth = $this->authenticate();
        if (!$auth) return;
        
        try {
            $id = (int)$id;
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid order ID']);
                return;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                return;
            }
            
            $status = Security::sanitizeInput($input['status'] ?? '');
            $location_lat = isset($input['location_lat']) ? (float)$input['location_lat'] : null;
            $location_lng = isset($input['location_lng']) ? (float)$input['location_lng'] : null;
            $notes = Security::sanitizeInput($input['notes'] ?? '');
            
            $validStatuses = ['assigned', 'accepted', 'picked_up', 'on_way', 'arrived', 'completed', 'failed'];
            
            if (!in_array($status, $validStatuses)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid delivery status']);
                return;
            }
            
            $order = Order::findById($id);
            if (!$order) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Order not found']);
                return;
            }
            
            $delivery_staff_id = $_SESSION['delivery_staff_id'];
            
            $sql = "INSERT INTO " . TABLE_DELIVERY_TRACKING . " 
                    (order_id, delivery_staff_id, status, location_lat, location_lng, notes, timestamp) 
                    VALUES (:order_id, :delivery_staff_id, :status, :location_lat, :location_lng, :notes, NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':order_id', $id, PDO::PARAM_INT);
            $stmt->bindParam(':delivery_staff_id', $delivery_staff_id, PDO::PARAM_INT);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':location_lat', $location_lat);
            $stmt->bindParam(':location_lng', $location_lng);
            $stmt->bindParam(':notes', $notes);
            
            if ($stmt->execute()) {
                $orderStatus = ORDER_DELIVERED;
                if ($status == 'completed') {
                    $orderStatus = ORDER_DELIVERED;
                    $sql = "UPDATE " . TABLE_ORDERS . " 
                            SET status = :status, actual_delivery_time = NOW(), updated_at = NOW() 
                            WHERE id = :id";
                    
                    $stmt = $this->db->prepare($sql);
                    $stmt->bindParam(':status', $orderStatus);
                    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                    $stmt->execute();
                }
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Delivery status updated successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update delivery status']);
            }
            
        } catch (Exception $e) {
            error_log("Update delivery status error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to update delivery status']);
        }
    }
    
    public function dashboard() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $auth = $this->authenticate();
        if (!$auth) return;
        
        try {
            $delivery_staff_id = $_SESSION['delivery_staff_id'];
            
            $sql = "SELECT 
                        COUNT(DISTINCT o.id) as total_deliveries,
                        SUM(CASE WHEN o.status = 'delivered' THEN 1 ELSE 0 END) as completed_deliveries,
                        SUM(CASE WHEN o.status = 'pending' THEN 1 ELSE 0 END) as pending_deliveries,
                        SUM(o.total_amount) as total_revenue
                    FROM " . TABLE_DELIVERY_TRACKING . " dt
                    JOIN " . TABLE_ORDERS . " o ON dt.order_id = o.id
                    WHERE dt.delivery_staff_id = :staff_id AND DATE(dt.timestamp) = CURDATE()";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':staff_id', $delivery_staff_id, PDO::PARAM_INT);
            $stmt->execute();
            
            $todayStats = $stmt->fetch();
            
            $sql = "SELECT dt.*, o.order_number, u.name as customer_name, u.phone as customer_phone
                    FROM " . TABLE_DELIVERY_TRACKING . " dt
                    JOIN " . TABLE_ORDERS . " o ON dt.order_id = o.id
                    JOIN " . TABLE_USERS . " u ON o.user_id = u.id
                    WHERE dt.delivery_staff_id = :staff_id 
                    AND dt.status IN ('assigned', 'accepted', 'picked_up', 'on_way')
                    ORDER BY dt.timestamp DESC LIMIT 10";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':staff_id', $delivery_staff_id, PDO::PARAM_INT);
            $stmt->execute();
            
            $activeDeliveries = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'today_stats' => $todayStats,
                    'active_deliveries' => $activeDeliveries
                ]
            ]);
            
        } catch (Exception $e) {
            error_log("Delivery dashboard error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to load dashboard data']);
        }
    }
    
    public function login() {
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
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                return;
            }
            
            $email = Security::sanitizeInput($input['email'] ?? '');
            $password = $input['password'] ?? '';
            
            if (empty($email) || empty($password)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Email and password are required']);
                return;
            }
            
            $sql = "SELECT * FROM " . TABLE_DELIVERY_STAFF . " WHERE email = :email AND is_available = 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            $staff = $stmt->fetch();
            
            if (!$staff || !password_verify($password, $staff['password_hash'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Invalid credentials']);
                return;
            }
            
            $_SESSION['delivery_staff_id'] = $staff['id'];
            $_SESSION['delivery_staff_name'] = $staff['name'];
            $_SESSION['login_time'] = time();
            
            echo json_encode([
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'id' => $staff['id'],
                    'name' => $staff['name'],
                    'email' => $staff['email'],
                    'phone' => $staff['phone']
                ]
            ]);
            
        } catch (Exception $e) {
            error_log("Delivery login error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Login failed. Please try again.']);
        }
    }
    
    public function logout() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        try {
            session_destroy();
            
            echo json_encode([
                'success' => true,
                'message' => 'Logged out successfully'
            ]);
            
        } catch (Exception $e) {
            error_log("Delivery logout error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Logout failed']);
        }
    }
    
    public function profile() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $auth = $this->authenticate();
        if (!$auth) return;
        
        try {
            $delivery_staff_id = $_SESSION['delivery_staff_id'];
            
            $sql = "SELECT * FROM " . TABLE_DELIVERY_STAFF . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $delivery_staff_id, PDO::PARAM_INT);
            $stmt->execute();
            
            $staff = $stmt->fetch();
            
            if (!$staff) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Delivery staff not found']);
                return;
            }
            
            echo json_encode([
                'success' => true,
                'data' => $staff
            ]);
            
        } catch (Exception $e) {
            error_log("Get delivery profile error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch profile']);
        }
    }
}