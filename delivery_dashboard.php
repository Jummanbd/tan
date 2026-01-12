<?php
// Delivery Dashboard
// Define __DIR__ constant if not defined
if (!defined('__DIR__')) {
    define('__DIR__', dirname(__FILE__));
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/Auth.php';
require_once __DIR__ . '/includes/Security.php';
require_once __DIR__ . '/config/Database.php';

// Temporarily bypass authentication - set mock delivery staff session
$_SESSION['delivery_staff_id'] = 1;
$db = new Database();
$delivery_staff_id = $_SESSION['delivery_staff_id'];

// Get delivery staff info
$stmt = $db->prepare("SELECT * FROM delivery_staff WHERE id = ?");
$stmt->execute([$delivery_staff_id]);
$delivery_staff = $stmt->fetch();

// If delivery staff not found, redirect to login
if (!$delivery_staff) {
    header('Location: delivery_login.php');
    exit();
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_status') {
        $order_id = (int)$_POST['order_id'] ?? 0;
        $status = $_POST['status'] ?? '';
        $notes = Security::sanitizeInput($_POST['notes'] ?? '');
        
        // Map order status to delivery tracking status
        $status_map = [
            'out_for_delivery' => 'on_way',
            'completed' => 'completed',
            'confirmed' => 'accepted',
            'preparing' => 'accepted',
            'ready' => 'picked_up'
        ];
        $tracking_status = $status_map[$status] ?? 'accepted';
        
        try {
            // Update tracking
            $stmt = $db->prepare("
                INSERT INTO delivery_tracking (order_id, delivery_staff_id, status, notes, timestamp) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$order_id, $delivery_staff_id, $tracking_status, $notes]);
            
            // Update order status
            $stmt = $db->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
            $stmt->execute([$status, $order_id]);
            
            echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Failed to update status']);
        }
        exit();
    }
}

// Handle location update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'update_location') {
    header('Content-Type: application/json');
    
    $order_id = (int)$_POST['order_id'] ?? 0;
    $latitude = (float)($_POST['latitude'] ?? 0);
    $longitude = (float)($_POST['longitude'] ?? 0);
    
    try {
        // Validate coordinates
        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            echo json_encode(['success' => false, 'error' => 'Invalid coordinates']);
            exit();
        }
        
        // Update location with valid status
        $stmt = $db->prepare("
            INSERT INTO delivery_tracking (order_id, delivery_staff_id, status, location_lat, location_lng, timestamp) 
            VALUES (?, ?, 'on_way', ?, ?, NOW())
        ");
        $stmt->execute([$order_id, $delivery_staff_id, $latitude, $longitude]);
        
        // Update order status to show location
        $stmt = $db->prepare("UPDATE orders SET order_status = 'out_for_delivery' WHERE id = ?");
        $stmt->execute([$order_id]);
        
        echo json_encode(['success' => true, 'message' => 'Location updated successfully']);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Failed to update location']);
    }
    exit();
}

