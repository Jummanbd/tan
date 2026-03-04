<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../config/constants.php';

class CategoryController {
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
            $include_inactive = isset($_GET['include_inactive']) ? (int)$_GET['include_inactive'] : false;
            $categories = Category::findAll($include_inactive);
            
            $categoryData = [];
            foreach ($categories as $category) {
                $data = $category->toArray();
                $data['product_count'] = $category->getProductCount();
                $data['total_product_count'] = $category->getTotalProductCount();
                $categoryData[] = $data;
            }
            
            echo json_encode([
                'success' => true,
                'data' => $categoryData
            ]);
            
        } catch (Exception $e) {
            error_log("Get categories error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch categories']);
        }
    }
    
    public function hierarchy() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        try {
            $hierarchy = Category::getHierarchy();
            
            echo json_encode([
                'success' => true,
                'data' => $hierarchy
            ]);
            
        } catch (Exception $e) {
            error_log("Get category hierarchy error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch category hierarchy']);
        }
    }
    
    public function mainCategories() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        try {
            $categories = Category::findMainCategories();
            
            $categoryData = [];
            foreach ($categories as $category) {
                $data = $category->toArray();
                $data['total_product_count'] = $category->getTotalProductCount();
                $categoryData[] = $data;
            }
            
            echo json_encode([
                'success' => true,
                'data' => $categoryData
            ]);
            
        } catch (Exception $e) {
            error_log("Get main categories error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch main categories']);
        }
    }
    
    public function subcategories($id) {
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
                echo json_encode(['success' => false, 'error' => 'Invalid category ID']);
                return;
            }
            
            $categories = Category::findByParent($id);
            
            $categoryData = [];
            foreach ($categories as $category) {
                $data = $category->toArray();
                $data['product_count'] = $category->getProductCount();
                $categoryData[] = $data;
            }
            
            echo json_encode([
                'success' => true,
                'data' => $categoryData
            ]);
            
        } catch (Exception $e) {
            error_log("Get subcategories error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch subcategories']);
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
                echo json_encode(['success' => false, 'error' => 'Invalid category ID']);
                return;
            }
            
            $category = Category::findById($id);
            
            if (!$category) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Category not found']);
                return;
            }
            
            $categoryData = $category->toArray();
            $categoryData['products'] = [];
            $categoryData['subcategories'] = [];
            
            $products = $category->getProducts();
            foreach ($products as $product) {
                $categoryData['products'][] = $product->toArray();
            }
            
            $subcategories = $category->getSubcategories();
            foreach ($subcategories as $subcategory) {
                $data = $subcategory->toArray();
                $data['product_count'] = $subcategory->getProductCount();
                $categoryData['subcategories'][] = $data;
            }
            
            echo json_encode([
                'success' => true,
                'data' => $categoryData
            ]);
            
        } catch (Exception $e) {
            error_log("Get category error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch category']);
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
            
            $name = Security::sanitizeInput($input['name'] ?? '');
            $slug = isset($input['slug']) && !empty($input['slug']) ? Security::sanitizeInput($input['slug']) : null;
            $image_url = Security::sanitizeInput($input['image_url'] ?? '');
            $parent_id = isset($input['parent_id']) ? (int)$input['parent_id'] : null;
            $sort_order = (int)($input['sort_order'] ?? 0);
            $is_active = (int)($input['is_active'] ?? 1);
            
            $validation_errors = [];
            
            if (empty($name)) {
                $validation_errors['name'] = VALIDATION_REQUIRED;
            } elseif (strlen($name) > 100) {
                $validation_errors['name'] = 'Name cannot exceed 100 characters';
            }
            
            if (!empty($slug) && strlen($slug) > 100) {
                $validation_errors['slug'] = 'Slug cannot exceed 100 characters';
            }
            
            if ($parent_id !== null && $parent_id <= 0) {
                $validation_errors['parent_id'] = 'Parent ID must be greater than 0';
            }
            
            if (!empty($validation_errors)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'errors' => $validation_errors]);
                return;
            }
            
            if ($parent_id !== null) {
                $parent = Category::findById($parent_id);
                if (!$parent) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Parent category not found']);
                    return;
                }
            }
            
            $category = new Category();
            $category->setName($name);
            $category->setSlug($slug);
            $category->setImageUrl($image_url);
            $category->setParentId($parent_id);
            $category->setSortOrder($sort_order);
            $category->setIsActive($is_active);
            
            if ($category->save()) {
                http_response_code(201);
                echo json_encode([
                    'success' => true,
                    'message' => 'Category created successfully',
                    'data' => $category->toArray()
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to create category']);
            }
            
        } catch (Exception $e) {
            error_log("Create category error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to create category']);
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
                echo json_encode(['success' => false, 'error' => 'Invalid category ID']);
                return;
            }
            
            $category = Category::findById($id);
            if (!$category) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Category not found']);
                return;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                return;
            }
            
            $name = Security::sanitizeInput($input['name'] ?? $category->getName());
            $slug = isset($input['slug']) ? (empty($input['slug']) ? null : Security::sanitizeInput($input['slug'])) : $category->getSlug();
            $image_url = Security::sanitizeInput($input['image_url'] ?? $category->getImageUrl());
            $parent_id = isset($input['parent_id']) ? (int)$input['parent_id'] : $category->getParentId();
            $sort_order = (int)($input['sort_order'] ?? $category->getSortOrder());
            $is_active = (int)($input['is_active'] ?? $category->isActive());
            
            $validation_errors = [];
            
            if (empty($name)) {
                $validation_errors['name'] = VALIDATION_REQUIRED;
            } elseif (strlen($name) > 100) {
                $validation_errors['name'] = 'Name cannot exceed 100 characters';
            }
            
            if (!empty($slug) && strlen($slug) > 100) {
                $validation_errors['slug'] = 'Slug cannot exceed 100 characters';
            }
            
            if ($parent_id !== null && $parent_id <= 0) {
                $validation_errors['parent_id'] = 'Parent ID must be greater than 0';
            }
            
            if ($parent_id == $id) {
                $validation_errors['parent_id'] = 'Category cannot be its own parent';
            }
            
            if (!empty($validation_errors)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'errors' => $validation_errors]);
                return;
            }
            
            if ($parent_id != $category->getParentId() && $parent_id !== null) {
                $parent = Category::findById($parent_id);
                if (!$parent) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Parent category not found']);
                    return;
                }
            }
            
            $category->setName($name);
            $category->setSlug($slug);
            $category->setImageUrl($image_url);
            $category->setParentId($parent_id);
            $category->setSortOrder($sort_order);
            $category->setIsActive($is_active);
            
            if ($category->save()) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Category updated successfully',
                    'data' => $category->toArray()
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to update category']);
            }
            
        } catch (Exception $e) {
            error_log("Update category error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to update category']);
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
                echo json_encode(['success' => false, 'error' => 'Invalid category ID']);
                return;
            }
            
            $category = Category::findById($id);
            if (!$category) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Category not found']);
                return;
            }
            
            $subcategories = Category::findByParent($id);
            if (!empty($subcategories)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Cannot delete category with subcategories']);
                return;
            }
            
            if ($category->delete()) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Category deleted successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to delete category']);
            }
            
        } catch (Exception $e) {
            error_log("Delete category error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to delete category']);
        }
    }
}