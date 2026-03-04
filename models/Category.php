<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../config/constants.php';

class Category {
    private $db;
    private $id;
    private $name;
    private $slug;
    private $parent_id;
    private $sort_order;
    private $is_active;
    private $icon;
    private $image_url;
    private $created_at;
    private $updated_at;

    public function __construct($data = []) {
        try {
            $this->db = Database::getInstance();
        } catch (Exception $e) {
            $this->db = null;
            error_log("Category constructor - Database connection failed: " . $e->getMessage());
        }
        
        if ($data) {
            $this->id = $data['id'] ?? null;
            $this->name = $data['name'] ?? '';
            $this->parent_id = isset($data['parent_id']) && $data['parent_id'] !== '' ? (int)$data['parent_id'] : null;
            $this->sort_order = $data['sort_order'] ?? 0;
            $this->is_active = isset($data['is_active']) ? (int)$data['is_active'] : 1;
            $this->icon = $data['icon'] ?? null;
            $this->image_url = $data['image_url'] ?? null;
            $this->created_at = $data['created_at'] ?? null;
            $this->updated_at = $data['updated_at'] ?? null;
            
            if (isset($data['slug']) && !empty(trim($data['slug']))) {
                $this->slug = Security::sanitizeInput($data['slug']);
            } else {
                $this->slug = null;
            }
        }
    }

    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getSlug() { return $this->slug; }
    public function getParentId() { return $this->parent_id; }
    public function getSortOrder() { return $this->sort_order; }
    public function isActive() { return $this->is_active; }
    public function getIcon() { return $this->icon; }
    public function getImageUrl() { return $this->image_url; }
    public function getCreatedAt() { return $this->created_at; }
    public function getUpdatedAt() { return $this->updated_at; }

    public function setName($name) { 
        $this->name = Security::sanitizeInput($name); 
    }
    public function setParentId($parent_id) {
        $this->parent_id = $parent_id !== '' ? (int)$parent_id : null;
    }
    public function setSlug($slug = null) {
        if ($slug === null || $slug === '') {
            $generatedSlug = $this->generateSlug($this->name);
            $this->slug = !empty($generatedSlug) ? $generatedSlug : 'category-' . time();
        } else {
            $this->slug = Security::sanitizeInput($slug);
        }
    }
    public function generateSlug($text = null) {
        $text = $text ?? $this->name;
        
        if (empty($text)) {
            return 'category-' . time() . '-' . mt_rand(1000, 9999);
        }
        
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
        $text = preg_replace('/\s+/', '-', $text);
        $text = preg_replace('/-+/', '-', $text);
        $slug = trim($text, '-');
        
        if (empty($slug)) {
            return 'category-' . time() . '-' . mt_rand(1000, 9999);
        }
        
        return $slug;
    }
    
    public function ensureUniqueSlug($slug, $excludeId = null) {
        // Ensure slug is never empty
        if (empty($slug)) {
            $slug = 'category-' . time() . '-' . mt_rand(1000, 9999);
        }
        
        $db = Database::getInstance();
        $baseSlug = $slug;
        $counter = 1;
        
        // Maximum 100 attempts to find a unique slug
        $maxAttempts = 100;
        $attempt = 0;
        
        while ($attempt < $maxAttempts) {
            $sql = "SELECT id FROM " . TABLE_CATEGORIES . " WHERE slug = :slug";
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
        
        // If we still haven't found a unique slug after max attempts, generate a completely new one
        if ($attempt >= $maxAttempts) {
            $slug = 'category-' . time() . '-' . mt_rand(1000, 9999);
        }
        
        return $slug;
    }
    public function setSortOrder($sort_order) { 
        $this->sort_order = (int)$sort_order; 
    }
    public function setIsActive($is_active) { 
        $this->is_active = (int)$is_active; 
    }
    public function setImageUrl($image_url) { 
        $this->image_url = !empty($image_url) ? Security::sanitizeInput($image_url) : null; 
    }

    public function toArray() {
        $slug = $this->slug;
        if (empty($slug)) {
            $slug = $this->generateSlug($this->name);
        }
        
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $slug,
            'parent_id' => $this->parent_id,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
            'icon' => $this->icon,
            'image_url' => $this->image_url,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }

    public static function findAll($include_inactive = false) {
        try {
            $db = Database::getInstance();
        } catch (Exception $e) {
            error_log("Category::findAll - Database connection failed: " . $e->getMessage());
            return [];
        }
        
        $sql = "SELECT * FROM " . TABLE_CATEGORIES;
        if (!$include_inactive) {
            $sql .= " WHERE is_active = 1";
        }
        $sql .= " ORDER BY sort_order ASC, name ASC";
        
        $stmt = $db->prepare($sql);
        $stmt->execute();
        
        $categories = [];
        while ($data = $stmt->fetch()) {
            $categories[] = new self($data);
        }
        return $categories;
    }

    public static function findMainCategories($includeInactive = false) {
        try {
            $db = Database::getInstance();
        } catch (Exception $e) {
            error_log("Category::findMainCategories - Database connection failed: " . $e->getMessage());
            return [];
        }
        
        $sql = "SELECT * FROM " . TABLE_CATEGORIES . " 
                WHERE (parent_id IS NULL OR parent_id = 0 OR parent_id = '')";
        
        if (!$includeInactive) {
            $sql .= " AND is_active = 1";
        }
        
        $sql .= " ORDER BY sort_order ASC, name ASC";
        
        $stmt = $db->prepare($sql);
        $stmt->execute();
        
        $categories = [];
        while ($data = $stmt->fetch()) {
            $categories[] = new self($data);
        }
        
        if (empty($categories)) {
            $sql = "SELECT * FROM " . TABLE_CATEGORIES;
            if (!$includeInactive) {
                $sql .= " WHERE is_active = 1";
            }
            $sql .= " ORDER BY sort_order ASC, name ASC";
            
            $stmt = $db->prepare($sql);
            $stmt->execute();
            
            while ($data = $stmt->fetch()) {
                $categories[] = new self($data);
            }
        }
        
        return $categories;
    }

    public static function findByParent($parent_id) {
        try {
            $db = Database::getInstance();
        } catch (Exception $e) {
            error_log("Category::findByParent - Database connection failed: " . $e->getMessage());
            return [];
        }
        
        $sql = "SELECT * FROM " . TABLE_CATEGORIES . " 
                WHERE parent_id = :parent_id 
                ORDER BY sort_order ASC, name ASC";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':parent_id', $parent_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $categories = [];
        while ($data = $stmt->fetch()) {
            $categories[] = new self($data);
        }
        return $categories;
    }

    public static function findById($id) {
        try {
            $db = Database::getInstance();
        } catch (Exception $e) {
            error_log("Category::findById - Database connection failed: " . $e->getMessage());
            return null;
        }
        
        $sql = "SELECT * FROM " . TABLE_CATEGORIES . " WHERE id = :id";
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
            error_log("Category::findBySlug - Database connection failed: " . $e->getMessage());
            return null;
        }
        
        $sql = "SELECT * FROM " . TABLE_CATEGORIES . " WHERE slug = :slug";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':slug', $slug, PDO::PARAM_STR);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    public static function findBySlugOrId($identifier) {
        if (is_numeric($identifier)) {
            return self::findById((int)$identifier);
        }
        return self::findBySlug($identifier);
    }

