<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../config/constants.php';

class Delivery {
    private $db;
    private $id;
    private $name;
    private $phone;
    private $email;
    private $is_available;
    private $zone_id;
    private $assigned_orders_today;
    private $completed_orders_today;
    private $created_at;
    private $updated_at;

    public function __construct($data = []) {
        $this->db = Database::getInstance();
        
        if ($data) {
            $this->id = $data['id'] ?? null;
            $this->name = $data['name'] ?? '';
            $this->phone = $data['phone'] ?? '';
            $this->email = $data['email'] ?? '';
            $this->is_available = $data['is_available'] ?? 1;
            $this->zone_id = $data['zone_id'] ?? null;
            $this->assigned_orders_today = $data['assigned_orders_today'] ?? 0;
            $this->completed_orders_today = $data['completed_orders_today'] ?? 0;
            $this->created_at = $data['created_at'] ?? null;
            $this->updated_at = $data['updated_at'] ?? null;
        }
    }

    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getPhone() { return $this->phone; }
    public function getEmail() { return $this->email; }
    public function isAvailable() { return $this->is_available; }
    public function getZoneId() { return $this->zone_id; }
    public function getAssignedOrdersToday() { return $this->assigned_orders_today; }
    public function getCompletedOrdersToday() { return $this->completed_orders_today; }
    public function getCreatedAt() { return $this->created_at; }
    public function getUpdatedAt() { return $this->updated_at; }

    public function setName($name) { 
        $this->name = Security::sanitizeInput($name); 
    }
    public function setPhone($phone) { 
        $this->phone = Security::sanitizeInput($phone); 
    }
    public function setEmail($email) { 
        $this->email = Security::sanitizeInput($email); 
    }
    public function setIsAvailable($is_available) { 
        $this->is_available = (int)$is_available; 
    }
    public function setZoneId($zone_id) { 
        $this->zone_id = $zone_id ? (int)$zone_id : null; 
    }
    public function setAssignedOrdersToday($assigned_orders_today) { 
        $this->assigned_orders_today = (int)$assigned_orders_today; 
    }
    public function setCompletedOrdersToday($completed_orders_today) { 
        $this->completed_orders_today = (int)$completed_orders_today; 
    }

    public function toArray() {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'is_available' => $this->is_available,
            'zone_id' => $this->zone_id,
            'assigned_orders_today' => $this->assigned_orders_today,
            'completed_orders_today' => $this->completed_orders_today,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }

    public static function findAll($available_only = false) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_DELIVERY_STAFF;
        if ($available_only) {
            $sql .= " WHERE is_available = 1";
        }
        $sql .= " ORDER BY name ASC";
        
        $stmt = $db->prepare($sql);
        $stmt->execute();
        
