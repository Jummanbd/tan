<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../config/constants.php';

class UserAddress {
    private $db;
    private $id;
    private $user_id;
    private $address_type;
    private $address_line1;
    private $address_line2;
    private $city;
    private $state;
    private $postal_code;
    private $country;
    private $latitude;
    private $longitude;
    private $delivery_instructions;
    private $is_default;
    private $created_at;
    private $updated_at;

    public function __construct($data = []) {
        $this->db = Database::getInstance();
        
        if ($data) {
            $this->id = $data['id'] ?? null;
            $this->user_id = $data['user_id'] ?? null;
            $this->address_type = $data['address_type'] ?? 'home';
            $this->address_line1 = $data['address_line1'] ?? '';
            $this->address_line2 = $data['address_line2'] ?? null;
            $this->city = $data['city'] ?? '';
            $this->state = $data['state'] ?? '';
            $this->postal_code = $data['postal_code'] ?? '';
            $this->country = $data['country'] ?? 'India';
            $this->latitude = $data['latitude'] ?? null;
            $this->longitude = $data['longitude'] ?? null;
            $this->delivery_instructions = $data['delivery_instructions'] ?? null;
            $this->is_default = $data['is_default'] ?? 0;
            $this->created_at = $data['created_at'] ?? null;
            $this->updated_at = $data['updated_at'] ?? null;
        }
    }

    public function getId() { return $this->id; }
    public function getUserId() { return $this->user_id; }
    public function getAddressType() { return $this->address_type; }
    public function getAddressLine1() { return $this->address_line1; }
    public function getAddressLine2() { return $this->address_line2; }
    public function getCity() { return $this->city; }
    public function getState() { return $this->state; }
    public function getPostalCode() { return $this->postal_code; }
    public function getCountry() { return $this->country; }
    public function getLatitude() { return $this->latitude; }
    public function getLongitude() { return $this->longitude; }
    public function getDeliveryInstructions() { return $this->delivery_instructions; }
    public function getIsDefault() { return $this->is_default; }
    public function getCreatedAt() { return $this->created_at; }
    public function getUpdatedAt() { return $this->updated_at; }

    public function setUserId($user_id) { 
        $this->user_id = (int)$user_id; 
    }
    public function setAddressType($address_type) { 
        $this->address_type = $address_type; 
    }
    public function setAddressLine1($address_line1) { 
        $this->address_line1 = Security::sanitizeInput($address_line1); 
    }
    public function setAddressLine2($address_line2) { 
        $this->address_line2 = Security::sanitizeInput($address_line2); 
    }
    public function setCity($city) { 
        $this->city = Security::sanitizeInput($city); 
    }
    public function setState($state) { 
        $this->state = Security::sanitizeInput($state); 
    }
    public function setPostalCode($postal_code) { 
        $this->postal_code = Security::sanitizeInput($postal_code); 
    }
    public function setLatitude($latitude) { 
        $this->latitude = $latitude ? (float)$latitude : null; 
    }
    public function setLongitude($longitude) { 
        $this->longitude = $longitude ? (float)$longitude : null; 
    }
    public function setCountry($country) { 
        $this->country = Security::sanitizeInput($country); 
    }
    public function setDeliveryInstructions($delivery_instructions) { 
        $this->delivery_instructions = Security::sanitizeInput($delivery_instructions); 
    }
    public function setIsDefault($is_default) { 
        $this->is_default = (int)$is_default; 
    }

    public function toArray() {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'address_type' => $this->address_type,
            'address_line1' => $this->address_line1,
            'address_line2' => $this->address_line2,
            'city' => $this->city,
            'state' => $this->state,
            'postal_code' => $this->postal_code,
            'country' => $this->country,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'delivery_instructions' => $this->delivery_instructions,
            'is_default' => $this->is_default,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }

    public function getFullAddress() {
        $parts = [$this->address_line1];
        if ($this->address_line2) {
            $parts[] = $this->address_line2;
        }
        $parts[] = $this->city;
        $parts[] = $this->state;
        $parts[] = $this->postal_code;
        return implode(', ', $parts);
    }

    public static function findByUser($user_id) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_ADDRESSES . " WHERE user_id = :user_id ORDER BY is_default DESC, created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $addresses = [];
        while ($data = $stmt->fetch()) {
            $addresses[] = new self($data);
        }
        return $addresses;
    }

    public static function findDefault($user_id) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_ADDRESSES . " WHERE user_id = :user_id AND is_default = 1 LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    public static function findById($id) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_ADDRESSES . " WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetch();
