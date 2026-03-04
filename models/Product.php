<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/Category.php';

class Product {
    private $db;
    private $id;
    private $category_id;
    private $name;
    private $slug;
    private $description;
    private $price;
    private $original_price;
    private $image_url;
    private $is_available;
    private $is_featured;
    private $allergens;
    private $nutritional_info;
    private $preparation_time;
    private $sort_order;
    private $created_at;
    private $updated_at;

    public function __construct($data = []) {
        try {
            $this->db = Database::getInstance();
        } catch (Exception $e) {
            $this->db = null;
            error_log("Product constructor - Database connection failed: " . $e->getMessage());
        }
        
        if ($data) {
            $this->id = $data['id'] ?? null;
            $this->category_id = $data['category_id'] ?? null;
            $this->name = $data['name'] ?? '';
            if (isset($data['slug']) && !empty(trim($data['slug']))) {
                $this->slug = Security::sanitizeInput($data['slug']);
            } else {
                $this->slug = null;
            }
            $this->description = $data['description'] ?? '';
            $this->price = $data['price'] ?? 0;
            $this->original_price = $data['original_price'] ?? null;
            $this->image_url = $data['image_url'] ?? '';
            $this->is_available = isset($data['is_available']) ? (int)$data['is_available'] : 1;
            $this->is_featured = isset($data['is_featured']) ? (int)$data['is_featured'] : 0;
            $this->allergens = isset($data['allergens']) ? (is_array($data['allergens']) ? $data['allergens'] : json_decode($data['allergens'], true)) : [];
            $this->nutritional_info = isset($data['nutritional_info']) ? (is_array($data['nutritional_info']) ? $data['nutritional_info'] : json_decode($data['nutritional_info'], true)) : [];
            $this->preparation_time = $data['preparation_time'] ?? null;
            $this->sort_order = $data['sort_order'] ?? 0;
            $this->created_at = $data['created_at'] ?? null;
            $this->updated_at = $data['updated_at'] ?? null;
        }
    }

    public function getId() { return $this->id; }
    public function getCategoryId() { return $this->category_id; }
    public function getName() { return $this->name; }
    public function getSlug() { return $this->slug; }
    public function getDescription() { return $this->description; }
    public function getPrice() { return $this->price; }
    public function getOriginalPrice() { return $this->original_price; }
    public function getImageUrl() { return $this->image_url; }
    public function isAvailable() { return $this->is_available; }
    public function isFeatured() { return $this->is_featured; }
    public function getAllergens() { return $this->allergens; }
    public function getNutritionalInfo() { return $this->nutritional_info; }
    public function getPreparationTime() { return $this->preparation_time; }
    public function getSortOrder() { return $this->sort_order; }
    public function getCreatedAt() { return $this->created_at; }
    public function getUpdatedAt() { return $this->updated_at; }

    public function setCategoryId($category_id) { 
        $this->category_id = (int)$category_id; 
    }
    public function setName($name) { 
        $this->name = Security::sanitizeInput($name); 
    }
    public function setSlug($slug = null) {
        if ($slug === null || $slug === '') {
            $generatedSlug = $this->generateSlug($this->name);
            $this->slug = !empty($generatedSlug) ? $generatedSlug : 'menu-item-' . time();
        } else {
            $this->slug = Security::sanitizeInput($slug);
        }
    }
    public function generateSlug($text = null) {
        $text = $text ?? $this->name;
        
        if (empty($text)) {
            return 'menu-item-' . time() . '-' . mt_rand(1000, 9999);
        }
        
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
        $text = preg_replace('/\s+/', '-', $text);
        $text = preg_replace('/-+/', '-', $text);
        $slug = trim($text, '-');
        
        if (empty($slug)) {
            return 'menu-item-' . time() . '-' . mt_rand(1000, 9999);
        }
        
        return $slug;
    }
    
