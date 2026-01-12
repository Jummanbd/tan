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

$order_id = (int)$_GET['id'];
$error = '';
$success = '';

// Handle POST requests for status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = "Invalid request. Please try again.";
    } else {
        switch ($action) {
            case 'update_status':
                $new_status = $_POST['new_status'];
                
                try {
                    $db->beginTransaction();
                    
                    // Get current status
                    $stmt = $db->prepare("SELECT order_status FROM orders WHERE id = ?");
                    $stmt->execute([$order_id]);
                    $current_status = $stmt->fetch()['order_status'];
                    
                    // Update order status
                    $stmt = $db->prepare("UPDATE orders SET order_status = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$new_status, $order_id]);
                    
                    // Skip status history for now - table may not exist
                    
                    $db->commit();
                    $success = "Order status updated to $new_status";
                    
                } catch (Exception $e) {
                    $db->rollback();
                    $error = "Failed to update order: " . $e->getMessage();
                }
                break;
                
            case 'assign_delivery':
                $delivery_staff_id = (int)$_POST['delivery_staff_id'];
                
                try {
                    $stmt = $db->prepare("
                        UPDATE orders 
                        SET delivery_partner_id = ?, order_status = 'out_for_delivery', updated_at = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$delivery_staff_id, $order_id]);
                    $success = "Delivery staff assigned";
                    
                } catch (Exception $e) {
                    $error = "Failed to assign delivery: " . $e->getMessage();
                }
                break;
                
            case 'update_payment':
                $payment_status = $_POST['payment_status'];
                $payment_method = $_POST['payment_method'];
                
                try {
                    $stmt = $db->prepare("
                        UPDATE orders 
                        SET payment_status = ?, payment_method = ?, updated_at = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$payment_status, $payment_method, $order_id]);
                    $success = "Payment status updated";
                    
                } catch (Exception $e) {
                    $error = "Failed to update payment: " . $e->getMessage();
                }
                break;
                
            case 'update_item_quantity':
                $item_id = (int)$_POST['item_id'];
                $new_quantity = (int)$_POST['new_quantity'];
                
                try {
                    $db->beginTransaction();
                    
                    // Get current item details
                    $stmt = $db->prepare("
                        SELECT oi.*, mi.name as item_name 
                        FROM order_items oi 
                        LEFT JOIN menu_items mi ON oi.item_id = mi.id 
                        WHERE oi.id = ? AND oi.order_id = ?
                    ");
                    $stmt->execute([$item_id, $order_id]);
                    $item = $stmt->fetch();
                    
                    if (!$item) {
                        throw new Exception("Order item not found");
                    }
                    
                    if ($new_quantity < 1) {
                        throw new Exception("Quantity must be at least 1");
                    }
                    
                    if ($new_quantity > 99) {
                        throw new Exception("Quantity cannot exceed 99");
                    }
                    
                    // Update quantity and total price
                    $new_total_price = $new_quantity * $item['unit_price'];
                    $stmt = $db->prepare("
                        UPDATE order_items 
                        SET quantity = ?, total_price = ?, updated_at = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$new_quantity, $new_total_price, $item_id]);
                    
                    // Recalculate order total
                    $stmt = $db->prepare("
                        SELECT SUM(total_price) as new_subtotal 
                        FROM order_items 
                        WHERE order_id = ?
                    ");
                    $stmt->execute([$order_id]);
                    $new_subtotal = $stmt->fetch()['new_subtotal'];
                    
                    // Update order totals
                    $stmt = $db->prepare("
                        UPDATE orders 
                        SET subtotal = ?, total_amount = subtotal + COALESCE(delivery_fee, 0) + COALESCE(tax_amount, 0) - COALESCE(discount_amount, 0), updated_at = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$new_subtotal, $order_id]);
                    
                    $db->commit();
                    $success = "Quantity updated for {$item['item_name']} to {$new_quantity}";
                    
                } catch (Exception $e) {
                    $db->rollback();
                    $error = "Failed to update quantity: " . $e->getMessage();
                }
                break;
                
case 'remove_item':
                $item_id = (int)$_POST['item_id'];
                
                try {
                    $db->beginTransaction();
                    
                    // Get current item details
                    $stmt = $db->prepare("
                        SELECT oi.*, mi.name as item_name 
                        FROM order_items oi 
                        LEFT JOIN menu_items mi ON oi.item_id = mi.id 
                        WHERE oi.id = ? AND oi.order_id = ?
                    ");
                    $stmt->execute([$item_id, $order_id]);
                    $item = $stmt->fetch();
                    
                    if (!$item) {
                        throw new Exception("Order item not found");
                    }
                    
                    // Remove item
                    $stmt = $db->prepare("
                        DELETE FROM order_items 
                        WHERE id = ? AND order_id = ?
                    ");
                    $stmt->execute([$item_id, $order_id]);
                    
                    // Recalculate order total
                    $stmt = $db->prepare("
                        SELECT SUM(total_price) as new_subtotal 
                        FROM order_items 
                        WHERE order_id = ?
                    ");
                    $stmt->execute([$order_id]);
                    $result = $stmt->fetch();
                    $new_subtotal = $result['new_subtotal'] ?? 0;
                    
                    // Update order totals
                    $stmt = $db->prepare("
                        UPDATE orders 
                        SET subtotal = ?, total_amount = subtotal + COALESCE(delivery_fee, 0) + COALESCE(tax_amount, 0) - COALESCE(discount_amount, 0), updated_at = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$new_subtotal, $order_id]);
                    
                    $db->commit();
                    $success = "Item '{$item['item_name']}' removed from order";
                    
                } catch (Exception $e) {
                    $db->rollback();
                    $error = "Failed to remove item: " . $e->getMessage();
                }
                break;
                
            case 'add_item':
                $menu_item_id = (int)$_POST['menu_item_id'];
                $quantity = (int)$_POST['quantity'];
                $customizations = $_POST['customizations'] ?? '';
                
                try {
                    $db->beginTransaction();
                    
                    if ($quantity < 1) {
                        throw new Exception("Quantity must be at least 1");
                    }
                    
                    // Get menu item details
                    $stmt = $db->prepare("
                        SELECT id, name, price 
                        FROM menu_items 
                        WHERE id = ? AND is_available = 1
                    ");
                    $stmt->execute([$menu_item_id]);
                    $menu_item = $stmt->fetch();
                    
                    if (!$menu_item) {
                        throw new Exception("Menu item not found or unavailable");
                    }
                    
                    // Check if item already exists in order
                    $stmt = $db->prepare("
                        SELECT id, quantity 
                        FROM order_items 
                        WHERE order_id = ? AND item_id = ?
                    ");
                    $stmt->execute([$order_id, $menu_item_id]);
                    $existing_item = $stmt->fetch();
                    
                    if ($existing_item) {
                        // Update existing item quantity
                        $new_quantity = $existing_item['quantity'] + $quantity;
                        $new_total_price = $new_quantity * $menu_item['price'];
                        
                        $stmt = $db->prepare("
                            UPDATE order_items 
                            SET quantity = ?, total_price = ?, customizations = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([$new_quantity, $new_total_price, $customizations, $existing_item['id']]);
                        
                        $success_message = "Added {$quantity} more {$menu_item['name']} to order";
                    } else {
                        // Add new item
                        $total_price = $quantity * $menu_item['price'];
                        
                        $stmt = $db->prepare("
                            INSERT INTO order_items (order_id, item_id, quantity, unit_price, total_price, customizations) 
                            VALUES (?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$order_id, $menu_item_id, $quantity, $menu_item['price'], $total_price, $customizations]);
                        
                        $success_message = "Added {$menu_item['name']} to order";
                    }
                    
                    // Recalculate order total
                    $stmt = $db->prepare("
                        SELECT SUM(total_price) as new_subtotal 
                        FROM order_items 
                        WHERE order_id = ?
                    ");
                    $stmt->execute([$order_id]);
                    $new_subtotal = $stmt->fetch()['new_subtotal'];
                    
                    // Update order totals
                    $stmt = $db->prepare("
                        UPDATE orders 
                        SET subtotal = ?, total_amount = subtotal + COALESCE(delivery_fee, 0) + COALESCE(tax_amount, 0) - COALESCE(discount_amount, 0), updated_at = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$new_subtotal, $order_id]);
                    
                    $db->commit();
                    $success = $success_message;
                    
                } catch (Exception $e) {
                    $db->rollback();
                    $error = "Failed to add item: " . $e->getMessage();
                }
                break;
        }
    }
}

// Get order details
try {
    $stmt = $db->prepare("
        SELECT o.*, u.name as customer_name, u.phone as customer_phone, u.email as customer_email,
               ds.name as delivery_staff_name, ds.phone as delivery_staff_phone
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        LEFT JOIN delivery_staff ds ON o.delivery_partner_id = ds.id
        WHERE o.id = ?
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        header('Location: orders.php?error=' . urlencode('Order not found'));
        exit();
    }
    
    // Get order items
    try {
        $stmt = $db->prepare("
            SELECT oi.*, mi.name as item_name, mi.image_url as item_image
            FROM order_items oi
            LEFT JOIN menu_items mi ON oi.item_id = mi.id
            WHERE oi.order_id = ?
            ORDER BY oi.id
        ");
        $stmt->execute([$order_id]);
        $order_items = $stmt->fetchAll();
    } catch (Exception $e) {
        $order_items = [];
        error_log("Order items query error: " . $e->getMessage());
    }
    
    // Get order status history - skip for now as table may not exist
    $status_history = [];
    
} catch (Exception $e) {
    $error = "Error loading order: " . $e->getMessage();
    $order = null;
    $order_items = [];
    $status_history = [];
}

// Get delivery staff list
$stmt = $db->prepare("SELECT id, name, phone FROM delivery_staff WHERE is_available = 1 ORDER BY name");
$stmt->execute();
$delivery_staff_list = $stmt->fetchAll();

// Get available menu items with categories
try {
    $stmt = $db->prepare("
        SELECT mi.id, mi.name, mi.price, mi.is_available, mc.name as category_name
        FROM menu_items mi
        LEFT JOIN menu_categories mc ON mi.category_id = mc.id
        WHERE mi.is_available = 1
        ORDER BY mc.name, mi.name
    ");
    $stmt->execute();
    $menu_items_list = $stmt->fetchAll();
} catch (Exception $e) {
    $menu_items_list = [];
    error_log("Menu items query error: " . $e->getMessage());
}

// Group menu items by category
$menu_items_by_category = [];
foreach ($menu_items_list as $item) {
    $category_name = $item['category_name'] ?? 'Uncategorized';
    $menu_items_by_category[$category_name][] = $item;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details #<?php echo htmlspecialchars($order['order_number']); ?> - Restaurant Menu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <?php include 'header.php'; ?>

    <main class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <div class="px-4 py-6 sm:px-0">
            <!-- Success/Error Messages -->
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

            <!-- Order Header -->
            <div class="bg-white shadow rounded-lg mb-6">
                <div class="px-6 py-4 border-b border-gray-200">
                    <div class="flex justify-between items-center">
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900">
                                Order #<?php echo htmlspecialchars($order['order_number'] ?? 'N/A'); ?>
                            </h1>
                            <p class="text-gray-600">Placed on <?php echo isset($order['created_at']) ? date('F j, Y g:i A', strtotime($order['created_at'])) : 'Unknown'; ?></p>
                        </div>
                        <div class="flex items-center space-x-4">
                            <?php echo getOrderStatusBadge($order['order_status'] ?? 'pending'); ?>
                            <?php echo getPaymentStatusBadge($order['payment_status'] ?? 'pending'); ?>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 p-6">
                    <!-- Customer Information -->
                    <div class="lg:col-span-1">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">
                            <i class="fas fa-user text-purple-600 mr-2"></i>Customer Information
                        </h3>
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm font-medium text-gray-500">Name</label>
                                <p class="text-gray-900"><?php echo htmlspecialchars($order['customer_name'] ?? 'N/A'); ?></p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Phone</label>
                                <p class="text-gray-900"><?php echo htmlspecialchars($order['customer_phone'] ?? 'N/A'); ?></p>
                            </div>
                            <?php if (!empty($order['customer_email'])): ?>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Email</label>
                                <p class="text-gray-900"><?php echo htmlspecialchars($order['customer_email']); ?></p>
                            </div>
                            <?php endif; ?>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Delivery Address</label>
                                <p class="text-gray-900"><?php echo nl2br(htmlspecialchars($order['customer_address'] ?? 'N/A')); ?></p>
                            </div>
                            <?php if (!empty($order['special_instructions'])): ?>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Special Instructions</label>
                                <p class="text-gray-900"><?php echo nl2br(htmlspecialchars($order['special_instructions'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Order Summary -->
                    <div class="lg:col-span-1">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">
                            <i class="fas fa-receipt text-purple-600 mr-2"></i>Order Summary
                        </h3>
                        <div class="space-y-3">
<div class="flex justify-between">
                                <span class="text-gray-600">Subtotal:</span>
                                <span class="font-medium">₹<?php echo number_format($order['subtotal'] ?? 0, 2); ?></span>
                            </div>
                            <?php if (($order['discount_amount'] ?? 0) > 0): ?>
                            <div class="flex justify-between text-green-600">
                                <span>Discount:</span>
                                <span>-₹<?php echo number_format($order['discount_amount'], 2); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Delivery Fee:</span>
                                <span class="font-medium">₹<?php echo number_format($order['delivery_fee'] ?? 0, 2); ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Tax:</span>
                                <span class="font-medium">₹<?php echo number_format($order['tax_amount'] ?? 0, 2); ?></span>
                            </div>
                            <?php if (($order['tax_amount'] ?? 0) > 0): ?>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Tax:</span>
                                <span class="font-medium">₹<?php echo number_format($order['tax_amount'], 2); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if (($order['delivery_fee'] ?? 0) > 0): ?>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Delivery Fee:</span>
                                <span class="font-medium">₹<?php echo number_format($order['delivery_fee'], 2); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if (($order['discount_amount'] ?? 0) > 0): ?>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Discount:</span>
                                <span class="font-medium text-green-600">-₹<?php echo number_format($order['discount_amount'], 2); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="border-t pt-3">
                                <div class="flex justify-between text-lg">
                                    <span class="font-semibold">Total:</span>
                                    <span class="font-bold text-purple-600">₹<?php echo number_format($order['total_amount'] ?? 0, 2); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Delivery Information -->
                    <div class="lg:col-span-1">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">
                            <i class="fas fa-truck text-purple-600 mr-2"></i>Delivery Information
                        </h3>
                        <?php if (!empty($order['delivery_staff_name'])): ?>
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm font-medium text-gray-500">Delivery Person</label>
                                <p class="text-gray-900"><?php echo htmlspecialchars($order['delivery_staff_name'] ?? 'N/A'); ?></p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Phone</label>
                                <p class="text-gray-900"><?php echo htmlspecialchars($order['delivery_staff_phone'] ?? 'N/A'); ?></p>
                            </div>
                            <?php if (!empty($order['actual_delivery_time'])): ?>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Delivered At</label>
                                <p class="text-gray-900"><?php echo date('F j, Y g:i A', strtotime($order['actual_delivery_time'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-8">
                            <p class="text-gray-500 mb-4">No delivery staff assigned</p>
                            <button onclick="showDeliveryAssignModal()" 
                                    class="bg-orange-600 text-white px-4 py-2 rounded-md hover:bg-orange-700">
                                <i class="fas fa-user-plus mr-2"></i>Assign Delivery Staff
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Order Items -->
            <div class="bg-white shadow rounded-lg mb-6">
                <div class="px-6 py-4 border-b border-gray-200">
                    <div class="flex justify-between items-center">
                        <h3 class="text-lg font-semibold text-gray-900">
                            <i class="fas fa-utensils text-purple-600 mr-2"></i>Order Items
                        </h3>
                        <button onclick="showAddItemModal()" 
                                class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 text-sm">
                            <i class="fas fa-plus mr-2"></i>Add Item
                        </button>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Image</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Item</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Qty</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($order_items as $item): ?>
                            <tr id="item-row-<?php echo $item['id']; ?>">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if (!empty($item['item_image'])): ?>
                                        <img src="../<?php echo htmlspecialchars($item['item_image']); ?>" 
                                             alt="<?php echo htmlspecialchars($item['item_name'] ?? 'Item'); ?>" 
                                             class="h-12 w-12 rounded object-cover">
                                    <?php else: ?>
                                        <div class="h-12 w-12 bg-gray-200 rounded flex items-center justify-center">
                                            <i class="fas fa-image text-gray-400"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($item['item_name'] ?? 'Unknown Item'); ?></div>
                                    <?php if (!empty($item['customizations'])): ?>
                                    <div class="text-sm text-gray-500">Custom: <?php echo htmlspecialchars($item['customizations']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    ₹<?php echo number_format($item['unit_price'] ?? 0, 2); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center space-x-2">
                                        <button onclick="updateQuantity(<?php echo $item['id']; ?>, <?php echo $item['quantity']; ?>, -1)" 
                                                class="w-8 h-8 rounded-full bg-gray-200 hover:bg-gray-300 flex items-center justify-center text-gray-600">
                                            <i class="fas fa-minus text-xs"></i>
                                        </button>
                                        <input type="number" 
                                               id="qty-<?php echo $item['id']; ?>" 
                                               value="<?php echo $item['quantity']; ?>" 
                                               min="1" 
                                               max="99"
                                               onchange="updateQuantity(<?php echo $item['id']; ?>, this.value, 0)"
                                               class="w-16 text-center border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 text-sm">
                                        <button onclick="updateQuantity(<?php echo $item['id']; ?>, <?php echo $item['quantity']; ?>, 1)" 
                                                class="w-8 h-8 rounded-full bg-gray-200 hover:bg-gray-300 flex items-center justify-center text-gray-600">
                                            <i class="fas fa-plus text-xs"></i>
                                        </button>
                                        <button onclick="applyQuantityChange(<?php echo $item['id']; ?>)" 
                                                class="px-2 py-1 bg-purple-600 text-white text-xs rounded hover:bg-purple-700">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    ₹<span id="total-<?php echo $item['id']; ?>"><?php echo number_format($item['total_price'] ?? 0, 2); ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button onclick="removeItem(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['item_name'] ?? 'Item'); ?>')" 
                                            class="text-red-600 hover:text-red-900" title="Remove Item">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            
        </div>
    </main>

    <!-- Delivery Assignment Modal -->
    <div id="deliveryModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Assign Delivery Staff</h3>
                <form id="deliveryForm" method="POST" action="order_details.php?id=<?php echo $order_id; ?>">
                    <input type="hidden" name="action" value="assign_delivery">
<input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                    
                    <div class="mt-2 px-7 py-3">
                        <select name="delivery_staff_id" required class="w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border">
                            <?php foreach ($delivery_staff_list as $staff): ?>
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

    <!-- Status Update Form (Hidden) -->
    <form id="statusForm" method="POST" action="order_details.php?id=<?php echo $order_id; ?>">
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="new_status" id="newStatus">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
    </form>

    <!-- Quantity Update Form (Hidden) -->
    <form id="quantityForm" method="POST" action="order_details.php?id=<?php echo $order_id; ?>">
        <input type="hidden" name="action" value="update_item_quantity">
        <input type="hidden" name="item_id" id="itemId">
        <input type="hidden" name="new_quantity" id="newQuantity">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
    </form>

    <!-- Remove Item Form (Hidden) -->
    <form id="removeForm" method="POST" action="order_details.php?id=<?php echo $order_id; ?>">
        <input type="hidden" name="action" value="remove_item">
        <input type="hidden" name="item_id" id="removeItemId">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
    </form>

    <!-- Add Item Modal -->
    <div id="addItemModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-10 mx-auto p-5 border w-11/12 max-w-2xl shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg leading-6 font-medium text-gray-900">Add Item to Order</h3>
                    <button onclick="closeAddItemModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <form id="addItemForm" method="POST" action="order_details.php?id=<?php echo $order_id; ?>">
                    <input type="hidden" name="action" value="add_item">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Select Item</label>
                            <select name="menu_item_id" id="menuItemSelect" required 
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500">
                                <option value="">Choose an item...</option>
                                <?php foreach ($menu_items_by_category as $category_name => $items): ?>
                                    <optgroup label="<?php echo htmlspecialchars($category_name); ?>">
                                        <?php foreach ($items as $item): ?>
                                            <option value="<?php echo $item['id']; ?>" data-price="<?php echo $item['price']; ?>">
                                                <?php echo htmlspecialchars($item['name']); ?> - ₹<?php echo number_format($item['price'], 2); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Quantity</label>
                                <input type="number" name="quantity" id="addItemQuantity" min="1" max="99" value="1" required
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Total Price</label>
                                <div class="bg-gray-100 px-3 py-2 rounded-md">
                                    ₹<span id="addItemTotal">0.00</span>
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Customizations (Optional)</label>
                            <textarea name="customizations" rows="3" 
                                      class="w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500"
                                      placeholder="Special instructions, dietary requirements, etc."></textarea>
                        </div>
                    </div>
                    
                    <div class="mt-6 flex justify-end space-x-3">
                        <button type="button" onclick="closeAddItemModal()" 
                                class="px-4 py-2 bg-gray-300 text-gray-800 rounded-md hover:bg-gray-400">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">
                            <i class="fas fa-plus mr-2"></i>Add to Order
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showDeliveryAssignModal() {
            document.getElementById('deliveryModal').classList.remove('hidden');
        }

        function closeDeliveryModal() {
            document.getElementById('deliveryModal').classList.add('hidden');
        }

        function updateOrderStatus(newStatus) {
            if (confirm('Are you sure you want to update order status to ' + newStatus + '?')) {
                document.getElementById('newStatus').value = newStatus;
                document.getElementById('statusForm').submit();
            }
        }

        function updateQuantity(itemId, currentQty, change) {
            const input = document.getElementById('qty-' + itemId);
            let newQty = currentQty;
            
            if (change !== 0) {
                newQty = currentQty + change;
            } else {
                newQty = parseInt(input.value) || currentQty;
            }
            
            // Validate quantity
            if (newQty < 1) newQty = 1;
            if (newQty > 99) newQty = 99;
            
            input.value = newQty;
            
            // Update displayed total
            const unitPrice = parseFloat(document.getElementById('item-row-' + itemId).querySelector('td:nth-child(3)').textContent.replace('₹', ''));
            const newTotal = (unitPrice * newQty).toFixed(2);
            document.getElementById('total-' + itemId).textContent = newTotal;
            
            return newQty;
        }

        function applyQuantityChange(itemId) {
            const newQty = document.getElementById('qty-' + itemId).value;
            
            if (confirm('Update quantity to ' + newQty + '?')) {
                document.getElementById('itemId').value = itemId;
                document.getElementById('newQuantity').value = newQty;
                document.getElementById('quantityForm').submit();
            }
        }

        function removeItem(itemId, itemName) {
            if (confirm('Are you sure you want to remove "' + itemName + '" from this order?')) {
                document.getElementById('removeItemId').value = itemId;
                document.getElementById('removeForm').submit();
            }
        }

        // Add item modal functions
        function showAddItemModal() {
            document.getElementById('addItemModal').classList.remove('hidden');
            updateAddItemTotal();
        }

        function closeAddItemModal() {
            document.getElementById('addItemModal').classList.add('hidden');
            document.getElementById('addItemForm').reset();
            updateAddItemTotal();
        }

        function updateAddItemTotal() {
            const select = document.getElementById('menuItemSelect');
            const quantity = document.getElementById('addItemQuantity').value;
            const selectedOption = select.options[select.selectedIndex];
            const price = selectedOption ? parseFloat(selectedOption.dataset.price) || 0 : 0;
            const total = price * quantity;
            document.getElementById('addItemTotal').textContent = total.toFixed(2);
        }

        // Auto-update totals when quantity changes
        document.addEventListener('DOMContentLoaded', function() {
            const quantityInputs = document.querySelectorAll('input[type="number"]');
            quantityInputs.forEach(input => {
                input.addEventListener('input', function() {
                    const itemId = this.id.replace('qty-', '');
                    const newQty = parseInt(this.value) || 1;
                    updateQuantity(parseInt(itemId), newQty, 0);
                });
            });

            // Add item form listeners
            const menuItemSelect = document.getElementById('menuItemSelect');
            const addItemQuantity = document.getElementById('addItemQuantity');
            
            if (menuItemSelect) {
                menuItemSelect.addEventListener('change', updateAddItemTotal);
            }
            
            if (addItemQuantity) {
                addItemQuantity.addEventListener('input', updateAddItemTotal);
            }
        });
    </script>
</body>
</html>