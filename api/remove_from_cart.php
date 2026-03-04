<?php
/**
 * Remove from Cart API
 * 
 * Removes items from shopping cart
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
    
    $cartItemId = isset($input['cart_item_id']) ? $input['cart_item_id'] : null;
    
    if ($cartItemId === null || $cartItemId === '' || $cartItemId === 'undefined') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid request data: cart_item_id is required']);
        exit();
    }
    
    $cartItemId = (int)$cartItemId;
    
    if ($cartItemId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid cart item ID']);
        exit();
    }
    
    $user = $auth->getCurrentUser();
    $userId = $user['id'];
    
    // Remove cart item
    $cart = new Cart();
    $result = $cart->removeFromCart($userId, $cartItemId);
    
    if ($result['success']) {
        echo json_encode(['success' => true, 'message' => $result['message']]);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $result['message']]);
    }
    
} catch (Exception $e) {
    error_log("Remove from cart error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}
?>