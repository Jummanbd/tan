<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';

try {
    $db = new Database();
    
    echo "<h2>Testing Individual Queries</h2>";
    
    // Test 1: Basic menu_items query
    echo "<h3>Test 1: Basic menu_items</h3>";
    $stmt = $db->prepare("SELECT id, name, price FROM menu_items WHERE is_available = 1 LIMIT 3");
    $stmt->execute();
    $result = $stmt->fetchAll();
    echo "<pre>";
    print_r($result);
    echo "</pre>";
    
    // Test 2: Categories query
    echo "<h3>Test 2: Categories</h3>";
    $stmt = $db->prepare("SELECT id, name FROM menu_categories WHERE is_active = 1 LIMIT 3");
    $stmt->execute();
    $result = $stmt->fetchAll();
    echo "<pre>";
    print_r($result);
    echo "</pre>";
    
    // Test 3: Join query
    echo "<h3>Test 3: Join query</h3>";
    $stmt = $db->prepare("
        SELECT mi.id, mi.name, mi.price, mi.is_available, mc.name as category_name
        FROM menu_items mi
        LEFT JOIN menu_categories mc ON mi.category_id = mc.id
        WHERE mi.is_available = 1
        ORDER BY mc.name, mi.name
        LIMIT 3
    ");
    $stmt->execute();
    $result = $stmt->fetchAll();
    echo "<pre>";
    print_r($result);
    echo "</pre>";
    
} catch (Exception $e) {
    echo "<h2>Error:</h2>";
    echo "<pre>" . $e->getMessage() . "</pre>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>