<?php
// Create delivery_staff table with sample data
try {
    $db = new PDO('mysql:host=localhost;dbname=test_restaurantsix_menu', 'root', '');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Setting up delivery_staff table...\n";
    
    // Create delivery_staff table
    $createSQL = "
    CREATE TABLE IF NOT EXISTS delivery_staff (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        phone VARCHAR(20) UNIQUE NOT NULL,
        email VARCHAR(255),
        password VARCHAR(255),
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $db->exec($createSQL);
    echo "✓ delivery_staff table created\n";
    
    // Add email column if not exists
    $db->exec("ALTER TABLE delivery_staff ADD COLUMN IF NOT EXISTS email VARCHAR(255) AFTER phone");
    
    // Clear existing data
    $db->exec("DELETE FROM delivery_staff");
    
    // Insert sample delivery staff
    $insertSQL = "
    INSERT INTO delivery_staff (name, phone, email, password, is_active) VALUES 
    ('John Delivery', '9876543210', 'john.delivery@test.com', '123456', 1),
    ('Jane Rider', '9876543211', 'jane.rider@test.com', '123456', 1),
    ('Mike Transport', '9876543212', 'mike.transport@test.com', '123456', 1),
    ('Email Test User', '9999999999', 'delivery@test.com', '123456', 1)
    ";
    
    $db->exec($insertSQL);
    echo "✓ Sample delivery staff created\n";
    
    // Verify data
    $stmt = $db->query("SELECT id, name, phone, email, is_active FROM delivery_staff");
    echo "\nCurrent delivery staff:\n";
    echo "ID\tName\t\tPhone\t\tEmail\t\t\tActive\n";
    echo "--------------------------------------------------------------\n";
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row['id'] . "\t" . substr($row['name'], 0, 12) . "\t\t" . $row['phone'] . "\t" . ($row['email'] ?: 'N/A') . "\t\t" . $row['is_active'] . "\n";
    }
    
    echo "\n✅ Setup complete! Use delivery_login_fixed.php for testing.\n";
    echo "Demo credentials:\n";
    echo "- Phone: 9876543210 | OTP: 123456 | Password: 123456\n";
    echo "- Email: delivery@test.com | OTP: 123456 | Password: 123456\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>