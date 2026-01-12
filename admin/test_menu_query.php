<?php
// Test the fixed query
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';

$db = new Database();

try {
    echo "<h2>Testing Menu Items Query</h2>";
    
    // Test the corrected query
    $stmt = $db->prepare("
        SELECT mi.id, mi.name, mi.price, mi.is_available, mc.name as category_name
        FROM menu_items mi
        LEFT JOIN menu_categories mc ON mi.category_id = mc.id
        WHERE mi.is_available = 1
        ORDER BY mc.name, mi.name
    ");
    $stmt->execute();
    $menu_items_list = $stmt->fetchAll();
    
    echo "<h3>Found " . count($menu_items_list) . " items</h3>";
    echo "<pre>";
    print_r($menu_items_list);
    echo "</pre>";
    
    // Test grouping
    $menu_items_by_category = [];
    foreach ($menu_items_list as $item) {
        $category_name = $item['category_name'] ?? 'Uncategorized';
        $menu_items_by_category[$category_name][] = $item;
    }
    
    echo "<h3>Grouped by Category</h3>";
    echo "<pre>";
    print_r($menu_items_by_category);
    echo "</pre>";
    
} catch (Exception $e) {
    echo "<h2>Error:</h2>";
    echo "<pre>" . $e->getMessage() . "</pre>";
}
?>