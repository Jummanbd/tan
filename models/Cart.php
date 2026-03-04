<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/Product.php';

class Cart {
    private $db;
    private $id;
    private $user_id;
    private $item_id;
    private $quantity;
    private $customizations;
    private $created_at;
    private $updated_at;

    public function __construct($data = []) {
        $this->db = Database::getInstance();
        
        if ($data) {
            $this->id = $data['id'] ?? null;
            $this->user_id = $data['user_id'] ?? null;
            $this->item_id = $data['item_id'] ?? $data['menu_item_id'] ?? null;
            $this->quantity = $data['quantity'] ?? 1;
            $this->customizations = isset($data['customizations']) && $data['customizations'] ? json_decode($data['customizations'], true) : [];
            $this->created_at = $data['created_at'] ?? null;
            $this->updated_at = $data['updated_at'] ?? null;
        }
    }

    public function getId() { return $this->id; }
    public function getUserId() { return $this->user_id; }
    public function getItemId() { return $this->item_id; }
    public function getQuantity() { return $this->quantity; }
    public function getCustomizations() { return $this->customizations; }
    public function getCreatedAt() { return $this->created_at; }
    public function getUpdatedAt() { return $this->updated_at; }

    public function setUserId($user_id) { 
        $this->user_id = (int)$user_id; 
    }
    public function setItemId($item_id) { 
        $this->item_id = (int)$item_id; 
    }
    public function setQuantity($quantity) { 
        $this->quantity = (int)$quantity; 
    }
    public function setCustomizations($customizations) { 
        $this->customizations = is_array($customizations) ? $customizations : []; 
    }

    public function toArray() {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'item_id' => $this->item_id,
            'quantity' => $this->quantity,
            'customizations' => $this->customizations,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }

