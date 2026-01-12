<?php
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Security.php';

$auth = new Auth();
$auth->requireAuth();

require_once __DIR__ . '/../config/Database.php';
$db = Database::getInstance();

// Get dashboard statistics
try {
    // Total categories
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM categories WHERE is_active = 1");
    $stmt->execute();
    $totalCategories = $stmt->fetch()['count'];

    // Total menu items
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM menu_items WHERE is_active = 1");
    $stmt->execute();
    $totalItems = $stmt->fetch()['count'];

    // Available items
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM menu_items WHERE is_active = 1 AND availability = 1");
    $stmt->execute();
    $availableItems = $stmt->fetch()['count'];

    // Out of stock items
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM menu_items WHERE is_active = 1 AND stock_status = 'out_of_stock'");
    $stmt->execute();
    $outOfStock = $stmt->fetch()['count'];

    // Return JSON response
    header('Content-Type: application/json');
    echo json_encode([
        'totalCategories' => $totalCategories,
        'totalItems' => $totalItems,
        'availableItems' => $availableItems,
        'outOfStock' => $outOfStock
    ]);

} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'totalCategories' => 0,
        'totalItems' => 0,
        'availableItems' => 0,
        'outOfStock' => 0
    ]);
}
?>