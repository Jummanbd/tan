<?php
// Add demo staff if they don't exist
try {
    $db = new PDO("mysql:host=localhost;dbname=test_restaurantsix_menu", 'root', '');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Connected to test_restaurantsix_menu database\n";
    
    // Check existing demo staff
    $demo_phones = ['9876543210', '9876543211'];
    
    foreach ($demo_phones as $phone) {
        $stmt = $db->prepare("SELECT id, name FROM delivery_staff WHERE phone = ?");
        $stmt->execute([$phone]);
        $staff = $stmt->fetch();
        
        if (!$staff) {
            echo "Adding demo staff with phone: $phone\n";
            $name = ($phone === '9876543210') ? 'Raj Kumar' : 'Amit Singh';
            $email = ($phone === '9876543210') ? 'raj@restaurant.com' : 'amit@restaurant.com';
            
            $stmt = $db->prepare("INSERT INTO delivery_staff (name, phone, email, password_hash, is_available, is_active) VALUES (?, ?, ?, ?, 1, 1)");
            $stmt->execute([$name, $phone, $email, password_hash('123456', PASSWORD_DEFAULT)]);
            echo "Added: $name ($phone)\n";
        } else {
            echo "Staff already exists: {$staff['name']} ($phone)\n";
        }
    }
    
    echo "\nFinal staff list:\n";
    $stmt = $db->query("SELECT id, name, phone, is_available, is_active FROM delivery_staff");
    while ($row = $stmt->fetch()) {
        echo "ID: {$row['id']}, Name: {$row['name']}, Phone: {$row['phone']}, Available: {$row['is_available']}, Active: {$row['is_active']}\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>