        $staff = [];
        while ($data = $stmt->fetch()) {
            $staff[] = new self($data);
        }
        return $staff;
    }

    public static function findByZone($zone_id) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_DELIVERY_STAFF . " 
                WHERE zone_id = :zone_id AND is_available = 1 
                ORDER BY assigned_orders_today ASC, name ASC";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':zone_id', $zone_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $staff = [];
        while ($data = $stmt->fetch()) {
            $staff[] = new self($data);
        }
        return $staff;
    }

    public static function findById($id) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_DELIVERY_STAFF . " WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    public static function findAvailable($limit = null) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_DELIVERY_STAFF . " 
                WHERE is_available = 1 
                ORDER BY assigned_orders_today ASC, completed_orders_today DESC, name ASC";
        
        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
        }
        
        $stmt = $db->prepare($sql);
        $stmt->execute();
        
        $staff = [];
        while ($data = $stmt->fetch()) {
            $staff[] = new self($data);
        }
        return $staff;
    }

    public function getZone() {
        if (!$this->zone_id) {
            return null;
        }
        
        $sql = "SELECT * FROM " . TABLE_DELIVERY_ZONES . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $this->zone_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new DeliveryZone($data) : null;
    }

    public function getActiveDeliveries() {
        $sql = "SELECT dt.*, o.order_number 
                FROM " . TABLE_DELIVERY_TRACKING . " dt
                JOIN " . TABLE_ORDERS . " o ON dt.order_id = o.id
                WHERE dt.delivery_staff_id = :staff_id 
                AND dt.status IN ('assigned', 'accepted', 'picked_up', 'on_way')
                ORDER BY dt.timestamp DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':staff_id', $this->id, PDO::PARAM_INT);
        $stmt->execute();
        
        $deliveries = [];
        while ($data = $stmt->fetch()) {
            $deliveries[] = $data;
        }
        return $deliveries;
    }

    public function getCompletedOrdersCount($date = null) {
        $date = $date ?: date('Y-m-d');
        
        $sql = "SELECT COUNT(DISTINCT o.id) as count 
                FROM " . TABLE_DELIVERY_TRACKING . " dt
                JOIN " . TABLE_ORDERS . " o ON dt.order_id = o.id
                WHERE dt.delivery_staff_id = :staff_id 
                AND dt.status = 'completed'
                AND DATE(dt.timestamp) = :date";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':staff_id', $this->id, PDO::PARAM_INT);
        $stmt->bindParam(':date', $date);
        $stmt->execute();
        
        $result = $stmt->fetch();
        return (int)$result['count'];
    }

    public function assignOrder($order_id) {
        $this->db->beginTransaction();
        
        try {
            $sql = "INSERT INTO " . TABLE_DELIVERY_TRACKING . " 
                    (order_id, delivery_staff_id, status, timestamp) 
                    VALUES (:order_id, :staff_id, 'assigned', NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
            $stmt->bindParam(':staff_id', $this->id, PDO::PARAM_INT);
            $stmt->execute();
            
            $this->assigned_orders_today++;
            $this->save();
            
            $sql = "UPDATE " . TABLE_ORDERS . " 
                    SET delivery_staff_id = :staff_id, updated_at = NOW() 
                    WHERE id = :order_id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':staff_id', $this->id, PDO::PARAM_INT);
            $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
            $stmt->execute();
            
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Error assigning order: " . $e->getMessage());
            return false;
        }
    }

    public function updateDeliveryStatus($order_id, $status, $location_lat = null, $location_lng = null, $notes = '') {
        $sql = "INSERT INTO " . TABLE_DELIVERY_TRACKING . " 
                (order_id, delivery_staff_id, status, location_lat, location_lng, notes, timestamp) 
                VALUES (:order_id, :staff_id, :status, :location_lat, :location_lng, :notes, NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
        $stmt->bindParam(':staff_id', $this->id, PDO::PARAM_INT);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':location_lat', $location_lat);
        $stmt->bindParam(':location_lng', $location_lng);
        $stmt->bindParam(':notes', $notes);
        
        return $stmt->execute();
    }

    public function completeOrder($order_id) {
        $this->db->beginTransaction();
        
        try {
            $this->updateDeliveryStatus($order_id, 'completed');
            
            $this->completed_orders_today++;
            $this->save();
            
            $sql = "UPDATE " . TABLE_ORDERS . " 
                    SET status = 'delivered', actual_delivery_time = NOW(), updated_at = NOW() 
                    WHERE id = :order_id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
            $stmt->execute();
            
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Error completing order: " . $e->getMessage());
            return false;
        }
    }

    public function save() {
        if ($this->id) {
            $sql = "UPDATE " . TABLE_DELIVERY_STAFF . " SET 
                    name = :name, phone = :phone, email = :email, is_available = :is_available, 
                    zone_id = :zone_id, assigned_orders_today = :assigned_orders_today, 
                    completed_orders_today = :completed_orders_today, updated_at = NOW() 
                    WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
        } else {
            $sql = "INSERT INTO " . TABLE_DELIVERY_STAFF . " (name, phone, email, is_available, 
                    zone_id, assigned_orders_today, completed_orders_today, created_at, updated_at) 
                    VALUES (:name, :phone, :email, :is_available, :zone_id, :assigned_orders_today, 
                    :completed_orders_today, NOW(), NOW())";
            
            $stmt = $this->db->prepare($sql);
        }
        
        $stmt->bindParam(':name', $this->name);
        $stmt->bindParam(':phone', $this->phone);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':is_available', $this->is_available, PDO::PARAM_INT);
        $stmt->bindParam(':zone_id', $this->zone_id, PDO::PARAM_INT);
        $stmt->bindParam(':assigned_orders_today', $this->assigned_orders_today, PDO::PARAM_INT);
        $stmt->bindParam(':completed_orders_today', $this->completed_orders_today, PDO::PARAM_INT);
        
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
            $sql = "DELETE FROM " . TABLE_DELIVERY_STAFF . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
            return $stmt->execute();
        }
        return false;
    }

    public function resetDailyCounters() {
        $this->assigned_orders_today = 0;
        $this->completed_orders_today = 0;
        return $this->save();
    }

    public static function getBestAvailableStaff($zone_id = null) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_DELIVERY_STAFF . " 
                WHERE is_available = 1";
        
        $params = [];
        if ($zone_id) {
            $sql .= " AND zone_id = :zone_id";
            $params[':zone_id'] = $zone_id;
        }
        
        $sql .= " ORDER BY assigned_orders_today ASC, completed_orders_today DESC, name ASC LIMIT 1";
        
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    public function getPerformanceStats($start_date = null, $end_date = null) {
        $start_date = $start_date ?: date('Y-m-01');
        $end_date = $end_date ?: date('Y-m-t');
        
        $sql = "SELECT 
                    COUNT(DISTINCT o.id) as total_deliveries,
                    AVG(DATEDIFF(dt.timestamp, o.created_at)) as avg_delivery_time,
                    COUNT(DISTINCT DATE(dt.timestamp)) as working_days
                FROM " . TABLE_DELIVERY_TRACKING . " dt
                JOIN " . TABLE_ORDERS . " o ON dt.order_id = o.id
                WHERE dt.delivery_staff_id = :staff_id 
                AND dt.status = 'completed'
                AND DATE(dt.timestamp) BETWEEN :start_date AND :end_date";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':staff_id', $this->id, PDO::PARAM_INT);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    // Dashboard Delivery Statistics Methods
    public static function getDeliveryStats() {
        $db = Database::getInstance();
        
        $stats = [
            'deliveryStaff' => ['count' => 0]
        ];
        
        try {
            // Available delivery staff with fallback
            try {
                $stmt = $db->prepare("SELECT COUNT(*) as count FROM " . TABLE_DELIVERY_STAFF . " WHERE status = :status");
                $stmt->bindValue(':status', DELIVERY_AVAILABLE);
                $stmt->execute();
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $stats['deliveryStaff'] = $result ?: ['count' => 0];
            } catch (Exception $e) {
                // Fallback to is_available column if status doesn't exist
                try {
                    $stmt = $db->prepare("SELECT COUNT(*) as count FROM " . TABLE_DELIVERY_STAFF . " WHERE is_available = 1");
                    $stmt->execute();
                    $result = $stmt->fetch(PDO::FETCH_ASSOC);
                    $stats['deliveryStaff'] = $result ?: ['count' => 0];
                } catch (Exception $e2) {
                    $stats['deliveryStaff'] = ['count' => 0];
                }
            }
            
        } catch (Exception $e) {
            error_log("Delivery stats error: " . $e->getMessage());
        }
        
        return $stats;
    }
}

