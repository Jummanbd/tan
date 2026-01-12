<?php
// API endpoint for menu data
require_once 'config/Database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

try {
    $db = Database::getInstance();
    
    // Get categories
    $stmt = $db->prepare("
        SELECT id, name, description, parent_id, display_order 
        FROM categories 
        WHERE is_active = 1 
        ORDER BY parent_id ASC, display_order ASC, name ASC
    ");
    $stmt->execute();
    $categories = $stmt->fetchAll();
    
    // Get menu items
    $stmt = $db->prepare("
        SELECT mi.*, c.name as category_name 
        FROM menu_items mi 
        JOIN categories c ON mi.category_id = c.id 
        WHERE mi.is_active = 1 AND c.is_active = 1
        ORDER BY c.display_order ASC, mi.display_order ASC, mi.name ASC
    ");
    $stmt->execute();
    $menuItems = $stmt->fetchAll();
    
    // Format image URLs
    foreach ($menuItems as &$item) {
        if ($item['image_url']) {
            $item['image_url'] = $item['image_url'];
        }
    }
    
    echo json_encode([
        'success' => true,
        'categories' => $categories,
        'menuItems' => $menuItems
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to load menu data'
    ]);
}
?>