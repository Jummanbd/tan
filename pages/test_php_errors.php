<?php
// Test for PHP errors in new_menu.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<h2>Testing new_menu.php for PHP Errors</h2>";

// Test database connection and queries
try {
    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/../classes/Database.php';
    
    $db = new Database();
    echo "<p style='color: green;'>✅ Database connection successful</p>";
    
    // Test categories query
    $stmt = $db->prepare("SELECT * FROM categories WHERE is_active = 1 ORDER BY display_order LIMIT 3");
    $stmt->execute();
    $categories = $stmt->fetchAll();
    echo "<p>✅ Categories query: Found " . count($categories) . " categories</p>";
    
    // Test menu items query
    $stmt = $db->prepare("SELECT mi.*, c.name as category_name FROM menu_items mi JOIN categories c ON mi.category_id = c.id WHERE mi.is_active = 1 LIMIT 3");
    $stmt->execute();
    $items = $stmt->fetchAll();
    echo "<p>✅ Menu items query: Found " . count($items) . " items</p>";
    
    // Test category name retrieval
    $stmt = $db->prepare("SELECT name FROM categories WHERE id = 1");
    $stmt->execute([1]);
    $cat = $stmt->fetch();
    $categoryName = $cat ? $cat['name'] : 'Not found';
    echo "<p>✅ Category name test: $categoryName</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Test htmlspecialchars with null values
$nullValue = null;
echo "<p>Testing htmlspecialchars with null: ";
try {
    echo htmlspecialchars($nullValue ?? 'Default');
    echo " ✅</p>";
} catch (Error $e) {
    echo " ❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>Test Results:</h3>";
echo "<p><a href='new_menu.php' style='background: #10b981; color: white; padding: 10px; text-decoration: none; border-radius: 5px;'>🍽️ Visit Menu Page</a></p>";
echo "<p><a href='test_auth_menu.php' style='background: #6366f1; color: white; padding: 10px; text-decoration: none; border-radius: 5px;'>🔧 Test Auth & Menu</a></p>";
?>