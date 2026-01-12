<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
$auth = new Auth();
if (!$auth->isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'You must be logged in to cancel orders']);
    exit;
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

// Get and validate order ID
$order_id = (int)($_POST['order_id'] ?? 0);
if ($order_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid order ID']);
    exit;
}

$db = new Database();
$user_id = $_SESSION['user_id'];

try {
    // Start transaction
    $db->beginTransaction();
    
    // Get order details to verify ownership and cancellation eligibility
    $stmt = $db->prepare("
        SELECT o.*, u.name as user_name
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        WHERE o.id = ? AND o.user_id = ?
    ");
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        throw new Exception('Order not found or you do not have permission to cancel this order');
    }
    
    // Check if order can be cancelled
    $cancellable_statuses = ['pending', 'confirmed', 'preparing'];
    if (!in_array($order['order_status'], $cancellable_statuses)) {
        throw new Exception('This order cannot be cancelled. It may already be delivered or cancelled.');
    }
    
    // Check if order was placed within cancellation time window (e.g., 30 minutes)
    $order_time = new DateTime($order['created_at']);
    $current_time = new DateTime();
    $time_diff = $current_time->getTimestamp() - $order_time->getTimestamp();
    $cancellation_window = 30 * 60; // 30 minutes in seconds
    
    if ($time_diff > $cancellation_window) {
        throw new Exception('Orders can only be cancelled within 30 minutes of placing the order.');
    }
    
    // Update order status to cancelled
    $stmt = $db->prepare("
        UPDATE orders 
        SET order_status = 'cancelled', 
            updated_at = NOW(),
            cancellation_reason = 'User requested cancellation',
            cancelled_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$order_id]);
    
    // Create order status history entry (if table exists)
    try {
        $stmt = $db->prepare("
            INSERT INTO order_status_history (order_id, status, notes, created_by, created_at) 
            VALUES (?, 'cancelled', 'User cancelled order via customer portal', ?, NOW())
        ");
        $stmt->execute([$order_id, $user_id]);
    } catch (Exception $e) {
        // If history table doesn't exist, continue without it
        error_log('Order status history not available: ' . $e->getMessage());
    }
    
    // Send notification to admin (if notifications table exists)
    try {
        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, type, title, message, related_id, created_at) 
            VALUES (?, 'order_cancelled', 'Order Cancelled', ?, ?, NOW())
        ");
        $notification_message = "Order #{$order_id} has been cancelled by customer {$order['user_name']}";
        $stmt->execute([1, $notification_message, $order_id]); // Assuming admin user ID is 1
    } catch (Exception $e) {
        error_log('Notification system not available: ' . $e->getMessage());
    }
    
    // Send email notification to admin (optional)
    $admin_email = 'admin@restaurant.com';
    $subject = "Order #{$order_id} Cancelled by Customer";
    $message = "Hello,\n\nOrder #{$order_id} has been cancelled by the customer {$order['user_name']}.\n\nOrder Details:\n";
    $message .= "Customer: {$order['user_name']}\n";
    $message .= "Order Amount: ₹" . number_format($order['total_amount'], 2) . "\n";
    $message .= "Placed: " . date('F j, Y g:i A', strtotime($order['created_at'])) . "\n";
    $message .= "Cancelled: " . date('F j, Y g:i A') . "\n\n";
    $message .= "Please check your admin panel for more details.";
    
    $headers = "From: noreply@restaurant.com\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    
    // Uncomment to send actual email (requires mail server configuration)
    // mail($admin_email, $subject, $message, $headers);
    
    $db->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Order #'.$order_id.' has been cancelled successfully',
        'order_id' => $order_id
    ]);
    
} catch (Exception $e) {
    $db->rollback();
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>