    public static function findByUser($user_id) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_CART_ITEMS . " WHERE user_id = :user_id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $cartItems = [];
        while ($data = $stmt->fetch()) {
            $cartItems[] = new self($data);
        }
        return $cartItems;
    }

    public static function findByUserAndItem($user_id, $item_id) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_CART_ITEMS . " 
                WHERE user_id = :user_id AND item_id = :item_id";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':item_id', $item_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    public static function findById($id) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_CART_ITEMS . " WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    public function getProduct() {
        $sql = "SELECT * FROM " . TABLE_MENU_ITEMS . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $this->item_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new Product($data) : null;
    }

    public function getUser() {
        $sql = "SELECT * FROM " . TABLE_USERS . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $this->user_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new User($data) : null;
    }

    public function getSubtotal() {
        $product = $this->getProduct();
        if ($product) {
            return $this->quantity * $product->getPrice();
        }
        return 0;
    }

    public function getCustomizationPrice() {
        $price = 0;
        if (!empty($this->customizations)) {
            foreach ($this->customizations as $customization) {
                if (isset($customization['price'])) {
                    $price += (float)$customization['price'];
                }
            }
        }
        return $price * $this->quantity;
    }

    public function getTotal() {
        return $this->getSubtotal() + $this->getCustomizationPrice();
    }

    public function addItem($user_id, $item_id, $quantity = 1, $customizations = []) {
        $existingItem = self::findByUserAndItem($user_id, $item_id);
        
        if ($existingItem) {
            $existingItem->quantity += $quantity;
            return $existingItem->save();
        } else {
            $this->user_id = $user_id;
            $this->item_id = $item_id;
            $this->quantity = $quantity;
            $this->customizations = $customizations;
            return $this->save();
        }
    }

    public function updateQuantity($quantity) {
        if ($quantity <= 0) {
            return $this->delete();
        }
        
        if ($quantity > MAX_ORDER_QUANTITY) {
            return false;
        }
        
        $this->quantity = $quantity;
        return $this->save();
    }

    public function updateCustomizations($customizations) {
        $this->customizations = $customizations;
        return $this->save();
    }

    public function save() {
        $customizations_json = json_encode($this->customizations);
        
        if ($this->id) {
            $sql = "UPDATE " . TABLE_CART_ITEMS . " SET 
                    user_id = :user_id, item_id = :item_id, quantity = :quantity, 
                    customizations = :customizations, updated_at = NOW() 
                    WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
        } else {
            $sql = "INSERT INTO " . TABLE_CART_ITEMS . " (user_id, item_id, quantity, 
                    customizations, created_at, updated_at) 
                    VALUES (:user_id, :item_id, :quantity, :customizations, NOW(), NOW())";
            
            $stmt = $this->db->prepare($sql);
        }
        
        $stmt->bindParam(':user_id', $this->user_id, PDO::PARAM_INT);
        $stmt->bindParam(':item_id', $this->item_id, PDO::PARAM_INT);
        $stmt->bindParam(':quantity', $this->quantity, PDO::PARAM_INT);
        $stmt->bindParam(':customizations', $customizations_json);
        
        if ($stmt->execute()) {
            if (!$this->id) {
                $this->id = $this->db->lastInsertId();
            }
            return true;
        }
        return false;
    }

    public function delete() {
        if ($this->id) {
            $sql = "DELETE FROM " . TABLE_CART_ITEMS . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
            return $stmt->execute();
        }
        return false;
    }

    public static function clearCart($user_id) {
        $db = Database::getInstance();
        
        $sql = "DELETE FROM " . TABLE_CART_ITEMS . " WHERE user_id = :user_id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public static function getCartSummary($user_id) {
        $db = Database::getInstance();
        
        $sql = "SELECT 
                    COUNT(*) as item_count,
                    SUM(ci.quantity) as total_quantity,
                    SUM(ci.quantity * mi.price) as subtotal
                FROM " . TABLE_CART_ITEMS . " ci
                JOIN " . TABLE_MENU_ITEMS . " mi ON ci.item_id = mi.id
                WHERE ci.user_id = :user_id AND mi.is_available = 1";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    public static function getCartTotal($user_id) {
        $summary = self::getCartSummary($user_id);
        return $summary ? (float)$summary['subtotal'] : 0;
    }

    public static function getCartItemCount($user_id) {
        $summary = self::getCartSummary($user_id);
        return $summary ? (int)$summary['item_count'] : 0;
    }

    public static function getCartQuantity($user_id) {
        $summary = self::getCartSummary($user_id);
        return $summary ? (int)$summary['total_quantity'] : 0;
    }

    public static function validateCartItems($user_id) {
        $cartItems = self::findByUser($user_id);
        $invalidItems = [];
        
        foreach ($cartItems as $cartItem) {
            $product = $cartItem->getProduct();
            
            if (!$product || !$product->isAvailable()) {
                $invalidItems[] = $cartItem->getId();
            }
        }
        
        if (!empty($invalidItems)) {
            $db = Database::getInstance();
            $placeholders = str_repeat('?,', count($invalidItems) - 1) . '?';
            
            $sql = "DELETE FROM " . TABLE_CART_ITEMS . " WHERE id IN ($placeholders)";
            $stmt = $db->prepare($sql);
            $stmt->execute($invalidItems);
        }
        
        return count($invalidItems);
    }

    public static function moveToOrderItems($user_id, $order_id) {
        $cartItems = self::findByUser($user_id);
        $orderItems = [];
        
        foreach ($cartItems as $cartItem) {
            $product = $cartItem->getProduct();
            
            if ($product && $product->isAvailable()) {
                $orderItem = new OrderItem();
                $orderItem->setOrderId($order_id);
                $orderItem = new OrderItem([
                    'order_id' => $order_id,
                    'item_id' => $cartItem->getItemId(),
                    'quantity' => $cartItem->getQuantity(),
                    'unit_price' => $product->getPrice(),
                    'total_price' => $cartItem->getTotal(),
                    'customizations' => $cartItem->getCustomizations()
                ]);
                
                if ($orderItem->save()) {
                    $orderItems[] = $orderItem;
                }
            }
        }
        
        return $orderItems;
    }
}