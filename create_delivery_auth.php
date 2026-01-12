<?php
// Create the delivery_auth table immediately
try {
    require_once __DIR__ . '/config/config.php';
    require_once __DIR__ . '/config/Database.php';
    
    $db = Database::getInstance();
    $connection = $db->getConnection();
    
    echo "Creating delivery_auth table...\n";
    
    // Create delivery_auth table
    $createAuthSQL = "
    CREATE TABLE IF NOT EXISTS delivery_auth (
        id INT AUTO_INCREMENT PRIMARY KEY,
        delivery_staff_id INT NOT NULL,
        phone VARCHAR(20) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        device_token VARCHAR(255) DEFAULT NULL,
        device_type ENUM('mobile', 'web', 'app') DEFAULT 'mobile',
        last_login DATETIME DEFAULT NULL,
        session_expires DATETIME DEFAULT NULL,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_phone (phone),
        INDEX idx_device_token (device_token),
        INDEX idx_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $connection->exec($createAuthSQL);
    echo "✓ delivery_auth table created successfully\n";
    
    // Verify table exists
    $stmt = $connection->query("SHOW TABLES LIKE 'delivery_auth'");
    $result = $stmt->fetch();
    
    if ($result) {
        echo "✓ Table verification successful\n";
    } else {
        echo "✗ Table creation failed\n";
    }
    
    echo "\nTable structure:\n";
    $stmt = $connection->query("DESCRIBE delivery_auth");
    while ($row = $stmt->fetch()) {
        echo $row['Field'] . " - " . $row['Type'] . "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>