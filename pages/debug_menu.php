<?php
// Simple test to check menu items
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';

echo "<h2>Menu Items Debug</h2>";

try {
    $db = new Database();
    
    echo "<h3>Database Connection: ✅ OK</h3>";
    
    // Check if categories exist
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM categories WHERE is_active = 1");
    $stmt->execute();
    $catCount = $stmt->fetch()['count'];
    echo "<p>Active Categories: " . $catCount . "</p>";
    
    // Check if menu items exist
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM menu_items WHERE is_active = 1");
    $stmt->execute();
    $itemCount = $stmt->fetch()['count'];
    echo "<p>Active Menu Items: " . $itemCount . "</p>";
    
    if ($itemCount > 0) {
        // Show some sample items
        $stmt = $db->prepare("
            SELECT mi.id, mi.name, mi.price, c.name as category_name 
            FROM menu_items mi 
            JOIN categories c ON mi.category_id = c.id 
            WHERE mi.is_active = 1 
            LIMIT 5
        ");
        $stmt->execute();
        $items = $stmt->fetchAll();
        
        echo "<h4>Sample Items:</h4>";
        foreach ($items as $item) {
            echo "<p>📌 ID:{$item['id']} - {$item['name']} ({$item['category_name']}) - \${$item['price']}</p>";
        }
    }
    
    // Check if user exists for cart testing
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM users WHERE account_status = 'active'");
    $stmt->execute();
    $userCount = $stmt->fetch()['count'];
    echo "<p>Active Users: " . $userCount . "</p>";
    
    if ($userCount === 0) {
        echo "<p style='color: orange;'><strong>⚠️ No users found. You need to create a user account to test cart functionality.</strong></p>";
        echo "<p>Create a user at: <a href='../auth/register.php'>Register</a> or <a href='../login.php'>Login</a></p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

// Test cart functionality if we have a user session
session_start();
if (isset($_SESSION['user_id'])) {
    echo "<h3>Current User Session: ✅ Logged In (ID: " . $_SESSION['user_id'] . ")</h3>";
    
    // Test cart count
    try {
        $db = new Database();
        $stmt = $db->prepare("SELECT COALESCE(SUM(quantity), 0) as count FROM cart_items WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $cartCount = $stmt->fetch()['count'];
        echo "<p>Current Cart Count: " . $cartCount . "</p>";
    } catch (Exception $e) {
        echo "<p style='color: orange;'>⚠️ Cart count error: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<h3>Current User Session: ❌ Not Logged In</h3>";
    echo "<p><a href='../login.php'>Login</a> to test cart functionality</p>";
}

echo "<hr>";
echo "<h3>Quick Actions:</h3>";
echo "<p><a href='check_database.php'>📊 Full Database Check</a></p>";
echo "<p><a href='../cart_test_simple.php'>🛒 Test Cart API</a></p>";
echo "<p><a href='../pages/new_menu.php'>🍽️ Menu Page</a></p>";
echo "<p><a href='../pages/cart.php'>🛍️ Cart Page</a></p>";
?>