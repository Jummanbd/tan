<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$db = new Database();
$user_id = $_SESSION['user_id'];

// Get user's orders with cancellation eligibility
$stmt = $db->prepare("
    SELECT o.*, 
           ua.address_line1, ua.address_line2, ua.city, ua.state, ua.postal_code,
           CONCAT(ua.address_line1, IFNULL(ua.address_line2, ''), ', ', ua.city, ', ', ua.state, ' ', ua.postal_code) as delivery_address,
           TIMESTAMPDIFF(MINUTE, o.created_at, NOW()) as minutes_since_order
    FROM orders o
    LEFT JOIN user_addresses ua ON o.delivery_address_id = ua.id
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();

// Get order items for each order
foreach ($orders as &$order) {
    $items_stmt = $db->prepare("
        SELECT oi.quantity, oi.unit_price, oi.total_price, mi.name, mi.description
        FROM order_items oi
        LEFT JOIN menu_items mi ON oi.item_id = mi.id
        WHERE oi.order_id = ?
    ");
    $items_stmt->execute([$order['id']]);
    $order['items'] = $items_stmt->fetchAll();
}
?>

<!-- header -->
<?php include('layout/header.php');?>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-8">
            <h2 class="text-2xl font-bold text-gray-900">My Orders</h2>
            <p class="text-gray-600">Track and manage your orders</p>
        </div>

        <?php if (empty($orders)): ?>
            <div class="bg-white rounded-lg shadow p-8 text-center">
                <i class="fas fa-shopping-bag text-gray-300 text-6xl mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No orders yet</h3>
                <p class="text-gray-600 mb-4">You haven't placed any orders yet.</p>
                <a href="menu.php" class="bg-orange-500 text-white px-6 py-2 rounded-lg hover:bg-orange-600">
                    Browse Menu
                </a>
            </div>
        <?php else: ?>
            <div class="space-y-6">
                <?php foreach ($orders as $order): ?>
                    <div class="bg-white rounded-lg shadow">
                        <div class="p-6">
                            <div class="flex justify-between items-start mb-4">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-900">
                                        Order #<?php echo $order['id']; ?>
                                    </h3>
                                    <p class="text-sm text-gray-500">
                                        Placed on <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?>
                                    </p>
                                </div>
                                <div class="text-right">
                                    <?php
                                    $status_colors = [
                                        'pending' => 'bg-yellow-100 text-yellow-800',
                                        'confirmed' => 'bg-blue-100 text-blue-800',
                                        'preparing' => 'bg-purple-100 text-purple-800',
                                        'ready' => 'bg-indigo-100 text-indigo-800',
                                        'out_for_delivery' => 'bg-green-100 text-green-800',
                                        'delivered' => 'bg-green-100 text-green-800',
                                        'completed' => 'bg-gray-100 text-gray-800',
                                        'cancelled' => 'bg-red-100 text-red-800'
                                    ];
                                    $color = $status_colors[$order['order_status']] ?? 'bg-gray-100 text-gray-800';
                                    ?>
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $color; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $order['order_status'])); ?>
                                    </span>
                                </div>
                            </div>

                            <div class="mb-4">
                                <h4 class="font-medium text-gray-900 mb-2">Items:</h4>
                                <div class="space-y-2">
                                    <?php foreach ($order['items'] as $item): ?>
                                        <div class="flex justify-between text-sm">
                                            <div>
                                                <span class="font-medium"><?php echo htmlspecialchars($item['name']); ?></span>
                                                <span class="text-gray-500">x <?php echo $item['quantity']; ?></span>
                                            </div>
                                            <span class="text-gray-900">₹<?php echo number_format($item['total_price'], 2); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <?php if ($order['delivery_address']): ?>
                            <div class="mb-4">
                                <h4 class="font-medium text-gray-900 mb-2">Delivery Address:</h4>
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($order['delivery_address']); ?></p>
                            </div>
                            <?php endif; ?>

                            <?php if ($order['special_instructions']): ?>
                            <div class="mb-4">
                                <h4 class="font-medium text-gray-900 mb-2">Special Instructions:</h4>
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($order['special_instructions']); ?></p>
                            </div>
                            <?php endif; ?>

                            <!-- Order Summary Breakdown -->
                            <div class="bg-amber-50 rounded-lg p-4 mb-4">
                                <h4 class="font-medium text-center text-gray-900 mb-3">Order Summary</h4>
                                <div class="space-y-2">
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-600">Subtotal:</span>
                                        <span class="text-gray-900">₹<?php echo number_format($order['subtotal'], 2); ?></span>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-600">Delivery Fee:</span>
                                        <span class="text-gray-900">₹<?php echo number_format($order['delivery_fee'], 2); ?></span>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-600">Tax (8%):</span>
                                        <span class="text-gray-900">₹<?php echo number_format($order['tax_amount'], 2); ?></span>
                                    </div>
                                    <?php if ($order['discount_amount'] > 0): ?>
                                    <div class="flex justify-between text-sm text-green-600">
                                        <span>Discount:</span>
                                        <span>-₹<?php echo number_format($order['discount_amount'], 2); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    <div class="border-t pt-2 flex justify-between font-semibold">
                                        <span>Total:</span>
                                        <span class="text-orange-600">₹<?php echo number_format($order['total_amount'], 2); ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex justify-between items-center">
                                <div class="flex space-x-2">
                                    <?php if ($order['order_status'] === 'delivered' || $order['order_status'] === 'completed'): ?>
                                        <button onclick="reorderItems(<?php echo $order['id']; ?>)" class="bg-orange-500 text-white px-4 py-2 rounded-lg hover:bg-orange-600 text-sm">
                                            <i class="fas fa-redo mr-2"></i>Reorder
                                        </button>
                                    <?php endif; ?>
                                    <?php 
                                    $cancellable_statuses = ['pending', 'confirmed', 'preparing'];
                                    $cancellation_window = 30; // minutes
                                    $can_cancel = in_array($order['order_status'], $cancellable_statuses) && $order['minutes_since_order'] <= $cancellation_window;
                                ?>
                                <?php if ($can_cancel): ?>
                                    <button onclick="cancelOrder(<?php echo $order['id']; ?>)" class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 text-sm">
                                        <i class="fas fa-times mr-2"></i>Cancel Order
                                    </button>
                                <?php elseif (in_array($order['order_status'], $cancellable_statuses) && $order['minutes_since_order'] > $cancellation_window): ?>
                                    <span class="text-xs text-gray-500 italic">
                                        <i class="fas fa-clock mr-1"></i>
                                        Cancellation window (<?php echo $cancellation_window; ?> min) expired
                                    </span>
                                <?php elseif ($order['order_status'] === 'cancelled'): ?>
                                    <span class="text-xs text-gray-500 italic">
                                        <i class="fas fa-ban mr-1"></i>
                                        Already Cancelled
                                    </span>
                                <?php elseif (in_array($order['order_status'], ['ready', 'out_for_delivery', 'delivered'])): ?>
                                    <span class="text-xs text-gray-500 italic">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        Cannot Cancel
                                    </span>
                                <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

