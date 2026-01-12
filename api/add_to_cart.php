<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Cart.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

// If no JSON input, try to get from POST data
if (!$input && $_POST) {
    $input = $_POST;
}

// Debug: log the input for troubleshooting
error_log("Add to cart input: " . print_r($input, true));
error_log("Session data: " . print_r($_SESSION, true));

if (!$input || !isset($input['item_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request - missing item_id']);
    exit;
}

$auth = new Auth();

if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login to add items to cart']);
    exit;
}

$user = $auth->getCurrentUser();
if (!$user || !isset($user['id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid user session']);
    exit;
}
$cart = new Cart();

$itemId = $input['item_id'] ?? 0;
$quantity = $input['quantity'] ?? 1;
$customizations = $input['customizations'] ?? [];

$itemId = Security::sanitizeInput($itemId);
$quantity = Security::sanitizeInput($quantity);

if ($quantity < 1) $quantity = 1;
if ($quantity > 99) $quantity = 99;

$result = $cart->addToCart($user['id'], $itemId, $quantity, $customizations);

// Log result for debugging
if ($result['success']) {
    error_log("Add to cart successful: Item ID $itemId, User ID {$user['id']}, Qty $quantity");
} else {
    error_log("Add to cart failed: " . $result['message']);
}

echo json_encode($result);
?>