<?php
// Quick database setup script
require_once 'config/Database.php';

try {
    $db = Database::getInstance();
    
    // Check if database and tables exist
    $stmt = $db->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (count($tables) === 0) {
        echo "❌ No tables found. Please import database.sql first using phpMyAdmin or MySQL CLI:<br>";
        echo "1. Open phpMyAdmin<br>";
        echo "2. Create database 'restaurant_menu'<br>";
        echo "3. Import the database.sql file<br>";
        echo "<br>";
        echo "Or run: mysql -u root -p restaurant_menu < database.sql<br>";
    } else {
        echo "✅ Database tables found: " . implode(', ', $tables) . "<br>";
        
        // Check for admin user
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM admin_users WHERE username = 'admin'");
        $stmt->execute();
        $count = $stmt->fetch()['count'];
        
        if ($count == 0) {
            echo "❌ Admin user not found. Creating...<br>";
            
            require_once 'includes/Security.php';
            $hash = Security::hashPassword('admin123');
            
            $stmt = $db->prepare("INSERT INTO admin_users (username, password_hash, email, role, is_active) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute(['admin', $hash, 'admin@restaurant.com', 'super_admin', 1]);
            
            echo "✅ Admin user created. Username: admin, Password: admin123<br>";
        } else {
            echo "✅ Admin user exists<br>";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
    echo "Please check your database connection settings in config/Database.php<br>";
}
?>