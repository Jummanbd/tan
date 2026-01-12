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
                $description = Security::sanitizeInput($_POST['description'] ?? '');
                $delivery_charge = (float)($_POST['delivery_charge'] ?? 0);
                $estimated_time = (int)($_POST['estimated_time'] ?? 30);
                $area_coverage = Security::sanitizeInput($_POST['area_coverage'] ?? '');
                
                // Validation
                $validation = Security::validateRequired($_POST, ['name']);
                $errors = array_merge($errors, $validation);
                
                $numericValidation = Security::validateNumeric($_POST, ['delivery_charge', 'estimated_time']);
                $errors = array_merge($errors, $numericValidation);
                
                if ($delivery_charge < 0) $errors[] = "Delivery charge cannot be negative.";
                if ($estimated_time <= 0) $errors[] = "Estimated time must be greater than 0.";
                
                if (empty($errors)) {
                    try {
                        $stmt = $db->prepare("
                            INSERT INTO delivery_zones (name, description, delivery_charge, estimated_time, area_coverage) 
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$name, $description, $delivery_charge, $estimated_time, $area_coverage]);
                        $success = "Delivery zone added successfully!";
                        
                        header('Location: delivery_zones.php?success=' . urlencode($success));
                        exit();
                        
                    } catch (Exception $e) {
                        $error = "Database error: " . $e->getMessage();
                    }
                }
                break;
                
            case 'edit':
                $zone_id = (int)$_POST['zone_id'];
                $name = Security::sanitizeInput($_POST['name'] ?? '');
                $description = Security::sanitizeInput($_POST['description'] ?? '');
                $delivery_charge = (float)($_POST['delivery_charge'] ?? 0);
                $estimated_time = (int)($_POST['estimated_time'] ?? 30);
                $area_coverage = Security::sanitizeInput($_POST['area_coverage'] ?? '');
                $is_active = isset($_POST['is_active']);
                
                try {
                    $stmt = $db->prepare("
                        UPDATE delivery_zones 
                        SET name = ?, description = ?, delivery_charge = ?, estimated_time = ?, 
                            area_coverage = ?, is_active = ?, updated_at = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$name, $description, $delivery_charge, $estimated_time, $area_coverage, $is_active, $zone_id]);
                    $success = "Delivery zone updated successfully!";
                    
                } catch (Exception $e) {
                    $error = "Database error: " . $e->getMessage();
                }
                break;
                
            case 'delete':
                $zone_id = (int)$_POST['zone_id'];
                
                try {
                    // Check if zone has assigned delivery staff
                    $stmt = $db->prepare("SELECT COUNT(*) as count FROM delivery_staff WHERE zone_id = ?");
                    $stmt->execute([$zone_id]);
                    $staff_count = $stmt->fetch()['count'];
                    
                    if ($staff_count > 0) {
                        $error = "Cannot delete zone. It has $staff_count delivery staff assigned.";
                    } else {
                        $stmt = $db->prepare("DELETE FROM delivery_zones WHERE id = ?");
                        $stmt->execute([$zone_id]);
                        $success = "Delivery zone deleted successfully!";
                    }
                } catch (Exception $e) {
                    $error = "Database error: " . $e->getMessage();
                }
                break;
                
            case 'toggle_status':
                $zone_id = (int)$_POST['zone_id'];
                $is_active = isset($_POST['is_active']);
                
                try {
                    // If deactivating, also deactivate staff in this zone
                    if (!$is_active) {
                        $stmt = $db->prepare("
                            UPDATE delivery_staff 
                            SET is_available = 0, updated_at = NOW() 
                            WHERE zone_id = ?
                        ");
                        $stmt->execute([$zone_id]);
                    }
                    
                    $stmt = $db->prepare("
                        UPDATE delivery_zones 
                        SET is_active = ?, updated_at = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$is_active, $zone_id]);
                    
                    $status_text = $is_active ? 'activated' : 'deactivated';
                    $success = "Delivery zone $status_text successfully!";
                    
                } catch (Exception $e) {
                    $error = "Failed to update zone status: " . $e->getMessage();
                }
                break;
        }
    }
}

// Handle GET requests for add/edit forms
$action = $_GET['action'] ?? '';
if (in_array($action, ['add', 'edit'])) {
    $zone = null;
    $edit_mode = false;
    
    if ($action === 'edit') {
        $edit_mode = true;
        $id = (int)$_GET['id'];
        
        try {
            $stmt = $db->prepare("SELECT * FROM delivery_zones WHERE id = ?");
            $stmt->execute([$id]);
            $zone = $stmt->fetch();
            
            if (!$zone) {
                header('Location: delivery_zones.php?error=' . urlencode('Delivery zone not found'));
                exit();
            }
        } catch (Exception $e) {
            header('Location: delivery_zones.php?error=' . urlencode('Error loading zone'));
            exit();
        }
    }
    
    // Include form view
    include 'delivery_zone_form.php';
} else {
    // Redirect to zones list
    header('Location: delivery_zones.php');
    exit();
}
?>