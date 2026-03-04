<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/Order.php';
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
$reason = isset($input['reason']) ? Security::sanitizeInput($input['reason']) : 'Cancelled by customer';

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
    
    $validStatuses = [ORDER_PENDING, ORDER_CONFIRMED];
    if (!in_array($order['status'], $validStatuses)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Order cannot be cancelled at this stage']);
        exit;
    }
    
    $updateSql = "UPDATE " . TABLE_ORDERS . " SET status = :status, updated_at = NOW() WHERE id = :id";
    $updateStmt = $db->prepare($updateSql);
    $updateStmt->bindValue(':status', ORDER_CANCELLED, PDO::PARAM_STR);
    $updateStmt->bindValue(':id', $orderId, PDO::PARAM_INT);
    $result = $updateStmt->execute();
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Order cancelled successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to cancel order']);
    }
    
} catch (Exception $e) {
    error_log("API Cancel Order Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
