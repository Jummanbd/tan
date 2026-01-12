<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';

echo "<h1>Database Check</h1>";

try {
    $db = new Database();
    
    // Check categories
    echo "<h2>Categories:</h2>";
    $stmt = $db->prepare("SELECT * FROM categories WHERE is_active = 1 LIMIT 10");
    $stmt->execute();
    $categories = $stmt->fetchAll();
    
    if (count($categories) > 0) {
        echo "<p style='color: green;'>✓ Found " . count($categories) . " active categories</p>";
        foreach ($categories as $cat) {
            echo "<p>ID: {$cat['id']} - {$cat['name']} (Parent: {$cat['parent_id']})</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ No categories found</p>";
    }
    
    echo "<h2>Menu Items:</h2>";
    $stmt = $db->prepare("SELECT mi.*, c.name as category_name FROM menu_items mi JOIN categories c ON mi.category_id = c.id WHERE mi.is_active = 1 LIMIT 10");
    $stmt->execute();
    $items = $stmt->fetchAll();
    
    if (count($items) > 0) {
        echo "<p style='color: green;'>✓ Found " . count($items) . " active menu items</p>";
        foreach ($items as $item) {
            echo "<p>ID: {$item['id']} - {$item['name']} ({$item['category_name']}) - \${$item['price']}</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ No menu items found</p>";
    }
    
    // Check if cart_items table exists
    echo "<h2>Cart Items Table:</h2>";
    try {
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM cart_items");
        $stmt->execute();
        $result = $stmt->fetch();
        echo "<p style='color: green;'>✓ Cart items table exists with {$result['count']} items</p>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Cart items table error: " . $e->getMessage() . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}
?>

<h2>Test Add to Cart Directly</h2>
<button onclick="testAddToCart()">Test Add Item 1 to Cart</button>
<div id="result"></div>

<script>
function testAddToCart() {
    fetch('../api/add_to_cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ item_id: 1, quantity: 1 })
    })
    .then(response => response.json())
    .then(data => {
        document.getElementById('result').innerHTML = JSON.stringify(data, null, 2);
    })
    .catch(error => {
        document.getElementById('result').innerHTML = 'Error: ' + error.message;
    });
}
</script>