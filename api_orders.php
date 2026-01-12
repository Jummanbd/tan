<?php
// Customer Order API
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'config/Database.php';
require_once 'includes/Security.php';

try {
    $db = Database::getInstance();
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get menu items for display
        $stmt = $db->prepare("
            SELECT mi.*, c.name as category_name 
            FROM menu_items mi 
            JOIN categories c ON mi.category_id = c.id 
            WHERE mi.is_active = 1 AND mi.availability = 1 AND c.is_active = 1
            ORDER BY c.display_order ASC, mi.display_order ASC, mi.name ASC
        ");
        $stmt->execute();
        $menu_items = $stmt->fetchAll();
        
        // Format image URLs
        foreach ($menu_items as &$item) {
            if ($item['image_url']) {
                $item['image_url'] = $item['image_url'];
            }
            
            // Calculate discounted price
            if ($item['discount_percentage'] > 0) {
                $item['discounted_price'] = $item['price'] * (1 - $item['discount_percentage'] / 100);
            } else {
                $item['discounted_price'] = $item['price'];
            }
        }
        
        echo json_encode([
            'success' => true,
            'menu_items' => $menu_items
        ], JSON_PRETTY_PRINT);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Handle order placement
        $json_input = file_get_contents('php://input');
        $order_data = json_decode($json_input, true);
        
        if (!$order_data) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
            exit();
        }
        
        // Validate required fields
        $required_fields = ['customer_name', 'customer_phone', 'items', 'total_amount'];
        $validation_errors = Security::validateRequired($order_data, $required_fields);
        
        if (!empty($validation_errors)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'errors' => $validation_errors]);
            exit();
        }
        
        // Validate items array
        if (empty($order_data['items']) || !is_array($order_data['items'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Items array is required']);
            exit();
        }
        
        // Sanitize input data
        $customer_name = Security::sanitizeInput($order_data['customer_name']);
        $customer_phone = Security::sanitizeInput($order_data['customer_phone']);
        $customer_email = Security::sanitizeInput($order_data['customer_email'] ?? '');
        $customer_address = Security::sanitizeInput($order_data['customer_address'] ?? '');
        $delivery_instructions = Security::sanitizeInput($order_data['delivery_instructions'] ?? '');
        $payment_method = Security::sanitizeInput($order_data['payment_method'] ?? 'cash');
        $total_amount = (float)$order_data['total_amount'];
        
        // Generate unique order number
        $order_number = 'ORD' . date('YmdHis') . rand(100, 999);
        
        $db->beginTransaction();
        
        try {
            // Find or create customer
            $stmt = $db->prepare("SELECT id FROM customers WHERE phone = ?");
            $stmt->execute([$customer_phone]);
            $customer = $stmt->fetch();
            
            if (!$customer) {
                $stmt = $db->prepare("
                    INSERT INTO customers (name, phone, email, address) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$customer_name, $customer_phone, $customer_email, $customer_address]);
                $customer_id = $db->lastInsertId();
            } else {
                $customer_id = $customer['id'];
                
                // Update customer info if provided
                if (!empty($customer_email) || !empty($customer_address)) {
                    $stmt = $db->prepare("
                        UPDATE customers 
                        SET name = COALESCE(?, name), 
                            email = COALESCE(?, email), 
                            address = COALESCE(?, address),
                            updated_at = NOW()
                        WHERE id = ?
                    ");
                    $stmt->execute([$customer_name, $customer_email, $customer_address, $customer_id]);
                }
            }
            
            // Create order
            $stmt = $db->prepare("
                INSERT INTO orders 
                (customer_id, order_number, order_status, payment_status, payment_method, 
                 subtotal, tax_amount, delivery_fee, discount_amount, total_amount, 
                 delivery_address, delivery_instructions, estimated_time, created_at)
                VALUES (?, ?, 'new', 'pending', ?, ?, 0, 0, 0, ?, ?, ?, 30, NOW())
            ");
            $stmt->execute([
                $customer_id, $order_number, $payment_method, $total_amount,
                $customer_address, $delivery_instructions
            ]);
            $order_id = $db->lastInsertId();
            
            // Add order items
            foreach ($order_data['items'] as $item) {
                $menu_item_id = (int)$item['menu_item_id'];
                $quantity = (int)$item['quantity'];
                $unit_price = (float)$item['unit_price'];
                $total_price = (float)$item['total_price'];
                $special_instructions = Security::sanitizeInput($item['special_instructions'] ?? '');
                
                $stmt = $db->prepare("
                    INSERT INTO order_items 
                    (order_id, menu_item_id, quantity, unit_price, total_price, special_instructions)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$order_id, $menu_item_id, $quantity, $unit_price, $total_price, $special_instructions]);
            }
            
            $db->commit();
            
            echo json_encode([
                'success' => true,
                'order_id' => $order_id,
                'order_number' => $order_number,
                'message' => 'Order placed successfully'
            ], JSON_PRETTY_PRINT);
            
        } catch (Exception $e) {
            $db->rollback();
            
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Failed to place order: ' . $e->getMessage()
            ]);
        }
        
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error: ' . $e->getMessage()
    ]);
}
?>