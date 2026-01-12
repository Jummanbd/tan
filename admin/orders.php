<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../includes/OrderHelpers.php';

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

$status_filter = $_GET['status'] ?? 'all';
$date_filter = $_GET['date'] ?? '';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = "Invalid request. Please try again.";
    } else {
        switch ($action) {
            case 'update_status':
                $order_id = (int)$_POST['order_id'];
                $new_status = $_POST['new_status'];
                
                try {
                    $db->beginTransaction();
                    
                    $stmt = $db->prepare("SELECT order_status FROM orders WHERE id = ?");
                    $stmt->execute([$order_id]);
                    $current_status = $stmt->fetch();
                    
                    if (!$current_status) {
                        throw new Exception("Order not found");
                    }
                    
                    $stmt = $db->prepare("UPDATE orders SET order_status = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$new_status, $order_id]);
                    
                    $db->commit();
                    $success = "Order #$order_id status updated to $new_status";
                    
                } catch (Exception $e) {
                    $db->rollback();
                    $error = "Failed to update order: " . $e->getMessage();
                }
                break;
                
            case 'assign_delivery':
                $order_id = (int)$_POST['order_id'];
                $delivery_staff_id = (int)$_POST['delivery_staff_id'];
                
                try {
                    $stmt = $db->prepare("
                        UPDATE orders 
                        SET delivery_partner_id = ?, order_status = 'out_for_delivery', updated_at = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$delivery_staff_id, $order_id]);
                    $success = "Delivery staff assigned to order #$order_id";
                    
                } catch (Exception $e) {
                    $error = "Failed to assign delivery: " . $e->getMessage();
                }
                break;
        }
    }
}

$where_clause = "1=1";
$params = [];

if ($status_filter !== 'all') {
    $where_clause .= " AND o.order_status = ?";
    $params[] = $status_filter;
}

if (!empty($date_filter)) {
    $where_clause .= " AND DATE(o.created_at) = ?";
    $params[] = $date_filter;
}