    public function ensureUniqueSlug($slug, $excludeId = null) {
        if (empty($slug)) {
            $slug = 'menu-item-' . time() . '-' . mt_rand(1000, 9999);
        }
        
        $db = Database::getInstance();
        $baseSlug = $slug;
        $counter = 1;
        $maxAttempts = 100;
        $attempt = 0;
        
        while ($attempt < $maxAttempts) {
            $sql = "SELECT id FROM " . TABLE_MENU_ITEMS . " WHERE slug = :slug";
            $params = ['slug' => $slug];
            
            if ($excludeId !== null) {
                $sql .= " AND id != :exclude_id";
                $params['exclude_id'] = $excludeId;
            }
            
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            
            if (!$stmt->fetch()) {
                break;
            }
            
            $slug = $baseSlug . '-' . $counter;
            $counter++;
            $attempt++;
        }
        
        if ($attempt >= $maxAttempts) {
            $slug = 'menu-item-' . time() . '-' . mt_rand(1000, 9999);
        }
        
        return $slug;
    }
    public function setDescription($description) { 
        $this->description = Security::sanitizeInput($description); 
    }
    public function setPrice($price) { 
        $this->price = (float)$price; 
    }
    public function setOriginalPrice($original_price) { 
        $this->original_price = $original_price ? (float)$original_price : null; 
    }
    public function setImageUrl($image_url) { 
        $this->image_url = Security::sanitizeInput($image_url); 
    }
    public function setIsAvailable($is_available) { 
        $this->is_available = (int)$is_available; 
    }
    public function setIsFeatured($is_featured) { 
        $this->is_featured = (int)$is_featured; 
    }
    public function setAllergens($allergens) { 
        $this->allergens = is_array($allergens) ? $allergens : []; 
    }
    public function setNutritionalInfo($nutritional_info) { 
        $this->nutritional_info = is_array($nutritional_info) ? $nutritional_info : []; 
    }
    public function setPreparationTime($preparation_time) { 
        $this->preparation_time = $preparation_time ? (int)$preparation_time : null; 
    }
    public function setSortOrder($sort_order) { 
        $this->sort_order = (int)$sort_order; 
    }

    public function toArray() {
        $slug = $this->slug;
        if (empty($slug)) {
            $slug = $this->generateSlug($this->name);
        }
        
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'name' => $this->name,
            'slug' => $slug,
            'description' => $this->description,
            'price' => $this->price,
            'original_price' => $this->original_price,
            'image_url' => $this->image_url,
            'is_available' => $this->is_available,
            'is_featured' => $this->is_featured,
            'allergens' => $this->allergens,
            'nutritional_info' => $this->nutritional_info,
            'preparation_time' => $this->preparation_time,
            'sort_order' => $this->sort_order,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }

    public static function findAll($includeUnavailable = false) {
        try {
            $db = Database::getInstance();
        } catch (Exception $e) {
            error_log("Product::findAll - Database connection failed: " . $e->getMessage());
            return [];
        }
        
        $sql = "SELECT * FROM " . TABLE_MENU_ITEMS;
        if (!$includeUnavailable) {
            $sql .= " WHERE is_available = 1";
        }
        $sql .= " ORDER BY sort_order ASC, name ASC";
        
        $stmt = $db->prepare($sql);
        $stmt->execute();
        
        $products = [];
        while ($data = $stmt->fetch()) {
            $products[] = new self($data);
        }
        return $products;
    }

    public static function findByCategory($category_id) {
        try {
            $db = Database::getInstance();
        } catch (Exception $e) {
            error_log("Product::findByCategory - Database connection failed: " . $e->getMessage());
            return [];
        }
        
        $sql = "SELECT p.* FROM " . TABLE_MENU_ITEMS . " p
                INNER JOIN " . TABLE_CATEGORIES . " c ON p.category_id = c.id
                WHERE p.category_id = :category_id AND p.is_available = 1 AND c.is_active = 1 
                ORDER BY p.sort_order ASC, p.name ASC";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':category_id', $category_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $products = [];
        while ($data = $stmt->fetch()) {
            $products[] = new self($data);
        }
        return $products;
    }

