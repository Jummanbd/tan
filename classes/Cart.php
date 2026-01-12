<?php
class Cart {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function getCartItems($userId) {
        try {
            $sql = "SELECT ci.*, mi.name, mi.price, mi.image_url, mi.food_type, mc.name as category_name
                    FROM cart_items ci
                    JOIN menu_items mi ON ci.item_id = mi.id
                    JOIN menu_categories mc ON mi.category_id = mc.id
                    WHERE ci.user_id = :user_id AND mi.is_available = 1
                    ORDER BY ci.created_at DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':user_id', $userId);
            $stmt->execute();
            
            return $stmt->fetchAll();
            
        } catch (PDOException $e) {
            error_log("Get cart items error: " . $e->getMessage());
            error_log("User ID: " . $userId);
            return [];
        }
    }
    
    public function addToCart($userId, $itemId, $quantity = 1, $customizations = []) {
        try {
            $this->db->beginTransaction();
            
            // Check if item exists and is available
            $itemSql = "SELECT id, name, price, is_available FROM menu_items WHERE id = :item_id";
            $itemStmt = $this->db->prepare($itemSql);
            $itemStmt->bindParam(':item_id', $itemId);
            $itemStmt->execute();
            
            $item = $itemStmt->fetch();
            
            if (!$item || !$item['is_available']) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Item not available'];
            }
            
            // Check if item already in cart
            $checkSql = "SELECT id, quantity FROM cart_items WHERE user_id = :user_id AND item_id = :item_id";
            $checkStmt = $this->db->prepare($checkSql);
            $checkStmt->bindParam(':user_id', $userId);
            $checkStmt->bindParam(':item_id', $itemId);
            $checkStmt->execute();
            
            $existingItem = $checkStmt->fetch();
            
            if ($existingItem) {
                $newQuantity = $existingItem['quantity'] + $quantity;
                $updateSql = "UPDATE cart_items SET quantity = :quantity, customizations = :customizations WHERE id = :id";
                $updateStmt = $this->db->prepare($updateSql);
                $updateStmt->bindParam(':quantity', $newQuantity);
                $customizationsJson = json_encode($customizations);
                $updateStmt->bindParam(':customizations', $customizationsJson);
                $updateStmt->bindParam(':id', $existingItem['id']);
                $updateStmt->execute();
            } else {
                $insertSql = "INSERT INTO cart_items (user_id, item_id, quantity, customizations) 
                              VALUES (:user_id, :item_id, :quantity, :customizations)";
                $insertStmt = $this->db->prepare($insertSql);
                $insertStmt->bindParam(':user_id', $userId);
                $insertStmt->bindParam(':item_id', $itemId);
                $insertStmt->bindParam(':quantity', $quantity);
                $customizationsJson = json_encode($customizations);
                $insertStmt->bindParam(':customizations', $customizationsJson);
                $insertStmt->execute();
            }
            
            $this->db->commit();
            return ['success' => true, 'message' => 'Item added to cart'];
            
        } catch (PDOException $e) {
            $this->db->rollBack();
            error_log("Add to cart error: " . $e->getMessage());
            error_log("Item ID: " . $itemId . ", User ID: " . $userId);
            return ['success' => false, 'message' => 'Failed to add item to cart: ' . $e->getMessage()];
        }
    }
    
    public function updateCartItem($userId, $cartItemId, $quantity) {
        try {
            if ($quantity <= 0) {
                return $this->removeFromCart($userId, $cartItemId);
            }
            
            $sql = "UPDATE cart_items SET quantity = :quantity WHERE id = :id AND user_id = :user_id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':quantity', $quantity);
            $stmt->bindParam(':id', $cartItemId);
            $stmt->bindParam(':user_id', $userId);
            
            if ($stmt->execute()) {
                return ['success' => true, 'message' => 'Cart updated'];
            } else {
                return ['success' => false, 'message' => 'Failed to update cart'];
            }
            
        } catch (PDOException $e) {
            error_log("Update cart error: " . $e->getMessage());
            error_log("User ID: " . $userId . ", Cart Item ID: " . $cartItemId);
            return ['success' => false, 'message' => 'Failed to update cart: ' . $e->getMessage()];
        }
    }
    
    public function removeFromCart($userId, $cartItemId) {
        try {
            $sql = "DELETE FROM cart_items WHERE id = :id AND user_id = :user_id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $cartItemId);
            $stmt->bindParam(':user_id', $userId);
            
            if ($stmt->execute()) {
                return ['success' => true, 'message' => 'Item removed from cart'];
            } else {
                return ['success' => false, 'message' => 'Failed to remove item'];
            }
            
        } catch (PDOException $e) {
            error_log("Remove from cart error: " . $e->getMessage());
            error_log("User ID: " . $userId . ", Cart Item ID: " . $cartItemId);
            return ['success' => false, 'message' => 'Failed to remove item: ' . $e->getMessage()];
        }
    }
    
    public function clearCart($userId) {
        try {
            $sql = "DELETE FROM cart_items WHERE user_id = :user_id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':user_id', $userId);
            
            if ($stmt->execute()) {
                return ['success' => true, 'message' => 'Cart cleared'];
            } else {
                return ['success' => false, 'message' => 'Failed to clear cart'];
            }
            
        } catch (PDOException $e) {
            error_log("Clear cart error: " . $e->getMessage());
            error_log("User ID: " . $userId);
            return ['success' => false, 'message' => 'Failed to clear cart: ' . $e->getMessage()];
        }
    }
    
    public function getCartSummary($userId) {
        try {
            $cartItems = $this->getCartItems($userId);
            
            $summary = [
                'item_count' => 0,
                'subtotal' => 0,
                'total_items' => 0,
                'items' => $cartItems
            ];
            
            foreach ($cartItems as $item) {
                $summary['item_count']++;
                $summary['total_items'] += $item['quantity'];
                $summary['subtotal'] += ($item['price'] * $item['quantity']);
            }
            
            return $summary;
            
        } catch (Exception $e) {
            error_log("Get cart summary error: " . $e->getMessage());
            error_log("User ID: " . $userId);
            return ['item_count' => 0, 'subtotal' => 0, 'total_items' => 0, 'items' => []];
        }
    }
}
?>