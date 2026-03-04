<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/AuthAdmin.php';
require_once __DIR__ . '/../core/Helpers.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../models/Delivery.php';
require_once __DIR__ . '/../config/constants.php';

class AdminController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public function authenticate() {
        require_once __DIR__ . '/../core/AuthAdmin.php';
        
        $authAdmin = new AuthAdmin();
        if (!$authAdmin->isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            return false;
        }
        return $authAdmin->getCurrentAdmin();
    }
    
    public function authenticateAdmin() {
        require_once __DIR__ . '/../core/AuthAdmin.php';
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $authAdmin = new AuthAdmin();
        
        if (!$authAdmin->isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized - Please login']);
            flush();
            exit;
        }
        
        return $authAdmin->getCurrentAdmin();
    }
    
    public function getCategories() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticateAdmin();
        if (!$currentUser) return;
        
        try {
            $action = $_GET['action'] ?? '';
            $categoryId = $_GET['id'] ?? null;
            
            switch ($action) {
                case 'list':
                    $categories = Category::getCategoryHierarchy();
                    echo json_encode([
                        'success' => true,
                        'data' => $categories
                    ]);
                    break;
                    
                case 'view':
                    if (!$categoryId) {
                        echo json_encode(['success' => false, 'error' => 'Category ID required']);
                        return;
                    }
                    
                    $category = Category::findById($categoryId);
                    if (!$category) {
                        echo json_encode(['success' => false, 'error' => 'Category not found']);
                        return;
                    }
                    
                    echo json_encode([
                        'success' => true,
                        'data' => [
                            'category' => $category->toArray(),
                            'product_count' => $category->getProductCount()
                        ]
                    ]);
                    break;
                    
                case 'stats':
                    $stats = Category::getCategoryStats();
                    echo json_encode([
                        'success' => true,
                        'data' => $stats
                    ]);
                    break;
                    
                default:
                    echo json_encode(['success' => false, 'error' => 'Invalid action']);
            }
            
        } catch (Exception $e) {
            error_log("Categories API error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to load categories']);
        }
    }

    public function getDashboardStats() {
        try {
            // Initialize dashboard stats array with proper defaults
            $dashboardStats = [
                'categories' => ['count' => 0],
                'menuItems' => ['count' => 0],
                'availableItems' => ['count' => 0],
                'outOfStock' => ['count' => 0],
                'todayOrders' => ['count' => 0],
                'todayRevenue' => ['revenue' => 0],
                'totalCustomers' => ['count' => 0],
                'newCustomers' => ['count' => 0],
                'deliveryStaff' => ['count' => 0],
                'activeDeliveries' => ['count' => 0],
                'recentOrders' => [],
                'popularItems' => [],
                'weeklyRevenue' => []
            ];
            
            // Get menu statistics from Product model
            $menuStats = Product::getMenuStats();
            $dashboardStats['categories'] = $menuStats['categories'];
            $dashboardStats['menuItems'] = $menuStats['menuItems'];
            $dashboardStats['availableItems'] = $menuStats['availableItems'];
            $dashboardStats['outOfStock'] = $menuStats['outOfStock'];
            
            // Get order statistics from Order model
            $orderStats = Order::getTodayStats();
            $dashboardStats['todayOrders'] = $orderStats['todayOrders'];
            $dashboardStats['todayRevenue'] = $orderStats['todayRevenue'];
            $dashboardStats['activeDeliveries'] = $orderStats['activeDeliveries'];
            
            // Get customer statistics from User model
            $customerStats = User::getCustomerStats();
            $dashboardStats['totalCustomers'] = $customerStats['totalCustomers'];
            $dashboardStats['newCustomers'] = $customerStats['newCustomers'];
            
            // Get delivery statistics from Delivery model
            $deliveryStats = Delivery::getDeliveryStats();
            $dashboardStats['deliveryStaff'] = $deliveryStats['deliveryStaff'];
            
            // Get recent orders and popular items
            $dashboardStats['recentOrders'] = Order::getRecentOrders(5);
            $dashboardStats['popularItems'] = Product::getPopularItems(5);
            $dashboardStats['weeklyRevenue'] = Order::getWeeklyRevenue();
            
            return $dashboardStats;
            
        } catch (Exception $e) {
            error_log("Dashboard stats error: " . $e->getMessage());
            // Return default values on error
            return [
                'categories' => ['count' => 0],
                'menuItems' => ['count' => 0],
                'availableItems' => ['count' => 0],
                'outOfStock' => ['count' => 0],
                'todayOrders' => ['count' => 0],
                'todayRevenue' => ['revenue' => 0],
                'totalCustomers' => ['count' => 0],
                'newCustomers' => ['count' => 0],
                'deliveryStaff' => ['count' => 0],
                'activeDeliveries' => ['count' => 0],
                'recentOrders' => [],
                'popularItems' => [],
                'weeklyRevenue' => []
            ];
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
        
        $currentUser = $this->authenticateAdmin();
        if (!$currentUser) return;
        
        try {
            $dashboardStats = $this->getDashboardStats();
            
            // Prepare chart data with proper validation
            $chartLabels = [];
            $chartRevenue = [];
            foreach ($dashboardStats['weeklyRevenue'] as $data) {
                $date = strtotime($data['date']);
                if ($date !== false) {
                    $chartLabels[] = date('M j', $date);
                    $chartRevenue[] = (float)$data['revenue'];
                }
            }
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'orders' => [
                        'total' => (int)$dashboardStats['todayOrders']['count'],
                        'delivered' => (int)$dashboardStats['activeDeliveries']['count'],
                        'pending' => (int)$dashboardStats['todayOrders']['count'],
                        'today' => (int)$dashboardStats['todayOrders']['count'],
                        'this_month' => 0
                    ],
                    'revenue' => [
                        'total' => (float)$dashboardStats['todayRevenue']['revenue'],
                        'delivered' => (float)$dashboardStats['todayRevenue']['revenue'],
                        'today' => (float)$dashboardStats['todayRevenue']['revenue'],
                        'this_month' => 0
                    ],
                    'users' => [
                        'total_active' => (int)$dashboardStats['totalCustomers']['count']
                    ],
                    'products' => [
                        'total_available' => (int)$dashboardStats['availableItems']['count']
                    ],
                    'menu_stats' => [
                        'categories' => (int)$dashboardStats['categories']['count'],
                        'menu_items' => (int)$dashboardStats['menuItems']['count'],
                        'available_items' => (int)$dashboardStats['availableItems']['count'],
                        'out_of_stock' => (int)$dashboardStats['outOfStock']['count']
                    ],
                    'recent_orders' => $dashboardStats['recentOrders'],
                    'popular_items' => $dashboardStats['popularItems'],
                    'chart_data' => [
                        'labels' => $chartLabels,
                        'revenue' => $chartRevenue
                    ]
                ]
            ]);
            
        } catch (Exception $e) {
            error_log("Dashboard API error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to load dashboard data']);
        }
    }
    
    public function orders() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticateAdmin();
        if (!$currentUser) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized - Please login']);
            return;
        }
        
        try {
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? PAGINATION_DEFAULT);
            $status = Security::sanitizeInput($_GET['status'] ?? '');
            $search = Security::sanitizeInput($_GET['search'] ?? '');
            $startDate = Security::sanitizeInput($_GET['start_date'] ?? '');
            $endDate = Security::sanitizeInput($_GET['end_date'] ?? '');
            
            if ($limit > PAGINATION_MAX) {
                $limit = PAGINATION_MAX;
            }
            
            $offset = ($page - 1) * $limit;
            
            $sql = "SELECT o.*, u.name as customer_name, u.email as customer_email, o.status as order_status
                    FROM " . TABLE_ORDERS . " o
                    LEFT JOIN " . TABLE_USERS . " u ON o.user_id = u.id
                    WHERE 1=1";
            $params = [];
            
            if (!empty($status)) {
                $sql .= " AND o.status = :status";
                $params[':status'] = $status;
            }
            
            if (!empty($search)) {
                $sql .= " AND (o.order_number LIKE :search OR u.name LIKE :search OR u.email LIKE :search)";
                $searchParam = '%' . $search . '%';
                $params[':search'] = $searchParam;
            }
            
            if (!empty($startDate)) {
                $sql .= " AND DATE(o.created_at) >= :start_date";
                $params[':start_date'] = $startDate;
            }
            
            if (!empty($endDate)) {
                $sql .= " AND DATE(o.created_at) <= :end_date";
                $params[':end_date'] = $endDate;
            }
            
            $sql .= " ORDER BY o.created_at DESC LIMIT :limit OFFSET :offset";
            
            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $orders = [];
            while ($data = $stmt->fetch()) {
                $orders[] = $data;
            }
            
            $countSql = str_replace("SELECT o.*, u.name as customer_name, u.email as customer_email", "SELECT COUNT(*)", $sql);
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
            error_log("Get orders error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch orders']);
        }
    }
    
    private function ensureOrderColumnsExist() {
        try {
            $columnsToCheck = [
                'order_type' => "ALTER TABLE " . TABLE_ORDERS . " ADD COLUMN order_type ENUM('delivery', 'pickup', 'dine_in') DEFAULT 'delivery' AFTER order_number",
                'delivery_instructions' => "ALTER TABLE " . TABLE_ORDERS . " ADD COLUMN delivery_instructions TEXT NULL AFTER delivery_address_id"
            ];
            
            foreach ($columnsToCheck as $column => $alterSql) {
                $checkSql = "SHOW COLUMNS FROM " . TABLE_ORDERS . " LIKE :column";
                $checkStmt = $this->db->prepare($checkSql);
                $checkStmt->bindValue(':column', $column);
                $checkStmt->execute();
                
                if (!$checkStmt->fetch()) {
                    try {
                        $this->db->exec($alterSql);
                    } catch (Exception $e) {
                        error_log("Could not add column $column: " . $e->getMessage());
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Error checking columns: " . $e->getMessage());
        }
    }
    
    private function getOrderSelectSql() {
        $hasOrderType = $this->columnExists(TABLE_ORDERS, 'order_type');
        $hasDeliveryInstructions = $this->columnExists(TABLE_ORDERS, 'delivery_instructions');
        $hasContactPhone = $this->columnExists(TABLE_ORDERS, 'contact_phone');
        
        $extraFields = '';
        if ($hasOrderType) {
            $extraFields .= ', o.order_type';
        }
        if ($hasDeliveryInstructions) {
            $extraFields .= ', o.delivery_instructions';
        }
        if ($hasContactPhone) {
            $extraFields .= ', o.contact_phone';
        }
        
        return "SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone, o.status as order_status{$extraFields}
                FROM " . TABLE_ORDERS . " o
                LEFT JOIN " . TABLE_USERS . " u ON o.user_id = u.id
                WHERE o.id = :id";
    }
    
    private function columnExists($table, $column) {
        try {
            $sql = "SHOW COLUMNS FROM {$table} LIKE :column";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':column', $column);
            $stmt->execute();
            return (bool)$stmt->fetch();
        } catch (Exception $e) {
            return false;
        }
    }
    
    public function orderDetails($id) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, PUT, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticateAdmin();
        if (!$currentUser) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized - Please login']);
            return;
        }
        
        try {
            $this->ensureOrderColumnsExist();
            
            $id = (int)$id;
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid order ID']);
                return;
            }
            
            $sql = $this->getOrderSelectSql();
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            
            $order = $stmt->fetch();
            
            if (!$order) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Order not found']);
                return;
            }
            
            $sql = "SELECT oi.id, oi.order_id, oi.item_id, oi.quantity, oi.unit_price, oi.subtotal, oi.special_instructions, oi.created_at,
                           mi.name as product_name, mi.image_url as item_image, mi.price as menu_item_price
                    FROM " . TABLE_ORDER_ITEMS . " oi
                    LEFT JOIN " . TABLE_MENU_ITEMS . " mi ON oi.item_id = mi.id
                    WHERE oi.order_id = :order_id
                    ORDER BY oi.created_at ASC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':order_id', $id, PDO::PARAM_INT);
            $stmt->execute();
            
            $orderItems = $stmt->fetchAll();
            
            $order['items'] = $orderItems;
            
            echo json_encode([
                'success' => true,
                'data' => $order
            ]);
            
        } catch (Exception $e) {
            error_log("Get order details error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch order details: ' . $e->getMessage()]);
        }
    }
    
    public function updateOrderStatus($id) {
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
        
        $currentUser = $this->authenticateAdmin();
        if (!$currentUser) return;
        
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
            $notes = Security::sanitizeInput($input['notes'] ?? '');
            
            $validStatuses = [ORDER_PENDING, ORDER_CONFIRMED, ORDER_PREPARING, ORDER_READY, ORDER_OUT_FOR_DELIVERY, ORDER_DELIVERED, ORDER_CANCELLED];
            
            if (!in_array($status, $validStatuses)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid order status']);
                return;
            }
            
            $order = Order::findById($id);
            if (!$order) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Order not found']);
                return;
            }
            
            $result = $order->updateStatus($status, $currentUser['id'], $notes);
            
            if ($result) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Order status updated successfully',
                    'data' => $order->toArray()
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update order status']);
            }
            
        } catch (Exception $e) {
            error_log("Update order status error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to update order status']);
        }
    }
    
    public function users() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticateAdmin();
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
            
            $sql = "SELECT id, name, email, phone, account_status, last_login, created_at
                    FROM " . TABLE_USERS . " WHERE 1=1";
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
            
            $users = $stmt->fetchAll();
            
            $countSql = str_replace("SELECT id, name, email, phone, account_status, last_login, created_at", "SELECT COUNT(*)", $sql);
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
    
    public function analytics() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticateAdmin();
        if (!$currentUser) return;
        
        try {
            $period = Security::sanitizeInput($_GET['period'] ?? 'month');
            $startDate = Security::sanitizeInput($_GET['start_date'] ?? '');
            $endDate = Security::sanitizeInput($_GET['end_date'] ?? '');
            
            $groupBy = '';
            switch ($period) {
                case 'day':
                    $groupBy = 'DATE(created_at)';
                    break;
                case 'week':
                    $groupBy = 'YEARWEEK(created_at)';
                    break;
                case 'month':
                    $groupBy = 'DATE_FORMAT(created_at, "%Y-%m")';
                    break;
                case 'year':
                    $groupBy = 'YEAR(created_at)';
                    break;
                default:
                    $groupBy = 'DATE_FORMAT(created_at, "%Y-%m")';
            }
            
            $sql = "SELECT 
                        " . $groupBy . " as period,
                        COUNT(*) as order_count,
                        SUM(total_amount) as revenue,
                        AVG(total_amount) as avg_order_value
                    FROM " . TABLE_ORDERS . "
                    WHERE status = 'delivered'";
            
            $params = [];
            
            if (!empty($startDate)) {
                $sql .= " AND DATE(created_at) >= :start_date";
                $params[':start_date'] = $startDate;
            }
            
            if (!empty($endDate)) {
                $sql .= " AND DATE(created_at) <= :end_date";
                $params[':end_date'] = $endDate;
            }
            
            $sql .= " GROUP BY " . $groupBy . " ORDER BY period DESC LIMIT 50";
            
            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            
            $analytics = $stmt->fetchAll();
            
            $sql = "SELECT 
                        mi.name,
                        COUNT(oi.id) as times_ordered,
                        SUM(oi.quantity) as total_quantity,
                        SUM(oi.subtotal) as total_revenue
                    FROM " . TABLE_ORDER_ITEMS . " oi
                    JOIN " . TABLE_MENU_ITEMS . " mi ON oi.item_id = mi.id
                    JOIN " . TABLE_ORDERS . " o ON oi.order_id = o.id
                    WHERE o.status = 'delivered'";
            
            $params = [];
            
            if (!empty($startDate)) {
                $sql .= " AND DATE(o.created_at) >= :start_date";
                $params[':start_date'] = $startDate;
            }
            
            if (!empty($endDate)) {
                $sql .= " AND DATE(o.created_at) <= :end_date";
                $params[':end_date'] = $endDate;
            }
            
            $sql .= " GROUP BY oi.item_id, mi.name ORDER BY times_ordered DESC LIMIT 10";
            
            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            
            $topProducts = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'revenue_analytics' => $analytics,
                    'top_products' => $topProducts
                ]
            ]);
            
        } catch (Exception $e) {
            error_log("Analytics error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to load analytics']);
        }
    }
    
    // Category CRUD Operations
    public function createCategory() {
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        
        // Ensure session is started for authentication
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        try {
            $currentUser = $this->authenticateAdmin();
            if (!$currentUser) {
                return;
            }
            
            $name = Security::sanitizeInput($_POST['name'] ?? '');
            $slug = isset($_POST['slug']) && !empty(trim($_POST['slug'])) ? Security::sanitizeInput($_POST['slug']) : null;
            $sortOrder = (int)($_POST['sort_order'] ?? 0);
            $isActive = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;
            
            if (empty($name)) {
                echo json_encode(['success' => false, 'error' => 'Category name is required']);
                exit;
            }
            
            // Create category
            $category = new Category([
                'name' => $name,
                'slug' => $slug,
                'sort_order' => $sortOrder,
                'is_active' => $isActive
            ]);
            
            $result = $category->save();
            
            if (is_array($result) && isset($result['success']) && $result['success']) {
                $categoryData = $category->toArray();
                Helpers::setSuccessMessage($result['message'] ?? 'Category created successfully');
                echo json_encode([
                    'success' => true,
                    'message' => $result['message'] ?? 'Category created successfully',
                    'data' => $categoryData
                ]);
                exit;
            } else {
                $errorMessage = is_array($result) && isset($result['error']) ? $result['error'] : 'Failed to create category. Please try again.';
                error_log("Category creation failed: " . $errorMessage);
                echo json_encode(['success' => false, 'error' => $errorMessage]);
                exit;
            }
            
        } catch (PDOException $e) {
            error_log("Create category PDO error: " . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
            exit;
        } catch (Exception $e) {
            error_log("Create category error: " . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'An error occurred while saving category']);
            exit;
        }
    }
    
    public function updateCategory() {
        header('Content-Type: application/json');
        
        // Ensure session is started for authentication
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        try {
            $currentUser = $this->authenticateAdmin();
            if (!$currentUser) return;
            
            // Handle JSON input for toggle status
            $input = file_get_contents('php://input');
            $jsonData = [];
            if ($input) {
                $jsonData = json_decode($input, true) ?: [];
            }
            
            // Check if this is a toggle status request
            if (isset($jsonData['toggle_status']) && $jsonData['toggle_status'] === true) {
                $id = (int)($_GET['id'] ?? 0);
                if (!$id) {
                    echo json_encode(['success' => false, 'error' => 'Category ID is required']);
                    exit;
                }
                
                $category = Category::findById($id);
                if (!$category) {
                    echo json_encode(['success' => false, 'error' => 'Category not found']);
                    exit;
                }
                
                // Toggle the status
                $newStatus = $category->isActive() ? 0 : 1;
                $category->setIsActive($newStatus);
                $result = $category->save();
                
                if ($result) {
                    $statusText = $newStatus ? 'activated' : 'deactivated';
                    echo json_encode([
                        'success' => true,
                        'message' => "Category {$statusText} successfully",
                        'data' => $category->toArray()
                    ]);
                    exit;
                } else {
                    echo json_encode(['success' => false, 'error' => 'Failed to update category status']);
                    exit;
                }
            }
            
            // Regular update form processing
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                echo json_encode(['success' => false, 'error' => 'Category ID is required']);
                exit;
            }
            
            $category = Category::findById($id);
            if (!$category) {
                echo json_encode(['success' => false, 'error' => 'Category not found']);
                exit;
            }
            
            $name = Security::sanitizeInput($_POST['name'] ?? '');
            $slug = isset($_POST['slug']) && !empty(trim($_POST['slug'])) ? Security::sanitizeInput($_POST['slug']) : null;
            $sortOrder = (int)($_POST['sort_order'] ?? 0);
            $isActive = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;
            
            if (empty($name)) {
                echo json_encode(['success' => false, 'error' => 'Category name is required']);
                exit;
            }
            
            // Update category
            $category->setName($name);
            $category->setSlug($slug);
            $category->setSortOrder($sortOrder);
            $category->setIsActive($isActive);
            
            $result = $category->save();
            
            if (is_array($result) && isset($result['success']) && $result['success']) {
                Helpers::setSuccessMessage($result['message'] ?? 'Category updated successfully');
                echo json_encode([
                    'success' => true,
                    'message' => $result['message'] ?? 'Category updated successfully',
                    'data' => $category->toArray()
                ]);
                exit;
            } else {
                $errorMessage = is_array($result) && isset($result['error']) ? $result['error'] : 'Failed to update category';
                echo json_encode(['success' => false, 'error' => $errorMessage]);
                exit;
            }
            
        } catch (Exception $e) {
            error_log("Update category error: " . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to update category']);
            exit;
        }
    }
    
    public function deleteCategory() {
        header('Content-Type: application/json');
        
        // Ensure session is started for authentication
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        try {
            $currentUser = $this->authenticateAdmin();
            if (!$currentUser) return;
            
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Category ID is required']);
                exit;
            }
            
            $category = Category::findById($id);
            if (!$category) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Category not found']);
                exit;
            }
            
            // Check if category has products
            $productCount = $category->getProductCount();
            if ($productCount > 0) {
                echo json_encode(['success' => false, 'error' => 'Cannot delete category with products. Move or delete products first.']);
                exit;
            }
            
            $result = $category->delete();
            
            if ($result) {
                Helpers::setSuccessMessage('Category deleted successfully');
                echo json_encode([
                    'success' => true,
                    'message' => 'Category deleted successfully'
                ]);
                exit;
            } else {
                echo json_encode(['success' => false, 'error' => 'Failed to delete category']);
                exit;
            }
            
        } catch (Exception $e) {
            error_log("Delete category error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to delete category']);
            exit;
        }
    }
    
    public function loadCategory() {
        header('Content-Type: application/json');
        
        // Ensure session is started for authentication
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        try {
            $currentUser = $this->authenticateAdmin();
            if (!$currentUser) return;
            
            $id = (int)($_GET['id'] ?? 0);
            
            if (!$id) {
                echo json_encode(['success' => false, 'error' => 'Category ID is required']);
                return;
            }
            
            $category = Category::findById($id);
            if (!$category) {
                echo json_encode(['success' => false, 'error' => 'Category not found']);
                return;
            }
            
            echo json_encode([
                'success' => true,
                'data' => $category->toArray()
            ]);
            
        } catch (Exception $e) {
            error_log("Load category error: " . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to load category']);
        }
    }
    
    // Menu Items Management Methods
    
    public function getAllMenuItems() {
        try {
            $sql = "SELECT mi.*, mc.name as category_name 
                    FROM " . TABLE_MENU_ITEMS . " mi
                    LEFT JOIN " . TABLE_CATEGORIES . " mc ON mi.category_id = mc.id
                    ORDER BY mi.sort_order ASC, mi.name ASC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            
            $menuItems = [];
            while ($data = $stmt->fetch()) {
                $menuItems[] = $data;
            }
            
            return $menuItems;
            
        } catch (Exception $e) {
            error_log("Get all menu items error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getAllCategories($includeInactive = false) {
        try {
            $sql = "SELECT * FROM " . TABLE_CATEGORIES;
            if (!$includeInactive) {
                $sql .= " WHERE is_active = 1";
            }
            $sql .= " ORDER BY sort_order ASC, name ASC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            
            $categories = [];
            while ($data = $stmt->fetch()) {
                $categories[] = $data;
            }
            
            return $categories;
            
        } catch (Exception $e) {
            error_log("Get all categories error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getFilteredCategories($search = '', $status = '') {
        try {
            $sql = "SELECT * FROM " . TABLE_CATEGORIES . " WHERE 1=1";
            $params = [];
            
            if (!empty($search)) {
                $sql .= " AND (name LIKE :search OR slug LIKE :search)";
                $params[':search'] = '%' . $search . '%';
            }
            
            if ($status !== '') {
                $sql .= " AND is_active = :status";
                $params[':status'] = (int)$status;
            }
            
            $sql .= " ORDER BY sort_order ASC, name ASC";
            
            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            
            $categories = [];
            while ($data = $stmt->fetch()) {
                $categories[] = $data;
            }
            
            return $categories;
            
        } catch (Exception $e) {
            error_log("Get filtered categories error: " . $e->getMessage());
            return [];
        }
    }
    
    public function toggleCategoryStatus() {
        header('Content-Type: application/json');
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        try {
            $currentUser = $this->authenticateAdmin();
            if (!$currentUser) return;
            
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) {
                echo json_encode(['success' => false, 'error' => 'Category ID is required']);
                exit;
            }
            
            $category = Category::findById($id);
            if (!$category) {
                echo json_encode(['success' => false, 'error' => 'Category not found']);
                exit;
            }
            
            $newStatus = $category->isActive() ? 0 : 1;
            $category->setIsActive($newStatus);
            $result = $category->save();
            
            if ($result && is_array($result) && $result['success']) {
                $statusText = $newStatus ? 'activated' : 'deactivated';
                echo json_encode([
                    'success' => true,
                    'message' => "Category {$statusText} successfully"
                ]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Failed to update category status']);
            }
            
        } catch (Exception $e) {
            error_log("Toggle category status error: " . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to update category status']);
        }
    }
    
    public function getFilteredMenuItems($search = '', $categoryId = 0, $availability = '') {
        try {
            $sql = "SELECT mi.*, mc.name as category_name 
                    FROM " . TABLE_MENU_ITEMS . " mi
                    LEFT JOIN " . TABLE_CATEGORIES . " mc ON mi.category_id = mc.id
                    WHERE 1=1";
            $params = [];
            
            if (!empty($search)) {
                $sql .= " AND (mi.name LIKE :search OR mi.description LIKE :search)";
                $params[':search'] = '%' . $search . '%';
            }
            
            if ($categoryId > 0) {
                $sql .= " AND mi.category_id = :category_id";
                $params[':category_id'] = $categoryId;
            }
            
            if ($availability !== '') {
                $sql .= " AND mi.is_available = :is_available";
                $params[':is_available'] = $availability;
            }
            
            $sql .= " ORDER BY mi.sort_order ASC, mi.name ASC";
            
            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            
            $menuItems = [];
            while ($data = $stmt->fetch()) {
                $menuItems[] = $data;
            }
            
            return $menuItems;
            
        } catch (Exception $e) {
            error_log("Get filtered menu items error: " . $e->getMessage());
            return [];
        }
    }
    
    public function createMenuItem() {
        header('Content-Type: application/json');
        
        try {
            // Validate required fields
            $name = Security::sanitizeInput($_POST['name'] ?? '');
            $description = Security::sanitizeInput($_POST['description'] ?? '');
            $categoryId = (int)($_POST['category_id'] ?? 0);
            $price = (float)($_POST['price'] ?? 0);
            $originalPrice = !empty($_POST['original_price']) ? (float)$_POST['original_price'] : 0;
            $preparationTime = !empty($_POST['preparation_time']) ? (int)$_POST['preparation_time'] : 0;
            $sortOrder = !empty($_POST['sort_order']) ? (int)$_POST['sort_order'] : 0;
            $isAvailable = isset($_POST['is_available']) && $_POST['is_available'] !== '' ? (int)$_POST['is_available'] : 1;
            $isFeatured = isset($_POST['is_featured']) && $_POST['is_featured'] !== '' ? (int)$_POST['is_featured'] : 0;
            
            if (empty($name) || $categoryId <= 0 || $price <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Name, category, and price are required']);
                return;
            }
            
            // Handle image upload
            $imageUrl = '';
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $imageUrl = $this->handleImageUpload($_FILES['image']);
                if (!$imageUrl) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Failed to upload image']);
                    return;
                }
            }
            
            // Handle allergens
            $allergens = [];
            if (isset($_POST['allergens']) && is_array($_POST['allergens'])) {
                $allergens = array_map('Security::sanitizeInput', $_POST['allergens']);
            }
            
            // Handle nutritional info
            $nutritionalInfo = [];
            if (isset($_POST['nutritional']) && is_array($_POST['nutritional'])) {
                foreach ($_POST['nutritional'] as $key => $value) {
                    if (!empty($value)) {
                        $nutritionalInfo[Security::sanitizeInput($key)] = (float)$value;
                    }
                }
            }
            
            // Create product
            $product = new Product([
                'category_id' => $categoryId,
                'name' => $name,
                'description' => $description,
                'price' => $price,
                'original_price' => $originalPrice > 0 ? $originalPrice : null,
                'image_url' => $imageUrl,
                'is_available' => $isAvailable,
                'is_featured' => $isFeatured,
                'allergens' => $allergens,
                'nutritional_info' => $nutritionalInfo,
                'preparation_time' => $preparationTime > 0 ? $preparationTime : null,
                'sort_order' => $sortOrder
            ]);
            
            if ($product->save()) {
                Helpers::setSuccessMessage('Menu item created successfully');
                echo json_encode(['success' => true, 'message' => 'Menu item created successfully']);
            } else {
                http_response_code(500);
                $errorMsg = 'Failed to create menu item. Please check the database connection and try again.';
                error_log("Create menu item DB error: Product save() returned false");
                echo json_encode(['success' => false, 'error' => $errorMsg]);
            }
            
        } catch (PDOException $e) {
            error_log("Create menu item PDO error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        } catch (Exception $e) {
            error_log("Create menu item error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
        }
    }
    
    public function updateMenuItem() {
        header('Content-Type: application/json');
        
        try {
            $id = (int)($_POST['id'] ?? 0);
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid item ID']);
                return;
            }
            
            $product = Product::findById($id);
            if (!$product) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Menu item not found']);
                return;
            }
            
            // Update fields
            if (isset($_POST['name']) && !empty($_POST['name'])) {
                $product->setName(Security::sanitizeInput($_POST['name']));
            }
            if (isset($_POST['description'])) {
                $product->setDescription(Security::sanitizeInput($_POST['description'] ?? ''));
            }
            if (isset($_POST['category_id']) && !empty($_POST['category_id'])) {
                $product->setCategoryId((int)$_POST['category_id']);
            }
            if (isset($_POST['price']) && $_POST['price'] !== '') {
                $product->setPrice((float)$_POST['price']);
            }
            if (isset($_POST['original_price'])) {
                $product->setOriginalPrice(!empty($_POST['original_price']) ? (float)$_POST['original_price'] : null);
            }
            if (isset($_POST['preparation_time'])) {
                $product->setPreparationTime(!empty($_POST['preparation_time']) ? (int)$_POST['preparation_time'] : null);
            }
            if (isset($_POST['sort_order'])) {
                $product->setSortOrder((int)$_POST['sort_order']);
            }
            if (isset($_POST['is_available'])) {
                $product->setIsAvailable($_POST['is_available'] !== '' ? (int)$_POST['is_available'] : 1);
            }
            if (isset($_POST['is_featured'])) {
                $product->setIsFeatured($_POST['is_featured'] !== '' ? (int)$_POST['is_featured'] : 0);
            }
            
            // Handle image upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $imageUrl = $this->handleImageUpload($_FILES['image']);
                if ($imageUrl) {
                    $product->setImageUrl($imageUrl);
                }
            }
            
            // Handle allergens
            if (isset($_POST['allergens']) && is_array($_POST['allergens'])) {
                $allergens = array_map('Security::sanitizeInput', $_POST['allergens']);
                $product->setAllergens($allergens);
            }
            
            // Handle nutritional info
            if (isset($_POST['nutritional']) && is_array($_POST['nutritional'])) {
                $nutritionalInfo = [];
                foreach ($_POST['nutritional'] as $key => $value) {
                    if (!empty($value)) {
                        $nutritionalInfo[Security::sanitizeInput($key)] = (float)$value;
                    }
                }
                $product->setNutritionalInfo($nutritionalInfo);
            }
            
            if ($product->save()) {
                Helpers::setSuccessMessage('Menu item updated successfully');
                echo json_encode(['success' => true, 'message' => 'Menu item updated successfully']);
            } else {
                http_response_code(500);
                $errorMsg = 'Failed to update menu item. Please check the database connection and try again.';
                error_log("Update menu item DB error: Product save() returned false");
                echo json_encode(['success' => false, 'error' => $errorMsg]);
            }
            
        } catch (PDOException $e) {
            error_log("Update menu item PDO error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        } catch (Exception $e) {
            error_log("Update menu item error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
        }
    }
    
    public function deleteMenuItem() {
        try {
            $id = (int)($_POST['id'] ?? 0);
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid item ID']);
                return;
            }
            
            $product = Product::findById($id);
            if (!$product) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Menu item not found']);
                return;
            }
            
            if ($product->delete()) {
                echo json_encode(['success' => true, 'message' => 'Menu item deleted successfully']);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to delete menu item']);
            }
            
        } catch (Exception $e) {
            error_log("Delete menu item error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Internal server error']);
        }
    }
    
    public function toggleMenuItemAvailability() {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $isAvailable = (int)($_POST['is_available'] ?? 0);
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid item ID']);
                return;
            }
            
            $product = Product::findById($id);
            if (!$product) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Menu item not found']);
                return;
            }
            
            $product->setIsAvailable($isAvailable);
            
            if ($product->save()) {
                echo json_encode(['success' => true, 'message' => 'Availability updated successfully']);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update availability']);
            }
            
        } catch (Exception $e) {
            error_log("Toggle availability error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Internal server error']);
        }
    }
    
    public function toggleMenuItemFeatured() {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $isFeatured = (int)($_POST['is_featured'] ?? 0);
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid item ID']);
                return;
            }
            
            $product = Product::findById($id);
            if (!$product) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Menu item not found']);
                return;
            }
            
            $product->setIsFeatured($isFeatured);
            
            if ($product->save()) {
                echo json_encode(['success' => true, 'message' => 'Featured status updated successfully']);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update featured status']);
            }
            
        } catch (Exception $e) {
            error_log("Toggle featured error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Internal server error']);
        }
    }
    
    public function bulkUpdateMenuItems() {
        try {
            $ids = $_POST['ids'] ?? [];
            $action = Security::sanitizeInput($_POST['action'] ?? '');
            
            if (empty($ids) || !is_array($ids)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'No items selected']);
                return;
            }
            
            $successCount = 0;
            $errorCount = 0;
            
            foreach ($ids as $id) {
                try {
                    $product = Product::findById((int)$id);
                    if (!$product) {
                        $errorCount++;
                        continue;
                    }
                    
                    switch ($action) {
                        case 'availability':
                            $value = (int)($_POST['value'] ?? 1);
                            $product->setIsAvailable($value);
                            if ($product->save()) {
                                $successCount++;
                            } else {
                                $errorCount++;
                            }
                            break;
                            
                        case 'delete':
                            if ($product->delete()) {
                                $successCount++;
                            } else {
                                $errorCount++;
                            }
                            break;
                            
                        default:
                            $errorCount++;
                    }
                    
                } catch (Exception $e) {
                    $errorCount++;
                    error_log("Bulk update error for item {$id}: " . $e->getMessage());
                }
            }
            
            if ($successCount > 0) {
                $message = "Successfully updated {$successCount} items";
                if ($errorCount > 0) {
                    $message .= ". {$errorCount} items failed.";
                }
                echo json_encode(['success' => true, 'message' => $message]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'No items were updated']);
            }
            
        } catch (Exception $e) {
            error_log("Bulk update error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Internal server error']);
        }
    }
    
    public function getMenuItem($id) {
        try {
            $id = (int)$id;
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid item ID']);
                return;
            }
            
            $product = Product::findById($id);
            if (!$product) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Menu item not found']);
                return;
            }
            
            // Get category name
            $category = $product->getCategory();
            $categoryName = $category ? $category->getName() : 'Uncategorized';
            
            $itemData = $product->toArray();
            $itemData['category_name'] = $categoryName;
            
            echo json_encode([
                'success' => true,
                'data' => $itemData
            ]);
            
        } catch (Exception $e) {
            error_log("Get menu item error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Internal server error']);
        }
    }
    
    private function handleImageUpload($file) {
        try {
            // Validate file
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            if (!in_array($file['type'], $allowedTypes)) {
                return false;
            }
            
            if ($file['size'] > SIZE_5MB) {
                return false;
            }
            
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'menu_item_' . time() . '_' . uniqid() . '.' . $extension;
            
            // Create upload directory if it doesn't exist
            $uploadDir = PATH_UPLOADS . '/menu_items/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Upload file
            $filepath = $uploadDir . $filename;
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                return '/uploads/menu_items/' . $filename;
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("Image upload error: " . $e->getMessage());
            return false;
        }
    }
    
    // Order Management Methods
    
    public function getOrderStats() {
        try {
            $stats = [
                'totalOrders' => ['count' => 0],
                'pendingOrders' => ['count' => 0],
                'deliveredOrders' => ['count' => 0],
                'cancelledOrders' => ['count' => 0],
                'todayRevenue' => ['revenue' => 0],
                'weeklyRevenue' => []
            ];
            
            // Total orders
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM " . TABLE_ORDERS);
            $stmt->execute();
            $result = $stmt->fetch();
            $stats['totalOrders'] = $result ?: ['count' => 0];
            
            // Pending orders
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM " . TABLE_ORDERS . " WHERE status = :status");
            $stmt->bindValue(':status', ORDER_PENDING);
            $stmt->execute();
            $result = $stmt->fetch();
            $stats['pendingOrders'] = $result ?: ['count' => 0];
            
            // Delivered orders
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM " . TABLE_ORDERS . " WHERE status = :status AND DATE(created_at) = CURDATE()");
            $stmt->bindValue(':status', ORDER_DELIVERED);
            $stmt->execute();
            $result = $stmt->fetch();
            $stats['deliveredOrders'] = $result ?: ['count' => 0];
            
            // Cancelled orders
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM " . TABLE_ORDERS . " WHERE status = :status AND YEARWEEK(created_at) = YEARWEEK(CURDATE())");
            $stmt->bindValue(':status', ORDER_CANCELLED);
            $stmt->execute();
            $result = $stmt->fetch();
            $stats['cancelledOrders'] = $result ?: ['count' => 0];
            
            // Today's revenue
            $stmt = $this->db->prepare("SELECT COALESCE(SUM(total_amount), 0) as revenue FROM " . TABLE_ORDERS . " WHERE payment_status = :status AND DATE(created_at) = CURDATE()");
            $stmt->bindValue(':status', PAYMENT_PAID);
            $stmt->execute();
            $result = $stmt->fetch();
            $stats['todayRevenue'] = $result ?: ['revenue' => 0];
            
            // Weekly revenue
            $stmt = $this->db->prepare("
                SELECT DATE(created_at) as date, COALESCE(SUM(total_amount), 0) as revenue 
                FROM " . TABLE_ORDERS . " 
                WHERE payment_status = :status AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                GROUP BY DATE(created_at) 
                ORDER BY date ASC
            ");
            $stmt->bindValue(':status', PAYMENT_PAID);
            $stmt->execute();
            $stats['weeklyRevenue'] = $stmt->fetchAll() ?: [];
            
            return $stats;
            
        } catch (Exception $e) {
            error_log("Get order stats error: " . $e->getMessage());
            return [
                'totalOrders' => ['count' => 0],
                'pendingOrders' => ['count' => 0],
                'deliveredOrders' => ['count' => 0],
                'cancelledOrders' => ['count' => 0],
                'todayRevenue' => ['revenue' => 0],
                'weeklyRevenue' => []
            ];
        }
    }
    

    
    public function updateOrderStatusPost() {
        try {
            $orderId = (int)($_POST['id'] ?? 0);
            $newStatus = Security::sanitizeInput($_POST['status'] ?? '');
            $notes = Security::sanitizeInput($_POST['notes'] ?? '');
            
            if ($orderId <= 0 || empty($newStatus)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Order ID and status are required']);
                return;
            }
            
            $validStatuses = [ORDER_PENDING, ORDER_CONFIRMED, ORDER_PREPARING, ORDER_READY, ORDER_OUT_FOR_DELIVERY, ORDER_DELIVERED, ORDER_CANCELLED];
            if (!in_array($newStatus, $validStatuses)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid status: ' . $newStatus]);
                return;
            }
            
            $order = Order::findById($orderId);
            if (!$order) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Order not found']);
                return;
            }
            
            $currentUser = $this->authenticateAdmin();
            if (!$currentUser) return;
            
            $result = $order->updateStatus($newStatus, $currentUser['id'], $notes);
            
            if ($result) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Order status updated successfully',
                    'data' => $order->toArray()
                ]);
            } else {
                error_log("Order status update failed for order ID: " . $orderId);
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update order status']);
            }
            
        } catch (Exception $e) {
            error_log("Update order status exception: " . $e->getMessage() . " | Trace: " . $e->getTraceAsString());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to update order status: ' . $e->getMessage()]);
        }
    }
    
    public function bulkUpdateOrders() {
        try {
            $orderIds = $_POST['ids'] ?? [];
            $action = Security::sanitizeInput($_POST['action'] ?? '');
            $value = Security::sanitizeInput($_POST['value'] ?? '');
            
            if (empty($orderIds) || !is_array($orderIds)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'No orders selected']);
                return;
            }
            
            if (empty($action)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Action is required']);
                return;
            }
            
            $successCount = 0;
            $errorCount = 0;
            
            foreach ($orderIds as $orderId) {
                try {
                    $orderId = (int)$orderId;
                    
                    switch ($action) {
                        case 'status':
                            if (!empty($value)) {
                                $sql = "UPDATE " . TABLE_ORDERS . " 
                                        SET status = :status, updated_at = NOW() 
                                        WHERE id = :id";
                                $stmt = $this->db->prepare($sql);
                                $stmt->bindValue(':status', $value);
                                $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
                                
                                if ($stmt->execute()) {
                                    $successCount++;
                                } else {
                                    $errorCount++;
                                }
                            }
                            break;
                            
                        case 'delete':
                            // In a real application, you might want to soft delete instead
                            $sql = "DELETE FROM " . TABLE_ORDERS . " WHERE id = :id";
                            $stmt = $this->db->prepare($sql);
                            $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
                            
                            if ($stmt->execute()) {
                                $successCount++;
                            } else {
                                $errorCount++;
                            }
                            break;
                            
                        default:
                            $errorCount++;
                    }
                    
                } catch (Exception $e) {
                    $errorCount++;
                    error_log("Bulk update error for order {$orderId}: " . $e->getMessage());
                }
            }
            
            if ($successCount > 0) {
                $message = "Successfully updated {$successCount} orders";
                if ($errorCount > 0) {
                    $message .= ". {$errorCount} orders failed.";
                }
                echo json_encode(['success' => true, 'message' => $message]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'No orders were updated']);
            }
            
        } catch (Exception $e) {
            error_log("Bulk update orders error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Internal server error']);
        }
    }
    
    public function getOrderItems($orderId) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticateAdmin();
        if (!$currentUser) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized - Please login']);
            return;
        }
        
        try {
            $orderId = (int)$orderId;
            
            if ($orderId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid order ID']);
                return;
            }
            
            $checkSql = "SELECT id FROM " . TABLE_ORDERS . " WHERE id = :id LIMIT 1";
            $checkStmt = $this->db->prepare($checkSql);
            $checkStmt->bindValue(':id', $orderId, PDO::PARAM_INT);
            $checkStmt->execute();
            $orderExists = $checkStmt->fetch();
            
            if (!$orderExists) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Order not found']);
                return;
            }
            
            $sql = "SELECT oi.id, oi.order_id, oi.item_id, oi.quantity, oi.unit_price, oi.subtotal, oi.special_instructions, oi.created_at,
                           mi.name as product_name, mi.image_url, mi.price as menu_item_price
                    FROM " . TABLE_ORDER_ITEMS . " oi
                    LEFT JOIN " . TABLE_MENU_ITEMS . " mi ON oi.item_id = mi.id
                    WHERE oi.order_id = :order_id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->execute();
            
            $items = [];
            while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if (empty($data['unit_price']) || $data['unit_price'] == 0) {
                    $data['unit_price'] = $data['menu_item_price'] ?? 0;
                }
                if (empty($data['subtotal']) || $data['subtotal'] == 0) {
                    $data['subtotal'] = ($data['unit_price'] ?? 0) * ($data['quantity'] ?? 1);
                }
                $items[] = $data;
            }
            
            error_log("Order items for order ID $orderId: " . json_encode($items));
            
            echo json_encode([
                'success' => true,
                'data' => $items
            ]);
            
        } catch (Exception $e) {
            error_log("Get order items error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch order items: ' . $e->getMessage()]);
        }
    }
    
    public function exportOrders() {
        try {
            $search = Security::sanitizeInput($_GET['search'] ?? '');
            $status = Security::sanitizeInput($_GET['status'] ?? '');
            $paymentStatus = Security::sanitizeInput($_GET['payment_status'] ?? '');
            $startDate = Security::sanitizeInput($_GET['start_date'] ?? '');
            $endDate = Security::sanitizeInput($_GET['end_date'] ?? '');
            
            $sql = "SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone
                    FROM " . TABLE_ORDERS . " o
                    LEFT JOIN " . TABLE_USERS . " u ON o.user_id = u.id
                    WHERE 1=1";
            $params = [];
            
            if (!empty($search)) {
                $sql .= " AND (o.order_number LIKE :search OR u.name LIKE :search OR u.email LIKE :search)";
                $params[':search'] = '%' . $search . '%';
            }
            
            if (!empty($status)) {
                $sql .= " AND o.status = :status";
                $params[':status'] = $status;
            }
            
            if (!empty($paymentStatus)) {
                $sql .= " AND o.payment_status = :payment_status";
                $params[':payment_status'] = $paymentStatus;
            }
            
            if (!empty($startDate)) {
                $sql .= " AND DATE(o.created_at) >= :start_date";
                $params[':start_date'] = $startDate;
            }
            
            if (!empty($endDate)) {
                $sql .= " AND DATE(o.created_at) <= :end_date";
                $params[':end_date'] = $endDate;
            }
            
            $sql .= " ORDER BY o.created_at DESC";
            
            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            
            $orders = $stmt->fetchAll();
            
            // Generate CSV
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="orders_' . date('Y-m-d') . '.csv"');
            
            $output = fopen('php://output', 'w');
            
            // Header row
            fputcsv($output, [
                'Order ID', 'Order Number', 'Customer Name', 'Customer Email', 'Customer Phone',
                'Items Count', 'Subtotal', 'Delivery Fee', 'Tax', 'Total Amount',
                'Payment Method', 'Payment Status', 'Order Status', 'Created At'
            ]);
            
            // Data rows
            foreach ($orders as $order) {
                fputcsv($output, [
                    $order['id'],
                    $order['order_number'],
                    $order['customer_name'],
                    $order['customer_email'],
                    $order['customer_phone'],
                    $this->getOrderItemsCount($order['id']),
                    $order['subtotal'],
                    $order['delivery_fee'],
                    $order['tax_amount'],
                    $order['total_amount'],
                    $order['payment_method'],
                    $order['payment_status'],
                    $order['status'],
                    $order['created_at']
                ]);
            }
            
            fclose($output);
            exit;
            
        } catch (Exception $e) {
            error_log("Export orders error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to export orders']);
        }
    }
    
    private function getOrderItemsCount($orderId) {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM " . TABLE_ORDER_ITEMS . " WHERE order_id = :order_id");
            $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }
    
    // Kitchen Management Methods
    
    public function getKitchenStats() {
        try {
            $stats = [
                'pendingOrders' => ['count' => 0],
                'preparingOrders' => ['count' => 0],
                'readyOrders' => ['count' => 0],
                'avgPrepTime' => ['minutes' => 0]
            ];
            
            // Pending orders (new orders that need acceptance)
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM " . TABLE_ORDERS . " WHERE status IN ('pending', 'confirmed') AND DATE(created_at) = CURDATE()");
            $stmt->execute();
            $result = $stmt->fetch();
            $stats['pendingOrders'] = $result ?: ['count' => 0];
            
            // Preparing orders
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM " . TABLE_ORDERS . " WHERE status = 'preparing' AND DATE(created_at) = CURDATE()");
            $stmt->execute();
            $result = $stmt->fetch();
            $stats['preparingOrders'] = $result ?: ['count' => 0];
            
            // Ready orders
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM " . TABLE_ORDERS . " WHERE status = 'ready' AND DATE(created_at) = CURDATE()");
            $stmt->execute();
            $result = $stmt->fetch();
            $stats['readyOrders'] = $result ?: ['count' => 0];
            
            // Average preparation time (in minutes)
            $stmt = $this->db->prepare("
                SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, updated_at)) as avg_minutes 
                FROM " . TABLE_ORDERS . " 
                WHERE status = 'delivered' 
                AND DATE(created_at) = CURDATE()
                AND updated_at IS NOT NULL
            ");
            $stmt->execute();
            $result = $stmt->fetch();
            $stats['avgPrepTime'] = $result ? ['minutes' => round($result['avg_minutes'])] : ['minutes' => 0];
            
            return $stats;
            
        } catch (Exception $e) {
            error_log("Get kitchen stats error: " . $e->getMessage());
            return [
                'pendingOrders' => ['count' => 0],
                'preparingOrders' => ['count' => 0],
                'readyOrders' => ['count' => 0],
                'avgPrepTime' => ['minutes' => 0]
            ];
        }
    }
    
    public function getNewOrders() {
        try {
            $priority = Security::sanitizeInput($_GET['priority'] ?? '');
            $page = (int)($_GET['page'] ?? 1);
            $limit = 20;
            $offset = ($page - 1) * $limit;
            
            $sql = "SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone,
                           (SELECT JSON_ARRAYAGG(
                               JSON_OBJECT(
                                   'id', oi.id,
                                   'name', mi.name,
                                   'quantity', oi.quantity,
                                   'unit_price', oi.unit_price,
                                    'total', oi.subtotal
                               )
                           )) as items
                    FROM " . TABLE_ORDERS . " o
                    LEFT JOIN " . TABLE_USERS . " u ON o.user_id = u.id
                    LEFT JOIN " . TABLE_ORDER_ITEMS . " oi ON o.id = oi.order_id
                    LEFT JOIN " . TABLE_MENU_ITEMS . " mi ON oi.item_id = mi.id
                    WHERE o.status IN ('pending', 'confirmed', 'preparing')
                    AND DATE(o.created_at) = CURDATE()";
            
            $params = [];
            
            if (!empty($priority)) {
                $sql .= " AND o.priority = :priority";
                $params[':priority'] = $priority;
            }
            
            $sql .= " GROUP BY o.id ORDER BY 
                      CASE o.priority 
                          WHEN 'high' THEN 1 
                          WHEN 'medium' THEN 2 
                          ELSE 3 
                      END, 
                      o.created_at ASC 
                      LIMIT :limit OFFSET :offset";
            
            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $orders = [];
            while ($data = $stmt->fetch()) {
                // Parse JSON items
                if (is_string($data['items'])) {
                    $data['items'] = json_decode($data['items'], true);
                }
                
                // Add calculated fields
                $data['is_new'] = (strtotime($data['created_at']) > strtotime('-5 minutes'));
                $data['estimated_prep_time'] = $this->calculateEstimatedPrepTime($data['items']);
                $data['priority'] = $this->getOrderPriority($data);
                
                $orders[] = $data;
            }
            
            echo json_encode([
                'success' => true,
                'data' => $orders
            ]);
            
        } catch (Exception $e) {
            error_log("Get new orders error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch new orders']);
        }
    }
    
    public function acceptOrder() {
        try {
            $orderId = (int)($_POST['id'] ?? 0);
            
            if ($orderId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Order ID is required']);
                return;
            }
            
            $currentUser = $this->authenticateAdmin();
            if (!$currentUser) return;
            
            // Start transaction
            $this->db->beginTransaction();
            
            try {
                // Update order status to confirmed
                $sql = "UPDATE " . TABLE_ORDERS . " 
                        SET status = :status, updated_at = NOW() 
                        WHERE id = :id AND status = 'pending'";
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':status', ORDER_CONFIRMED);
                $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
                $stmt->execute();
                
                if ($stmt->rowCount() === 0) {
                    $this->db->rollBack();
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Order not found or already processed']);
                    return;
                }
                
                // Add status history entry
                $sql = "INSERT INTO " . TABLE_ORDER_STATUS_HISTORY . " (order_id, status, notes, created_by) 
                        VALUES (:order_id, :status, :notes, :created_by)";
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
                $stmt->bindValue(':status', ORDER_CONFIRMED);
                $stmt->bindValue(':notes', 'Order accepted by kitchen staff');
                $stmt->bindValue(':created_by', $currentUser['username']);
                $stmt->execute();
                
                $this->db->commit();
                
                echo json_encode(['success' => true, 'message' => 'Order accepted successfully']);
                
            } catch (Exception $e) {
                $this->db->rollBack();
                throw $e;
            }
            
        } catch (Exception $e) {
            error_log("Accept order error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to accept order']);
        }
    }
    
    public function rejectOrder() {
        try {
            $orderId = (int)($_POST['id'] ?? 0);
            $reason = Security::sanitizeInput($_POST['reason'] ?? '');
            
            if ($orderId <= 0 || empty($reason)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Order ID and rejection reason are required']);
                return;
            }
            
            $currentUser = $this->authenticateAdmin();
            if (!$currentUser) return;
            
            // Start transaction
            $this->db->beginTransaction();
            
            try {
                // Update order status to cancelled
                $sql = "UPDATE " . TABLE_ORDERS . " 
                        SET status = :status, updated_at = NOW() 
                        WHERE id = :id AND status = 'pending'";
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':status', ORDER_CANCELLED);
                $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
                $stmt->execute();
                
                if ($stmt->rowCount() === 0) {
                    $this->db->rollBack();
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Order not found or already processed']);
                    return;
                }
                
                // Add status history entry
                $sql = "INSERT INTO " . TABLE_ORDER_STATUS_HISTORY . " (order_id, status, notes, created_by) 
                        VALUES (:order_id, :status, :notes, :created_by)";
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
                $stmt->bindValue(':status', ORDER_CANCELLED);
                $stmt->bindValue(':notes', "Rejected by kitchen: " . $reason);
                $stmt->bindValue(':created_by', $currentUser['username']);
                $stmt->execute();
                
                $this->db->commit();
                
                echo json_encode(['success' => true, 'message' => 'Order rejected successfully']);
                
            } catch (Exception $e) {
                $this->db->rollBack();
                throw $e;
            }
            
        } catch (Exception $e) {
            error_log("Reject order error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to reject order']);
        }
    }
    
    public function updateCookingStatus() {
        try {
            $orderId = (int)($_POST['id'] ?? 0);
            $cookingStatus = Security::sanitizeInput($_POST['cooking_status'] ?? '');
            
            if ($orderId <= 0 || empty($cookingStatus)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Order ID and cooking status are required']);
                return;
            }
            
            $validStatuses = ['preparing', 'ready'];
            if (!in_array($cookingStatus, $validStatuses)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid cooking status']);
                return;
            }
            
            $currentUser = $this->authenticateAdmin();
            if (!$currentUser) return;
            
            // Start transaction
            $this->db->beginTransaction();
            
            try {
                // Update order status
                $orderStatus = $cookingStatus === 'ready' ? ORDER_READY : ORDER_PREPARING;
                $sql = "UPDATE " . TABLE_ORDERS . " 
                        SET status = :status, cooking_status = :cooking_status, updated_at = NOW() 
                        WHERE id = :id AND status IN ('confirmed', 'preparing')";
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':status', $orderStatus);
                $stmt->bindValue(':cooking_status', $cookingStatus);
                $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
                $stmt->execute();
                
                if ($stmt->rowCount() === 0) {
                    $this->db->rollBack();
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Order not found or invalid status transition']);
                    return;
                }
                
                // Add status history entry
                $statusText = $cookingStatus === 'ready' ? 'Ready for pickup' : 'Started cooking';
                $sql = "INSERT INTO " . TABLE_ORDER_STATUS_HISTORY . " (order_id, status, notes, created_by) 
                        VALUES (:order_id, :status, :notes, :created_by)";
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
                $stmt->bindValue(':status', $orderStatus);
                $stmt->bindValue(':notes', $statusText);
                $stmt->bindValue(':created_by', $currentUser['username']);
                $stmt->execute();
                
                $this->db->commit();
                
                echo json_encode(['success' => true, 'message' => 'Cooking status updated successfully']);
                
            } catch (Exception $e) {
                $this->db->rollBack();
                throw $e;
            }
            
        } catch (Exception $e) {
            error_log("Update cooking status error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to update cooking status']);
        }
    }
    
    public function printOrderReceipt($orderId) {
        try {
            $orderId = (int)$orderId;
            
            if ($orderId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid Order ID']);
                return;
            }
            
            // Get order details with items
            $sql = "SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone,
                           GROUP_CONCAT(
                               CONCAT(mi.name, ' (', oi.quantity, 'x', ' @ ', oi.unit_price, ')')
                               ORDER BY oi.id
                               SEPARATOR '\n'
                            ) as items_text
                    FROM " . TABLE_ORDERS . " o
                    LEFT JOIN " . TABLE_USERS . " u ON o.user_id = u.id
                    LEFT JOIN " . TABLE_ORDER_ITEMS . " oi ON o.id = oi.order_id
                    LEFT JOIN " . TABLE_MENU_ITEMS . " mi ON oi.item_id = mi.id
                    WHERE o.id = :id
                    GROUP BY o.id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
            $stmt->execute();
            
            $order = $stmt->fetch();
            
            if (!$order) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Order not found']);
                return;
            }
            
            // Create print-friendly data
            $printData = [
                'order_number' => $order['order_number'],
                'order_date' => $order['created_at'],
                'customer_name' => $order['customer_name'],
                'customer_email' => $order['customer_email'],
                'customer_phone' => $order['customer_phone'],
                'items_text' => $order['items_text'],
                'subtotal' => $order['subtotal'],
                'delivery_fee' => $order['delivery_fee'],
                'tax_amount' => $order['tax_amount'],
                'total_amount' => $order['total_amount'],
                'delivery_address' => $order['delivery_address'],
                'special_instructions' => $order['special_instructions']
            ];
            
            echo json_encode([
                'success' => true,
                'data' => $printData
            ]);
            
        } catch (Exception $e) {
            error_log("Print order error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to get order details for printing']);
        }
    }
    
    /**
     * Thermal printer methods
     */
    
    public function printThermalReceipt($orderId) {
        try {
            require_once __DIR__ . '/ThermalPrinterController.php';
            
            $printer = new ThermalPrinterController();
            $result = $printer->printOrderReceipt($orderId);
            
            if ($result['success']) {
                echo json_encode($result);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $result['error']]);
            }
            
        } catch (Exception $e) {
            error_log("Thermal print error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to print receipt: ' . $e->getMessage()]);
        }
    }
    
    public function testThermalPrinter() {
        try {
            require_once __DIR__ . '/ThermalPrinterController.php';
            
            $printer = new ThermalPrinterController();
            $result = $printer->testPrinter();
            
            if ($result['success']) {
                echo json_encode($result);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $result['error']]);
            }
            
        } catch (Exception $e) {
            error_log("Printer test error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to test printer: ' . $e->getMessage()]);
        }
    }
    
    public function getAvailablePrinters() {
        try {
            require_once __DIR__ . '/ThermalPrinterController.php';
            
            $printer = new ThermalPrinterController();
            $result = $printer->getAvailablePrinters();
            
            echo json_encode($result);
            
        } catch (Exception $e) {
            error_log("Get printers error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to get available printers: ' . $e->getMessage()]);
        }
    }
    
    private function calculateEstimatedPrepTime($items) {
        if (empty($items) || !is_array($items)) {
            return 15; // Default 15 minutes
        }
        
        $totalTime = 0;
        foreach ($items as $item) {
            // Base time per item type (you can customize this)
            $itemTime = 10; // Base time per item
            $totalTime += $itemTime * ($item['quantity'] ?? 1);
        }
        
        return max(10, $totalTime); // Minimum 10 minutes
    }
    
    private function getOrderPriority($order) {
        // Priority based on order value and time elapsed
        $timeElapsed = time() - strtotime($order['created_at']);
        $orderValue = (float)$order['total_amount'];
        
        // High priority: > ₹500 or > 30 minutes old
        if ($orderValue > 500 || $timeElapsed > 1800) {
            return 'high';
        }
        
        // Medium priority: > ₹200 or > 15 minutes old
        if ($orderValue > 200 || $timeElapsed > 900) {
            return 'medium';
        }
        
        return 'low';
    }
    
    /**
     * Customer Management Methods
     */
    
    public function customers() {
        try {
            $search = Security::sanitizeInput($_GET['search'] ?? '');
            $status = Security::sanitizeInput($_GET['status'] ?? '');
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 20);
            $offset = ($page - 1) * $limit;
            
            // Build base query
            $sql = "SELECT u.*, 
                           COUNT(DISTINCT o.id) as total_orders,
                           COALESCE(SUM(o.total_amount), 0) as total_spent,
                           MAX(o.created_at) as last_order_date
                    FROM " . TABLE_USERS . " u
                    LEFT JOIN " . TABLE_ORDERS . " o ON u.id = o.user_id
                    WHERE u.role = :customer_role";
            
            $params = [':customer_role' => ROLE_CUSTOMER];
            
            // Add search filters
            if (!empty($search)) {
                $sql .= " AND (u.name LIKE :search OR u.email LIKE :search OR u.phone LIKE :search)";
                $params[':search'] = '%' . $search . '%';
            }
            
            if (!empty($status)) {
                $sql .= " AND u.account_status = :status";
                $params[':status'] = $status;
            }
            
            // Group and order
            $sql .= " GROUP BY u.id ORDER BY u.created_at DESC";
            
            // Get total count for pagination
            $countSql = "SELECT COUNT(DISTINCT u.id) as total
                        FROM " . TABLE_USERS . " u
                        WHERE u.role = :customer_role";
            
            $countParams = [':customer_role' => ROLE_CUSTOMER];
            
            if (!empty($search)) {
                $countSql .= " AND (u.name LIKE :search OR u.email LIKE :search OR u.phone LIKE :search)";
                $countParams[':search'] = '%' . $search . '%';
            }
            
            if (!empty($status)) {
                $countSql .= " AND u.account_status = :status";
                $countParams[':status'] = $status;
            }
            
            // Execute queries
            $stmt = $this->db->prepare($countSql);
            $stmt->execute($countParams);
            $totalCustomers = $stmt->fetch()['total'];
            
            // Add pagination
            $sql .= " LIMIT :limit OFFSET :offset";
            $params[':limit'] = $limit;
            $params[':offset'] = $offset;
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Format data
            foreach ($customers as &$customer) {
                $customer['total_spent'] = number_format($customer['total_spent'], 2);
                $customer['avg_order_value'] = $customer['total_orders'] > 0 
                    ? number_format($customer['total_spent'] / $customer['total_orders'], 2) 
                    : '0.00';
            }
            
            // Pagination info
            $totalPages = ceil($totalCustomers / $limit);
            
            echo json_encode([
                'success' => true,
                'data' => $customers,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => $totalPages,
                    'per_page' => $limit,
                    'total_customers' => $totalCustomers
                ]
            ]);
            
        } catch (Exception $e) {
            error_log("Customers list error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch customers']);
        }
    }
    
    public function getCustomerDetails($customerId) {
        try {
            $customerId = (int)$customerId;
            
            // Get customer details with order statistics
            $sql = "SELECT u.*, 
                           COUNT(DISTINCT o.id) as total_orders,
                           COALESCE(SUM(o.total_amount), 0) as total_spent,
                           AVG(o.total_amount) as avg_order_value,
                           MAX(o.created_at) as last_order_date,
                           MIN(o.created_at) as first_order_date
                    FROM " . TABLE_USERS . " u
                    LEFT JOIN " . TABLE_ORDERS . " o ON u.id = o.user_id
                    WHERE u.id = :id AND u.role = :customer_role
                    GROUP BY u.id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id', $customerId, PDO::PARAM_INT);
            $stmt->bindValue(':customer_role', ROLE_CUSTOMER);
            $stmt->execute();
            
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$customer) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Customer not found']);
                return;
            }
            
            // Get recent orders
            $ordersSql = "SELECT o.id, o.order_number, o.total_amount, o.status as order_status, o.payment_status, o.created_at
                          FROM " . TABLE_ORDERS . " o
                          WHERE o.user_id = :user_id
                          ORDER BY o.created_at DESC
                          LIMIT 10";
            
            $stmt = $this->db->prepare($ordersSql);
            $stmt->bindValue(':user_id', $customerId, PDO::PARAM_INT);
            $stmt->execute();
            
            $recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Format data
            $customer['total_spent'] = number_format($customer['total_spent'], 2);
            $customer['avg_order_value'] = number_format($customer['avg_order_value'] ?: 0, 2);
            
            echo json_encode([
                'success' => true,
                'data' => $customer,
                'recent_orders' => $recentOrders
            ]);
            
        } catch (Exception $e) {
            error_log("Customer details error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch customer details']);
        }
    }
    
    public function updateCustomerStatus() {
        try {
            $customerId = (int)$_POST['customer_id'];
            $status = Security::sanitizeInput($_POST['status']);
            
            if (!in_array($status, [STATUS_ACTIVE, STATUS_INACTIVE, STATUS_SUSPENDED])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid status']);
                return;
            }
            
            // Update customer status
            $sql = "UPDATE " . TABLE_USERS . " 
                    SET account_status = :status, updated_at = NOW() 
                    WHERE id = :id AND role = :customer_role";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':status', $status);
            $stmt->bindValue(':id', $customerId, PDO::PARAM_INT);
            $stmt->bindValue(':customer_role', ROLE_CUSTOMER);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Customer status updated successfully'
                ]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Customer not found']);
            }
            
        } catch (Exception $e) {
            error_log("Update customer status error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to update customer status']);
        }
    }
    
    public function getCustomerStats() {
        try {
            $stats = [];
            
            // Total customers
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM " . TABLE_USERS . " WHERE role = :customer_role");
            $stmt->bindValue(':customer_role', ROLE_CUSTOMER);
            $stmt->execute();
            $stats['totalCustomers'] = $stmt->fetch();
            
            // Active customers
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM " . TABLE_USERS . " WHERE role = :customer_role AND account_status = :status");
            $stmt->bindValue(':customer_role', ROLE_CUSTOMER);
            $stmt->bindValue(':status', STATUS_ACTIVE);
            $stmt->execute();
            $stats['activeCustomers'] = $stmt->fetch();
            
            // New customers this month
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM " . TABLE_USERS . " WHERE role = :customer_role AND DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)");
            $stmt->bindValue(':customer_role', ROLE_CUSTOMER);
            $stmt->execute();
            $stats['newCustomers'] = $stmt->fetch();
            
            // Customers with orders
            $stmt = $this->db->prepare("SELECT COUNT(DISTINCT u.id) as count FROM " . TABLE_USERS . " u INNER JOIN " . TABLE_ORDERS . " o ON u.id = o.user_id WHERE u.role = :customer_role");
            $stmt->bindValue(':customer_role', ROLE_CUSTOMER);
            $stmt->execute();
            $stats['customersWithOrders'] = $stmt->fetch();
            
            echo json_encode(['success' => true, 'data' => $stats]);
            
        } catch (Exception $e) {
            error_log("Customer stats error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch customer statistics']);
        }
    }
    
    public function exportCustomers() {
        try {
            $search = Security::sanitizeInput($_GET['search'] ?? '');
            $status = Security::sanitizeInput($_GET['status'] ?? '');
            
            $sql = "SELECT u.id, u.name, u.email, u.phone, u.account_status, u.created_at,
                           COUNT(DISTINCT o.id) as total_orders,
                           COALESCE(SUM(o.total_amount), 0) as total_spent
                    FROM " . TABLE_USERS . " u
                    LEFT JOIN " . TABLE_ORDERS . " o ON u.id = o.user_id
                    WHERE u.role = :customer_role";
            
            $params = [':customer_role' => ROLE_CUSTOMER];
            
            if (!empty($search)) {
                $sql .= " AND (u.name LIKE :search OR u.email LIKE :search OR u.phone LIKE :search)";
                $params[':search'] = '%' . $search . '%';
            }
            
            if (!empty($status)) {
                $sql .= " AND u.account_status = :status";
                $params[':status'] = $status;
            }
            
            $sql .= " GROUP BY u.id ORDER BY u.created_at DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Set headers for CSV download
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="customers_' . date('Y-m-d_H-i-s') . '.csv"');
            
            $output = fopen('php://output', 'w');
            
            // CSV headers
            fputcsv($output, [
                'ID', 'Name', 'Email', 'Phone', 'Status', 'Total Orders', 
                'Total Spent', 'Registration Date'
            ]);
            
            // CSV data
            foreach ($customers as $customer) {
                fputcsv($output, [
                    $customer['id'],
                    $customer['name'],
                    $customer['email'],
                    $customer['phone'],
                    $customer['account_status'],
                    $customer['total_orders'],
                    '₹' . number_format($customer['total_spent'], 2),
                    $customer['created_at']
                ]);
            }
            
            fclose($output);
            exit;
            
        } catch (Exception $e) {
            error_log("Export customers error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to export customers']);
        }
    }
    
    public function updateOrderCustomer() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticateAdmin();
        if (!$currentUser) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized - Please login']);
            return;
        }
        
        try {
            $this->ensureOrderColumnsExist();
            
            $orderId = (int)($_POST['order_id'] ?? 0);
            $name = Security::sanitizeInput($_POST['name'] ?? '');
            $email = Security::sanitizeInput($_POST['email'] ?? '');
            $phone = Security::sanitizeInput($_POST['phone'] ?? '');
            $address = Security::sanitizeInput($_POST['address'] ?? '');
            $orderType = Security::sanitizeInput($_POST['order_type'] ?? 'delivery');
            $deliveryInstructions = Security::sanitizeInput($_POST['delivery_instructions'] ?? '');
            
            if ($orderId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid order ID']);
                return;
            }
            
            if (empty($name)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Customer name is required']);
                return;
            }
            
            $validOrderTypes = ['delivery', 'pickup', 'dine_in'];
            if (!in_array($orderType, $validOrderTypes)) {
                $orderType = 'delivery';
            }
            
            $hasOrderType = $this->columnExists(TABLE_ORDERS, 'order_type');
            $hasDeliveryInstructions = $this->columnExists(TABLE_ORDERS, 'delivery_instructions');
            
            $updateFields = 'delivery_address = :address, updated_at = NOW()';
            if ($hasOrderType) {
                $updateFields .= ', order_type = :order_type';
            }
            if ($hasDeliveryInstructions) {
                $updateFields .= ', delivery_instructions = :delivery_instructions';
            }
            
            $sql = "UPDATE " . TABLE_ORDERS . " SET {$updateFields} WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':address', $address);
            $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
            if ($hasOrderType) {
                $stmt->bindValue(':order_type', $orderType);
            }
            if ($hasDeliveryInstructions) {
                $stmt->bindValue(':delivery_instructions', $deliveryInstructions);
            }
            
            if ($stmt->execute()) {
                if (!empty($_POST['user_id'])) {
                    $userId = (int)$_POST['user_id'];
                    $userSql = "UPDATE " . TABLE_USERS . " 
                                SET name = :name, email = :email, phone = :phone 
                                WHERE id = :id";
                    $userStmt = $this->db->prepare($userSql);
                    $userStmt->bindValue(':name', $name);
                    $userStmt->bindValue(':email', $email);
                    $userStmt->bindValue(':phone', $phone);
                    $userStmt->bindValue(':id', $userId, PDO::PARAM_INT);
                    $userStmt->execute();
                }
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Customer details updated successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update customer details']);
            }
            
        } catch (Exception $e) {
            error_log("Update customer error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to update customer details']);
        }
    }
    
    public function updateOrderDetails() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticateAdmin();
        if (!$currentUser) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized - Please login']);
            return;
        }
        
        try {
            $orderId = (int)($_POST['order_id'] ?? 0);
            $deliveryFee = (float)($_POST['delivery_fee'] ?? 0);
            $taxAmount = (float)($_POST['tax_amount'] ?? 0);
            $discountAmount = (float)($_POST['discount_amount'] ?? 0);
            $paymentStatus = Security::sanitizeInput($_POST['payment_status'] ?? '');
            $specialInstructions = Security::sanitizeInput($_POST['special_instructions'] ?? '');
            
            if ($orderId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid order ID']);
                return;
            }
            
            $sql = "SELECT subtotal FROM " . TABLE_ORDERS . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
            $stmt->execute();
            $order = $stmt->fetch();
            
            if (!$order) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Order not found']);
                return;
            }
            
            $subtotal = (float)$order['subtotal'];
            $totalAmount = $subtotal + $deliveryFee + $taxAmount - $discountAmount;
            
            $updateSql = "UPDATE " . TABLE_ORDERS . " 
                          SET delivery_fee = :delivery_fee,
                              tax_amount = :tax_amount,
                              discount_amount = :discount_amount,
                              total_amount = :total_amount,
                              payment_status = :payment_status,
                              special_instructions = :special_instructions,
                              updated_at = NOW()
                          WHERE id = :id";
            
            $updateStmt = $this->db->prepare($updateSql);
            $updateStmt->bindValue(':delivery_fee', $deliveryFee);
            $updateStmt->bindValue(':tax_amount', $taxAmount);
            $updateStmt->bindValue(':discount_amount', $discountAmount);
            $updateStmt->bindValue(':total_amount', $totalAmount);
            $updateStmt->bindValue(':payment_status', $paymentStatus);
            $updateStmt->bindValue(':special_instructions', $specialInstructions);
            $updateStmt->bindValue(':id', $orderId, PDO::PARAM_INT);
            
            if ($updateStmt->execute()) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Order details updated successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update order details']);
            }
            
        } catch (Exception $e) {
            error_log("Update order details error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to update order details']);
        }
    }
    
    public function printInvoice($orderId) {
        try {
            $orderId = (int)$orderId;
            
            if ($orderId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid order ID']);
                return;
            }
            
            $sql = "SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone
                    FROM " . TABLE_ORDERS . " o
                    LEFT JOIN " . TABLE_USERS . " u ON o.user_id = u.id
                    WHERE o.id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
            $stmt->execute();
            $order = $stmt->fetch();
            
            if (!$order) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Order not found']);
                return;
            }
            
            $itemsSql = "SELECT oi.*, mi.name as product_name
                         FROM " . TABLE_ORDER_ITEMS . " oi
                         LEFT JOIN " . TABLE_MENU_ITEMS . " mi ON oi.item_id = mi.id
                         WHERE oi.order_id = :order_id";
            
            $itemsStmt = $this->db->prepare($itemsSql);
            $itemsStmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
            $itemsStmt->execute();
            $items = $itemsStmt->fetchAll();
            
            $this->generateThermalReceipt($order, $items);
            
        } catch (Exception $e) {
            error_log("Print invoice error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to generate invoice']);
        }
    }
    
    private function generateThermalReceipt($order, $items) {
        $restaurantName = defined('RESTAURANT_NAME') ? RESTAURANT_NAME : 'Restaurant';
        $restaurantPhone = defined('RESTAURANT_PHONE') ? RESTAURANT_PHONE : '';
        $restaurantAddress = defined('RESTAURANT_ADDRESS') ? RESTAURANT_ADDRESS : '';
        
        $orderTypeLabel = strtoupper($order['order_type'] ?? 'delivery');
        $orderTypeIcon = ($order['order_type'] ?? 'delivery') === 'pickup' ? 'PICKUP' : (($order['order_type'] ?? 'delivery') === 'dine_in' ? 'DINE IN' : 'DELIVERY');
        
        header('Content-Type: text/html; charset=utf-8');
        ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Invoice - <?= htmlspecialchars($order['order_number']) ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        @page { size: 80mm; margin: 0; }
        body { 
            font-family: 'Courier New', Courier, monospace; 
            font-size: 12px;
            width: 80mm;
            max-width: 80mm;
            margin: 0 auto;
            padding: 5mm;
            line-height: 1.3;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }
        .border-bottom { border-bottom: 1px dashed #000; padding-bottom: 5px; margin-bottom: 5px; }
        .border-dashed { border-bottom: 1px dashed #000; }
        
        .header { text-align: center; margin-bottom: 10px; }
        .header h1 { font-size: 18px; font-weight: bold; }
        .header p { font-size: 10px; }
        
        .order-info { margin-bottom: 10px; }
        .order-info .row { display: flex; justify-content: space-between; }
        
        .customer-info { margin-bottom: 10px; border-bottom: 1px dashed #000; padding-bottom: 5px; }
        
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .items-table th { text-align: left; }
        .items-table .qty-col { width: 30px; }
        .items-table .price-col { text-align: right; width: 50px; }
        
        .totals { border-top: 1px dashed #000; padding-top: 5px; }
        .totals .row { display: flex; justify-content: space-between; }
        .totals .total-row { font-size: 14px; font-weight: bold; margin-top: 5px; }
        
        .footer { text-align: center; margin-top: 15px; font-size: 10px; }
        
        .status-badge { 
            display: inline-block; 
            padding: 2px 8px; 
            background: #000; 
            color: #fff; 
            font-size: 10px;
        }
        
        .no-print { text-align: center; margin-top: 20px; padding-top: 10px; border-top: 1px dashed #ccc; }
        .no-print button { 
            padding: 8px 20px; 
            margin: 5px; 
            cursor: pointer; 
            font-size: 12px;
        }
        
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <h1><?= strtoupper($restaurantName) ?></h1>
        <?php if ($restaurantAddress): ?>
        <p><?= htmlspecialchars($restaurantAddress) ?></p>
        <?php endif; ?>
        <?php if ($restaurantPhone): ?>
        <p>Tel: <?= htmlspecialchars($restaurantPhone) ?></p>
        <?php endif; ?>
    </div>
    
    <div class="border-dashed"></div>
    
    <!-- Order Info -->
    <div class="order-info">
        <div class="text-center">
            <span class="status-badge"><?= $orderTypeIcon ?></span>
        </div>
        <div class="text-center" style="margin-top: 5px;">
            <strong>Order #:</strong> <?= htmlspecialchars($order['order_number']) ?>
        </div>
        <div class="row">
            <span>Date:</span>
            <span><?= date('d-m-Y', strtotime($order['created_at'])) ?></span>
        </div>
        <div class="row">
            <span>Time:</span>
            <span><?= date('h:i A', strtotime($order['created_at'])) ?></span>
        </div>
    </div>
    
    <div class="border-dashed"></div>
    
    <!-- Customer Info -->
    <?php if (($order['order_type'] ?? 'delivery') === 'delivery' && !empty($order['delivery_address'])): ?>
    <div class="customer-info">
        <strong>CUSTOMER:</strong> <?= htmlspecialchars($order['customer_name'] ?? 'Guest') ?><br>
        <strong>PHONE:</strong> <?= htmlspecialchars($order['customer_phone'] ?? 'N/A') ?><br>
        <strong>ADDRESS:</strong>
        <div style="margin-left: 10px;"><?= nl2br(htmlspecialchars($order['delivery_address'])) ?></div>
    </div>
    <?php elseif (($order['order_type'] ?? 'delivery') === 'pickup'): ?>
    <div class="customer-info">
        <strong>PICKUP BY:</strong> <?= htmlspecialchars($order['customer_name'] ?? 'Guest') ?><br>
        <strong>PHONE:</strong> <?= htmlspecialchars($order['customer_phone'] ?? 'N/A') ?>
    </div>
    <?php endif; ?>
    
    <!-- Items -->
    <table class="items-table">
        <thead>
            <tr>
                <th class="qty-col">#</th>
                <th>ITEM</th>
                <th class="price-col">AMT</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
            <tr>
                <td class="qty-col"><?= (int)$item['quantity'] ?></td>
                <td><?= htmlspecialchars($item['product_name'] ?? 'Item') ?></td>
                <td class="price-col"><?= number_format($item['subtotal'], 2) ?></td>
            </tr>
            <?php if (!empty($item['special_instructions'])): ?>
            <tr>
                <td colspan="3" style="font-size: 10px; font-style: italic;">
                    - <?= htmlspecialchars($item['special_instructions']) ?>
                </td>
            </tr>
            <?php endif; ?>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <div class="border-dashed"></div>
    
    <!-- Totals -->
    <div class="totals">
        <div class="row">
            <span>Subtotal:</span>
            <span>₹<?= number_format($order['subtotal'], 2) ?></span>
        </div>
        <?php if (($order['discount_amount'] ?? 0) > 0): ?>
        <div class="row" style="color: #000;">
            <span>Discount:</span>
            <span>-₹<?= number_format($order['discount_amount'], 2) ?></span>
        </div>
        <?php endif; ?>
        <?php if (($order['order_type'] ?? 'delivery') === 'delivery'): ?>
        <?php if (($order['delivery_fee'] ?? 0) > 0): ?>
        <div class="row">
            <span>Delivery:</span>
            <span>₹<?= number_format($order['delivery_fee'], 2) ?></span>
        </div>
        <?php endif; ?>
        <?php endif; ?>
        <?php if (($order['tax_amount'] ?? 0) > 0): ?>
        <div class="row">
            <span>Tax:</span>
            <span>₹<?= number_format($order['tax_amount'], 2) ?></span>
        </div>
        <?php endif; ?>
        <div class="row total-row">
            <span>TOTAL:</span>
            <span>₹<?= number_format($order['total_amount'], 2) ?></span>
        </div>
    </div>
    
    <div class="border-dashed"></div>
    
    <!-- Payment Info -->
    <div class="order-info">
        <div class="row">
            <span>Payment:</span>
            <span><?= strtoupper(str_replace('_', ' ', $order['payment_method'] ?? 'COD')) ?></span>
        </div>
        <div class="row">
            <span>Status:</span>
            <span><?= strtoupper($order['payment_status'] ?? 'PENDING') ?></span>
        </div>
        <div class="row">
            <span>Status:</span>
            <span><?= strtoupper($order['status'] ?? 'PENDING') ?></span>
        </div>
    </div>
    
    <?php if (!empty($order['special_instructions'])): ?>
    <div class="border-dashed"></div>
    <div>
        <strong>NOTE:</strong> <?= htmlspecialchars($order['special_instructions']) ?>
    </div>
    <?php endif; ?>
    
    <!-- Footer -->
    <div class="footer">
        <div class="border-dashed"></div>
        <p>THANK YOU FOR YOUR ORDER!</p>
        <p>Please visit again</p>
        <p style="margin-top: 10px;">Powered by Restaurant Management</p>
    </div>
    
    <!-- No Print Buttons -->
    <div class="no-print">
        <button onclick="window.print()">PRINT</button>
        <button onclick="window.close()">CLOSE</button>
    </div>
</body>
</html>
        <?php
        exit;
    }
}