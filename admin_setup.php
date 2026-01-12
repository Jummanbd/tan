<?php
/**
 * Admin Users Setup Script
 * This script will create the admin_users table and insert default admin users
 * Database: test_restaurantsix_menu
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';

try {
    $db = new Database();
    
    echo "<h2>Admin Users Setup</h2>";
    echo "<p>Setting up admin users table for database: <strong>" . DB_NAME . "</strong></p>";
    
    // Create admin_users table
    $createTableSQL = "
    CREATE TABLE IF NOT EXISTS `admin_users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) UNIQUE NOT NULL,
        `email` VARCHAR(100) UNIQUE NOT NULL,
        `password_hash` VARCHAR(255) NOT NULL,
        `full_name` VARCHAR(100) NOT NULL,
        `role` ENUM('super_admin', 'admin', 'manager', 'staff') DEFAULT 'staff',
        `is_active` BOOLEAN DEFAULT TRUE,
        `last_login` TIMESTAMP NULL DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        `created_by` INT NULL,
        INDEX `idx_username` (`username`),
        INDEX `idx_email` (`email`),
        INDEX `idx_role` (`role`),
        INDEX `idx_active` (`is_active`),
        INDEX `idx_created` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $result = $db->query($createTableSQL);
    echo "<p>✅ Admin users table created successfully!</p>";
    
    // Check if admin users already exist
    $checkSQL = "SELECT COUNT(*) as count FROM admin_users";
    $existingCount = $db->fetch($checkSQL)['count'];
    
    if ($existingCount == 0) {
        // Insert default admin users
        $insertSQL = "
        INSERT INTO `admin_users` (`username`, `email`, `password_hash`, `full_name`, `role`, `is_active`) VALUES
        (?, ?, ?, ?, 'super_admin', TRUE),
        (?, ?, ?, ?, 'manager', TRUE),
        (?, ?, ?, ?, 'staff', TRUE)";
        
        // Hash passwords
        $adminPassword = Security::hashPassword('password');
        $managerPassword = Security::hashPassword('manager123');
        $staffPassword = Security::hashPassword('staff123');
        
        $params = [
            'admin', 'admin@restaurantsix.com', $adminPassword, 'Super Administrator',
            'manager', 'manager@restaurantsix.com', $managerPassword, 'Restaurant Manager',
            'staff', 'staff@restaurantsix.com', $staffPassword, 'Restaurant Staff'
        ];
        
        $result = $db->query($insertSQL, $params);
        echo "<p>✅ Default admin users inserted successfully!</p>";
    } else {
        echo "<p>ℹ️ Admin users already exist ($existingCount users)</p>";
    }
    
    // Create admin activity log table
    $activityLogSQL = "
    CREATE TABLE IF NOT EXISTS `admin_activity_log` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `admin_id` INT NOT NULL,
        `action` VARCHAR(100) NOT NULL,
        `table_name` VARCHAR(50) NULL,
        `record_id` INT NULL,
        `old_values` JSON NULL,
        `new_values` JSON NULL,
        `ip_address` VARCHAR(45) NULL,
        `user_agent` TEXT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_admin_id` (`admin_id`),
        INDEX `idx_action` (`action`),
        INDEX `idx_table` (`table_name`),
        INDEX `idx_created` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $result = $db->query($activityLogSQL);
    echo "<p>✅ Admin activity log table created successfully!</p>";
    
    // Display current admin users
    echo "<h3>Current Admin Users:</h3>";
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Full Name</th><th>Role</th><th>Active</th><th>Created</th></tr>";
    
    $usersSQL = "SELECT id, username, email, full_name, role, is_active, created_at FROM admin_users ORDER BY id";
    $users = $db->fetchAll($usersSQL);
    
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td>" . htmlspecialchars($user['email']) . "</td>";
        echo "<td>" . htmlspecialchars($user['full_name']) . "</td>";
        echo "<td>" . htmlspecialchars($user['role']) . "</td>";
        echo "<td>" . ($user['is_active'] ? 'Yes' : 'No') . "</td>";
        echo "<td>" . $user['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>Login Credentials:</h3>";
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
    echo "<tr><th>Username</th><th>Password</th><th>Role</th></tr>";
    echo "<tr><td>admin</td><td>password</td><td>Super Administrator</td></tr>";
    echo "<tr><td>manager</td><td>manager123</td><td>Restaurant Manager</td></tr>";
    echo "<tr><td>staff</td><td>staff123</td><td>Restaurant Staff</td></tr>";
    echo "</table>";
    
    echo "<h3>Next Steps:</h3>";
    echo "<ol>";
    echo "<li><a href='admin/login.php'>Go to Admin Login</a></li>";
    echo "<li>Use any of the credentials above to login</li>";
    echo "<li>Change default passwords after first login</li>";
    echo "</ol>";
    
    echo "<p><strong>✅ Admin setup completed successfully!</strong></p>";
    
} catch (Exception $e) {
    echo "<h2>❌ Error</h2>";
    echo "<p>Error setting up admin users: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Please check your database connection and try again.</p>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Users Setup</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
        table { margin: 10px 0; }
        th { background-color: #f2f2f2; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        a { color: #0066cc; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
</body>
</html>