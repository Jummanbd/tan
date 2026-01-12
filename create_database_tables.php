<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Database.php';

try {
    $db = new Database();
    
    echo "Creating database tables...\n";
    
    // Read and execute SQL file
    $sql = file_get_contents(__DIR__ . '/create_tables.sql');
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            $db->query($statement);
        }
    }
    
    echo "✓ All tables created successfully!\n";
    
    // Verify tables exist
    $tables = ['customers', 'categories', 'menu_items', 'orders', 'order_items', 'delivery_staff', 'order_status_history'];
    
    foreach ($tables as $table) {
        $stmt = $db->prepare("SHOW TABLES LIKE '$table'");
        $stmt->execute();
        if ($stmt->fetch()) {
            echo "✓ Table '$table' exists\n";
        } else {
            echo "❌ Table '$table' missing\n";
        }
    }
    
    echo "\n🎉 Database setup completed!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>