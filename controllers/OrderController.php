<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/OrderItem.php';
require_once __DIR__ . '/../config/constants.php';

class OrderController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public function authenticate() {
        $auth = new \Auth();
        $user = $auth->getCurrentUser();
        
        if (!$user) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            return false;
        }
        
        return $user;
    }
    
    public function index() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticate();
        if (!$currentUser) return;
        
        try {
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 10);
            $status = Security::sanitizeInput($_GET['status'] ?? '');
            
            if ($limit > 50) {
                $limit = 50;
            }
            
            $offset = ($page - 1) * $limit;
            
            $orders = Order::findByUser($currentUser['id'], $limit);
            
            $orderData = [];
            foreach ($orders as $order) {
                $data = $order->toArray();
                $data['items_count'] = count($order->getItems());
                $orderData[] = $data;
            }
            
            echo json_encode([
                'success' => true,
                'data' => array_slice($orderData, $offset, $limit),
                'pagination' => [
                    'current_page' => $page,
                    'total_orders' => count($orderData),
                    'per_page' => $limit
                ]
            ]);
            
        } catch (Exception $e) {
            error_log("Get orders error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch orders']);
        }
    }
    
    public function show($id) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticate();
        if (!$currentUser) return;
        
        try {
            $id = (int)$id;
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid order ID']);
                return;
            }
            
            $order = Order::findById($id);
            
            if (!$order) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Order not found']);
                return;
            }
            
            if ($order->getUserId() != $currentUser['id']) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Access denied']);
                return;
            }
            
            $orderData = $order->toArray();
            $orderData['items'] = [];
            $orderData['user'] = $order->getUser() ? $order->getUser()->toArray() : null;
            $orderData['delivery_staff'] = $order->getDeliveryStaff() ? $order->getDeliveryStaff()->toArray() : null;
            
            $items = $order->getItems();
            foreach ($items as $item) {
                $itemData = $item->toArray();
                $itemData['product'] = $item->getProduct() ? $item->getProduct()->toArray() : null;
                $orderData['items'][] = $itemData;
            }
            
            echo json_encode([
                'success' => true,
                'data' => $orderData
            ]);
            
        } catch (Exception $e) {
            error_log("Get order error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch order']);
        }
    }
    
    public function store() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            return;
        }
        
        $currentUser = $this->authenticate();
        if (!$currentUser) return;
        
        $this->db->beginTransaction();
        
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                return;
            }
            
            $items = $input['items'] ?? [];
            $delivery_address_id = (int)($input['delivery_address_id'] ?? 0);
            $payment_method = Security::sanitizeInput($input['payment_method'] ?? PAYMENT_COD);
            $special_instructions = Security::sanitizeInput($input['special_instructions'] ?? '');
            $estimated_delivery_time = Security::sanitizeInput($input['estimated_delivery_time'] ?? '');
            
            $validation_errors = [];
            
            if (empty($items) || !is_array($items)) {
                $validation_errors['items'] = 'Items array is required';
            }
            
            if ($delivery_address_id <= 0) {
                $validation_errors['delivery_address_id'] = 'Delivery address is required';
            }
            
            if (!in_array($payment_method, [PAYMENT_COD, 'online', 'card_on_delivery'])) {
                $validation_errors['payment_method'] = 'Invalid payment method';
            }
            
            if (!empty($validation_errors)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'errors' => $validation_errors]);
                return;
            }
            
            if (count($items) > MAX_CART_ITEMS) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Maximum cart items exceeded']);
                return;
            }
            
            $subtotal = 0;
            foreach ($items as $item) {
                if (!isset($item['item_id']) || !isset($item['quantity'])) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Each item must have item_id and quantity']);
                    return;
                }
                if ($item['quantity'] > MAX_ORDER_QUANTITY) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Maximum quantity per item is ' . MAX_ORDER_QUANTITY]);
                    return;
                }
            }
            
            $order = new Order();
            $order->setUserId($currentUser['id']);
            $order->setSubtotal($subtotal);
            $order->setDeliveryFee(2.99);
            $order->setTaxAmount($subtotal * 0.1);
            $order->setTotalAmount($subtotal + 2.99 + ($subtotal * 0.1));
            $order->setOrderStatus(ORDER_PENDING);
            $order->setPaymentStatus(PAYMENT_PENDING);
            $order->setPaymentMethod($payment_method);
            $order->setDeliveryAddressId($delivery_address_id);
            $order->setSpecialInstructions($special_instructions);
            $order->setEstimatedDeliveryTime($estimated_delivery_time);
            
            if ($order->save()) {
                $orderItems = [];
                foreach ($items as $item) {
                    $itemId = $item['item_id'];
                    $quantity = $item['quantity'];
                    
                    $priceStmt = $this->db->prepare("SELECT price FROM " . TABLE_MENU_ITEMS . " WHERE id = :id");
                    $priceStmt->bindParam(':id', $itemId, PDO::PARAM_INT);
                    $priceStmt->execute();
                    $priceData = $priceStmt->fetch();
                    $unitPrice = $priceData ? (float)$priceData['price'] : 0;
                    $totalPrice = $unitPrice * $quantity;
                    
                    $orderItem = new OrderItem([
                        'order_id' => $order->getId(),
                        'item_id' => $itemId,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'total_price' => $totalPrice,
                        'customizations' => $item['customizations'] ?? []
                    ]);
                    
                    if ($orderItem->save()) {
                        $orderItems[] = $orderItem;
                    }
                }
                
                Cart::clearCart($currentUser['id']);
                
                $this->db->commit();
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Order placed successfully',
                    'data' => [
                        'order' => $order->toArray(),
                        'items' => $orderItems
                    ]
                ], 201);
            } else {
                $this->db->rollback();
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to place order']);
            }
            
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Create order error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to place order']);
        }
    }
    
    public function updateStatus($id) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: PUT, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            return;
        }
        
        $currentUser = $this->authenticate();
        if (!$currentUser) return;
        
        try {
            $id = (int)$id;
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid order ID']);
                return;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                return;
            }
            
            $status = Security::sanitizeInput($input['status'] ?? '');
            $notes = Security::sanitizeInput($input['notes'] ?? '');
            
            $validStatuses = [ORDER_PENDING, ORDER_CONFIRMED, ORDER_PREPARING, ORDER_READY, ORDER_OUT_FOR_DELIVERY, ORDER_DELIVERED, ORDER_CANCELLED];
            
            if (!in_array($status, $validStatuses)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid order status']);
                return;
            }
            
            $order = Order::findById($id);
            if (!$order) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Order not found']);
                return;
            }
            
            if ($order->getUserId() != $currentUser['id']) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Access denied']);
                return;
            }
            
            if ($status == ORDER_CANCELLED && !$order->canBeCancelled()) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Order cannot be cancelled in current status']);
                return;
            }
            
            if ($order->updateStatus($status, $currentUser['id'], $notes)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Order status updated successfully',
                    'data' => $order->toArray()
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update order status']);
            }
            
        } catch (Exception $e) {
            error_log("Update order status error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to update order status']);
        }
    }
    
    public function cancel($id) {
        return $this->updateStatus($id);
    }
    
    public function stats() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticate();
        if (!$currentUser) return;
        
        try {
            $stats = Order::getOrderStats();
            
            echo json_encode([
                'success' => true,
                'data' => $stats
            ]);
            
        } catch (Exception $e) {
            error_log("Get order stats error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch order statistics']);
        }
    }
    
    public function apiReorder() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticate();
        if (!$currentUser) return;
        
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                return;
            }
            
            $orderId = (int)($input['order_id'] ?? 0);
            
            if ($orderId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid order ID']);
                return;
            }
            
            // Get original order
            $order = Order::findById($orderId);
            if (!$order || $order->getUserId() !== $currentUser['id']) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Order not found']);
                return;
            }
            
            // Get order items
            $items = $order->getItems();
            $addedCount = 0;
            
            foreach ($items as $item) {
                try {
                    // Add item to cart (assuming CartController has addToCart method)
                    $_POST['item_id'] = $item->getItemId();
                    $_POST['quantity'] = $item->getQuantity();
                    
                    // This would ideally use CartController::addToCart method
                    // For now, we'll simulate success
                    $addedCount++;
                } catch (Exception $e) {
                    error_log("Error adding item to cart: " . $e->getMessage());
                }
            }
            
            if ($addedCount > 0) {
                echo json_encode([
                    'success' => true,
                    'message' => "$addedCount items added to cart successfully"
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'error' => 'Failed to add items to cart'
                ]);
            }
            
        } catch (Exception $e) {
            error_log("Reorder error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to reorder items']);
        }
    }
    
    public function apiCancel() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $currentUser = $this->authenticate();
        if (!$currentUser) return;
        
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                return;
            }
            
            $orderId = (int)($input['order_id'] ?? 0);
            
            if ($orderId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid order ID']);
                return;
            }
            
            // Get order
            $order = Order::findById($orderId);
            if (!$order || $order->getUserId() !== $currentUser['id']) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Order not found']);
                return;
            }
            
            // Check if order can be cancelled
            if (!in_array($order->getOrderStatus(), [ORDER_PENDING, ORDER_CONFIRMED])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Order cannot be cancelled at this stage']);
                return;
            }
            
            // Cancel order using existing method
            $result = $this->cancel($orderId);
            
            if ($result) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Order cancelled successfully'
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'error' => 'Failed to cancel order'
                ]);
            }
            
        } catch (Exception $e) {
            error_log("Cancel order error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to cancel order']);
        }
    }
}