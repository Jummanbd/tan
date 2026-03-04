<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Helpers.php';

header('Content-Type: application/json');

// Initialize session using Session class to ensure proper session name
Session::init();

$auth = new Auth();

try {
    require_once __DIR__ . '/../config/Cart.php';
    $cart = new Cart();
    
    // Require login to get cart count
    if (!$auth->isLoggedIn()) {
        echo json_encode([
            'success' => true,
            'count' => 0,
            'require_login' => true
        ]);
        exit;
    }
    
    $user = $auth->getCurrentUser();
    
    if (!$user || !isset($user['id'])) {
        echo json_encode([
            'success' => true,
            'count' => 0
        ]);
        exit;
    }
    
    $userId = $user['id'];
    $isGuest = false;
    
    $count = $cart->getCartItemCount($userId, $isGuest);
    
    echo json_encode([
        'success' => true,
        'count' => $count
    ]);
    
} catch (Exception $e) {
    error_log("Error getting cart count: " . $e->getMessage());
    echo json_encode([
        'success' => true,
        'count' => 0
    ]);
}
?>