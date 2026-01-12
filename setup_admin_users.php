<?php
// Create admin_users table for AuthAdmin class
try {
    require_once __DIR__ . '/config/config.php';
    require_once __DIR__ . '/config/Database.php';
    
    $db = Database::getInstance();
    $connection = $db->getConnection();
    
    echo "Setting up admin_users table...\n";
    
    // Create admin_users table
    $createSQL = "
    CREATE TABLE IF NOT EXISTS admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(255) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('super_admin', 'admin', 'manager') DEFAULT 'admin',
        is_active TINYINT(1) DEFAULT 1,
        last_login DATETIME DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $connection->exec($createSQL);
    echo "✓ admin_users table created\n";
    
    // Check if admin user exists
    $stmt = $connection->query("SELECT COUNT(*) as count FROM admin_users");
    $count = $stmt->fetch()['count'];
    
    if ($count == 0) {
        // Create default admin user
        $passwordHash = password_hash('admin123', PASSWORD_DEFAULT);
        $insertSQL = "
        INSERT INTO admin_users (username, email, password_hash, role, is_active) VALUES 
        ('admin', 'admin@restaurant.com', '$passwordHash', 'super_admin', 1)
        ";
        
        $connection->exec($insertSQL);
        echo "✓ Default admin user created (admin / admin123)\n";
    } else {
        echo "✓ Admin users already exist\n";
    }
    
    // Show current admin users
    $stmt = $connection->query("SELECT id, username, email, role, is_active FROM admin_users");
    echo "\nCurrent admin users:\n";
    echo "ID\tUsername\tEmail\t\t\tRole\t\tActive\n";
    echo "------------------------------------------------------------\n";
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row['id'] . "\t" . $row['username'] . "\t\t" . $row['email'] . "\t" . $row['role'] . "\t" . $row['is_active'] . "\n";
    }
    
    echo "\n✅ Admin users setup complete!\n";
    echo "Default login: admin / admin123\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>