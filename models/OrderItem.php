<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/Product.php';

class OrderItem {
    private $db;
    private $id;
    private $order_id;
    private $item_id;
    private $quantity;
    private $unit_price;
    private $total_price;
    private $customizations;
    private $created_at;

    public function __construct($data = []) {
        $this->db = Database::getInstance();
        
        if ($data) {
            $this->id = $data['id'] ?? null;
            $this->order_id = $data['order_id'] ?? null;
            $this->item_id = $data['item_id'] ?? $data['menu_item_id'] ?? null;
            $this->quantity = $data['quantity'] ?? 1;
            $this->unit_price = $data['unit_price'] ?? 0;
            $this->total_price = $data['subtotal'] ?? $data['total_price'] ?? 0;
            $this->customizations = isset($data['customizations']) && $data['customizations'] ? (is_string($data['customizations']) ? json_decode($data['customizations'], true) : $data['customizations']) : [];
            $this->created_at = $data['created_at'] ?? null;
        }
    }

    public function getId() { return $this->id; }
    public function getOrderId() { return $this->order_id; }
    public function getItemId() { return $this->item_id; }
    public function getQuantity() { return $this->quantity; }
    public function getUnitPrice() { 
        if ($this->unit_price > 0) {
            return $this->unit_price;
        }
        $product = $this->getProduct();
        return $product ? $product->getPrice() : 0;
    }
    public function getTotalPrice() { 
        if ($this->total_price > 0) {
            return $this->total_price;
        }
        return $this->quantity * $this->getUnitPrice();
    }
    public function getCustomizations() { return $this->customizations; }
    public function getCreatedAt() { return $this->created_at; }

    public function setOrderId($order_id) { 
        $this->order_id = (int)$order_id; 
    }
    public function setItemId($item_id) { 
        $this->item_id = (int)$item_id; 
    }
    public function setQuantity($quantity) { 
        $this->quantity = (int)$quantity; 
    }
    public function setUnitPrice($unit_price) { 
        $this->unit_price = (float)$unit_price; 
    }
    public function setTotalPrice($total_price) { 
        $this->total_price = (float)$total_price; 
    }
    public function setCustomizations($customizations) { 
        $this->customizations = is_array($customizations) ? $customizations : []; 
    }

    public function toArray() {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'item_id' => $this->item_id,
            'quantity' => $this->quantity,
            'unit_price' => $this->getUnitPrice(),
            'subtotal' => $this->getTotalPrice(),
            'total_price' => $this->getTotalPrice(),
            'customizations' => $this->customizations,
            'created_at' => $this->created_at
        ];
    }

    public static function findByOrder($order_id) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_ORDER_ITEMS . " WHERE order_id = :order_id ORDER BY created_at ASC";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $items = [];
        while ($data = $stmt->fetch()) {
            $items[] = new self($data);
        }
        return $items;
    }

    public static function findById($id) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_ORDER_ITEMS . " WHERE id = :id";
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

    public function getOrder() {
        $sql = "SELECT * FROM " . TABLE_ORDERS . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $this->order_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new Order($data) : null;
    }

    public function getProductName() {
        $product = $this->getProduct();
        return $product ? $product->getName() : 'Unknown Item';
    }

    public function getProductImage() {
        $product = $this->getProduct();
        return $product ? $product->getImageUrl() : '';
    }

    public function getSubtotal() {
        return $this->quantity * $this->getUnitPrice();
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

    public function calculateTotalPrice() {
        return $this->getSubtotal() + $this->getCustomizationPrice();
    }

    public function save() {
        $subtotal = $this->quantity * $this->unit_price;
        
        if ($this->id) {
            $sql = "UPDATE " . TABLE_ORDER_ITEMS . " SET 
                    order_id = :order_id, item_id = :item_id, quantity = :quantity, 
                    unit_price = :unit_price, subtotal = :subtotal
                    WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
        } else {
            $sql = "INSERT INTO " . TABLE_ORDER_ITEMS . " (order_id, item_id, quantity, unit_price, 
                    subtotal, created_at) 
                    VALUES (:order_id, :item_id, :quantity, :unit_price, :subtotal, NOW())";
            
            $stmt = $this->db->prepare($sql);
        }
        
        $stmt->bindParam(':order_id', $this->order_id, PDO::PARAM_INT);
        $stmt->bindParam(':item_id', $this->item_id, PDO::PARAM_INT);
        $stmt->bindParam(':quantity', $this->quantity, PDO::PARAM_INT);
        $stmt->bindParam(':unit_price', $this->unit_price);
        $stmt->bindParam(':subtotal', $subtotal);
        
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
            $sql = "DELETE FROM " . TABLE_ORDER_ITEMS . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
            return $stmt->execute();
        }
        return false;
    }

    public static function deleteByOrder($order_id) {
        $db = Database::getInstance();
        
        $sql = "DELETE FROM " . TABLE_ORDER_ITEMS . " WHERE order_id = :order_id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function validateQuantity() {
        if ($this->quantity <= 0 || $this->quantity > MAX_ORDER_QUANTITY) {
            return false;
        }
        
        $product = $this->getProduct();
        if (!$product || !$product->isAvailable()) {
            return false;
        }
        
        return true;
    }

    public function updateTotalPrice() {
        $this->total_price = $this->calculateTotalPrice();
    }

    public static function getOrderItemsSummary($order_id) {
        $db = Database::getInstance();
        
        $sql = "SELECT 
                    COUNT(*) as item_count,
                    SUM(quantity) as total_quantity,
                    SUM(subtotal) as subtotal
                FROM " . TABLE_ORDER_ITEMS . " 
                WHERE order_id = :order_id";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    public function hasCustomizations() {
        return !empty($this->customizations);
    }

    public function getCustomizationSummary() {
        if (empty($this->customizations)) {
            return '';
        }
        
        $summary = [];
        foreach ($this->customizations as $customization) {
            if (isset($customization['name'])) {
                $summary[] = $customization['name'];
            }
        }
        
        return implode(', ', $summary);
    }

    public function getCustomizationDetails() {
        $details = [];
        
        foreach ($this->customizations as $customization) {
            $detail = $customization['name'] ?? '';
            
            if (isset($customization['options'])) {
                $options = [];
                foreach ($customization['options'] as $option) {
                    $option_text = $option['name'] ?? '';
                    if (isset($option['price']) && $option['price'] > 0) {
                        $option_text .= ' (+' . DEFAULT_CURRENCY . number_format($option['price'], 2) . ')';
                    }
                    $options[] = $option_text;
                }
                $detail .= ': ' . implode(', ', $options);
            } elseif (isset($customization['price']) && $customization['price'] > 0) {
                $detail .= ' (+' . DEFAULT_CURRENCY . number_format($customization['price'], 2) . ')';
            }
            
            $details[] = $detail;
        }
        
        return $details;
    }
}