return $data ? new self($data) : null;
    }
    
    public static function findByIdAndUser($id, $user_id) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_ADDRESSES . " WHERE id = :id AND user_id = :user_id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }
    
    public function save() {
        if ($this->id) {
            return $this->update();
        } else {
            return $this->insert();
        }
    }

    private function columnExists($table, $column) {
        try {
            $stmt = $this->db->query("SHOW COLUMNS FROM $table LIKE '$column'");
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    public function insert() {
        try {
            $this->db->beginTransaction();
            
            if ($this->is_default) {
                $unsetDefaultSql = "UPDATE " . TABLE_ADDRESSES . " SET is_default = 0 WHERE user_id = :user_id";
                $unsetDefaultStmt = $this->db->prepare($unsetDefaultSql);
                $unsetDefaultStmt->bindParam(':user_id', $this->user_id, PDO::PARAM_INT);
                $unsetDefaultStmt->execute();
            }
            
            $hasDeliveryInstructions = $this->columnExists(TABLE_ADDRESSES, 'delivery_instructions');
            
            if ($hasDeliveryInstructions) {
                $sql = "INSERT INTO " . TABLE_ADDRESSES . " (
                    user_id, address_type, address_line1, address_line2, city, state, 
                    postal_code, country, latitude, longitude, delivery_instructions, is_default, 
                    created_at, updated_at
                ) VALUES (
                    :user_id, :address_type, :address_line1, :address_line2, :city, :state, 
                    :postal_code, :country, :latitude, :longitude, :delivery_instructions, :is_default, 
                    NOW(), NOW()
                )";
            } else {
                $sql = "INSERT INTO " . TABLE_ADDRESSES . " (
                    user_id, address_type, address_line1, address_line2, city, state, 
                    postal_code, country, latitude, longitude, is_default, 
                    created_at, updated_at
                ) VALUES (
                    :user_id, :address_type, :address_line1, :address_line2, :city, :state, 
                    :postal_code, :country, :latitude, :longitude, :is_default, 
                    NOW(), NOW()
                )";
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':user_id', $this->user_id, PDO::PARAM_INT);
            $stmt->bindParam(':address_type', $this->address_type);
            $stmt->bindParam(':address_line1', $this->address_line1);
            $stmt->bindParam(':address_line2', $this->address_line2);
            $stmt->bindParam(':city', $this->city);
            $stmt->bindParam(':state', $this->state);
            $stmt->bindParam(':postal_code', $this->postal_code);
            $stmt->bindParam(':country', $this->country);
            $stmt->bindParam(':latitude', $this->latitude);
            $stmt->bindParam(':longitude', $this->longitude);
            if ($hasDeliveryInstructions) {
                $stmt->bindParam(':delivery_instructions', $this->delivery_instructions);
            }
            $stmt->bindParam(':is_default', $this->is_default, PDO::PARAM_INT);
            
            $result = $stmt->execute();
            
            if ($result) {
                $this->id = $this->db->lastInsertId();
                $this->db->commit();
                return true;
            }
            
            $this->db->rollBack();
            return false;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Insert address error: " . $e->getMessage() . " | SQL: " . $sql . " | Trace: " . $e->getTraceAsString());
            throw $e;
        }
    }

    public function update() {
        try {
            $this->db->beginTransaction();
            
            if ($this->is_default) {
                $unsetDefaultSql = "UPDATE " . TABLE_ADDRESSES . " SET is_default = 0 WHERE user_id = :user_id AND id != :id";
                $unsetDefaultStmt = $this->db->prepare($unsetDefaultSql);
                $unsetDefaultStmt->bindParam(':user_id', $this->user_id, PDO::PARAM_INT);
                $unsetDefaultStmt->bindParam(':id', $this->id, PDO::PARAM_INT);
                $unsetDefaultStmt->execute();
            }
            
            $hasDeliveryInstructions = $this->columnExists(TABLE_ADDRESSES, 'delivery_instructions');
            
            if ($hasDeliveryInstructions) {
                $sql = "UPDATE " . TABLE_ADDRESSES . " SET 
                    address_type = :address_type, address_line1 = :address_line1, address_line2 = :address_line2, 
                    city = :city, state = :state, postal_code = :postal_code, latitude = :latitude, 
                    longitude = :longitude, delivery_instructions = :delivery_instructions, is_default = :is_default, 
                    updated_at = NOW()
                WHERE id = :id AND user_id = :user_id";
            } else {
                $sql = "UPDATE " . TABLE_ADDRESSES . " SET 
                    address_type = :address_type, address_line1 = :address_line1, address_line2 = :address_line2, 
                    city = :city, state = :state, postal_code = :postal_code, latitude = :latitude, 
                    longitude = :longitude, is_default = :is_default, 
                    updated_at = NOW()
                WHERE id = :id AND user_id = :user_id";
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':address_type', $this->address_type);
            $stmt->bindParam(':address_line1', $this->address_line1);
            $stmt->bindParam(':address_line2', $this->address_line2);
            $stmt->bindParam(':city', $this->city);
            $stmt->bindParam(':state', $this->state);
            $stmt->bindParam(':postal_code', $this->postal_code);
            $stmt->bindParam(':country', $this->country);
            $stmt->bindParam(':latitude', $this->latitude);
            $stmt->bindParam(':longitude', $this->longitude);
            if ($hasDeliveryInstructions) {
                $stmt->bindParam(':delivery_instructions', $this->delivery_instructions);
            }
            $stmt->bindParam(':is_default', $this->is_default, PDO::PARAM_INT);
            $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $this->user_id, PDO::PARAM_INT);
            
            $result = $stmt->execute();
            
            if ($result) {
                $this->db->commit();
                return true;
            }
            
            $this->db->rollBack();
            return false;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Update address error: " . $e->getMessage());
            return false;
        }
    }

    public function delete() {
        if ($this->id) {
            try {
                $sql = "DELETE FROM " . TABLE_ADDRESSES . " WHERE id = :id AND user_id = :user_id";
                $stmt = $this->db->prepare($sql);
                $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
                $stmt->bindParam(':user_id', $this->user_id, PDO::PARAM_INT);
                return $stmt->execute();
            } catch (Exception $e) {
                error_log("Delete address error: " . $e->getMessage());
                return false;
            }
        }
        return false;
    }
}
?>