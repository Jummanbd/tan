<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Auth.php';

header('Content-Type: application/json');

session_start();

$auth = new Auth();

if (!$auth->isLoggedIn()) {
    echo json_encode([
        'success' => false,
        'message' => 'User not logged in'
    ]);
    exit;
}

try {
    $db = new Database();
    $user = $auth->getCurrentUser();
    $userId = $user['id'];
    
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(quantity), 0) as count 
        FROM cart_items 
        WHERE user_id = ?
    ");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'count' => (int)$result['count']
    ]);
    
} catch (Exception $e) {
    error_log("Error getting cart count: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to get cart count'
    ]);
}
?>