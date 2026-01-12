<?php
/**
 * Database setup script - creates necessary tables if they don't exist
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/../classes/Database.php';

echo "<h2>Database Setup</h2>";

try {
    $db = new Database();
    echo "<p style='color: green;'>✓ Database connection successful</p>";
    
    // Read and execute the main database schema
    $schemaFile = __DIR__ . '/database.sql';
    if (file_exists($schemaFile)) {
        $schema = file_get_contents($schemaFile);
        
        // Remove comments and split into individual queries
        $queries = array_filter(array_map('trim', explode(';', $schema)));
        
        foreach ($queries as $query) {
            if (!empty($query) && !preg_match('/^--/', $query)) {
                try {
                    $db->query($query);
                    echo "<p style='color: green;'>✓ Executed: " . substr($query, 0, 50) . "...</p>";
                } catch (Exception $e) {
                    // Ignore errors like "table already exists"
                    if (strpos($e->getMessage(), 'already exists') === false && 
                        strpos($e->getMessage(), 'Table') === false) {
                        echo "<p style='color: orange;'>⚠ Warning: " . $e->getMessage() . "</p>";
                    }
                }
            }
        }
    }
    
    // Ensure admin user exists
    $sql = "SELECT id FROM users WHERE email = 'admin@restaurant.com'";
    $admin = $db->fetch($sql);
    
    if (!$admin) {
        $passwordHash = password_hash('admin123', PASSWORD_ARGON2ID);
        $db->insert('users', [
            'name' => 'Admin User',
            'email' => 'admin@restaurant.com',
            'phone' => '1234567890',
            'password_hash' => $passwordHash,
            'account_status' => 'active',
            'email_verified' => true,
            'phone_verified' => true
        ]);
        echo "<p style='color: green;'>✓ Created admin user (admin@restaurant.com / admin123)</p>";
    } else {
        echo "<p style='color: blue;'>ℹ Admin user already exists</p>";
    }
    
    echo "<h3>Setup Complete!</h3>";
    echo "<p>You can now login with: admin@restaurant.com / admin123</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Setup failed: " . $e->getMessage() . "</p>";
}
?>