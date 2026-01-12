<?php
// Simple test to check if menu_items_handler works
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';

echo "<h2>Testing Menu Items Handler</h2>";

// Test database connection
try {
    $db = new Database();
    echo "✅ Database connection successful<br>";
    
    // Test categories table
    $stmt = $db->prepare("SELECT id, name FROM menu_categories WHERE is_active = 1 ORDER BY name LIMIT 5");
    $stmt->execute();
    $categories = $stmt->fetchAll();
    
    echo "<h3>Available Categories:</h3>";
    echo "<pre>";
    print_r($categories);
    echo "</pre>";
    
    // Test menu_items table structure
    $stmt = $db->prepare("DESCRIBE menu_items");
    $stmt->execute();
    $columns = $stmt->fetchAll();
    
    echo "<h3>Menu Items Table Structure:</h3>";
    echo "<pre>";
    print_r($columns);
    echo "</pre>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>