<script>
        function reorderItems(orderId) {
            if (confirm('Add all items from this order to your cart?')) {
                // Add items to cart logic here
                alert('Items added to cart!');
                window.location.href = 'cart.php';
            }
        }

        function cancelOrder(orderId) {
            var cancelButton = event.target;
            var originalText = cancelButton.innerHTML;
            
            // Show loading state
            cancelButton.disabled = true;
            cancelButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Cancelling...';
            
            // Confirm cancellation
            var confirmMessage = 'Are you sure you want to cancel this order?\n\nNote: Orders can only be cancelled within 30 minutes of placing them.';
            if (!confirm(confirmMessage)) {
                // Restore button state
                cancelButton.disabled = false;
                cancelButton.innerHTML = originalText;
                return;
            }
            
            // Send cancellation request
            fetch('cancel_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'order_id=' + orderId
            })
            .then(function(response) {
                return response.json();
            })
            .then(function(data) {
                if (data.success) {
                    // Show success message
                    showNotification('Order #' + orderId + ' cancelled successfully', 'success');
                    
                    // Reload page to show updated status
                    setTimeout(function() {
                        window.location.reload();
                    }, 2000);
                    
                } else {
                    // Show error message
                    showNotification('Failed to cancel order: ' + data.error, 'error');
                    cancelButton.disabled = false;
                    cancelButton.innerHTML = originalText;
                }
            })
            .catch(function(error) {
                console.error('Error:', error);
                showNotification('An error occurred while cancelling order. Please try again.', 'error');
                cancelButton.disabled = false;
                cancelButton.innerHTML = originalText;
            });
        }

        function showNotification(message, type) {
            // Create notification element
            var notification = document.createElement('div');
            var className = 'fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg ';
            if (type === 'success') {
                className += 'bg-green-100 text-green-800 border border-green-200';
            } else {
                className += 'bg-red-100 text-red-800 border border-red-200';
            }
            notification.className = className;
            
            var iconClass = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle';
            notification.innerHTML = 
                '<div class="flex items-center">' +
                    '<i class="fas ' + iconClass + ' mr-2"></i>' +
                    '<span>' + message + '</span>' +
                '</div>';
            
            document.body.appendChild(notification);
            
            // Auto-remove after 5 seconds
            setTimeout(function() {
                notification.remove();
            }, 5000);
        }
    </script>
</body>
</html>