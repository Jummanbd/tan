<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = $auth->getCurrentUser();
$orderId = $_GET['order_id'] ?? 0;

if (!$orderId) {
    header('Location: cart.php');
    exit;
}

$order = null;
$orderItems = [];

try {
    $db = new Database();
    
    // Get order details
    $orderSql = "SELECT o.*, ua.address_line1, ua.address_line2, ua.city, ua.state, ua.postal_code
                 FROM orders o
                 LEFT JOIN user_addresses ua ON o.delivery_address_id = ua.id
                 WHERE o.id = :order_id AND o.user_id = :user_id";
    
    $orderStmt = $db->prepare($orderSql);
    $orderStmt->bindParam(':order_id', $orderId);
    $orderStmt->bindParam(':user_id', $user['id']);
    $orderStmt->execute();
    $order = $orderStmt->fetch();
    
    if ($order) {
        // Get order items
        $itemsSql = "SELECT oi.*, mi.name as item_name 
                     FROM order_items oi
                     LEFT JOIN menu_items mi ON oi.item_id = mi.id
                     WHERE oi.order_id = :order_id";
        
        $itemsStmt = $db->prepare($itemsSql);
        $itemsStmt->bindParam(':order_id', $orderId);
        $itemsStmt->execute();
        $orderItems = $itemsStmt->fetchAll();
    }
    
} catch (PDOException $e) {
    error_log("Order success page error: " . $e->getMessage());
}

if (!$order) {
    header('Location: cart.php');
    exit;
}
?>


<!-- header -->
<?php include('layout/header.php');?>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <!-- Success Message -->
        <div class="bg-green-50 border border-green-200 rounded-lg p-8 mb-8 text-center">
            <div class="mb-4">
                <i class="fas fa-check-circle text-green-600 text-6xl"></i>
            </div>
            <h1 class="text-3xl font-bold text-green-800 mb-2">Order Placed Successfully!</h1>
            <p class="text-green-700 mb-4">Thank you for your order. We're preparing it for delivery.</p>
            <div class="bg-white rounded-lg p-4 inline-block">
                <p class="text-sm text-gray-600">Order Number</p>
                <p class="text-2xl font-bold text-orange-600"><?= htmlspecialchars($order['order_number']) ?></p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Order Details -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-semibold mb-4">Order Details</h2>
                
                <div class="space-y-3">
                    <div>
                        <span class="text-gray-600">Order Date:</span>
                        <span class="float-right font-medium"><?= date('F j, Y, g:i A', strtotime($order['created_at'])) ?></span>
                    </div>
                    <div>
                        <span class="text-gray-600">Status:</span>
                        <span class="float-right font-medium">
                            <span class="bg-yellow-100 text-yellow-800 px-2 py-1 rounded text-sm">
                                <?= ucfirst($order['order_status']) ?>
                            </span>
                        </span>
                    </div>
                    <div>
                        <span class="text-gray-600">Payment Method:</span>
                        <span class="float-right font-medium"><?= ucfirst(str_replace('_', ' ', $order['payment_method'])) ?></span>
                    </div>
                    <div>
                        <span class="text-gray-600">Payment Status:</span>
                        <span class="float-right font-medium">
                            <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-sm">
                                <?= ucfirst($order['payment_status']) ?>
                            </span>
                        </span>
                    </div>
                    <?php if ($order['special_instructions']): ?>
                    <div class="pt-2 border-t">
                        <span class="text-gray-600">Special Instructions:</span>
                        <p class="mt-1 text-sm"><?= htmlspecialchars($order['special_instructions']) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Delivery Address -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-semibold mb-4">Delivery Address</h2>
                
                <div class="space-y-2">
                    <p class="font-medium"><?= htmlspecialchars($order['address_line1']) ?></p>
                    <?php if ($order['address_line2']): ?>
                        <p><?= htmlspecialchars($order['address_line2']) ?></p>
                    <?php endif; ?>
                    <p><?= htmlspecialchars($order['city']) ?>, <?= htmlspecialchars($order['state']) ?> <?= htmlspecialchars($order['postal_code']) ?></p>
                </div>
                
                <div class="mt-4 p-4 bg-orange-50 rounded-lg">
                    <p class="text-sm text-orange-800">
                        <i class="fas fa-clock mr-2"></i>
                        Estimated delivery time: 30-45 minutes
                    </p>
                </div>
            </div>
        </div>

        <!-- Order Items -->
        <div class="bg-white rounded-lg shadow-md p-6 mt-8">
            <h2 class="text-xl font-semibold mb-4">Order Items</h2>
            
            <div class="space-y-3">
                <?php foreach ($orderItems as $item): ?>
                <div class="flex justify-between items-center py-3 border-b last:border-b-0">
                    <div class="flex-1">
                        <p class="font-medium"><?= htmlspecialchars($item['item_name']) ?></p>
                        <p class="text-sm text-gray-600">Qty: <?= $item['quantity'] ?> × $<?= number_format($item['unit_price'], 2) ?></p>
                    </div>
                    <div class="font-semibold text-orange-600">
                        $<?= number_format($item['total_price'], 2) ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="mt-6 pt-4 border-t space-y-2">
                <div class="flex justify-between">
                    <span class="text-gray-600">Subtotal:</span>
                    <span>$<?= number_format($order['subtotal'], 2) ?></span>
                </div>
                <?php if ($order['discount_amount'] > 0): ?>
                <div class="flex justify-between text-green-600">
                    <span>Discount:</span>
                    <span>-$<?= number_format($order['discount_amount'], 2) ?></span>
                </div>
                <?php endif; ?>
                <div class="flex justify-between">
                    <span class="text-gray-600">Delivery Fee:</span>
                    <span>$<?= number_format($order['delivery_fee'], 2) ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Tax:</span>
                    <span>$<?= number_format($order['tax_amount'], 2) ?></span>
                </div>
                <div class="flex justify-between font-bold text-lg pt-2 border-t">
                    <span>Total:</span>
                    <span class="text-orange-600">$<?= number_format($order['total_amount'], 2) ?></span>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row gap-4 mt-8">
            <a href="../index.php" class="flex-1 bg-orange-600 text-white py-3 rounded-md hover:bg-orange-700 transition duration-300 text-center">
                <i class="fas fa-home mr-2"></i> Back to Home
            </a>
            <a href="menu.php" class="flex-1 bg-gray-600 text-white py-3 rounded-md hover:bg-gray-700 transition duration-300 text-center">
                <i class="fas fa-utensils mr-2"></i> Order More
            </a>
            <a href="profile.php" class="flex-1 border border-gray-300 py-3 rounded-md hover:bg-gray-50 transition duration-300 text-center">
                <i class="fas fa-user mr-2"></i> My Profile
            </a>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8 mt-12">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p>&copy; 2024 Restaurant Delivery. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>