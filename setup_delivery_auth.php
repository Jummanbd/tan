<?php
// Create delivery authentication tables
try {
    require_once __DIR__ . '/config/config.php';
    require_once __DIR__ . '/config/Database.php';
    
    $db = Database::getInstance();
    $connection = $db->getConnection();
    
    echo "Setting up delivery authentication tables...\n";
    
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
        FOREIGN KEY (delivery_staff_id) REFERENCES delivery_staff(id) ON DELETE CASCADE,
        INDEX idx_phone (phone),
        INDEX idx_device_token (device_token),
        INDEX idx_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $connection->exec($createAuthSQL);
    echo "✓ delivery_auth table created\n";
    
    // Check if delivery_staff table exists and has data
    $stmt = $connection->query("SELECT COUNT(*) as count FROM delivery_staff");
    $staffCount = $stmt->fetch()['count'];
    
    if ($staffCount == 0) {
        echo "Creating sample delivery staff...\n";
        
        // Add email column if not exists
        $connection->exec("ALTER TABLE delivery_staff ADD COLUMN IF NOT EXISTS email VARCHAR(255) AFTER phone");
        
        // Insert sample delivery staff
        $insertStaffSQL = "
        INSERT INTO delivery_staff (name, phone, email, password, is_active) VALUES 
        ('John Delivery', '9876543210', 'john.delivery@test.com', '123456', 1),
        ('Jane Rider', '9876543211', 'jane.rider@test.com', '123456', 1),
        ('Mike Transport', '9876543212', 'mike.transport@test.com', '123456', 1),
        ('Email Test User', '9999999999', 'delivery@test.com', '123456', 1)
        ";
        
        $connection->exec($insertStaffSQL);
        echo "✓ Sample delivery staff created\n";
    }
    
    // Create delivery_sessions table for better session management
    $createSessionsSQL = "
    CREATE TABLE IF NOT EXISTS delivery_sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        delivery_staff_id INT NOT NULL,
        session_id VARCHAR(255) NOT NULL UNIQUE,
        device_token VARCHAR(255) DEFAULT NULL,
        ip_address VARCHAR(45) NOT NULL,
        user_agent TEXT,
        last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        expires_at TIMESTAMP NOT NULL,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (delivery_staff_id) REFERENCES delivery_staff(id) ON DELETE CASCADE,
        INDEX idx_session_id (session_id),
        INDEX idx_staff_id (delivery_staff_id),
        INDEX idx_expires (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $connection->exec($createSessionsSQL);
    echo "✓ delivery_sessions table created\n";
    
    // Clean up expired sessions
    $cleanupSQL = "DELETE FROM delivery_sessions WHERE expires_at < NOW() OR is_active = 0";
    $connection->exec($cleanupSQL);
    echo "✓ Cleaned up expired sessions\n";
    
    // Show current delivery staff
    $stmt = $connection->query("SELECT id, name, phone, email, is_active FROM delivery_staff ORDER BY id");
    echo "\nCurrent delivery staff:\n";
    echo "ID\tName\t\tPhone\t\tEmail\t\t\tActive\n";
    echo "--------------------------------------------------------------\n";
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row['id'] . "\t" . substr($row['name'], 0, 12) . "\t\t" . $row['phone'] . "\t" . ($row['email'] ?: 'N/A') . "\t\t" . $row['is_active'] . "\n";
    }
    
    echo "\n✅ Delivery authentication setup complete!\n";
    echo "You can now login with:\n";
    echo "- Phone: 9876543210 | OTP: 123456\n";
    echo "- Phone: 9876543211 | OTP: 123456\n";
    echo "- Email: delivery@test.com | OTP: 123456\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
?>