class DeliveryZone {
    private $db;
    private $id;
    private $name;
    private $description;
    private $delivery_charge;
    private $estimated_time;
    private $area_coverage;
    private $is_active;
    private $created_at;
    private $updated_at;

    public function __construct($data = []) {
        $this->db = Database::getInstance();
        
        if ($data) {
            $this->id = $data['id'] ?? null;
            $this->name = $data['name'] ?? '';
            $this->description = $data['description'] ?? '';
            $this->delivery_charge = $data['delivery_charge'] ?? 0;
            $this->estimated_time = $data['estimated_time'] ?? 30;
            $this->area_coverage = $data['area_coverage'] ?? '';
            $this->is_active = $data['is_active'] ?? 1;
            $this->created_at = $data['created_at'] ?? null;
            $this->updated_at = $data['updated_at'] ?? null;
        }
    }

    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getDescription() { return $this->description; }
    public function getDeliveryCharge() { return $this->delivery_charge; }
    public function getEstimatedTime() { return $this->estimated_time; }
    public function getAreaCoverage() { return $this->area_coverage; }
    public function isActive() { return $this->is_active; }
    public function getCreatedAt() { return $this->created_at; }
    public function getUpdatedAt() { return $this->updated_at; }

    public static function findAll() {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_DELIVERY_ZONES . " 
                WHERE is_active = 1 ORDER BY name ASC";
        
        $stmt = $db->prepare($sql);
        $stmt->execute();
        
        $zones = [];
        while ($data = $stmt->fetch()) {
            $zones[] = new self($data);
        }
        return $zones;
    }

    public function getStaffCount() {
        $sql = "SELECT COUNT(*) as count FROM " . TABLE_DELIVERY_STAFF . " 
                WHERE zone_id = :zone_id AND is_available = 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':zone_id', $this->id, PDO::PARAM_INT);
        $stmt->execute();
        
        $result = $stmt->fetch();
        return (int)$result['count'];
    }
}