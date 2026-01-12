<?php
// Delivery Order Management API
session_start();

// Define __DIR__ constant if not defined
if (!defined('__DIR__')) {
    define('__DIR__', dirname(__FILE__));
}

require_once __DIR__ . '/includes/Auth.php';
require_once __DIR__ . '/includes/Security.php';
require_once __DIR__ . '/../config/Database.php';

// Temporarily bypass authentication - set mock delivery staff session
$_SESSION['delivery_staff_id'] = 1;
$_SESSION['device_token'] = 'mock_token';
$db = new Database();
$delivery_staff_id = $_SESSION['delivery_staff_id'];

// Handle order actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid request']);
        exit();
    }
    
    try {
        switch ($action) {
            case 'update_status':
                $order_id = (int)($_POST['order_id'] ?? 0);
                $status = $_POST['status'] ?? '';
                $notes = Security::sanitizeInput($_POST['notes'] ?? '');
                
                if (in_array($status, ['picked_up', 'on_way', 'arrived', 'completed'])) {
                    // Get order details
                    $stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
                    $stmt->execute([$order_id]);
                    $order = $stmt->fetch();
                    
                    if ($order) {
                        // Update tracking
                        $stmt = $db->prepare("
                            INSERT INTO delivery_tracking (order_id, delivery_staff_id, status, notes, timestamp) 
                            VALUES (?, ?, ?, ?, NOW())
                        ");
                        $stmt->execute([$order_id, $delivery_staff_id, $status, $notes]);
                        
                        // Update order status
                        if ($status === 'picked_up') {
                            $new_status = 'on_way';
                        } elseif ($status === 'on_way') {
                            $new_status = 'arrived';
                        } elseif ($status === 'arrived') {
                            $new_status = 'completed';
                        } else {
                            $new_status = $status;
                        }
                        
                        if ($new_status === 'completed') {
                            // Record actual delivery time
                            $stmt = $db->prepare("UPDATE orders SET actual_delivery_time = NOW() WHERE id = ?");
                            $stmt->execute([$order_id]);
                        }
                        
                        $stmt = $db->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
                        $stmt->execute([$new_status, $order_id]);
                    }
                    
                    echo json_encode(['success' => true, 'message' => 'Order status updated successfully']);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Invalid status']);
                }
                break;
                
            case 'update_location':
                $order_id = (int)($_POST['order_id'] ?? 0);
                $latitude = (float)($_POST['latitude'] ?? 0);
                $longitude = (float)($_POST['longitude'] ?? 0);
                
                // Validate coordinates
                if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
                    echo json_encode(['success' => false, 'error' => 'Invalid coordinates']);
                    exit();
                }
                
                // Update location
                $stmt = $db->prepare("
                    UPDATE delivery_tracking 
                    SET location_lat = ?, location_lng = ? 
                    WHERE order_id = ? AND delivery_staff_id = ?
                ");
                $stmt->execute([$latitude, $longitude, $order_id, $delivery_staff_id]);
                
                echo json_encode(['success' => true, 'message' => 'Location updated successfully']);
                break;
                
            default:
                echo json_encode(['success' => false, 'error' => 'Invalid action']);
        }
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Server error']);
    }
} else {
    // Handle GET requests
    $action = $_GET['action'] ?? '';
    
    if ($action === 'get_live_orders') {
        $delivery_staff_id = $_SESSION['delivery_staff_id'];
        
        try {
            // Get all orders currently in progress
            $stmt = $db->prepare("
                SELECT o.*, c.name as customer_name, c.phone as customer_phone, c.address as customer_address,
                       dt.status as delivery_status, dt.timestamp as last_update,
                       CONCAT('https://maps.google.com/maps/api/staticmap?center=', dt.location_lat, ',', dt.location_lng, '&zoom=15&size=20x20&markers=color:red%7C', o.id) as map_url
                FROM orders o
                LEFT JOIN customers c ON o.customer_id = c.id
                LEFT JOIN delivery_tracking dt ON o.id = dt.order_id
                LEFT JOIN delivery_staff ds ON o.delivery_staff_id = ds.id
                WHERE o.delivery_staff_id = ? 
                  AND o.order_status IN ('out_for_delivery', 'delivered')
                  AND o.created_at >= DATE_SUB(NOW(), INTERVAL 2 HOUR)
                ORDER BY o.created_at ASC
            ");
            $stmt->execute([$delivery_staff_id]);
            $orders = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'orders' => $orders]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Server error']);
        }
    }
    
    if ($action === 'get_order_details') {
        $order_id = (int)($_GET['order_id'] ?? 0);
        
        try {
            $stmt = $db->prepare("
                SELECT o.*, c.name as customer_name, c.phone as customer_phone, c.address as customer_address,
                       mi.name as item_name, mi.image_url as item_image, oi.quantity, oi.unit_price, oi.total_price,
                       dt.status as delivery_status, dt.notes as tracking_notes, dt.timestamp as last_update
                FROM orders o
                LEFT JOIN customers c ON o.customer_id = c.id
                LEFT JOIN order_items oi ON o.id = oi.order_id
                LEFT JOIN menu_items mi ON oi.menu_item_id = mi.id
                LEFT JOIN delivery_tracking dt ON o.id = dt.order_id
                WHERE o.id = ? AND o.delivery_staff_id = ?
                ORDER BY o.created_at DESC
            ");
            $stmt->execute([$order_id, $delivery_staff_id]);
            $orders = $stmt->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
            
            if ($orders) {
                echo json_encode(['success' => true, 'order' => $orders[0]]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Order not found']);
            }
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Server error']);
        }
    }
}
?>