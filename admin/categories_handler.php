<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';

// Check admin authentication
requireAdminAuth();

// Start session for CSRF
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$db = new Database();
$errors = [];
$success = '';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // CSRF validation
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        $errors[] = "Invalid request. Please try again.";
    } else {
        switch ($action) {
            case 'add':
            case 'edit':
                $name = htmlspecialchars($_POST['name'] ?? '');
                $description = htmlspecialchars($_POST['description'] ?? '');
                $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
                $sort_order = (int)($_POST['sort_order'] ?? 0);
                $is_active = isset($_POST['is_active']);
                
                // Validation
                if (empty($name)) {
                    $errors[] = "Category name is required.";
                }
                
                if (empty($errors)) {
                    try {
                        if ($action === 'add') {
                            $stmt = $db->prepare("
                                INSERT INTO menu_categories (name, description, parent_id, sort_order, is_active) 
                                VALUES (?, ?, ?, ?, ?)
                            ");
                            $stmt->execute([$name, $description, $parent_id, $sort_order, $is_active]);
                            $success = "Category added successfully!";
                        } else {
                            $id = (int)$_POST['category_id'];
                            $stmt = $db->prepare("
                                UPDATE menu_categories 
                                SET name = ?, description = ?, parent_id = ?, sort_order = ?, is_active = ? 
                                WHERE id = ?
                            ");
                            $stmt->execute([$name, $description, $parent_id, $sort_order, $is_active, $id]);
                            $success = "Category updated successfully!";
                        }
                        
                        // Redirect to categories list
                        header('Location: categories.php?success=' . urlencode($success));
                        exit();
                        
                    } catch (Exception $e) {
                        $errors[] = "Database error: " . $e->getMessage();
                    }
                }
                break;
                
            case 'delete':
                $category_id = (int)$_POST['category_id'];
                
                try {
                    // Check if category has menu items
                    $stmt = $db->prepare("SELECT COUNT(*) as count FROM menu_items WHERE category_id = ?");
                    $stmt->execute([$category_id]);
                    $itemCount = $stmt->fetch()['count'];
                    
                    if ($itemCount > 0) {
                        $errors[] = "Cannot delete category. It has $itemCount menu items associated with it.";
                    } else {
                         // Check if category has subcategories
                         $stmt = $db->prepare("SELECT COUNT(*) as count FROM menu_categories WHERE parent_id = ?");
                         $stmt->execute([$category_id]);
                         $subCount = $stmt->fetch()['count'];
                         
                         if ($subCount > 0) {
                             $errors[] = "Cannot delete category. It has subcategories.";
                         } else {
                             $stmt = $db->prepare("DELETE FROM menu_categories WHERE id = ?");
                             $stmt->execute([$category_id]);
                             $success = "Category deleted successfully!";
                             
                             // Redirect to categories list
                             header('Location: categories.php?success=' . urlencode($success));
                             exit();
                         }
                    }
                } catch (Exception $e) {
                    $errors[] = "Database error: " . $e->getMessage();
                }
                break;
        }
    }
}

// Handle GET requests for add/edit forms
$action = $_GET['action'] ?? '';
if (in_array($action, ['add', 'edit'])) {
    $category = null;
    $edit_mode = false;
    
    if ($action === 'edit') {
        $edit_mode = true;
        $id = (int)$_GET['id'];
        
         try {
             $stmt = $db->prepare("SELECT * FROM menu_categories WHERE id = ?");
             $stmt->execute([$id]);
             $category = $stmt->fetch();
             
             if (!$category) {
                 header('Location: categories.php?error=' . urlencode('Category not found'));
                 exit();
             }
         } catch (Exception $e) {
             header('Location: categories.php?error=' . urlencode('Error loading category'));
             exit();
         }
     }
     
     // Get parent categories (for dropdown)
     try {
         $stmt = $db->prepare("SELECT id, name FROM menu_categories WHERE parent_id IS NULL ORDER BY sort_order, name");
         $stmt->execute();
         $parent_categories = $stmt->fetchAll();
     } catch (Exception $e) {
         $parent_categories = [];
     }
    
    // Include form view
    include __DIR__ . '/category_form.php';
} else {
    // Redirect to categories list
    header('Location: categories.php');
    exit();
}
?>