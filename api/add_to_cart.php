<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../config/Cart.php';
require_once __DIR__ . '/../core/Helpers.php';

// Initialize session using Session class to ensure proper session name
Session::init();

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



if (!$input || !isset($input['item_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request - missing item_id']);
    exit;
}

$auth = new Auth();

// Check if user is logged in - require authentication to add to cart
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode([
        'success' => false, 
        'message' => 'Please login to add items to cart',
        'require_login' => true
    ]);
    exit;
}

$user = $auth->getCurrentUser();
if (!$user || !isset($user['id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false, 
        'message' => 'Please login to add items to cart',
        'require_login' => true
    ]);
    exit;
}

$userId = $user['id'];
$isGuest = false;

$cart = new Cart();

$itemId = $input['item_id'] ?? 0;
$quantity = $input['quantity'] ?? 1;
$customizations = $input['customizations'] ?? [];

$itemId = Security::sanitizeInput($itemId);
$quantity = Security::sanitizeInput($quantity);

if ($quantity < 1) $quantity = 1;
if ($quantity > 99) $quantity = 99;

$result = $cart->addToCart($userId, $itemId, $quantity, $customizations, $isGuest);



echo json_encode($result);
?>