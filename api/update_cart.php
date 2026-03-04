<?php
/**
 * Update Cart Item API
 * 
 * Updates quantity of items in shopping cart
 * Requires user authentication
 * 
 * @package RestaurantDelivery\api
 * @author RestaurantDelivery Team
 * @version 1.0.0
 */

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
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../config/Cart.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../core/Helpers.php';

// Initialize session using Session class to ensure proper session name
Session::init();

$auth = new Auth();

if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit();
}

try {
    $rawInput = file_get_contents('php://input');
    
    if (empty($rawInput)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No input data received']);
        exit();
    }
    
    $input = json_decode($rawInput, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON: ' . json_last_error_msg()]);
        exit();
    }
    
    if (!$input || !isset($input['cart_item_id']) || !isset($input['quantity'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid request data: cart_item_id and quantity are required']);
        exit();
    }
    
    $cartItemId = (int)$input['cart_item_id'];
    $quantity = (int)$input['quantity'];
    $user = $auth->getCurrentUser();
    $userId = $user['id'];
    
    // Validate quantity
    if ($quantity < 1 || $quantity > MAX_ORDER_QUANTITY) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid quantity']);
        exit();
    }
    
    // Update cart item
    $cart = new Cart();
    $result = $cart->updateCartItem($userId, $cartItemId, $quantity);
    
    if ($result['success']) {
        echo json_encode(['success' => true, 'message' => $result['message']]);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $result['message']]);
    }
    
} catch (Exception $e) {
    error_log("Update cart error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}
?>