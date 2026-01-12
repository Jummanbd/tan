<?php
// Test authentication and menu items
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Database.php';

echo "<h1>Authentication & Menu Test</h1>";

// Start session
session_start();

$auth = new Auth();

echo "<h2>Session Status:</h2>";
if ($auth->isLoggedIn()) {
    $user = $auth->getCurrentUser();
    echo "<p style='color: green;'>✓ Logged in as: " . htmlspecialchars($user['email']) . " (ID: " . $user['id'] . ")</p>";
} else {
    echo "<p style='color: red;'>❌ Not logged in</p>";
    
    // Create test session for debugging
    $_SESSION['user_id'] = 1;
    $_SESSION['user_name'] = 'Test User';
    $_SESSION['user_email'] = 'test@example.com';
    $_SESSION['user_phone'] = '1234567890';
    $_SESSION['login_time'] = time();
    
    echo "<p style='color: blue;'>🔧 Created test session</p>";
}

// Check menu items
echo "<h2>Menu Items:</h2>";
try {
    $db = new Database();
    $stmt = $db->prepare("SELECT mi.*, c.name as category_name 
                         FROM menu_items mi 
                         JOIN categories c ON mi.category_id = c.id 
                         WHERE mi.is_active = 1 
                         LIMIT 5");
    $stmt->execute();
    $items = $stmt->fetchAll();
    
    if (count($items) > 0) {
        echo "<p style='color: green;'>✓ Found " . count($items) . " menu items</p>";
        foreach ($items as $item) {
            echo "<p>ID: {$item['id']} - {$item['name']} ({$item['category_name']}) - \${$item['price']}</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ No menu items found</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<h2>Test Add to Cart API:</h2>";
?>
<button onclick="testAddToCart()">Test Add Item 1 to Cart</button>
<div id="result" style="margin-top: 10px; padding: 10px; border: 1px solid #ccc;"></div>

<script>
function testAddToCart() {
    const resultDiv = document.getElementById('result');
    resultDiv.innerHTML = 'Testing...';
    
    fetch('../api/add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            item_id: 1,
            quantity: 1
        })
    })
    .then(response => {
        console.log('Response:', response);
        return response.json();
    })
    .then(data => {
        console.log('Data:', data);
        resultDiv.innerHTML = data.success ? 
            '<span style="color: green;">✓ ' + data.message + '</span>' : 
            '<span style="color: red;">❌ ' + data.message + '</span>';
    })
    .catch(error => {
        console.error('Error:', error);
        resultDiv.innerHTML = '<span style="color: red;">❌ Network Error: ' + error.message + '</span>';
    });
}
</script>

<h2>Current Session Data:</h2>
<pre><?php print_r($_SESSION); ?></pre>