$stmt = $db->prepare("
    SELECT o.*, u.name as customer_name, u.phone as customer_phone,
           COALESCE(ds.name, 'Not Assigned') as delivery_staff_name, 
           COUNT(oi.id) as item_count
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    LEFT JOIN delivery_staff ds ON o.delivery_partner_id = ds.id
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE $where_clause
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

$stmt = $db->prepare("SELECT id, name FROM delivery_staff WHERE is_available = 1 ORDER BY name");
$stmt->execute();
$delivery_staff = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management - Restaurant Menu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <?php include 'header.php'; ?>

    <main class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <div class="px-4 py-6 sm:px-0">
            <?php if ($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <i class="fas fa-check-circle mr-2"></i><?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <i class="fas fa-exclamation-circle mr-2"></i><?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <div class="flex justify-between items-center">
                        <h2 class="text-lg font-medium text-gray-900">Order Management</h2>
                        <div class="flex items-center space-x-4">
                            <select onchange="location.href='orders.php?status=' + this.value + '&date=<?php echo $date_filter; ?>'" 
                                    class="border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border">
                                <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Orders</option>
                                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                <option value="preparing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="ready" <?php echo $status_filter === 'ready' ? 'selected' : ''; ?>>Ready</option>
                                <option value="out_for_delivery" <?php echo $status_filter === 'out_for_delivery' ? 'selected' : ''; ?>>Out for Delivery</option>
                                <option value="delivered" <?php echo $status_filter === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                            
                            <input type="date" 
                                   value="<?php echo $date_filter; ?>" 
                                   onchange="location.href='orders.php?status=<?php echo $status_filter; ?>&date=' + this.value"
                                   class="border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border">
                        </div>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order #</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Items</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Delivery</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($orders as $order): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        #<?php echo htmlspecialchars($order['order_number']); ?>
                                    </div>
                                    <div class="text-xs text-gray-500">ID: <?php echo $order['id']; ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($order['customer_name']); ?></div>
                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($order['customer_phone']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo $order['item_count']; ?> items
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">₹<?php echo number_format($order['total_amount'], 2); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php echo getOrderStatusBadge($order['order_status']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php echo getPaymentStatusBadge($order['payment_status']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo $order['delivery_staff_name'] ?: 'Not Assigned'; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <div><?php echo date('h:i A', strtotime($order['created_at'])); ?></div>
                                    <div class="text-xs"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                    <a href="order_details.php?id=<?php echo $order['id']; ?>" class="text-purple-600 hover:text-purple-900">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <?php if ($order['order_status'] === 'pending'): ?>
                                    <button onclick="updateOrderStatus(<?php echo $order['id']; ?>, 'confirmed')" 
                                            class="text-green-600 hover:text-green-900" title="Confirm Order">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button onclick="updateOrderStatus(<?php echo $order['id']; ?>, 'cancelled')" 
                                            class="text-red-600 hover:text-red-900" title="Cancel Order">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    <?php endif; ?>
                                    <?php if ($order['order_status'] === 'confirmed'): ?>
                                    <button onclick="updateOrderStatus(<?php echo $order['id']; ?>, 'preparing')" 
                                            class="text-blue-600 hover:text-blue-900" title="Start Preparing">
                                        <i class="fas fa-utensils"></i>
                                    </button>
                                    <?php endif; ?>
                                    <?php if ($order['order_status'] === 'preparing'): ?>
                                    <button onclick="updateOrderStatus(<?php echo $order['id']; ?>, 'ready')" 
                                            class="text-purple-600 hover:text-purple-900" title="Mark as Ready">
                                        <i class="fas fa-bell"></i>
                                    </button>
                                    <?php endif; ?>
                                    <?php if ($order['order_status'] === 'ready' && !$order['delivery_staff_id']): ?>
                                    <button onclick="showDeliveryModal(<?php echo $order['id']; ?>)" 
                                            class="text-orange-600 hover:text-orange-900" title="Assign Delivery">
                                        <i class="fas fa-truck"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <div id="deliveryModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Assign Delivery Staff</h3>
                <form id="deliveryForm" method="POST" action="orders.php">
                    <input type="hidden" name="action" value="assign_delivery">
                    <input type="hidden" name="order_id" id="deliveryOrderId">
<input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                    
                    <div class="mt-2 px-7 py-3">
                        <select name="delivery_staff_id" required class="w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border">
                            <?php foreach ($delivery_staff as $staff): ?>
                            <option value="<?php echo $staff['id']; ?>"><?php echo htmlspecialchars($staff['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="items-center px-4 py-3">
                        <button type="button" onclick="closeDeliveryModal()" class="px-4 py-2 bg-gray-300 text-gray-800 rounded-md hover:bg-gray-400 mr-2">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-orange-600 text-white rounded-md hover:bg-orange-700">Assign</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <form id="statusForm" method="POST" action="orders.php">
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="order_id" id="statusOrderId">
        <input type="hidden" name="new_status" id="newStatus">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
    </form>

    <script>
        function updateOrderStatus(orderId, newStatus) {
            if (confirm('Are you sure you want to update order #' + orderId + ' to ' + newStatus + '?')) {
                document.getElementById('statusOrderId').value = orderId;
                document.getElementById('newStatus').value = newStatus;
                document.getElementById('statusForm').submit();
            }
        }

        function showDeliveryModal(orderId) {
            document.getElementById('deliveryOrderId').value = orderId;
            document.getElementById('deliveryModal').classList.remove('hidden');
        }

        function closeDeliveryModal() {
            document.getElementById('deliveryModal').classList.add('hidden');
        }

        // Auto-refresh functionality
        function refreshOrders() {
            const status = document.querySelector('select[name="status"]').value;
            const date = document.querySelector('input[type="date"]').value;
            let url = 'orders.php?';
            if (status !== 'all') url += 'status=' + status + '&';
            if (date) url += 'date=' + date + '&';
            window.location.href = url.slice(0, -1);
        }

        // Auto-refresh every 30 seconds
        setInterval(refreshOrders, 30000);

        // Handle filter form submission
        document.addEventListener('DOMContentLoaded', function() {
            // Add current date to date filter if not set
            const dateInput = document.querySelector('input[type="date"]');
            if (!dateInput.value) {
                dateInput.value = new Date().toISOString().split('T')[0];
            }
        });
    </script>
</body>
</html>