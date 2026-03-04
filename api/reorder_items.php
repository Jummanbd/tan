<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/OrderItem.php';
require_once __DIR__ . '/../config/Cart.php';
require_once __DIR__ . '/../config/constants.php';

Session::init();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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

$input = json_decode(file_get_contents('php://input'), true);
$orderId = isset($input['order_id']) ? (int)$input['order_id'] : 0;

if (!$orderId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Order ID is required']);
    exit;
}

try {
    $db = Database::getInstance();
    
    $sql = "SELECT * FROM " . TABLE_ORDERS . " WHERE id = :id AND user_id = :user_id";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->execute();
    
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit;
    }
    
    $itemsSql = "SELECT oi.*, mi.name as product_name, mi.price as menu_item_price
                 FROM " . TABLE_ORDER_ITEMS . " oi
                 LEFT JOIN " . TABLE_MENU_ITEMS . " mi ON oi.item_id = mi.id
                 WHERE oi.order_id = :order_id";
    
    $itemsStmt = $db->prepare($itemsSql);
    $itemsStmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
    $itemsStmt->execute();
    
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($items)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No items found in this order']);
        exit;
    }
    
    $cart = new Cart();
    $addedCount = 0;
    
    foreach ($items as $item) {
        $itemId = $item['item_id'];
        $quantity = $item['quantity'];
        
        $unitPrice = !empty($item['unit_price']) ? $item['unit_price'] : $item['menu_item_price'];
        
        $result = $cart->addToCart($userId, $itemId, $quantity, $unitPrice);
        
        if ($result) {
            $addedCount++;
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Items added to cart successfully',
        'added_items' => $addedCount
    ]);
    
} catch (Exception $e) {
    error_log("API Reorder Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
