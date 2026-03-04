<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/OrderItem.php';
require_once __DIR__ . '/../config/constants.php';

Session::init();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$currentUser = $auth->getCurrentUser();
$userId = $currentUser['id'];
$userRole = $currentUser['role'] ?? 'user';

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$orderId || $orderId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Valid Order ID is required']);
    exit;
}

try {
    $db = Database::getInstance();
    
    if ($userRole === 'admin') {
        $sql = "SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone
                FROM " . TABLE_ORDERS . " o
                LEFT JOIN " . TABLE_USERS . " u ON o.user_id = u.id
                WHERE o.id = :id";
    } else {
        $sql = "SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone
                FROM " . TABLE_ORDERS . " o
                LEFT JOIN " . TABLE_USERS . " u ON o.user_id = u.id
                WHERE o.id = :id AND o.user_id = :user_id";
    }
    
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
    if ($userRole !== 'admin') {
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    }
    $stmt->execute();
    
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit;
    }
    
    $itemsSql = "SELECT oi.*, mi.name as product_name, mi.image_url, mi.price as menu_item_price
                 FROM " . TABLE_ORDER_ITEMS . " oi
                 LEFT JOIN " . TABLE_MENU_ITEMS . " mi ON oi.item_id = mi.id
                 WHERE oi.order_id = :order_id";
    
    $itemsStmt = $db->prepare($itemsSql);
    $itemsStmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
    $itemsStmt->execute();
    
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $order['items'] = $items;
    
    echo json_encode([
        'success' => true,
        'data' => $order
    ]);
    
} catch (Exception $e) {
    error_log("API Order Details Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
