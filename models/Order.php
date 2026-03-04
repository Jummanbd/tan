<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/OrderItem.php';

class Order {
    private $db;
    private $id;
    private $order_number;
    private $user_id;
    private $order_type;
    private $subtotal;
    private $discount_amount;
    private $delivery_fee;
    private $tax_amount;
    private $total_amount;
    private $order_status;
    private $payment_status;
    private $payment_method;
    private $delivery_address_id;
    private $estimated_delivery_time;
    private $actual_delivery_time;
    private $special_instructions;
    private $delivery_partner_id;
    private $delivery_staff_id;
    private $created_at;
    private $updated_at;

    public function __construct($data = []) {
        $this->db = Database::getInstance();
        
        if ($data) {
            $this->id = $data['id'] ?? null;
            $this->order_number = $data['order_number'] ?? '';
            $this->user_id = $data['user_id'] ?? null;
            $this->order_type = $data['order_type'] ?? ORDER_TYPE_DELIVERY;
            $this->subtotal = $data['subtotal'] ?? 0;
            $this->discount_amount = $data['discount_amount'] ?? 0;
            $this->delivery_fee = $data['delivery_fee'] ?? 0;
            $this->tax_amount = $data['tax_amount'] ?? 0;
            $this->total_amount = $data['total_amount'] ?? 0;
            $this->order_status = $data['status'] ?? ORDER_PENDING;
            $this->payment_status = $data['payment_status'] ?? PAYMENT_PENDING;
            $this->payment_method = $data['payment_method'] ?? PAYMENT_COD;
            $this->delivery_address_id = $data['delivery_address_id'] ?? null;
            $this->estimated_delivery_time = $data['estimated_delivery_time'] ?? null;
            $this->actual_delivery_time = $data['actual_delivery_time'] ?? null;
            $this->special_instructions = $data['special_instructions'] ?? '';
            $this->delivery_partner_id = $data['delivery_partner_id'] ?? null;
            $this->delivery_staff_id = $data['delivery_staff_id'] ?? null;
            $this->created_at = $data['created_at'] ?? null;
            $this->updated_at = $data['updated_at'] ?? null;
        }
    }

    public function getId() { return $this->id; }
    public function getOrderNumber() { return $this->order_number; }
    public function getUserId() { return $this->user_id; }
    public function getOrderType() { return $this->order_type; }
    public function getSubtotal() { return $this->subtotal; }
    public function getDiscountAmount() { return $this->discount_amount; }
    public function getDeliveryFee() { return $this->delivery_fee; }
    public function getTaxAmount() { return $this->tax_amount; }
    public function getTotalAmount() { return $this->total_amount; }
    public function getOrderStatus() { return $this->order_status; }
    public function getPaymentStatus() { return $this->payment_status; }
    public function getPaymentMethod() { return $this->payment_method; }
    public function getDeliveryAddressId() { return $this->delivery_address_id; }
    public function getEstimatedDeliveryTime() { return $this->estimated_delivery_time; }
    public function getActualDeliveryTime() { return $this->actual_delivery_time; }
    public function getSpecialInstructions() { return $this->special_instructions; }
    public function getDeliveryPartnerId() { return $this->delivery_partner_id; }
    public function getDeliveryStaffId() { return $this->delivery_staff_id; }
    public function getCreatedAt() { return $this->created_at; }
    public function getUpdatedAt() { return $this->updated_at; }

