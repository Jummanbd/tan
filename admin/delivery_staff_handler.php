<?php
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Security.php';

$auth = new Auth();
$auth->requireAuth();

require_once __DIR__ . '/../config/Database.php';
$db = Database::getInstance();

$error = '';
$success = '';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Invalid request. Please try again.";
    } else {
        switch ($action) {
            case 'add':
                $name = Security::sanitizeInput($_POST['name'] ?? '');
                $phone = Security::sanitizeInput($_POST['phone'] ?? '');
                $email = Security::sanitizeInput($_POST['email'] ?? '');
                $zone_id = !empty($_POST['zone_id']) ? (int)$_POST['zone_id'] : null;
                
                // Validation
                $validation = Security::validateRequired($_POST, ['name', 'phone']);
                $errors = array_merge($errors, $validation);
                
                if (empty($errors)) {
                    try {
                        $stmt = $db->prepare("
                            INSERT INTO delivery_staff (name, phone, email, zone_id, is_available) 
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$name, $phone, $email, $zone_id, 1]);
                        $success = "Delivery staff added successfully!";
                        
                        header('Location: delivery_staff.php?success=' . urlencode($success));
                        exit();
                        
                    } catch (Exception $e) {
                        $error = "Database error: " . $e->getMessage();
                    }
                }
                break;
                
            case 'edit':
                $staff_id = (int)$_POST['staff_id'];
                $name = Security::sanitizeInput($_POST['name'] ?? '');
                $phone = Security::sanitizeInput($_POST['phone'] ?? '');
                $email = Security::sanitizeInput($_POST['email'] ?? '');
                $zone_id = !empty($_POST['zone_id']) ? (int)$_POST['zone_id'] : null;
                $is_available = isset($_POST['is_available']);
                
                try {
                    $stmt = $db->prepare("
                        UPDATE delivery_staff 
                        SET name = ?, phone = ?, email = ?, zone_id = ?, is_available = ?, updated_at = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$name, $phone, $email, $zone_id, $is_available, $staff_id]);
                    $success = "Delivery staff updated successfully!";
                    
                    header('Location: delivery_staff.php?success=' . urlencode($success));
                    exit();
                    
                } catch (Exception $e) {
                    $error = "Database error: " . $e->getMessage();
                }
                break;
                
            case 'delete':
                $staff_id = (int)$_POST['staff_id'];
                
                try {
                    // Check if staff has active orders
                    $stmt = $db->prepare("SELECT COUNT(*) as count FROM orders WHERE delivery_staff_id = ? AND order_status NOT IN ('delivered', 'cancelled')");
                    $stmt->execute([$staff_id]);
                    $active_orders = $stmt->fetch()['count'];
                    
                    if ($active_orders > 0) {
                        $error = "Cannot delete delivery staff. They have $active_orders active orders.";
                    } else {
                        $stmt = $db->prepare("DELETE FROM delivery_staff WHERE id = ?");
                        $stmt->execute([$staff_id]);
                        $success = "Delivery staff deleted successfully!";
                        
                        header('Location: delivery_staff.php?success=' . urlencode($success));
                        exit();
                    }
                } catch (Exception $e) {
                    $error = "Database error: " . $e->getMessage();
                }
                break;
                
            case 'toggle_status':
                $staff_id = (int)$_POST['staff_id'];
                $is_available = isset($_POST['is_available']);
                
                try {
                    $stmt = $db->prepare("
                        UPDATE delivery_staff 
                        SET is_available = ?, updated_at = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$is_available, $staff_id]);
                    
                    $status_text = $is_available ? 'activated' : 'deactivated';
                    $success = "Delivery staff $status_text successfully!";
                    
                } catch (Exception $e) {
                    $error = "Failed to update staff status: " . $e->getMessage();
                }
                break;
        }
    }
}

// Handle GET requests for add/edit forms
$action = $_GET['action'] ?? '';
if (in_array($action, ['add', 'edit'])) {
    // Get zones for dropdown
    try {
        $stmt = $db->prepare("SELECT id, name FROM delivery_zones WHERE is_active = 1 ORDER BY name");
        $stmt->execute();
        $zones = $stmt->fetchAll();
    } catch (Exception $e) {
        $zones = [];
    }
    
    $staff = null;
    $edit_mode = false;
    
    if ($action === 'edit') {
        $edit_mode = true;
        $id = (int)$_GET['id'];
        
        try {
            $stmt = $db->prepare("SELECT * FROM delivery_staff WHERE id = ?");
            $stmt->execute([$id]);
            $staff = $stmt->fetch();
            
            if (!$staff) {
                header('Location: delivery_staff.php?error=' . urlencode('Delivery staff not found'));
                exit();
            }
        } catch (Exception $e) {
            header('Location: delivery_staff.php?error=' . urlencode('Error loading delivery staff'));
            exit();
        }
    }
    
    // Include form view
    include 'delivery_staff_form.php';
} else {
    // Redirect to staff list
    header('Location: delivery_staff.php');
    exit();
}
?>