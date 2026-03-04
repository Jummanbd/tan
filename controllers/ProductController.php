<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../config/constants.php';

class ProductController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function index() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        try {
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? PAGINATION_DEFAULT);
            $category_id = (int)($_GET['category_id'] ?? 0);
            $search = Security::sanitizeInput($_GET['search'] ?? '');
            $is_featured = isset($_GET['featured']) ? (int)$_GET['featured'] : null;
            $is_available = isset($_GET['available']) ? (int)$_GET['available'] : 1;
            
            if ($limit > PAGINATION_MAX) {
                $limit = PAGINATION_MAX;
            }
            
            $offset = ($page - 1) * $limit;
            
            $sql = "SELECT * FROM " . TABLE_MENU_ITEMS . " WHERE 1=1";
            $params = [];
            
            if ($is_available !== null) {
                $sql .= " AND is_available = :is_available";
                $params[':is_available'] = $is_available;
            }
            
            if ($category_id > 0) {
                $sql .= " AND category_id = :category_id";
                $params[':category_id'] = $category_id;
            }
            
            if (!empty($search)) {
                $sql .= " AND (name LIKE :search OR description LIKE :search)";
                $searchParam = '%' . $search . '%';
                $params[':search'] = $searchParam;
            }
            
            if ($is_featured !== null) {
                $sql .= " AND is_featured = :is_featured";
                $params[':is_featured'] = $is_featured;
            }
            
            $sql .= " ORDER BY sort_order ASC, name ASC LIMIT :limit OFFSET :offset";
            
            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $products = [];
            while ($data = $stmt->fetch()) {
                $product = new Product($data);
                $productData = $product->toArray();
                
                if ($productData['allergens'] && is_string($productData['allergens'])) {
                    $productData['allergens'] = json_decode($productData['allergens'], true);
                }
                
                if ($productData['nutritional_info'] && is_string($productData['nutritional_info'])) {
                    $productData['nutritional_info'] = json_decode($productData['nutritional_info'], true);
                }
                
                $productData['discount_percentage'] = $product->getDiscountPercentage();
                
                $products[] = $productData;
            }
            
            $countSql = str_replace("SELECT *", "SELECT COUNT(*)", $sql);
            $countSql = preg_replace('/LIMIT.*$/', '', $countSql);
            
            $countStmt = $this->db->prepare($countSql);
            foreach ($params as $key => $value) {
                $countStmt->bindValue($key, $value);
            }
            $countStmt->execute();
            $totalProducts = $countStmt->fetchColumn();
            
            $totalPages = ceil($totalProducts / $limit);
            
            echo json_encode([
                'success' => true,
                'data' => $products,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => $totalPages,
                    'total_products' => $totalProducts,
                    'per_page' => $limit
                ]
            ]);
            
        } catch (Exception $e) {
            error_log("Get products error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch products']);
        }
    }
    
    public function show($id) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        try {
            $id = (int)$id;
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid product ID']);
                return;
            }
            
            $product = Product::findById($id);
            
            if (!$product) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Product not found']);
                return;
            }
            
            $productData = $product->toArray();
            
            if ($productData['allergens'] && is_string($productData['allergens'])) {
                $productData['allergens'] = json_decode($productData['allergens'], true);
            }
            
            if ($productData['nutritional_info'] && is_string($productData['nutritional_info'])) {
                $productData['nutritional_info'] = json_decode($productData['nutritional_info'], true);
            }
            
            $productData['discount_percentage'] = $product->getDiscountPercentage();
            $productData['category'] = $product->getCategory() ? $product->getCategory()->toArray() : null;
            
            echo json_encode([
                'success' => true,
                'data' => $productData
            ]);
            
        } catch (Exception $e) {
            error_log("Get product error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch product']);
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
        
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                return;
            }
            
            $category_id = (int)($input['category_id'] ?? 0);
            $name = Security::sanitizeInput($input['name'] ?? '');
            $description = Security::sanitizeInput($input['description'] ?? '');
            $price = (float)($input['price'] ?? 0);
            $original_price = isset($input['original_price']) ? (float)$input['original_price'] : null;
            $image_url = Security::sanitizeInput($input['image_url'] ?? '');
            $is_available = (int)($input['is_available'] ?? 1);
            $is_featured = (int)($input['is_featured'] ?? 0);
            $allergens = $input['allergens'] ?? [];
            $nutritional_info = $input['nutritional_info'] ?? [];
            $preparation_time = isset($input['preparation_time']) ? (int)$input['preparation_time'] : null;
            $sort_order = (int)($input['sort_order'] ?? 0);
            
            $validation_errors = [];
            
            if ($category_id <= 0) {
                $validation_errors['category_id'] = 'Category is required';
            }
            
            if (empty($name)) {
                $validation_errors['name'] = VALIDATION_REQUIRED;
            } elseif (strlen($name) > 255) {
                $validation_errors['name'] = 'Name cannot exceed 255 characters';
            }
            
            if ($price <= 0) {
                $validation_errors['price'] = 'Price must be greater than 0';
            }
            
            if ($original_price !== null && $original_price <= 0) {
                $validation_errors['original_price'] = 'Original price must be greater than 0';
            }
            
            if ($preparation_time !== null && $preparation_time <= 0) {
                $validation_errors['preparation_time'] = 'Preparation time must be greater than 0';
            }
            
            if (!empty($validation_errors)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'errors' => $validation_errors]);
                return;
            }
            
            $category = Category::findById($category_id);
            if (!$category) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Category not found']);
                return;
            }
            
            $product = new Product();
            $product->setCategoryId($category_id);
            $product->setName($name);
            $product->setDescription($description);
            $product->setPrice($price);
            $product->setOriginalPrice($original_price);
            $product->setImageUrl($image_url);
            $product->setIsAvailable($is_available);
            $product->setIsFeatured($is_featured);
            $product->setAllergens($allergens);
            $product->setNutritionalInfo($nutritional_info);
            $product->setPreparationTime($preparation_time);
            $product->setSortOrder($sort_order);
            
            if ($product->save()) {
                http_response_code(201);
                $productData = $product->toArray();
                $productData['discount_percentage'] = $product->getDiscountPercentage();
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Product created successfully',
                    'data' => $productData
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to create product']);
            }
            
        } catch (Exception $e) {
            error_log("Create product error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to create product']);
        }
    }
    
    public function update($id) {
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
        
        try {
            $id = (int)$id;
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid product ID']);
                return;
            }
            
            $product = Product::findById($id);
            if (!$product) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Product not found']);
                return;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                return;
            }
            
            $category_id = (int)($input['category_id'] ?? $product->getCategoryId());
            $name = Security::sanitizeInput($input['name'] ?? $product->getName());
            $description = Security::sanitizeInput($input['description'] ?? $product->getDescription());
            $price = (float)($input['price'] ?? $product->getPrice());
            $original_price = isset($input['original_price']) ? (float)$input['original_price'] : $product->getOriginalPrice();
            $image_url = Security::sanitizeInput($input['image_url'] ?? $product->getImageUrl());
            $is_available = (int)($input['is_available'] ?? $product->isAvailable());
            $is_featured = (int)($input['is_featured'] ?? $product->isFeatured());
            $allergens = $input['allergens'] ?? $product->getAllergens();
            $nutritional_info = $input['nutritional_info'] ?? $product->getNutritionalInfo();
            $preparation_time = isset($input['preparation_time']) ? (int)$input['preparation_time'] : $product->getPreparationTime();
            $sort_order = (int)($input['sort_order'] ?? $product->getSortOrder());
            
            $validation_errors = [];
            
            if ($category_id <= 0) {
                $validation_errors['category_id'] = 'Category is required';
            }
            
            if (empty($name)) {
                $validation_errors['name'] = VALIDATION_REQUIRED;
            } elseif (strlen($name) > 255) {
                $validation_errors['name'] = 'Name cannot exceed 255 characters';
            }
            
            if ($price <= 0) {
                $validation_errors['price'] = 'Price must be greater than 0';
            }
            
            if ($original_price !== null && $original_price <= 0) {
                $validation_errors['original_price'] = 'Original price must be greater than 0';
            }
            
            if ($preparation_time !== null && $preparation_time <= 0) {
                $validation_errors['preparation_time'] = 'Preparation time must be greater than 0';
            }
            
            if (!empty($validation_errors)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'errors' => $validation_errors]);
                return;
            }
            
            if ($category_id != $product->getCategoryId()) {
                $category = Category::findById($category_id);
                if (!$category) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Category not found']);
                    return;
                }
            }
            
            $product->setCategoryId($category_id);
            $product->setName($name);
            $product->setDescription($description);
            $product->setPrice($price);
            $product->setOriginalPrice($original_price);
            $product->setImageUrl($image_url);
            $product->setIsAvailable($is_available);
            $product->setIsFeatured($is_featured);
            $product->setAllergens($allergens);
            $product->setNutritionalInfo($nutritional_info);
            $product->setPreparationTime($preparation_time);
            $product->setSortOrder($sort_order);
            
            if ($product->save()) {
                $productData = $product->toArray();
                $productData['discount_percentage'] = $product->getDiscountPercentage();
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Product updated successfully',
                    'data' => $productData
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update product']);
            }
            
        } catch (Exception $e) {
            error_log("Update product error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to update product']);
        }
    }
    
    public function destroy($id) {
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
        
        try {
            $id = (int)$id;
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid product ID']);
                return;
            }
            
            $product = Product::findById($id);
            if (!$product) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Product not found']);
                return;
            }
            
            if ($product->delete()) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Product deleted successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to delete product']);
            }
            
        } catch (Exception $e) {
            error_log("Delete product error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to delete product']);
        }
    }
    
    public function featured() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        try {
            $limit = (int)($_GET['limit'] ?? 10);
            
            if ($limit > 50) {
                $limit = 50;
            }
            
            $products = Product::findFeatured();
            
            $productData = [];
            foreach ($products as $product) {
                $data = $product->toArray();
                $data['discount_percentage'] = $product->getDiscountPercentage();
                $productData[] = $data;
            }
            
            echo json_encode([
                'success' => true,
                'data' => array_slice($productData, 0, $limit)
            ]);
            
        } catch (Exception $e) {
            error_log("Get featured products error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch featured products']);
        }
    }
    
    public function search() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        try {
            $query = Security::sanitizeInput($_GET['q'] ?? '');
            $category_id = (int)($_GET['category_id'] ?? 0);
            $limit = (int)($_GET['limit'] ?? 20);
            
            if (empty($query)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Search query is required']);
                return;
            }
            
            if ($limit > 50) {
                $limit = 50;
            }
            
            $products = Product::search($query, $category_id > 0 ? $category_id : null);
            
            $productData = [];
            foreach ($products as $product) {
                $data = $product->toArray();
                $data['discount_percentage'] = $product->getDiscountPercentage();
                $productData[] = $data;
            }
            
            echo json_encode([
                'success' => true,
                'data' => array_slice($productData, 0, $limit),
                'query' => $query,
                'total_results' => count($productData)
            ]);
            
        } catch (Exception $e) {
            error_log("Search products error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to search products']);
        }
    }
    
    public function menu() {
        // Start session if not started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        try {
            // Initialize Auth
            require_once __DIR__ . '/../core/Auth.php';
            $auth = new Auth();
            
            // Initialize variables that the view expects
            $databaseError = false;
            $categories = [];
            $subcategories = [];
            $menuItems = [];
            $selectedCategory = 0;
            
            // Get selected category from URL parameter
            if (isset($_GET['category'])) {
                $selectedCategory = Security::sanitizeInput($_GET['category']);
                if ($selectedCategory === 'snake') {
                    $selectedCategory = 'snake';
                } else {
                    $selectedCategory = (int)$selectedCategory;
                }
            }
            
            // Get categories and organize hierarchy
            try {
                $allCategories = Category::findAll(true); // Get active categories
                
                // Separate main categories and subcategories
                $mainCategories = [];
                foreach ($allCategories as $category) {
                    if ($category->getParentId() && $category->getParentId() > 0) {
                        // This is a subcategory
                        $parentId = $category->getParentId();
                        if (!isset($subcategories[$parentId])) {
                            $subcategories[$parentId] = [];
                        }
                        $subcategories[$parentId][] = $category->toArray();
                    } else {
                        // This is a main category
                        $mainCategories[] = $category;
                    }
                }
                
                // Convert main categories to arrays
                $categories = array_map(function($cat) { return $cat->toArray(); }, $mainCategories);
                
            } catch (Exception $e) {
                error_log("Categories error: " . $e->getMessage());
                $databaseError = true;
            }
            
            // Get menu items based on selected category
            try {
                if ($selectedCategory === 0) {
                    // Get all available items with category info
                    $products = Product::findAllAvailable();
                    $menuItems = [];
                    
                    foreach ($products as $product) {
                        $itemData = $product->toArray();
                        $itemData['discount_percentage'] = $product->getDiscountPercentage();
                        
                        // Get category information
                        $category = Category::findById($product->getCategoryId());
                        if ($category) {
                            $itemData['category_name'] = $category->getName();
                            $itemData['parent_category_name'] = null;
                            if ($category->getParentId()) {
                                $parentCategory = Category::findById($category->getParentId());
                                $itemData['parent_category_name'] = $parentCategory ? $parentCategory->getName() : null;
                            }
                        } else {
                            $itemData['category_name'] = 'Uncategorized';
                            $itemData['parent_category_name'] = null;
                        }
                        
                        $menuItems[] = $itemData;
                    }
                    
                } elseif ($selectedCategory === 'snake') {
                    // Special handling for snake category
                    $stmt = $this->db->prepare("SELECT * FROM " . TABLE_MENU_ITEMS . " WHERE is_available = 1 AND (name LIKE '%snake%' OR description LIKE '%snake%') ORDER BY sort_order ASC, name ASC");
                    $stmt->execute();
                    $items = $stmt->fetchAll();
                    
                    $menuItems = [];
                    foreach ($items as $item) {
                        $product = new Product($item);
                        $itemData = $product->toArray();
                        $itemData['discount_percentage'] = $product->getDiscountPercentage();
                        $itemData['parent_category_name'] = null;
                        $itemData['category_name'] = 'Snake';
                        $menuItems[] = $itemData;
                    }
                    
                } else {
                    // Get items for specific category
                    $category = Category::findById($selectedCategory);
                    if ($category) {
                        $products = Product::findByCategory($selectedCategory);
                        $menuItems = [];
                        
                        foreach ($products as $product) {
                            $itemData = $product->toArray();
                            $itemData['discount_percentage'] = $product->getDiscountPercentage();
                            $itemData['category_name'] = $category->getName();
                            $itemData['parent_category_name'] = null;
                            if ($category->getParentId()) {
                                $parentCategory = Category::findById($category->getParentId());
                                $itemData['parent_category_name'] = $parentCategory ? $parentCategory->getName() : null;
                            }
                            $menuItems[] = $itemData;
                        }
                    } else {
                        $menuItems = [];
                    }
                }
                
            } catch (Exception $e) {
                error_log("Menu items error: " . $e->getMessage());
                $databaseError = true;
                $menuItems = [];
            }
            
            // Include the view with all variables properly set
            include __DIR__ . '/../views/user/menu.php';
            
        } catch (Exception $e) {
            error_log("Menu controller error: " . $e->getMessage());
            
            // Fallback: Initialize variables with safe defaults
            $databaseError = true;
            $categories = [];
            $subcategories = [];
            $menuItems = [];
            $selectedCategory = 0;
            
            // Create minimal auth object to prevent errors
            $auth = new class {
                public function isLoggedIn() {
                    return false;
                }
            };
            
            // Include the view even in case of errors
            include __DIR__ . '/../views/user/menu.php';
        }
    }
    
    public function menuDetails() {
        // Start session if not started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        try {
            // Load dependencies
            require_once __DIR__ . '/../core/Auth.php';
            require_once __DIR__ . '/../config/Database.php';
            
            // Initialize Auth
            $auth = new Auth();
            
            // Debug: Log session and auth status
            error_log("Session status in menuDetails: " . session_status());
            error_log("User logged in: " . ($auth->isLoggedIn() ? 'yes' : 'no'));
            
            // Include the menu details view
            include __DIR__ . '/../views/user/menu_details.php';
            
        } catch (Exception $e) {
            error_log("Menu details controller error: " . $e->getMessage());
            
            // Create minimal auth object to prevent errors
            $auth = new class {
                public function isLoggedIn() {
                    return false;
                }
            };
            
            // Include the view even in case of errors
            include __DIR__ . '/../views/user/menu_details.php';
        }
    }
}