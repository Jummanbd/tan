<?php
/**
 * Set Flash Message API
 * 
 * Professional API endpoint for setting flash messages via AJAX
 * Used by JavaScript to set flash messages before page reload
 * 
 * @package RestaurantDelivery\api
 * @author RestaurantDelivery Team
 * @version 1.0.0
 */

// Include required files
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../core/Helpers.php';

// Initialize session using Session class
Session::init();

// Only handle POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
    exit;
}

// Validate required fields
$type = $input['type'] ?? '';
$message = $input['message'] ?? '';

if (empty($type) || empty($message)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Type and message are required']);
    exit;
}

// Validate message type
$validTypes = ['success', 'error', 'warning', 'info'];
if (!in_array($type, $validTypes)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid message type']);
    exit;
}

try {
    // Set flash message using helper
    switch ($type) {
        case 'success':
            Helpers::setSuccessMessage($message);
            break;
        case 'error':
            Helpers::setErrorMessage($message);
            break;
        case 'warning':
            Helpers::setWarningMessage($message);
            break;
        case 'info':
            Helpers::setInfoMessage($message);
            break;
    }
    
    echo json_encode(['success' => true, 'message' => 'Flash message set successfully']);
    
} catch (Exception $e) {
    error_log("Set flash message error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to set flash message']);
}
?>