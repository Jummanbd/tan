<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Security.php';

// Create table SQL
$sql = "CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('superadmin', 'admin', 'moderator') DEFAULT 'admin',
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

// Insert admin users with properly hashed passwords
$adminUsers = [
    [
        'username' => 'superadmin',
        'email' => 'admin@restaurant.com',
        'password' => 'admin123',
        'role' => 'superadmin'
    ],
    [
        'username' => 'admin',
        'email' => 'manager@restaurant.com', 
        'password' => 'admin456',
        'role' => 'admin'
    ],
    [
        'username' => 'moderator',
        'email' => 'mod@restaurant.com',
        'password' => 'mod789', 
        'role' => 'moderator'
    ]
];

echo "Creating admin table and users...\n";

try {
    require_once __DIR__ . '/classes/Database.php';
    $db = new Database();
    
    // Create table
    $db->query($sql);
    echo "✓ Table admin_users created/verified\n";
    
    // Insert users
    foreach ($adminUsers as $user) {
        $passwordHash = Security::hashPassword($user['password']);
        
        $checkSql = "SELECT id FROM admin_users WHERE username = ? OR email = ?";
        $checkStmt = $db->prepare($checkSql);
        $checkStmt->execute([$user['username'], $user['email']]);
        
        if ($checkStmt->fetch()) {
            echo "⚠ User {$user['username']} already exists, skipping...\n";
            continue;
        }
        
        $insertSql = "INSERT INTO admin_users (username, email, password_hash, role) VALUES (?, ?, ?, ?)";
        $insertStmt = $db->prepare($insertSql);
        $insertStmt->execute([
            $user['username'],
            $user['email'], 
            $passwordHash,
            $user['role']
        ]);
        
        echo "✓ Created {$user['role']}: {$user['username']} ({$user['email']}) - Password: {$user['password']}\n";
    }
    
    echo "\n🎉 Admin setup completed!\n";
    echo "\nLogin credentials:\n";
    echo "Superadmin: admin@restaurant.com / admin123\n";
    echo "Admin: manager@restaurant.com / admin456\n"; 
    echo "Moderator: mod@restaurant.com / mod789\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>