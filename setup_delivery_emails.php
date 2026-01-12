<?php
// Add sample email data to delivery_staff table
try {
    $db = new PDO('mysql:host=localhost;dbname=test_restaurantsix_menu', 'root', '');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "Database connection successful!\n";
    
    // Check if email column exists
    $stmt = $db->query("SHOW COLUMNS FROM delivery_staff LIKE 'email'");
    $column = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$column) {
        // Add email column
        $db->exec("ALTER TABLE delivery_staff ADD COLUMN email VARCHAR(255) AFTER phone");
        echo "Email column added successfully.\n";
    } else {
        echo "Email column already exists.\n";
    }
    
    // Update existing records with email addresses
    $updateSQL = "
    UPDATE delivery_staff SET 
        email = CASE phone
            WHEN '9876543210' THEN 'john.delivery@test.com'
            WHEN '9876543211' THEN 'jane.rider@test.com'
            WHEN '9876543212' THEN 'mike.transport@test.com'
            ELSE NULL
        END
    WHERE phone IN ('9876543210', '9876543211', '9876543212');
    ";
    
    $affected = $db->exec($updateSQL);
    echo "Updated $affected records with email addresses.\n";
    
    // Insert additional staff with email
    $insertSQL = "
    INSERT INTO delivery_staff (name, phone, email, password, is_active) VALUES 
    ('Email Test User', '9999999999', 'delivery@test.com', '123456', 1)
    ON DUPLICATE KEY UPDATE email = 'delivery@test.com', is_active = 1;
    ";
    
    $db->exec($insertSQL);
    echo "Added email test user.\n";
    
    // Show current data
    $stmt = $db->query('SELECT id, name, phone, email, is_active FROM delivery_staff ORDER BY id');
    echo "\nCurrent delivery_staff data:\n";
    echo "ID\tName\t\tPhone\t\tEmail\t\t\tActive\n";
    echo "--------------------------------------------------------------\n";
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row['id'] . "\t" . substr($row['name'], 0, 12) . "\t\t" . $row['phone'] . "\t" . ($row['email'] ?: 'N/A') . "\t\t" . $row['is_active'] . "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>