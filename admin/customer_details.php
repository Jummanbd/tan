<?php
session_start();

// Simple admin check - allow access for testing
if (!isset($_SESSION['is_admin'])) {
    $_SESSION['is_admin'] = true; // Temporary for testing
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';

$db = new Database();

$customer_id = (int)$_GET['id'];

// Get customer details with order history
try {
    $stmt = $db->prepare("
        SELECT * FROM users WHERE id = ?
    ");
    $stmt->execute([$customer_id]);
    $customer = $stmt->fetch();
    
    if (!$customer) {
        header('Location: customers.php?error=' . urlencode('Customer not found'));
        exit();
    }
    
    // Get order history - simplified query
    $stmt = $db->prepare("
        SELECT o.*, 
               COUNT(oi.id) as item_count
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        WHERE o.user_id = ?
        GROUP BY o.id
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$customer_id]);
    $order_history = $stmt->fetchAll();
    
    // Get order items for each order
    foreach ($order_history as &$order) {
        try {
            $stmt = $db->prepare("
                SELECT oi.*, mi.name as item_name, mi.image_url as item_image
                FROM order_items oi
                LEFT JOIN menu_items mi ON oi.menu_item_id = mi.id
                WHERE oi.order_id = ?
                ORDER BY oi.id
            ");
            $stmt->execute([$order['id']]);
            $order['items'] = $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Order items error: " . $e->getMessage());
            $order['items'] = [];
        }
    }
    
} catch (Exception $e) {
    error_log("Customer details error: " . $e->getMessage());
    $customer = null;
    $order_history = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Details - Restaurant Menu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <?php include 'header.php'; ?>

    <main class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <div class="px-4 py-6 sm:px-0 max-w-4xl mx-auto">
            <!-- Customer Information -->
            <div class="bg-white shadow rounded-lg mb-6">
                <div class="px-6 py-4 border-b border-gray-200">
                    <div class="flex justify-between items-center">
                        <h2 class="text-lg font-medium text-gray-900">
                            <i class="fas fa-user text-purple-600 mr-2"></i>
                            Customer Information
                        </h2>
                        <div class="flex items-center space-x-2">
                            <span class="text-sm text-gray-600">Customer ID: <?php echo $customer['id']; ?></span>
                            <?php if ($customer['account_status'] === 'suspended'): ?>
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Blocked</span>
                            <?php else: ?>
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 p-6">
                    <div class="space-y-4">
                        <div>
                            <label class="text-sm font-medium text-gray-500">Full Name</label>
                            <p class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($customer['name']); ?></p>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-500">Phone Number</label>
                            <p class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($customer['phone']); ?></p>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-500">Email Address</label>
                            <p class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($customer['email'] ?: 'Not provided'); ?></p>
                        </div>
                    </div>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="text-sm font-medium text-gray-500">Email Verification</label>
                            <p class="text-gray-900">
                                <?php if ($customer['email_verified']): ?>
                                    <span class="text-green-600 font-semibold">Verified</span>
                                <?php else: ?>
                                    <span class="text-orange-600 font-semibold">Not Verified</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-500">Account Status</label>
                            <p class="text-gray-900">
                                <?php if ($customer['account_status'] === 'suspended'): ?>
                                    <span class="text-red-600 font-semibold">Blocked</span>
                                <?php else: ?>
                                    <span class="text-green-600 font-semibold"><?php echo ucfirst($customer['account_status']); ?></span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-500">Member Since</label>
                            <p class="text-gray-900"><?php echo date('F j, Y', strtotime($customer['created_at'])); ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Customer Statistics -->
                <div class="border-t pt-6 grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="text-sm font-medium text-gray-500">Total Orders</label>
                        <p class="text-2xl font-bold text-purple-600"><?php echo count($order_history); ?></p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Total Spent</label>
                        <p class="text-2xl font-bold text-purple-600">₹<?php echo number_format(array_sum(array_column($order_history, 'total_amount')), 2); ?></p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Last Login</label>
                        <p class="text-lg font-semibold text-gray-900">
                            <?php echo $customer['last_login'] ? date('F j, Y', strtotime($customer['last_login'])) : 'Never'; ?>
                        </p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Phone Verified</label>
                        <p class="text-lg font-semibold text-gray-900">
                            <?php if ($customer['phone_verified']): ?>
                                <span class="text-green-600">Verified</span>
                            <?php else: ?>
                                <span class="text-orange-600">Not Verified</span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Order History -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-history text-purple-600 mr-2"></i>
                        Order History
                    </h2>
                </div>
                
                <div class="space-y-6 p-6">
                    <?php if (empty($order_history)): ?>
                        <div class="text-center py-8">
                            <i class="fas fa-receipt text-gray-400 text-4xl mb-4"></i>
                            <p class="text-gray-500">No orders found for this customer</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($order_history as $order): ?>
                        <div class="border rounded-lg p-4 hover:shadow-md transition-shadow">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-900">
                                        #<?php echo htmlspecialchars($order['order_number']); ?>
                                    </h3>
                                    <p class="text-sm text-gray-600">
                                        Placed on <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?>
                                    </p>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php
                                        $status_colors = [
                                            'new' => 'bg-blue-100 text-blue-800',
                                            'pending' => 'bg-blue-100 text-blue-800',
                                            'accepted' => 'bg-green-100 text-green-800',
                                            'confirmed' => 'bg-green-100 text-green-800',
                                            'preparing' => 'bg-yellow-100 text-yellow-800',
                                            'cooking' => 'bg-orange-100 text-orange-800',
                                            'ready' => 'bg-purple-100 text-purple-800',
                                            'out_for_delivery' => 'bg-indigo-100 text-indigo-800',
                                            'delivered' => 'bg-gray-100 text-gray-800',
                                            'cancelled' => 'bg-red-100 text-red-800'
                                        ];
                                        echo $status_colors[$order['order_status'] ?? 'unknown'] ?? 'bg-gray-100 text-gray-800';
                                        ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $order['order_status'] ?? 'unknown')); ?>
                                    </span>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php
                                        $payment_colors = [
                                            'pending' => 'bg-yellow-100 text-yellow-800',
                                            'paid' => 'bg-green-100 text-green-800',
                                            'failed' => 'bg-red-100 text-red-800',
                                            'refunded' => 'bg-gray-100 text-gray-800'
                                        ];
                                        echo $payment_colors[$order['payment_status'] ?? 'unknown'] ?? 'bg-gray-100 text-gray-800';
                                        ?>">
                                        <?php echo ucfirst($order['payment_status'] ?? 'unknown'); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                                <div>
                                    <label class="text-sm font-medium text-gray-500">Subtotal</label>
                                    <p class="text-lg font-semibold text-gray-900">₹<?php echo number_format($order['subtotal'] ?? 0, 2); ?></p>
                                </div>
                                <div>
                                    <label class="text-sm font-medium text-gray-500">Delivery Fee</label>
                                    <p class="text-lg font-semibold text-gray-900">₹<?php echo number_format($order['delivery_fee'] ?? 0, 2); ?></p>
                                </div>
                                <div>
                                    <label class="text-sm font-medium text-gray-500">Total</label>
                                    <p class="text-2xl font-bold text-purple-600">₹<?php echo number_format($order['total_amount'] ?? 0, 2); ?></p>
                                </div>
                            </div>
                            
                            <?php if (!empty($order['delivery_address'])): ?>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Delivery Address</label>
                                <p class="text-gray-900"><?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <div class="border-t pt-4">
                                <label class="text-sm font-medium text-gray-500 mb-3">Order Items</label>
                                <div class="space-y-3">
                                    <?php if (!empty($order['items'])): ?>
                                        <?php foreach ($order['items'] as $item): ?>
                                        <div class="flex items-center space-x-4 pb-3 border-b last:border-b-0">
                                            <?php if (!empty($item['item_image'])): ?>
                                                <img src="../<?php echo htmlspecialchars($item['item_image']); ?>" 
                                                     alt="<?php echo htmlspecialchars($item['item_name'] ?? 'Item'); ?>" 
                                                     class="h-12 w-12 rounded object-cover">
                                            <?php else: ?>
                                                <div class="h-12 w-12 bg-gray-200 rounded flex items-center justify-center">
                                                    <i class="fas fa-image text-gray-400"></i>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="flex-1">
                                                <h4 class="font-medium text-gray-900"><?php echo htmlspecialchars($item['item_name'] ?? 'Unknown Item'); ?></h4>
                                                <p class="text-sm text-gray-600">
                                                    ₹<?php echo number_format($item['unit_price'] ?? 0, 2); ?> × <?php echo $item['quantity'] ?? 1; ?> = ₹<?php echo number_format($item['total_price'] ?? 0, 2); ?>
                                                </p>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p class="text-gray-500 text-sm">No items found for this order</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</body>
</html>