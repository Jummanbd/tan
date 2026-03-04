<?php
/**
 * Add Address API
 * 
 * Adds new delivery address for user
 * Requires user authentication
 * 
 * @package RestaurantDelivery\api
 * @author RestaurantDelivery Team
 * @version 1.0.0
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../models/UserAddress.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../core/Helpers.php';

// Initialize session using Session class to ensure proper session name
Session::init();

$auth = new Auth();

if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit();
}

// Validate CSRF token
if (!isset($_POST['csrf_token']) || !$auth->validateCsrfToken($_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit();
}

try {
    $user = $auth->getCurrentUser();
    $userId = $user['id'];
    
    // Validate input data
    $requiredFields = ['address_line1', 'city', 'state', 'postal_code'];
    foreach ($requiredFields as $field) {
        if (!isset($_POST[$field]) || empty(trim($_POST[$field]))) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'All required fields must be filled']);
            exit();
        }
    }
    
    // Validate address_line1 length (minimum 5 characters)
    if (strlen(trim($_POST['address_line1'])) < 5) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Please enter a complete address (at least 5 characters)']);
        exit();
    }
    
    // Validate postal code length
    if (strlen(trim($_POST['postal_code'])) < 6) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Postal code must be at least 6 characters']);
        exit();
    }
    
    // Validate address type
    $allowedTypes = ['home', 'work', 'other'];
    if (!in_array($_POST['address_type'] ?? 'home', $allowedTypes)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid address type']);
        exit();
    }
    
    // Create new address
    $addressData = [
        'user_id' => $userId,
        'address_type' => Security::sanitizeInput($_POST['address_type'] ?? 'home'),
        'address_line1' => Security::sanitizeInput($_POST['address_line1']),
        'address_line2' => Security::sanitizeInput($_POST['address_line2'] ?? ''),
        'city' => Security::sanitizeInput($_POST['city']),
        'state' => Security::sanitizeInput($_POST['state']),
        'postal_code' => Security::sanitizeInput($_POST['postal_code']),
        'country' => Security::sanitizeInput($_POST['country'] ?? 'India'),
        'is_default' => isset($_POST['is_default']) ? 1 : 0
    ];
    
    // Only add delivery_instructions if the column exists
    if (isset($_POST['delivery_instructions'])) {
        $addressData['delivery_instructions'] = Security::sanitizeInput($_POST['delivery_instructions']);
    }
    
    $address = new UserAddress($addressData);
    
    // Save address
    if ($address->insert()) {
        echo json_encode([
            'success' => true,
            'message' => 'Address added successfully',
            'address_id' => $address->getId()
        ]);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Failed to add address']);
    }
    
} catch (Exception $e) {
    error_log("Add address error: " . $e->getMessage() . " | Trace: " . $e->getTraceAsString());
    http_response_code(500);
    
    $errorMessage = 'Failed to add address';
    if (strpos($e->getMessage(), 'delivery_instructions') !== false) {
        $errorMessage = 'Database schema error. Please contact administrator.';
    } elseif (strpos($e->getMessage(), 'Column not found') !== false) {
        $errorMessage = 'Database schema error. Please contact administrator.';
    }
    
    echo json_encode(['success' => false, 'message' => $errorMessage]);
}
?>