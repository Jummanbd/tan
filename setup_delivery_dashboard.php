<?php
// Create sample orders for delivery dashboard testing
try {
    require_once __DIR__ . '/config/config.php';
    require_once __DIR__ . '/config/Database.php';
    
    $db = Database::getInstance();
    $connection = $db->getConnection();
    
    echo "Setting up sample orders for delivery dashboard...\n";
    
    // Create orders table if not exists
    $createOrdersSQL = "
    CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT,
        order_number VARCHAR(50) UNIQUE,
        order_status ENUM('pending', 'accepted', 'preparing', 'ready', 'out_for_delivery', 'completed', 'cancelled') DEFAULT 'pending',
        delivery_staff_id INT,
        subtotal DECIMAL(10,2) DEFAULT 0.00,
        delivery_fee DECIMAL(10,2) DEFAULT 0.00,
        tax DECIMAL(10,2) DEFAULT 0.00,
        total_amount DECIMAL(10,2) DEFAULT 0.00,
        address TEXT,
        delivery_address TEXT,
        shipping_address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $connection->exec($createOrdersSQL);
    echo "✓ orders table created\n";
    
    // Create customers table if not exists
    $createCustomersSQL = "
    CREATE TABLE IF NOT EXISTS customers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100),
        phone VARCHAR(20),
        email VARCHAR(255),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $connection->exec($createCustomersSQL);
    echo "✓ customers table created\n";
    
    // Create order_items table if not exists
    $createOrderItemsSQL = "
    CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        item_id INT,
        item_name VARCHAR(255),
        quantity INT DEFAULT 1,
        price DECIMAL(10,2),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $connection->exec($createOrderItemsSQL);
    echo "✓ order_items table created\n";
    
    // Check if we have delivery staff
    $stmt = $connection->query("SELECT id FROM delivery_staff LIMIT 1");
    $delivery_staff = $stmt->fetch();
    
    if (!$delivery_staff) {
        echo "⚠ No delivery staff found. Please run setup_delivery_staff.php first.\n";
        exit;
    }
    
    $delivery_staff_id = $delivery_staff['id'];
    
    // Clear existing sample orders
    $connection->exec("DELETE FROM order_items WHERE order_id IN (SELECT id FROM orders WHERE delivery_staff_id = $delivery_staff_id)");
    $connection->exec("DELETE FROM orders WHERE delivery_staff_id = $delivery_staff_id");
    
    // Insert sample orders
    $insertOrderSQL = "
    INSERT INTO orders (customer_id, order_number, order_status, delivery_staff_id, subtotal, delivery_fee, total_amount, address) VALUES
    (1, 'DEL001', 'out_for_delivery', $delivery_staff_id, 299.00, 40.00, 339.00, '123 Main St, Apt 4B, Delhi 110001'),
    (2, 'DEL002', 'accepted', $delivery_staff_id, 199.00, 40.00, 239.00, '456 Park Ave, Delhi 110002'),
    (3, 'DEL003', 'completed', $delivery_staff_id, 149.00, 40.00, 189.00, '789 Market Rd, Delhi 110003')
    ";
    
    $connection->exec($insertOrderSQL);
    echo "✓ Sample orders created\n";
    
    // Get order IDs
    $stmt = $connection->query("SELECT id FROM orders WHERE delivery_staff_id = $delivery_staff_id ORDER BY id");
    $order_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Insert sample order items
    foreach ($order_ids as $i => $order_id) {
        $items = [
            ['Pizza Margherita', 2, 199.00],
            ['Garlic Bread', 1, 100.00]
        ];
        
        if ($i == 1) {
            $items = [['Burger Combo', 1, 199.00]];
        } elseif ($i == 2) {
            $items = [['Pasta Alfredo', 1, 149.00]];
        }
        
        foreach ($items as $item) {
            $stmt = $connection->prepare("INSERT INTO order_items (order_id, item_name, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$order_id, $item[0], $item[1], $item[2]]);
        }
    }
    echo "✓ Sample order items created\n";
    
    echo "\n✅ Sample data setup complete!\n";
    echo "Delivery dashboard will now show sample orders.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>