    public function setUserId($user_id) { 
        $this->user_id = (int)$user_id; 
    }
    public function setOrderType($order_type) { 
        $this->order_type = $order_type; 
    }
    public function setSubtotal($subtotal) { 
        $this->subtotal = (float)$subtotal; 
    }
    public function setDiscountAmount($discount_amount) { 
        $this->discount_amount = (float)$discount_amount; 
    }
    public function setDeliveryFee($delivery_fee) { 
        $this->delivery_fee = (float)$delivery_fee; 
    }
    public function setTaxAmount($tax_amount) { 
        $this->tax_amount = (float)$tax_amount; 
    }
    public function setTotalAmount($total_amount) { 
        $this->total_amount = (float)$total_amount; 
    }
    public function setOrderStatus($order_status) { 
        $this->order_status = $order_status; 
    }
    public function setPaymentStatus($payment_status) { 
        $this->payment_status = $payment_status; 
    }
    public function setPaymentMethod($payment_method) { 
        $this->payment_method = $payment_method; 
    }
    public function setDeliveryAddressId($delivery_address_id) { 
        $this->delivery_address_id = (int)$delivery_address_id; 
    }
    public function setEstimatedDeliveryTime($estimated_delivery_time) { 
        $this->estimated_delivery_time = $estimated_delivery_time; 
    }
    public function setActualDeliveryTime($actual_delivery_time) { 
        $this->actual_delivery_time = $actual_delivery_time; 
    }
    public function setSpecialInstructions($special_instructions) { 
        $this->special_instructions = Security::sanitizeInput($special_instructions); 
    }
    public function setDeliveryPartnerId($delivery_partner_id) { 
        $this->delivery_partner_id = $delivery_partner_id ? (int)$delivery_partner_id : null; 
    }
    public function setDeliveryStaffId($delivery_staff_id) { 
        $this->delivery_staff_id = $delivery_staff_id ? (int)$delivery_staff_id : null; 
    }

    public function toArray() {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'user_id' => $this->user_id,
            'order_type' => $this->order_type,
            'subtotal' => $this->subtotal,
            'discount_amount' => $this->discount_amount,
            'delivery_fee' => $this->delivery_fee,
            'tax_amount' => $this->tax_amount,
            'total_amount' => $this->total_amount,
            'status' => $this->order_status,
            'payment_status' => $this->payment_status,
            'payment_method' => $this->payment_method,
            'delivery_address_id' => $this->delivery_address_id,
            'estimated_delivery_time' => $this->estimated_delivery_time,
            'actual_delivery_time' => $this->actual_delivery_time,
            'special_instructions' => $this->special_instructions,
            'delivery_partner_id' => $this->delivery_partner_id,
            'delivery_staff_id' => $this->delivery_staff_id,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }

