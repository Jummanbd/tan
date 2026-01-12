<?php
// Test the new_menu.php file for syntax errors
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Try to include the file
include_once 'new_menu.php';

// If we get here, there are no fatal syntax errors
echo "<h2 style='color: green;'>✅ PHP Syntax Check Passed</h2>";

// Check for common issues
echo "<h3>Environment Check:</h3>";
echo "<p>PHP Version: " . PHP_VERSION . "</p>";
echo "<p>Error Reporting: " . (ini_get('display_errors') ? 'On' : 'Off') . "</p>";
echo "<p>Memory Limit: " . ini_get('memory_limit') . "</p>";

// Check database connection
echo "<h3>Database Connection:</h3>";
try {
    require_once '../config/config.php';
    require_once '../classes/Database.php';
    $db = new Database();
    echo "<p style='color: green;'>✅ Database connection successful</p>";
    
    // Test a simple query
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM categories");
    $stmt->execute();
    $result = $stmt->fetch();
    echo "<p>Categories in database: " . $result['count'] . "</p>";
    
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM menu_items WHERE is_active = 1");
    $stmt->execute();
    $result = $stmt->fetch();
    echo "<p>Active menu items: " . $result['count'] . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>Session Check:</h3>";
session_start();
echo "<p>Session ID: " . session_id() . "</p>";
echo "<p>User logged in: " . (isset($_SESSION['user_id']) ? 'Yes' : 'No') . "</p>";

if (isset($_SESSION['user_id'])) {
    echo "<p>User ID: " . $_SESSION['user_id'] . "</p>";
    echo "<p>User Email: " . ($_SESSION['user_email'] ?? 'Not set') . "</p>";
}

echo "<hr>";
echo "<h3>Test Actions:</h3>";
echo "<a href='../new_menu.php' style='display: block; padding: 10px; background: #f59e0b; color: white; text-decoration: none; border-radius: 5px; margin: 5px 0;'>🍽️ Visit Menu Page</a>";
echo "<a href='../cart_test_simple.php' style='display: block; padding: 10px; background: #10b981; color: white; text-decoration: none; border-radius: 5px; margin: 5px 0;'>🛒 Test Cart API</a>";
echo "<a href='../pages/cart.php' style='display: block; padding: 10px; background: #6366f1; color: white; text-decoration: none; border-radius: 5px; margin: 5px 0;'>🛍️ View Cart Page</a>";
?>