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
                $address = Security::sanitizeInput($_POST['address'] ?? '');
                
                // Validation
                $validation = Security::validateRequired($_POST, ['name', 'phone']);
                $errors = array_merge((array)$error, $validation);
                
                if ($email) {
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $errors[] = "Invalid email format.";
                    }
                }
                
                if (empty($errors)) {
                    try {
                        $stmt = $db->prepare("
                            INSERT INTO customers (name, phone, email, address, is_blocked) 
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$name, $phone, $email, $address, 0]);
                        $success = "Customer added successfully!";
                        
                        header('Location: customers.php?success=' . urlencode($success));
                        exit();
                        
                    } catch (Exception $e) {
                        $error = "Database error: " . $e->getMessage();
                    }
                }
                break;
                
            case 'edit':
                $customer_id = (int)$_POST['customer_id'];
                $name = Security::sanitizeInput($_POST['name'] ?? '');
                $phone = Security::sanitizeInput($_POST['phone'] ?? '');
                $email = Security::sanitizeInput($_POST['email'] ?? '');
                $address = Security::sanitizeInput($_POST['address'] ?? '');
                
                try {
                    $stmt = $db->prepare("
                        UPDATE customers 
                        SET name = ?, phone = ?, email = ?, address = ?, updated_at = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$name, $phone, $email, $address, $customer_id]);
                    $success = "Customer updated successfully!";
                    
                    header('Location: customers.php?success=' . urlencode($success));
                    exit();
                    
                } catch (Exception $e) {
                    $error = "Database error: " . $e->getMessage();
                }
                break;
                
            case 'block':
                $customer_id = (int)$_POST['customer_id'];
                $blocked_reason = Security::sanitizeInput($_POST['blocked_reason'] ?? '');
                
                try {
                    $stmt = $db->prepare("
                        UPDATE customers 
                        SET is_blocked = 1, blocked_reason = ?, updated_at = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$blocked_reason, $customer_id]);
                    $success = "Customer blocked successfully!";
                    
                } catch (Exception $e) {
                    $error = "Failed to block customer: " . $e->getMessage();
                }
                break;
                
            case 'unblock':
                $customer_id = (int)$_POST['customer_id'];
                
                try {
                    $stmt = $db->prepare("
                        UPDATE customers 
                        SET is_blocked = 0, blocked_reason = NULL, updated_at = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$customer_id]);
                    $success = "Customer unblocked successfully!";
                    
                } catch (Exception $e) {
                    $error = "Failed to unblock customer: " . $e->getMessage();
                }
                break;
                
            case 'delete':
                $customer_id = (int)$_POST['customer_id'];
                
                try {
                    $stmt = $db->prepare("DELETE FROM customers WHERE id = ?");
                    $stmt->execute([$customer_id]);
                    $success = "Customer deleted successfully!";
                    
                    header('Location: customers.php?success=' . urlencode($success));
                    exit();
                    
                } catch (Exception $e) {
                    $error = "Database error: " . $e->getMessage();
                }
                break;
        }
    }
}

// Handle GET requests for add/edit forms
$action = $_GET['action'] ?? '';
if (in_array($action, ['add', 'edit'])) {
    $customer = null;
    $edit_mode = false;
    
    if ($action === 'edit') {
        $edit_mode = true;
        $id = (int)$_GET['id'];
        
        try {
            $stmt = $db->prepare("SELECT * FROM customers WHERE id = ?");
            $stmt->execute([$id]);
            $customer = $stmt->fetch();
            
            if (!$customer) {
                header('Location: customers.php?error=' . urlencode('Customer not found'));
                exit();
            }
        } catch (Exception $e) {
            header('Location: customers.php?error=' . urlencode('Error loading customer'));
            exit();
        }
    }
    
    // Include form view
    include 'customer_form.php';
} else {
    // Redirect to customers list
    header('Location: customers.php');
    exit();
}
?>