    public static function findByUser($user_id, $limit = null) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_ORDERS . " WHERE user_id = :user_id ORDER BY created_at DESC";
        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
        }
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $orders = [];
        while ($data = $stmt->fetch()) {
            $orders[] = new self($data);
        }
        return $orders;
    }

    public static function findByStatus($status, $limit = null) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_ORDERS . " WHERE status = :status ORDER BY created_at DESC";
        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
        }
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':status', $status);
        $stmt->execute();
        
        $orders = [];
        while ($data = $stmt->fetch()) {
            $orders[] = new self($data);
        }
        return $orders;
    }

    public static function findByOrderNumber($order_number) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_ORDERS . " WHERE order_number = :order_number";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':order_number', $order_number);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    public static function findById($id) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_ORDERS . " WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    public function generateOrderNumber() {
        $this->order_number = 'ORD' . date('Y') . strtoupper(substr(md5(uniqid()), 0, 8));
    }

    public function getUser() {
        $sql = "SELECT * FROM " . TABLE_USERS . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $this->user_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new User($data) : null;
    }

    public function getItems() {
        $sql = "SELECT * FROM " . TABLE_ORDER_ITEMS . " WHERE order_id = :order_id ORDER BY created_at ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':order_id', $this->id, PDO::PARAM_INT);
        $stmt->execute();
        
        $items = [];
        while ($data = $stmt->fetch()) {
            $items[] = new OrderItem($data);
        }
        return $items;
    }

    public function getDeliveryStaff() {
        if (!$this->delivery_staff_id) {
            return null;
        }
        
        $sql = "SELECT * FROM " . TABLE_DELIVERY_STAFF . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $this->delivery_staff_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new Delivery($data) : null;
    }

    public function isPending() {
        return $this->order_status === ORDER_PENDING;
    }

    public function isConfirmed() {
        return $this->order_status === ORDER_CONFIRMED;
    }

    public function isPreparing() {
        return $this->order_status === ORDER_PREPARING;
    }

    public function isReady() {
        return $this->order_status === ORDER_READY;
    }

    public function isOutForDelivery() {
        return $this->order_status === ORDER_OUT_FOR_DELIVERY;
    }

    public function isDelivered() {
        return $this->order_status === ORDER_DELIVERED;
    }

    public function isCancelled() {
        return $this->order_status === ORDER_CANCELLED;
    }

    public function isPaymentPending() {
        return $this->payment_status === PAYMENT_PENDING;
    }

    public function isPaid() {
        return $this->payment_status === PAYMENT_PAID;
    }

    public function isPaymentFailed() {
        return $this->payment_status === PAYMENT_FAILED;
    }

    public function canBeCancelled() {
        return in_array($this->order_status, [ORDER_PENDING, ORDER_CONFIRMED]);
    }

    public function canAssignDelivery() {
        return in_array($this->order_status, [ORDER_CONFIRMED, ORDER_PREPARING, ORDER_READY]);
    }

    public function updateStatus($new_status, $admin_id = null, $notes = '') {
        $old_status = $this->order_status;
        $this->order_status = $new_status;
        
        $this->db->beginTransaction();
        
        try {
            $sql = "UPDATE " . TABLE_ORDERS . " SET status = :status, updated_at = NOW() WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':status', $new_status);
            $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
            $stmt->execute();
            
            try {
                $sql = "INSERT INTO " . TABLE_ORDER_STATUS_HISTORY . " (order_id, old_status, new_status, notes, changed_by_admin_id, changed_at) 
                        VALUES (:order_id, :old_status, :new_status, :notes, :admin_id, NOW())";
                $stmt = $this->db->prepare($sql);
                $stmt->bindParam(':order_id', $this->id, PDO::PARAM_INT);
                $stmt->bindParam(':old_status', $old_status);
                $stmt->bindParam(':new_status', $new_status);
                $stmt->bindParam(':notes', $notes);
                $stmt->bindParam(':admin_id', $admin_id, PDO::PARAM_INT);
                $stmt->execute();
            } catch (Exception $e) {
                error_log("Order status history insert failed (table may not exist): " . $e->getMessage());
            }
            
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Error updating order status: " . $e->getMessage());
            return false;
        }
    }

    public function save() {
        if ($this->id) {
            $sql = "UPDATE " . TABLE_ORDERS . " SET 
                    status = :status, payment_status = :payment_status, 
                    payment_method = :payment_method, delivery_address_id = :delivery_address_id, 
                    estimated_delivery_time = :estimated_delivery_time, actual_delivery_time = :actual_delivery_time, 
                    special_instructions = :special_instructions, delivery_partner_id = :delivery_partner_id, 
                    delivery_staff_id = :delivery_staff_id, updated_at = NOW() 
                    WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
        } else {
            if (!$this->order_number) {
                $this->generateOrderNumber();
            }
            
            $sql = "INSERT INTO " . TABLE_ORDERS . " (order_number, user_id, order_type, subtotal, discount_amount, 
                    delivery_fee, tax_amount, total_amount, status, payment_status, payment_method, 
                    delivery_address_id, estimated_delivery_time, actual_delivery_time, special_instructions, 
                    delivery_partner_id, delivery_staff_id, created_at, updated_at) 
                    VALUES (:order_number, :user_id, :order_type, :subtotal, :discount_amount, :delivery_fee, :tax_amount, 
                    :total_amount, :status, :payment_status, :payment_method, :delivery_address_id, 
                    :estimated_delivery_time, :actual_delivery_time, :special_instructions, :delivery_partner_id, 
                    :delivery_staff_id, NOW(), NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':order_number', $this->order_number);
        }
        
        $stmt->bindParam(':user_id', $this->user_id, PDO::PARAM_INT);
        $stmt->bindParam(':order_type', $this->order_type);
        $stmt->bindParam(':subtotal', $this->subtotal);
        $stmt->bindParam(':discount_amount', $this->discount_amount);
        $stmt->bindParam(':delivery_fee', $this->delivery_fee);
        $stmt->bindParam(':tax_amount', $this->tax_amount);
        $stmt->bindParam(':total_amount', $this->total_amount);
        $stmt->bindParam(':status', $this->order_status);
        $stmt->bindParam(':payment_status', $this->payment_status);
        $stmt->bindParam(':payment_method', $this->payment_method);
        $stmt->bindParam(':delivery_address_id', $this->delivery_address_id, PDO::PARAM_INT);
        $stmt->bindParam(':estimated_delivery_time', $this->estimated_delivery_time);
        $stmt->bindParam(':actual_delivery_time', $this->actual_delivery_time);
        $stmt->bindParam(':special_instructions', $this->special_instructions);
        $stmt->bindParam(':delivery_partner_id', $this->delivery_partner_id, PDO::PARAM_INT);
        $stmt->bindParam(':delivery_staff_id', $this->delivery_staff_id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            if (!$this->id) {
                $this->id = $this->db->lastInsertId();
            }
            return true;
        }
        return false;
    }

    public static function getOrderStats($start_date = null, $end_date = null) {
        $db = Database::getInstance();
        
        $sql = "SELECT 
                    COUNT(*) as total_orders,
                    SUM(total_amount) as total_revenue,
                    AVG(total_amount) as avg_order_value,
                    COUNT(CASE WHEN status = 'delivered' THEN 1 END) as delivered_orders,
                    COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_orders,
                    COUNT(CASE WHEN payment_status = 'paid' THEN 1 END) as paid_orders
                FROM " . TABLE_ORDERS;
        
        $params = [];
        if ($start_date) {
            $sql .= " WHERE created_at >= :start_date";
            $params[':start_date'] = $start_date;
            
            if ($end_date) {
                $sql .= " AND created_at <= :end_date";
                $params[':end_date'] = $end_date;
            }
        }
        
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        
        return $stmt->fetch();
    }

    // Dashboard Order Statistics Methods
    public static function getTodayStats() {
        $db = Database::getInstance();
        
        $stats = [
            'todayOrders' => ['count' => 0],
            'todayRevenue' => ['revenue' => 0],
            'activeDeliveries' => ['count' => 0]
        ];
        
        try {
            // Today's orders
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM " . TABLE_ORDERS . " WHERE DATE(created_at) = CURDATE()");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['todayOrders'] = $result ?: ['count' => 0];
            
            // Today's revenue
            $stmt = $db->prepare("SELECT COALESCE(SUM(total_amount), 0) as revenue FROM " . TABLE_ORDERS . " WHERE DATE(created_at) = CURDATE()");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['todayRevenue'] = $result ?: ['revenue' => 0];
            
            // Active deliveries
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM " . TABLE_ORDERS . " WHERE status = :status");
            $stmt->bindValue(':status', ORDER_OUT_FOR_DELIVERY);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['activeDeliveries'] = $result ?: ['count' => 0];
            
        } catch (Exception $e) {
            error_log("Today order stats error: " . $e->getMessage());
        }
        
        return $stats;
    }

    public static function getRecentOrders($limit = 5) {
        $db = Database::getInstance();
        
        try {
            $stmt = $db->prepare("
                SELECT o.id, o.order_number, o.total_amount, o.status, o.created_at,
                       u.name as customer_name, u.phone as customer_phone
                FROM " . TABLE_ORDERS . " o
                LEFT JOIN " . TABLE_USERS . " u ON o.user_id = u.id
                ORDER BY o.created_at DESC
                LIMIT :limit
            ");
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (Exception $e) {
            error_log("Recent orders error: " . $e->getMessage());
            return [];
        }
    }

    public static function getWeeklyRevenue() {
        $db = Database::getInstance();
        
        try {
            $stmt = $db->prepare("
                SELECT DATE(created_at) as date, SUM(total_amount) as revenue
                FROM " . TABLE_ORDERS . " 
                WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                GROUP BY DATE(created_at)
                ORDER BY date ASC
            ");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (Exception $e) {
            error_log("Weekly revenue error: " . $e->getMessage());
            return [];
        }
    }
}