    public static function findAllAvailable() {
        try {
            $db = Database::getInstance();
        } catch (Exception $e) {
            error_log("Product::findAllAvailable - Database connection failed: " . $e->getMessage());
            return [];
        }
        
        $sql = "SELECT p.* FROM " . TABLE_MENU_ITEMS . " p
                INNER JOIN " . TABLE_CATEGORIES . " c ON p.category_id = c.id
                WHERE p.is_available = 1 AND c.is_active = 1 
                ORDER BY p.sort_order ASC, p.name ASC";
        
        $stmt = $db->prepare($sql);
        $stmt->execute();
        
        $products = [];
        while ($data = $stmt->fetch()) {
            $products[] = new self($data);
        }
        return $products;
    }

    public static function findFeatured() {
        try {
            $db = Database::getInstance();
        } catch (Exception $e) {
            error_log("Product::findFeatured - Database connection failed: " . $e->getMessage());
            return [];
        }
        
        $sql = "SELECT p.* FROM " . TABLE_MENU_ITEMS . " p
                INNER JOIN " . TABLE_CATEGORIES . " c ON p.category_id = c.id
                WHERE p.is_featured = 1 AND p.is_available = 1 AND c.is_active = 1 
                ORDER BY p.sort_order ASC, p.name ASC LIMIT 10";
        
        $stmt = $db->prepare($sql);
        $stmt->execute();
        
        $products = [];
        while ($data = $stmt->fetch()) {
            $products[] = new self($data);
        }
        return $products;
    }

    public static function findById($id) {
        try {
            $db = Database::getInstance();
        } catch (Exception $e) {
            error_log("Product::findById - Database connection failed: " . $e->getMessage());
            return null;
        }
        
        $sql = "SELECT * FROM " . TABLE_MENU_ITEMS . " WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    public static function findBySlug($slug) {
        try {
            $db = Database::getInstance();
        } catch (Exception $e) {
            error_log("Product::findBySlug - Database connection failed: " . $e->getMessage());
            return null;
        }
        
        $sql = "SELECT * FROM " . TABLE_MENU_ITEMS . " WHERE slug = :slug LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':slug', $slug);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    public static function findByName($name) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_MENU_ITEMS . " WHERE LOWER(name) = LOWER(:name) LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':name', $name);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    public static function search($query, $category_id = null) {
        $db = Database::getInstance();
        $query = '%' . Security::sanitizeInput($query) . '%';
        
        $sql = "SELECT p.* FROM " . TABLE_MENU_ITEMS . " p
                INNER JOIN " . TABLE_CATEGORIES . " c ON p.category_id = c.id
                WHERE p.is_available = 1 AND c.is_active = 1 AND (p.name LIKE :query OR p.description LIKE :query)";
        $params = [':query' => $query];
        
        if ($category_id) {
            $sql .= " AND p.category_id = :category_id";
            $params[':category_id'] = $category_id;
        }
        
        $sql .= " ORDER BY p.sort_order ASC, p.name ASC";
        
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        
        $products = [];
        while ($data = $stmt->fetch()) {
            $products[] = new self($data);
        }
        return $products;
    }

    public static function findFilteredAvailable($search_query = '', $sort_by = 'name_asc', $per_page = 12, $offset = 0) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_MENU_ITEMS . " WHERE is_available = 1";
        $params = [];
        
        if (!empty($search_query)) {
            $sql .= " AND (name LIKE :search OR description LIKE :search)";
            $params[':search'] = '%' . Security::sanitizeInput($search_query) . '%';
        }
        
        switch ($sort_by) {
            case 'price_low':
                $sql .= " ORDER BY price ASC, name ASC";
                break;
            case 'price_high':
                $sql .= " ORDER BY price DESC, name ASC";
                break;
            case 'name_desc':
                $sql .= " ORDER BY name DESC";
                break;
            case 'name_asc':
            default:
                $sql .= " ORDER BY name ASC";
                break;
        }
        
