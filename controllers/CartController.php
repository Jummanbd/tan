<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/Cart.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../config/constants.php';

class CartController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public function authenticate() {
        $auth = new Auth();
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
            $user_id = $currentUser['id'];
            
            Cart::validateCartItems($user_id);
            $cartItems = Cart::findByUser($user_id);
            
            $cartData = [];
            $subtotal = 0;
            $totalQuantity = 0;
            
            foreach ($cartItems as $cartItem) {
                $data = $cartItem->toArray();
                $product = $cartItem->getProduct();
                
                if ($product) {
                    $data['product'] = $product->toArray();
                    $data['subtotal'] = $cartItem->getSubtotal();
                    $data['total'] = $cartItem->getTotal();
                    $subtotal += $data['total'];
                    $totalQuantity += $cartItem->getQuantity();
                }
                
                $cartData[] = $data;
            }
            
            $summary = Cart::getCartSummary($user_id);
            
            echo json_encode([
                'success' => true,
                'data' => $cartData,
                'summary' => [
                    'item_count' => count($cartData),
                    'total_quantity' => $totalQuantity,
                    'subtotal' => (float)$summary['subtotal'],
                    'delivery_fee' => 2.99,
                    'tax_amount' => (float)$summary['subtotal'] * 0.1,
                    'total' => (float)$summary['subtotal'] + 2.99 + ((float)$summary['subtotal'] * 0.1)
                ]
            ]);
            
        } catch (Exception $e) {
            error_log("Get cart error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch cart']);
        }
    }
    
    public function addItem() {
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
        
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                return;
            }
            
            $item_id = (int)($input['item_id'] ?? 0);
            $quantity = (int)($input['quantity'] ?? 1);
            $customizations = $input['customizations'] ?? [];
            
            $validation_errors = [];
            
            if ($item_id <= 0) {
                $validation_errors['item_id'] = 'Item ID is required';
            }
            
            if ($quantity <= 0) {
                $validation_errors['quantity'] = 'Quantity must be greater than 0';
            } elseif ($quantity > MAX_ORDER_QUANTITY) {
                $validation_errors['quantity'] = 'Maximum quantity per item is ' . MAX_ORDER_QUANTITY;
            }
            
            if (!is_array($customizations)) {
                $validation_errors['customizations'] = 'Customizations must be an array';
            }
            
            if (!empty($validation_errors)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'errors' => $validation_errors]);
                return;
            }
            
            $product = Product::findById($item_id);
            if (!$product) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Product not found']);
                return;
            }
            
            if (!$product->isAvailable()) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Product is not available']);
                return;
            }
            
            $cartItem = new Cart();
            $result = $cartItem->addItem($currentUser['id'], $item_id, $quantity, $customizations);
            
            if ($result) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Item added to cart successfully',
                    'data' => $cartItem->toArray()
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to add item to cart']);
            }
            
        } catch (Exception $e) {
            error_log("Add to cart error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to add item to cart']);
        }
    }
    
    public function updateItem($id) {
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
                echo json_encode(['success' => false, 'error' => 'Invalid cart item ID']);
                return;
            }
            
            $cartItem = Cart::findById($id);
            if (!$cartItem) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Cart item not found']);
                return;
            }
            
            if ($cartItem->getUserId() != $currentUser['id']) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Access denied']);
                return;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                return;
            }
            
            $quantity = (int)($input['quantity'] ?? $cartItem->getQuantity());
            $customizations = $input['customizations'] ?? $cartItem->getCustomizations();
            
            $validation_errors = [];
            
            if ($quantity <= 0) {
                $validation_errors['quantity'] = 'Quantity must be greater than 0';
            } elseif ($quantity > MAX_ORDER_QUANTITY) {
                $validation_errors['quantity'] = 'Maximum quantity per item is ' . MAX_ORDER_QUANTITY;
            }
            
            if (!is_array($customizations)) {
                $validation_errors['customizations'] = 'Customizations must be an array';
            }
            
            if (!empty($validation_errors)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'errors' => $validation_errors]);
                return;
            }
            
            $cartItem->setQuantity($quantity);
            $cartItem->setCustomizations($customizations);
            
            if ($cartItem->save()) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Cart item updated successfully',
                    'data' => $cartItem->toArray()
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update cart item']);
            }
            
        } catch (Exception $e) {
            error_log("Update cart item error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to update cart item']);
        }
    }
    
    public function removeItem($id) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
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
                echo json_encode(['success' => false, 'error' => 'Invalid cart item ID']);
                return;
            }
            
            $cartItem = Cart::findById($id);
            if (!$cartItem) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Cart item not found']);
                return;
            }
            
            if ($cartItem->getUserId() != $currentUser['id']) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Access denied']);
                return;
            }
            
            if ($cartItem->delete()) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Item removed from cart successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to remove item from cart']);
            }
            
        } catch (Exception $e) {
            error_log("Remove cart item error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to remove item from cart']);
        }
    }
    
    public function clear() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            return;
        }
        
        $currentUser = $this->authenticate();
        if (!$currentUser) return;
        
        try {
            if (Cart::clearCart($currentUser['id'])) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Cart cleared successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to clear cart']);
            }
            
        } catch (Exception $e) {
            error_log("Clear cart error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to clear cart']);
        }
    }
    
    public function summary() {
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
            $summary = Cart::getCartSummary($currentUser['id']);
            $itemCount = Cart::getCartItemCount($currentUser['id']);
            $totalQuantity = Cart::getCartQuantity($currentUser['id']);
            $totalAmount = Cart::getCartTotal($currentUser['id']);
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'item_count' => $itemCount,
                    'total_quantity' => $totalQuantity,
                    'subtotal' => (float)$totalAmount,
                    'delivery_fee' => 2.99,
                    'tax_amount' => (float)$totalAmount * 0.1,
                    'total' => (float)$totalAmount + 2.99 + ((float)$totalAmount * 0.1)
                ]
            ]);
            
        } catch (Exception $e) {
            error_log("Get cart summary error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch cart summary']);
        }
    }
}