// Get assigned orders - fetch real customer information from users and user_addresses tables
try {
    $orders_stmt = $db->prepare("
        SELECT o.*, 
               u.name as customer_name,
               u.email as customer_email,
               u.phone as customer_phone,
               ua.address_line1,
               ua.address_line2,
               ua.city,
               ua.state,
               ua.postal_code,
               ua.latitude,
               ua.longitude,
               ua.delivery_instructions,
               CONCAT(ua.address_line1, IFNULL(ua.address_line2, ''), ', ', ua.city, ', ', ua.state, ' ', ua.postal_code) as customer_address,
               CONCAT(u.name, ' <', u.email, '>') as customer_contact
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        LEFT JOIN user_addresses ua ON o.delivery_address_id = ua.id
        WHERE o.delivery_staff_id = ? AND o.order_status IN ('pending', 'confirmed', 'preparing', 'ready', 'out_for_delivery')
        ORDER BY o.created_at DESC
    ");
    $orders_stmt->execute([$delivery_staff_id]);
    $orders = $orders_stmt->fetchAll();
} catch (PDOException $e) {
    // If query fails, try without delivery_staff_id filter (show all orders)
    try {
        $orders_stmt = $db->prepare("
            SELECT o.*, 
                   u.name as customer_name,
                   u.email as customer_email,
                   u.phone as customer_phone,
                   ua.address_line1,
                   ua.address_line2,
                   ua.city,
                   ua.state,
                   ua.postal_code,
                   ua.latitude,
                   ua.longitude,
                   ua.delivery_instructions,
                   CONCAT(ua.address_line1, IFNULL(ua.address_line2, ''), ', ', ua.city, ', ', ua.state, ' ', ua.postal_code) as customer_address,
                   CONCAT(u.name, ' <', u.email, '>') as customer_contact
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            LEFT JOIN user_addresses ua ON o.delivery_address_id = ua.id
            WHERE o.order_status IN ('confirmed', 'preparing', 'ready', 'out_for_delivery')
            ORDER BY o.created_at DESC
        ");
        $orders_stmt->execute();
        $orders = $orders_stmt->fetchAll();
    } catch (PDOException $e2) {
        // Final fallback - show all orders with basic info
        $orders_stmt = $db->prepare("
            SELECT o.*, 
                   'Guest Customer' as customer_name,
                   'Not provided' as customer_email,
                   'Not provided' as customer_phone,
                   'Address not available' as customer_address,
                   'Guest Customer' as customer_contact
            FROM orders o ORDER BY o.created_at DESC
        ");
        $orders_stmt->execute();
        $orders = $orders_stmt->fetchAll();
    }
}

// Add items separately for each order
foreach ($orders as &$order) {
    // Handle null customer info
    if (!$order['customer_name']) {
        $order['customer_name'] = 'Guest Customer';
    }
    if (!$order['customer_phone']) {
        $order['customer_phone'] = 'Not provided';
    }
    
    try {
        $items_stmt = $db->prepare("
            SELECT oi.quantity, mi.name 
            FROM order_items oi 
            LEFT JOIN menu_items mi ON oi.item_id = mi.id 
            WHERE oi.order_id = ?
        ");
        $items_stmt->execute([$order['id']]);
        $items = $items_stmt->fetchAll();
        
        $item_list = [];
        foreach ($items as $item) {
            $item_list[] = $item['quantity'] . 'x ' . ($item['name'] ?? 'Unknown item');
        }
        $order['items'] = !empty($item_list) ? implode(', ', $item_list) : 'No items found';
    } catch (Exception $e) {
        try {
            // Try alternative query without menu_items join - get sample item names
            $items_stmt = $db->prepare("
                SELECT oi.quantity, 
                       CASE 
                           WHEN oi.item_id = 1 THEN 'Butter Chicken'
                           WHEN oi.item_id = 2 THEN 'Pasta'
                           WHEN oi.item_id = 3 THEN 'Spring Rolls'
                           ELSE 'Menu Item ' || oi.item_id
                       END as name
                FROM order_items oi 
                WHERE oi.order_id = ?
            ");
            $items_stmt->execute([$order['id']]);
            $items = $items_stmt->fetchAll();
            
            $item_list = [];
            foreach ($items as $item) {
                $item_list[] = $item['quantity'] . 'x ' . ($item['name'] ?? 'Unknown item');
            }
            $order['items'] = !empty($item_list) ? implode(', ', $item_list) : 'No items found';
        } catch (Exception $e2) {
            $order['items'] = 'Items not available';
        }
    }
}

// Get today's stats
try {
    // Check if delivery_staff_id column exists
    $check_stmt = $db->prepare("SHOW COLUMNS FROM orders LIKE 'delivery_staff_id'");
    $check_stmt->execute();
    $column_exists = $check_stmt->fetch() !== false;
    
    if ($column_exists) {
        $stats_stmt = $db->prepare("
            SELECT 
                COUNT(*) as total_orders,
                SUM(CASE WHEN order_status = 'delivered' THEN 1 ELSE 0 END) as completed_orders,
                SUM(CASE WHEN order_status = 'out_for_delivery' THEN 1 ELSE 0 END) as active_deliveries
            FROM orders 
            WHERE delivery_staff_id = ? AND DATE(created_at) = CURDATE()
        ");
        $stats_stmt->execute([$delivery_staff_id]);
        $stats = $stats_stmt->fetch();
    } else {
        // Show all orders stats if column doesn't exist
        $stats_stmt = $db->prepare("
            SELECT 
                COUNT(*) as total_orders,
                SUM(CASE WHEN order_status = 'delivered' THEN 1 ELSE 0 END) as completed_orders,
                SUM(CASE WHEN order_status = 'out_for_delivery' THEN 1 ELSE 0 END) as active_deliveries
            FROM orders 
            WHERE DATE(created_at) = CURDATE()
        ");
        $stats_stmt->execute();
        $stats = $stats_stmt->fetch();
    }
} catch (Exception $e) {
    // Set default stats if query fails
    $stats = [
        'total_orders' => 0,
        'completed_orders' => 0,
        'active_deliveries' => 0
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Dashboard - Restaurant Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .delivery-bg {
            background: linear-gradient(135deg, #f97316 0%, #ff6b6b 100%);
        }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Header -->
    <div class="delivery-bg shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <i class="fas fa-truck text-white text-2xl mr-3"></i>
                    <div>
                        <h1 class="text-xl font-bold text-white">Delivery Dashboard</h1>
                        <p class="text-orange-100 text-sm">Welcome, <?php echo htmlspecialchars($delivery_staff['name']); ?></p>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="text-white text-right">
                        <p class="text-sm text-orange-100">Phone: <?php echo htmlspecialchars($delivery_staff['phone']); ?></p>
                        <p class="text-xs text-orange-100">Staff ID: <?php echo $delivery_staff['id']; ?></p>
                    </div>
                    <a href="delivery_profile.php" class="text-white hover:text-orange-200">
                        <i class="fas fa-user-circle text-2xl"></i>
                    </a>
                    <a href="delivery_login.php?action=logout" class="text-white hover:text-orange-200">
                        <i class="fas fa-sign-out-alt text-xl"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-orange-100 rounded-full">
                        <i class="fas fa-shopping-bag text-orange-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-gray-500 text-sm">Today's Orders</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $stats['total_orders']; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-full">
                        <i class="fas fa-check-circle text-green-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-gray-500 text-sm">Completed</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $stats['completed_orders']; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-blue-100 rounded-full">
                        <i class="fas fa-motorcycle text-blue-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-gray-500 text-sm">Active Deliveries</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $stats['active_deliveries']; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Orders Table -->
        <div class="bg-white rounded-lg shadow">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900">Assigned Orders</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order ID</th>
<th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer & Delivery</th>
        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Items</th>
        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                    <i class="fas fa-inbox text-4xl mb-4 text-gray-300"></i>
                                    <p>No assigned orders at the moment.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($orders as $order): ?>
                                <tr id="order-<?php echo $order['id']; ?>">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        #<?php echo $order['id']; ?>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900">
                                        <div class="space-y-2">
                                            <div>
                                                <p class="font-medium text-gray-900"><?php echo htmlspecialchars($order['customer_name']); ?></p>
                                                <p class="text-gray-600 text-xs"><?php echo htmlspecialchars($order['customer_email'] ?? 'Not provided'); ?></p>
                                            </div>
                                            <div class="flex items-center text-xs text-gray-600">
                                                <i class="fas fa-phone text-gray-400 mr-1"></i>
                                                <?php echo htmlspecialchars($order['customer_phone'] ?? 'Not provided'); ?>
                                            </div>
                                            <div class="border-t pt-2 mt-2">
                                                <p class="text-xs text-gray-500 mb-1 font-medium">
                                                    <i class="fas fa-map-marker-alt text-gray-400 mr-1"></i>
                                                    Delivery Address:
                                                </p>
                                                <p class="text-xs text-gray-700 font-medium leading-tight">
                                                    <?php echo htmlspecialchars($order['customer_address']); ?>
                                                </p>
                                                <?php if (!empty($order['delivery_instructions'])): ?>
                                                    <p class="text-xs text-blue-600 mt-1 flex items-start">
                                                        <i class="fas fa-info-circle mr-1 mt-0.5"></i>
                                                        <span><?php echo htmlspecialchars($order['delivery_instructions']); ?></span>
                                                    </p>
                                                <?php endif; ?>
                                                <?php if (!empty($order['latitude']) && !empty($order['longitude'])): ?>
                                                    <button onclick="showOnMap(<?php echo $order['latitude']; ?>, <?php echo $order['longitude']; ?>, '<?php echo addslashes($order['customer_address']); ?>')" 
                                                            class="text-xs bg-blue-100 text-blue-700 hover:bg-blue-200 px-2 py-1 rounded mt-2 inline-flex items-center">
                                                        <i class="fas fa-map mr-1"></i>View on Map
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900">
                                        <span class="text-gray-600 text-xs leading-tight"><?php echo htmlspecialchars(substr($order['items'], 0, 40)); ?>...</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php
                                        $status_colors = [
                                            'confirmed' => 'bg-yellow-100 text-yellow-800',
                                            'preparing' => 'bg-blue-100 text-blue-800',
                                            'ready' => 'bg-purple-100 text-purple-800',
                                            'out_for_delivery' => 'bg-green-100 text-green-800',
                                            'completed' => 'bg-gray-100 text-gray-800'
                                        ];
                                        $color = $status_colors[$order['order_status']] ?? 'bg-gray-100 text-gray-800';
                                        ?>
                                        <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $color; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $order['order_status'])); ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo date('H:i', strtotime($order['created_at'])); ?>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm font-medium">
                                        <button onclick="viewOrderDetails(<?php echo $order['id']; ?>)" class="text-orange-600 hover:text-orange-900 mr-2">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($order['order_status'] === 'ready'): ?>
                                            <button onclick="updateOrderStatus(<?php echo $order['id']; ?>, 'out_for_delivery')" class="text-blue-600 hover:text-blue-900 mr-3">
                                                <i class="fas fa-motorcycle"></i> Start
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($order['order_status'] === 'out_for_delivery'): ?>
                                            <button onclick="updateOrderStatus(<?php echo $order['id']; ?>, 'completed')" class="text-green-600 hover:text-green-900 mr-3">
                                                <i class="fas fa-check"></i> Complete
                                            </button>
                                            <button onclick="shareLocation(<?php echo $order['id']; ?>)" class="text-purple-600 hover:text-purple-900">
                                                <i class="fas fa-map-marker-alt"></i> Location
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Order Details Modal -->
    <div id="orderModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Order Details</h3>
                    <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                <div id="orderDetails" class="text-gray-600">
                    <!-- Order details will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script>
        function viewOrderDetails(orderId) {
            // In a real application, this would fetch details via AJAX
            document.getElementById('orderDetails').innerHTML = `
                <div class="space-y-4">
                    <div>
                        <h4 class="font-semibold text-gray-900">Order #${orderId}</h4>
                        <p class="text-sm">Customer: John Doe</p>
                        <p class="text-sm">Phone: 9876543210</p>
                        <p class="text-sm">Address: 123 Main St, Mumbai</p>
                    </div>
                    <div>
                        <h5 class="font-semibold text-gray-900">Items</h5>
                        <ul class="list-disc list-inside text-sm">
                            <li>2x Butter Chicken</li>
                            <li>1x Naan</li>
                            <li>2x Coke</li>
                        </ul>
                    </div>
                    <div>
                        <h5 class="font-semibold text-gray-900">Payment</h5>
                        <p class="text-sm">Total: ₹450</p>
                        <p class="text-sm">Payment Mode: COD</p>
                    </div>
                </div>
            `;
            document.getElementById('orderModal').classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('orderModal').classList.add('hidden');
        }

        function updateOrderStatus(orderId, status) {
            if (!confirm('Are you sure you want to update the order status?')) return;

            const formData = new FormData();
            formData.append('action', 'update_status');
            formData.append('order_id', orderId);
            formData.append('status', status);
            formData.append('notes', `Status updated to ${status}`);

            fetch('delivery_dashboard.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Order status updated successfully!');
                    location.reload();
                } else {
                    alert('Failed to update status: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while updating the order status.');
            });
        }

        function shareLocation(orderId) {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    position => {
                        const formData = new FormData();
                        formData.append('action', 'update_location');
                        formData.append('order_id', orderId);
                        formData.append('latitude', position.coords.latitude);
                        formData.append('longitude', position.coords.longitude);

                        fetch('delivery_dashboard.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                alert('Location shared successfully!');
                            } else {
                                alert('Failed to share location: ' + data.error);
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('An error occurred while sharing location.');
                        });
                    },
                    error => {
                        alert('Unable to get your location. Please enable location services.');
                    }
                );
            } else {
                alert('Geolocation is not supported by this browser.');
            }
        }

        // Show location on Google Maps
        function showOnMap(lat, lng, address) {
            // Create modal for map display
            const mapModal = document.createElement('div');
            mapModal.id = 'mapModal';
            mapModal.className = 'fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50';
            mapModal.innerHTML = `
                <div class="relative top-10 mx-auto p-5 border w-11/12 md:w-3/4 h-3/4 shadow-lg rounded-md bg-white">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">Delivery Location</h3>
                        <button onclick="closeMapModal()" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                    <div class="mb-3">
                        <p class="text-sm text-gray-600">${address}</p>
                        <p class="text-xs text-gray-500">Latitude: ${lat}, Longitude: ${lng}</p>
                    </div>
                    <div id="mapContainer" class="w-full h-96 bg-gray-100 rounded-lg"></div>
                    <div class="mt-4 flex justify-end space-x-3">
                        <button onclick="getDirections(${lat}, ${lng})" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            <i class="fas fa-directions mr-2"></i>Get Directions
                        </button>
                        <button onclick="closeMapModal()" class="px-4 py-2 bg-gray-300 text-gray-800 rounded hover:bg-gray-400">
                            Close
                        </button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(mapModal);
            
            // Load Google Maps
            const script = document.createElement('script');
            script.src = 'https://maps.googleapis.com/maps/api/js?key=AIzaSyB41DRUbKWJHPxaFjMAwdrzWzbITuut92hfjRo&callback=initMap';
            script.async = true;
            
            window.initMap = function() {
                const location = { lat: parseFloat(lat), lng: parseFloat(lng) };
                const map = new google.maps.Map(document.getElementById('mapContainer'), {
                    zoom: 15,
                    center: location,
                    mapTypeId: 'roadmap'
                });
                
                const marker = new google.maps.Marker({
                    position: location,
                    map: map,
                    title: address
                });
                
                // Add info window
                const infoWindow = new google.maps.InfoWindow({
                    content: `<div><strong>Delivery Address</strong><br>${address}</div>`
                });
                
                marker.addListener('click', () => {
                    infoWindow.open(map, marker);
                });
            };
            
            document.head.appendChild(script);
        }
        
        function closeMapModal() {
            const modal = document.getElementById('mapModal');
            if (modal) {
                modal.remove();
            }
        }
        
        function getDirections(lat, lng) {
            // Open Google Maps with directions
            const url = `https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}`;
            window.open(url, '_blank');
        }

        // Auto refresh dashboard every 30 seconds
        setInterval(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>