<?php
// Test the corrected order_details.php logic
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';

echo "<h2>Testing Database Queries</h2>";

try {
    $db = new Database();
    
    // Test the menu items query
    echo "<h3>Menu Items Query:</h3>";
    $stmt = $db->prepare("
        SELECT mi.id, mi.name, mi.price, mi.is_available, mc.name as category_name
        FROM menu_items mi
        LEFT JOIN menu_categories mc ON mi.category_id = mc.id
        WHERE mi.is_available = 1
        ORDER BY mc.name, mi.name
        LIMIT 3
    ");
    $stmt->execute();
    $menu_items_list = $stmt->fetchAll();
    
    echo "<pre>";
    print_r($menu_items_list);
    echo "</pre>";
    
    echo "<h3>Success! Query executed properly.</h3>";
    
} catch (Exception $e) {
    echo "<h2>Error:</h2>";
    echo "<pre>" . $e->getMessage() . "</pre>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>