    public function getSubcategories() {
        if (!$this->id) {
            return [];
        }
        
        return self::findByParent($this->id);
    }

    public function getAllSubcategories() {
        if (!$this->id) {
            return [];
        }
        
        try {
            $db = Database::getInstance();
        } catch (Exception $e) {
            error_log("getAllSubcategories - Database connection failed: " . $e->getMessage());
            return [];
        }
        
        $sql = "SELECT * FROM " . TABLE_CATEGORIES . " 
                WHERE parent_id = :parent_id 
                ORDER BY sort_order ASC, name ASC";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':parent_id', $this->id, PDO::PARAM_INT);
        $stmt->execute();
        
        $categories = [];
        while ($data = $stmt->fetch()) {
            $categories[] = new self($data);
        }
        
        return $categories;
    }

    public function getProducts() {
        if (!$this->db || !$this->id) {
            return [];
        }
        
        $sql = "SELECT * FROM " . TABLE_MENU_ITEMS . " 
                WHERE category_id = :category_id AND is_available = 1 
                ORDER BY sort_order ASC, name ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':category_id', $this->id, PDO::PARAM_INT);
        $stmt->execute();
        
        $products = [];
        while ($data = $stmt->fetch()) {
            $products[] = new Product($data);
        }
        return $products;
    }

    public function getAllProducts() {
        if (!$this->db || !$this->id) {
            return [];
        }
        
        $sql = "SELECT * FROM " . TABLE_MENU_ITEMS . " 
                WHERE category_id = :category_id AND is_available = 1 
                ORDER BY sort_order ASC, name ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':category_id', $this->id, PDO::PARAM_INT);
        $stmt->execute();
        
        $products = [];
        while ($data = $stmt->fetch()) {
            $products[] = new Product($data);
        }
        return $products;
    }

    public function isMainCategory() {
        return ($this->parent_id === null || $this->parent_id === 0);
    }

    public function getProductCount() {
        if (!$this->db || !$this->id) {
            return 0;
        }
        
        $sql = "SELECT COUNT(*) as count FROM " . TABLE_MENU_ITEMS . " 
                WHERE category_id = :category_id AND is_available = 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':category_id', $this->id, PDO::PARAM_INT);
        $stmt->execute();
        
        $result = $stmt->fetch();
        return (int)$result['count'];
    }

    public function getTotalProductCount() {
        return $this->getProductCount();
    }

    public static function findByName($name, $excludeId = null) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_CATEGORIES . " WHERE LOWER(name) = LOWER(:name)";
        $params = ['name' => $name];
        
        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = (int)$excludeId;
        }
        
        $sql .= " LIMIT 1";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }
    
    public static function nameExists($name, $excludeId = null) {
        return self::findByName($name, $excludeId) !== null;
    }
    
    public function save() {
        try {
            if (empty($this->name)) {
                error_log("Category save failed: Name is required");
                return ['success' => false, 'error' => 'Category name is required'];
            }
            
            // Check for duplicate category name (only for new categories or when name changes)
            $existingCategory = self::findByName($this->name, $this->id);
            if ($existingCategory !== null) {
                error_log("Category save failed: Category with name '{$this->name}' already exists");
                return ['success' => false, 'error' => 'A category with this name already exists. Please use a different name.'];
            }
            
            // Ensure slug is never empty - generate one if needed
            $generatedSlug = $this->generateSlug($this->name);
            if (empty($this->slug) && empty($generatedSlug)) {
                $this->slug = 'category-' . time() . '-' . mt_rand(1000, 9999);
            } elseif (empty($this->slug)) {
                $this->slug = $generatedSlug;
            }
            
            // Ensure slug is unique
            $this->slug = $this->ensureUniqueSlug($this->slug, $this->id);
            
            if ($this->id) {
                $sql = "UPDATE " . TABLE_CATEGORIES . " SET 
                        name = :name, slug = :slug, 
                        sort_order = :sort_order, is_active = :is_active, 
                        updated_at = NOW() WHERE id = :id";
                
                $stmt = $this->db->prepare($sql);
                $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
            } else {
                $sql = "INSERT INTO " . TABLE_CATEGORIES . " (name, slug, 
                        sort_order, is_active, created_at, updated_at) 
                        VALUES (:name, :slug, 
                        :sort_order, :is_active, NOW(), NOW())";
                
                $stmt = $this->db->prepare($sql);
            }
            
            $stmt->bindParam(':name', $this->name);
            $stmt->bindParam(':slug', $this->slug);
            
            $stmt->bindParam(':sort_order', $this->sort_order, PDO::PARAM_INT);
            $stmt->bindParam(':is_active', $this->is_active, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                if (!$this->id) {
                    $this->id = $this->db->lastInsertId();
                }
                return ['success' => true, 'message' => 'Category saved successfully'];
            }
            return ['success' => false, 'error' => 'Failed to save category'];
        } catch (Exception $e) {
            error_log("Category save error: " . $e->getMessage());
            return ['success' => false, 'error' => 'An error occurred while saving the category'];
        }
    }

    public function delete() {
        if ($this->id) {
            $sql = "DELETE FROM " . TABLE_CATEGORIES . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
            return $stmt->execute();
        }
        return false;
    }

    public static function getHierarchy() {
        return self::findMainCategories();
    }

    // Dashboard Statistics Methods
    public static function getCategoryStats() {
        $db = Database::getInstance();
        
        $stats = [
            'totalCategories' => 0,
            'activeCategories' => 0,
            'categoriesWithProducts' => 0
        ];
        
        try {
            // Total categories
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM " . TABLE_CATEGORIES);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['totalCategories'] = (int)($result['count'] ?? 0);
            
            // Active categories
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM " . TABLE_CATEGORIES . " WHERE is_active = 1");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['activeCategories'] = (int)($result['count'] ?? 0);
            
            // Categories with products
            $stmt = $db->prepare("
                SELECT COUNT(DISTINCT c.id) as count 
                FROM " . TABLE_CATEGORIES . " c 
                INNER JOIN " . TABLE_MENU_ITEMS . " p ON c.id = p.category_id 
                WHERE c.is_active = 1 AND p.is_available = 1
            ");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['categoriesWithProducts'] = (int)($result['count'] ?? 0);
            
        } catch (Exception $e) {
            error_log("Category stats error: " . $e->getMessage());
        }
        
        return $stats;
    }

    public static function getCategoryHierarchy() {
        return self::findMainCategories();
    }

    public function getFilteredProducts($search_query = '', $sort_by = 'name_asc', $per_page = 12, $offset = 0) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM " . TABLE_MENU_ITEMS . " 
                WHERE category_id = :category_id AND is_available = 1";
        $params = ['category_id' => $this->id];
        
        if (!empty($search_query)) {
            $sql .= " AND (name LIKE :search OR description LIKE :search)";
            $params['search'] = '%' . Security::sanitizeInput($search_query) . '%';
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
        
        $sql .= " LIMIT :per_page OFFSET :offset";
        $params['per_page'] = (int)$per_page;
        $params['offset'] = (int)$offset;
        
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $value) {
            if (in_array($key, ['per_page', 'offset'])) {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value);
            }
        }
        $stmt->execute();
        
        $products = [];
        while ($data = $stmt->fetch()) {
            $products[] = new Product($data);
        }
        return $products;
    }

    public function getFilteredProductsCount($search_query = '') {
        $db = Database::getInstance();
        
        $sql = "SELECT COUNT(*) as count FROM " . TABLE_MENU_ITEMS . " 
                WHERE category_id = :category_id AND is_available = 1";
        $params = ['category_id' => $this->id];
        
        if (!empty($search_query)) {
            $sql .= " AND (name LIKE :search OR description LIKE :search)";
            $params['search'] = '%' . Security::sanitizeInput($search_query) . '%';
        }
        
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        
        $result = $stmt->fetch();
        return $result['count'] ?? 0;
    }
}