<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';

echo "<h2>Testing Menu Items Database Insert</h2>";

try {
    $db = new Database();
    echo "✅ Database connection successful<br>";
    
    // Test inserting a sample menu item
    $stmt = $db->prepare("
        INSERT INTO menu_items (name, description, category_id, price, original_price, 
                                image_url, food_type, is_available, is_featured, 
                                preparation_time, allergens, nutritional_info, sort_order) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $result = $stmt->execute([
        'Test Item',
        'Test Description',
        1, // Starters category
        99.99,
        149.99,
        'uploads/menu/test.jpg',
        'veg',
        1,
        0,
        15,
        'Nuts, Dairy',
        'Calories: 300',
        1
    ]);
    
    if ($result) {
        echo "✅ Test menu item inserted successfully!<br>";
        $inserted_id = $db->lastInsertId();
        echo "🆔 Inserted ID: " . $inserted_id . "<br>";
        
        // Clean up - remove test item
        $delete_stmt = $db->prepare("DELETE FROM menu_items WHERE id = ?");
        $delete_stmt->execute([$inserted_id]);
        echo "🧹 Test item cleaned up<br>";
        
    } else {
        echo "❌ Failed to insert test item<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Database Error: " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>