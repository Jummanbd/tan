<?php
/**
 * Checkout Processing Script
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

while (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    require_once __DIR__ . '/../../config/app.php';
    require_once __DIR__ . '/../../config/constants.php';
    require_once __DIR__ . '/../../core/Helpers.php';
    require_once __DIR__ . '/../../core/Auth.php';
    require_once __DIR__ . '/../../config/Cart.php';
    require_once __DIR__ . '/../../config/Database.php';
    require_once __DIR__ . '/../../models/OrderItem.php';

    if (session_status() === PHP_SESSION_NONE) {
        Session::init();
    }
    
    $auth = new Auth();

    if (!$auth->isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        exit;
    }

    $currentUser = $auth->getCurrentUser();
    $userId = $currentUser['id'];

    $cart = new Cart();
    $cartSummary = $cart->getCartSummary($userId);

    if (empty($cartSummary['items'])) {
        echo json_encode(['success' => false, 'message' => 'Your cart is empty']);
        exit;
    }

    $order_type = $_POST['order_type'] ?? 'delivery';
    $payment_method = $_POST['payment_method'] ?? 'cash_on_delivery';
    $delivery_address_id = $_POST['delivery_address_id'] ?? null;
    $special_instructions = $_POST['special_instructions'] ?? '';
    $contact_phone = $_POST['pickup_contact_phone'] ?? $_POST['contact_phone'] ?? '';
    
    if ($order_type === 'delivery' && empty($delivery_address_id)) {
        echo json_encode(['success' => false, 'message' => 'Please select a delivery address']);
        exit;
    }

    $subtotal = $cartSummary['subtotal'];
    // Total is just subtotal (no delivery fee or tax)
    $total_amount = $subtotal;

    $order_number = 'ORD' . date('YmdHis') . rand(1000, 9999);

    $db = Database::getInstance();
    
    $order_id = null;
    $errorMessage = '';
    
    $insertAttempts = [
        [
            'sql' => "INSERT INTO orders (order_number, user_id, order_type, subtotal, discount_amount, total_amount, status, payment_status, payment_method, delivery_address_id, contact_phone, delivery_instructions, created_at, updated_at) 
                      VALUES (:order_number, :user_id, :order_type, :subtotal, :discount_amount, :total_amount, :status, :payment_status, :payment_method, :delivery_address_id, :contact_phone, :delivery_instructions, NOW(), NOW())",
            'params' => [
                ':order_number' => $order_number,
                ':user_id' => $userId,
                ':order_type' => $order_type,
                ':subtotal' => $subtotal,
                ':discount_amount' => 0,
                ':total_amount' => $total_amount,
                ':status' => 'pending',
                ':payment_status' => 'pending',
                ':payment_method' => $payment_method,
                ':delivery_address_id' => $delivery_address_id,
                ':contact_phone' => $contact_phone,
                ':delivery_instructions' => $special_instructions
            ]
        ],
        [
            'sql' => "INSERT INTO orders (order_number, user_id, order_type, subtotal, total_amount, status, payment_status, payment_method, delivery_address_id, contact_phone, created_at) 
                      VALUES (:order_number, :user_id, :order_type, :subtotal, :total_amount, :status, :payment_status, :payment_method, :delivery_address_id, :contact_phone, NOW())",
            'params' => [
                ':order_number' => $order_number,
                ':user_id' => $userId,
                ':order_type' => $order_type,
                ':subtotal' => $subtotal,
                ':total_amount' => $total_amount,
                ':status' => 'pending',
                ':payment_status' => 'pending',
                ':payment_method' => $payment_method,
                ':delivery_address_id' => $delivery_address_id,
                ':contact_phone' => $contact_phone
            ]
        ],
        [
            'sql' => "INSERT INTO orders (order_number, user_id, order_type, subtotal, total_amount, payment_method, contact_phone, created_at) 
                      VALUES (:order_number, :user_id, :order_type, :subtotal, :total_amount, :payment_method, :contact_phone, NOW())",
            'params' => [
                ':order_number' => $order_number,
                ':user_id' => $userId,
                ':order_type' => $order_type,
                ':subtotal' => $subtotal,
                ':total_amount' => $total_amount,
                ':payment_method' => $payment_method,
                ':contact_phone' => $contact_phone
            ]
        ],
        [
            'sql' => "INSERT INTO orders (order_number, user_id, subtotal, total_amount, payment_method, contact_phone, created_at) 
                      VALUES (:order_number, :user_id, :subtotal, :total_amount, :payment_method, :contact_phone, NOW())",
            'params' => [
                ':order_number' => $order_number,
                ':user_id' => $userId,
                ':subtotal' => $subtotal,
                ':total_amount' => $total_amount,
                ':payment_method' => $payment_method,
                ':contact_phone' => $contact_phone
            ]
        ]
    ];
    
    foreach ($insertAttempts as $attempt) {
        try {
            $stmt = $db->prepare($attempt['sql']);
            foreach ($attempt['params'] as $key => $value) {
                if ($value === null) {
                    $stmt->bindValue($key, $value, PDO::PARAM_NULL);
                } else {
                    $stmt->bindValue($key, $value);
                }
            }
            $stmt->execute();
            $order_id = $db->lastInsertId();
            break;
        } catch (PDOException $e) {
            $errorMessage = $e->getMessage();
            continue;
        }
    }
    
    if (!$order_id) {
        echo json_encode(['success' => false, 'message' => 'Failed to create order: ' . $errorMessage]);
        exit;
    }
    
    $cartItems = $cart->getCartItems($userId);
    $itemsInserted = 0;
    $itemErrors = [];
    
    foreach ($cartItems as $item) {
        $item_id = $item['item_id'] ?? null;
        $quantity = $item['quantity'] ?? 1;
        $price = $item['unit_price'] ?? $item['price'] ?? 0;
        $subtotal = $price * $quantity;
        
        $orderItem = new OrderItem([
            'order_id' => $order_id,
            'item_id' => $item_id,
            'quantity' => $quantity,
            'unit_price' => $price,
            'subtotal' => $subtotal
        ]);
        
        if ($orderItem->save()) {
            $itemsInserted++;
        } else {
            $fallbackAttempts = [
                "INSERT INTO order_items (order_id, item_id, quantity, unit_price, subtotal, created_at) 
                 VALUES ($order_id, $item_id, $quantity, $price, $subtotal, NOW())"
            ];
            
            foreach ($fallbackAttempts as $sql) {
                try {
                    $db->exec($sql);
                    $itemsInserted++;
                    break;
                } catch (PDOException $e) {
                    $itemErrors[] = $e->getMessage();
                    continue;
                }
            }
        }
    }
    
    $cart->clearCart($userId);
    
    echo json_encode([
        'success' => true,
        'message' => 'Order placed successfully!',
        'order_id' => $order_id,
        'order_number' => $order_number,
        'items_count' => $itemsInserted,
        'debug' => [
            'cart_items' => count($cartItems),
            'items_inserted' => $itemsInserted,
            'errors' => $itemErrors
        ],
        'redirect' => BASE_URL . '/order_success?order_id=' . $order_id
    ]);

} catch (Exception $e) {
    error_log("Checkout error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
} catch (Error $e) {
    error_log("Checkout fatal error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error. Please try again later.']);
}
?>