        $sql .= " LIMIT :limit OFFSET :offset";
        $params[':limit'] = (int)$per_page;
        $params[':offset'] = (int)$offset;
        
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        
        $products = [];
        while ($data = $stmt->fetch()) {
            $products[] = new self($data);
        }
        return $products;
    }

    public static function findFilteredAvailableCount($search_query = '') {
        $db = Database::getInstance();
        
        $sql = "SELECT COUNT(*) as count FROM " . TABLE_MENU_ITEMS . " WHERE is_available = 1";
        $params = [];
        
        if (!empty($search_query)) {
            $sql .= " AND (name LIKE :search OR description LIKE :search)";
            $params[':search'] = '%' . Security::sanitizeInput($search_query) . '%';
        }
        
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    }

    public static function findFilteredByCategory($category_id, $search_query = '', $sort_by = 'name_asc', $per_page = 12, $offset = 0) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_MENU_ITEMS . " 
                WHERE category_id = :category_id AND is_available = 1";
        $params = [':category_id' => $category_id];
        
        if (!empty($search_query)) {
            $sql .= " AND (name LIKE :search OR description LIKE :search)";
            $params[':search'] = '%' . Security::sanitizeInput($search_query) . '%';
        }
        
        switch ($sort_by) {
            case 'price_low':
                $sql .= " ORDER BY price ASC, name ASC";
                break;
            case 'price_high':
                $sql .= " ORDER BY price DESC, name ASC";
                break;
            case 'name_desc':
                $sql .= " ORDER BY name DESC";
                break;
            case 'name_asc':
            default:
                $sql .= " ORDER BY name ASC";
                break;
        }
        
        $sql .= " LIMIT :limit OFFSET :offset";
        $params[':limit'] = (int)$per_page;
        $params[':offset'] = (int)$offset;
        
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        
        $products = [];
        while ($data = $stmt->fetch()) {
            $products[] = new self($data);
        }
        return $products;
    }

    public static function findFilteredByCategoryCount($category_id, $search_query = '') {
        $db = Database::getInstance();
        
        $sql = "SELECT COUNT(*) as count FROM " . TABLE_MENU_ITEMS . " 
                WHERE category_id = :category_id AND is_available = 1";
        $params = [':category_id' => $category_id];
        
        if (!empty($search_query)) {
            $sql .= " AND (name LIKE :search OR description LIKE :search)";
            $params[':search'] = '%' . Security::sanitizeInput($search_query) . '%';
        }
        
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    }

    public function getCategory() {
        if (!$this->db || !$this->category_id) {
            return null;
        }
        
        $sql = "SELECT * FROM " . TABLE_CATEGORIES . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $this->category_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new Category($data) : null;
    }

    public function getDiscountPercentage() {
        if ($this->original_price && $this->original_price > $this->price) {
            return round((($this->original_price - $this->price) / $this->original_price) * 100, 2);
        }
        return 0;
    }

    public function save() {
        $allergens_json = json_encode($this->allergens);
        $nutritional_info_json = json_encode($this->nutritional_info);
        
        if ($this->slug === null || $this->slug === '') {
            $generatedSlug = $this->generateSlug($this->name);
            $this->slug = !empty($generatedSlug) ? $generatedSlug : 'menu-item-' . time();
        }
        $this->slug = $this->ensureUniqueSlug($this->slug, $this->id);
        
        if ($this->id) {
            $sql = "UPDATE " . TABLE_MENU_ITEMS . " SET 
                    category_id = :category_id, name = :name, slug = :slug, description = :description, 
                    price = :price, original_price = :original_price, image_url = :image_url, 
                    is_available = :is_available, is_featured = :is_featured, 
                    allergens = :allergens, nutritional_info = :nutritional_info, 
                    preparation_time = :preparation_time, sort_order = :sort_order, updated_at = NOW() 
                    WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
        } else {
            $sql = "INSERT INTO " . TABLE_MENU_ITEMS . " (category_id, name, slug, description, price, 
                    original_price, image_url, is_available, is_featured, allergens, 
                    nutritional_info, preparation_time, sort_order, created_at, updated_at) 
                    VALUES (:category_id, :name, :slug, :description, :price, :original_price, :image_url, 
                    :is_available, :is_featured, :allergens, :nutritional_info, 
                    :preparation_time, :sort_order, NOW(), NOW())";
            
            $stmt = $this->db->prepare($sql);
        }
        
        $stmt->bindParam(':category_id', $this->category_id, PDO::PARAM_INT);
        $stmt->bindParam(':name', $this->name);
        $stmt->bindParam(':slug', $this->slug);
        $stmt->bindParam(':description', $this->description);
        $stmt->bindParam(':price', $this->price);
        if ($this->original_price !== null) {
            $stmt->bindParam(':original_price', $this->original_price);
        } else {
            $stmt->bindValue(':original_price', null, PDO::PARAM_NULL);
        }
        $stmt->bindParam(':image_url', $this->image_url);
        $stmt->bindParam(':is_available', $this->is_available, PDO::PARAM_INT);
        $stmt->bindParam(':is_featured', $this->is_featured, PDO::PARAM_INT);
        $stmt->bindParam(':allergens', $allergens_json);
        $stmt->bindParam(':nutritional_info', $nutritional_info_json);
        
        if ($this->preparation_time !== null) {
            $stmt->bindParam(':preparation_time', $this->preparation_time, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':preparation_time', null, PDO::PARAM_NULL);
        }
        $stmt->bindParam(':sort_order', $this->sort_order, PDO::PARAM_INT);
        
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
            $sql = "DELETE FROM " . TABLE_MENU_ITEMS . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
            return $stmt->execute();
        }
        return false;
    }

    // Dashboard Statistics Methods
    public static function getMenuStats() {
        $db = Database::getInstance();
        
        $stats = [
            'categories' => ['count' => 0],
            'menuItems' => ['count' => 0],
            'availableItems' => ['count' => 0],
            'outOfStock' => ['count' => 0]
        ];
        
        try {
            // Menu categories count
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM " . TABLE_CATEGORIES . " WHERE is_active = 1");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['categories'] = $result ?: ['count' => 0];
            
            // Total menu items
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM " . TABLE_MENU_ITEMS);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['menuItems'] = $result ?: ['count' => 0];
            
            // Available menu items
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM " . TABLE_MENU_ITEMS . " WHERE is_available = 1");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['availableItems'] = $result ?: ['count' => 0];
            
            // Out of stock items with fallback
            try {
                $stmt = $db->prepare("SELECT COUNT(*) as count FROM " . TABLE_MENU_ITEMS . " WHERE stock_status = :status");
                $stmt->bindValue(':status', STOCK_OUT_OF_STOCK);
                $stmt->execute();
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $stats['outOfStock'] = $result ?: ['count' => 0];
            } catch (Exception $e) {
                $stats['outOfStock'] = ['count' => 0];
            }
            
        } catch (Exception $e) {
            error_log("Menu stats error: " . $e->getMessage());
        }
        
        return $stats;
    }

    public static function getPopularItems($limit = 5) {
        $db = Database::getInstance();
        
        try {
            $stmt = $db->prepare("
                SELECT mi.name, mi.price, COUNT(oi.id) as order_count
                FROM " . TABLE_MENU_ITEMS . " mi
                INNER JOIN " . TABLE_ORDER_ITEMS . " oi ON mi.id = oi.item_id
                GROUP BY mi.id, mi.name, mi.price
                HAVING order_count > 0
                ORDER BY order_count DESC, mi.name ASC
                LIMIT :limit
            ");
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (Exception $e) {
            error_log("Popular items error: " . $e->getMessage());
            return [];
        }
    }
}