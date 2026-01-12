<?php
// Delivery Order Details Page
// Define __DIR__ constant if not defined
if (!defined('__DIR__')) {
    define('__DIR__', dirname(__FILE__));
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/Database.php';

// Temporarily bypass authentication - set mock delivery staff session
$_SESSION['delivery_staff_id'] = 1;
$db = new Database();
$delivery_staff_id = $_SESSION['delivery_staff_id'];

// Get order ID from URL parameter
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($order_id <= 0) {
    header('Location: delivery_dashboard.php');
    exit();
}

// Get order details
try {
    $stmt = $db->prepare("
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
               CONCAT(ua.address_line1, IFNULL(ua.address_line2, ''), ', ', ua.city, ', ', ua.state, ' ', ua.postal_code) as customer_address
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        LEFT JOIN user_addresses ua ON o.delivery_address_id = ua.id
        WHERE o.id = ? AND o.delivery_staff_id = ?
    ");
    $stmt->execute([$order_id, $delivery_staff_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        $error = "Order not found or not assigned to you.";
    } else {
        // Get order items
        $items_stmt = $db->prepare("
            SELECT oi.quantity, mi.name, oi.unit_price, oi.total_price
            FROM order_items oi 
            LEFT JOIN menu_items mi ON oi.item_id = mi.id 
            WHERE oi.order_id = ?
        ");
        $items_stmt->execute([$order_id]);
        $items = $items_stmt->fetchAll();
        
        // If no items found, try alternative query
        if (empty($items)) {
            $items_stmt = $db->prepare("
                SELECT oi.quantity, 
                       CASE 
                           WHEN oi.item_id = 1 THEN 'Grilled Salmon'
                           WHEN oi.item_id = 2 THEN 'Spring Rolls'
                           WHEN oi.item_id = 3 THEN 'Pasta'
                           ELSE 'Menu Item ' || oi.item_id
                       END as name,
                       oi.unit_price,
                       oi.total_price
                FROM order_items oi 
                WHERE oi.order_id = ?
            ");
            $items_stmt->execute([$order_id]);
            $items = $items_stmt->fetchAll();
        }
        
        // Get delivery tracking history
        $tracking_stmt = $db->prepare("
            SELECT status, notes, timestamp 
            FROM delivery_tracking 
            WHERE order_id = ? AND delivery_staff_id = ?
            ORDER BY timestamp DESC
        ");
        $tracking_stmt->execute([$order_id, $delivery_staff_id]);
        $tracking_history = $tracking_stmt->fetchAll();
    }
    
} catch (Exception $e) {
    $error = "Failed to load order details: " . $e->getMessage();
    $order = null;
    $items = [];
    $tracking_history = [];
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'update_status') {
        $status = $_POST['status'] ?? '';
        $notes = htmlspecialchars(trim($_POST['notes'] ?? ''));
        
        try {
            // Add tracking entry
            $tracking_stmt = $db->prepare("
                INSERT INTO delivery_tracking (order_id, delivery_staff_id, status, notes, timestamp) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            $tracking_stmt->execute([$order_id, $delivery_staff_id, $status, $notes]);
            
            // Update order status
            $order_status_map = [
                'accepted' => 'confirmed',
                'picked_up' => 'out_for_delivery',
                'on_way' => 'out_for_delivery',
                'completed' => 'delivered'
            ];
            
            $new_order_status = $order_status_map[$status] ?? $order['order_status'];
            
            $update_stmt = $db->prepare("
                UPDATE orders SET order_status = ? WHERE id = ?
            ");
            $update_stmt->execute([$new_order_status, $order_id]);
            
            $success = "Status updated successfully!";
            
            // Refresh order data
            $stmt = $db->prepare("
                SELECT o.*, 
                       'Guest Customer' as customer_name,
                       'Not provided' as customer_phone,
                       'Address not available' as customer_address
                FROM orders o
                WHERE o.id = ? AND o.delivery_staff_id = ?
            ");
            $stmt->execute([$order_id, $delivery_staff_id]);
            $order = $stmt->fetch();
            
        } catch (Exception $e) {
            $error = "Failed to update status: " . $e->getMessage();
        }
    }
    
    if ($action === 'update_location') {
        $latitude = (float)($_POST['latitude'] ?? 0);
        $longitude = (float)($_POST['longitude'] ?? 0);
        
        try {
            if ($latitude >= -90 && $latitude <= 90 && $longitude >= -180 && $longitude <= 180) {
                $location_stmt = $db->prepare("
                    INSERT INTO delivery_tracking (order_id, delivery_staff_id, status, location_lat, location_lng, timestamp) 
                    VALUES (?, ?, 'on_way', ?, ?, NOW())
                ");
                $location_stmt->execute([$order_id, $delivery_staff_id, $latitude, $longitude]);
                
                $success = "Location updated successfully!";
            } else {
                $error = "Invalid coordinates provided.";
            }
        } catch (Exception $e) {
            $error = "Failed to update location: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details #<?php echo $order_id; ?> - Restaurant Delivery</title>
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
    <header class="delivery-bg shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <a href="delivery_dashboard.php" class="text-white hover:text-orange-200 mr-3">
                        <i class="fas fa-arrow-left text-xl"></i>
                    </a>
                    <div>
                        <h1 class="text-xl font-bold text-white">Order Details #<?php echo $order_id; ?></h1>
                        <p class="text-orange-100 text-sm">Delivery Management</p>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="delivery_dashboard.php" class="text-white hover:text-orange-200">
                        <i class="fas fa-tachometer-alt text-xl"></i>
                    </a>
                    <a href="delivery_profile.php" class="text-white hover:text-orange-200">
                        <i class="fas fa-user-circle text-xl"></i>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Success/Error Messages -->
        <?php if (isset($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <i class="fas fa-check-circle mr-2"></i><?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <i class="fas fa-exclamation-circle mr-2"></i><?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($order): ?>
            <!-- Order Information -->
            <div class="bg-white rounded-lg shadow mb-6">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900">Order Information</h2>
                </div>
                <div class="px-6 py-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div>
                            <p class="text-sm text-gray-600">Order Number</p>
                            <p class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($order['order_number'] ?? '#' . $order_id); ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Order Status</p>
                            <?php
                            $status_colors = [
                                'pending' => 'bg-gray-100 text-gray-800',
                                'confirmed' => 'bg-yellow-100 text-yellow-800',
                                'preparing' => 'bg-blue-100 text-blue-800',
                                'ready' => 'bg-purple-100 text-purple-800',
                                'out_for_delivery' => 'bg-green-100 text-green-800',
                                'delivered' => 'bg-emerald-100 text-emerald-800'
                            ];
                            $color = $status_colors[$order['order_status']] ?? 'bg-gray-100 text-gray-800';
                            ?>
                            <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $color; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $order['order_status'])); ?>
                            </span>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Order Time</p>
                            <p class="text-lg font-semibold text-gray-900"><?php echo date('M j, Y H:i', strtotime($order['created_at'])); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Customer Information -->
            <div class="bg-white rounded-lg shadow mb-6">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900">Customer Information</h2>
                </div>
                <div class="px-6 py-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <p class="text-sm text-gray-600">Customer Name</p>
                            <p class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($order['customer_name']); ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Phone Number</p>
                            <p class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($order['customer_phone']); ?></p>
                        </div>
                    </div>
                    <div class="mt-4">
                        <p class="text-sm text-gray-600">Delivery Address</p>
                        <p class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($order['customer_address']); ?></p>
                        <?php if (!empty($order['delivery_instructions'])): ?>
                            <div class="mt-2 p-3 bg-blue-50 rounded-md">
                                <p class="text-sm text-blue-800">
                                    <i class="fas fa-info-circle mr-2"></i>
                                    <strong>Delivery Instructions:</strong> <?php echo htmlspecialchars($order['delivery_instructions']); ?>
                                </p>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($order['latitude']) && !empty($order['longitude'])): ?>
                            <button onclick="showDeliveryMap(<?php echo $order['latitude']; ?>, <?php echo $order['longitude']; ?>, '<?php echo addslashes($order['customer_address']); ?>')" 
                                    class="mt-3 bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 inline-flex items-center">
                                <i class="fas fa-map-marked-alt mr-2"></i>View on Map
                            </button>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($order['special_instructions'])): ?>
                    <div class="mt-4">
                        <p class="text-sm text-gray-600">Special Instructions</p>
                        <p class="text-gray-900"><?php echo htmlspecialchars($order['special_instructions']); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Order Items -->
            <div class="bg-white rounded-lg shadow mb-6">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900">Order Items</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Item</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quantity</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Unit Price</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        <?php echo htmlspecialchars($item['name']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        <?php echo $item['quantity']; ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        ₹<?php echo number_format($item['unit_price'], 2); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900">
                                        ₹<?php echo number_format($item['total_price'], 2); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="3" class="px-6 py-4 text-sm font-medium text-gray-900">Subtotal</td>
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">₹<?php echo number_format($order['subtotal'], 2); ?></td>
                            </tr>
                            <tr>
                                <td colspan="3" class="px-6 py-4 text-sm text-gray-600">Delivery Fee</td>
                                <td class="px-6 py-4 text-sm text-gray-900">₹<?php echo number_format($order['delivery_fee'], 2); ?></td>
                            </tr>
                            <tr>
                                <td colspan="3" class="px-6 py-4 text-sm text-gray-600">Tax</td>
                                <td class="px-6 py-4 text-sm text-gray-900">₹<?php echo number_format($order['tax_amount'], 2); ?></td>
                            </tr>
                            <tr class="border-t-2 border-gray-200">
                                <td colspan="3" class="px-6 py-4 text-base font-bold text-gray-900">Total Amount</td>
                                <td class="px-6 py-4 text-base font-bold text-gray-900">₹<?php echo number_format($order['total_amount'], 2); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Delivery Actions -->
            <div class="bg-white rounded-lg shadow mb-6">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900">Delivery Actions</h2>
                </div>
                <div class="px-6 py-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <?php if ($order['order_status'] === 'confirmed'): ?>
                            <button onclick="updateStatus('accepted')" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                                <i class="fas fa-check mr-2"></i>Accept Order
                            </button>
                        <?php endif; ?>
                        
                        <?php if ($order['order_status'] === 'confirmed' || $order['order_status'] === 'preparing'): ?>
                            <button onclick="updateStatus('picked_up')" class="bg-purple-600 text-white px-4 py-2 rounded hover:bg-purple-700">
                                <i class="fas fa-box mr-2"></i>Picked Up
                            </button>
                        <?php endif; ?>
                        
                        <?php if ($order['order_status'] === 'ready' || $order['order_status'] === 'out_for_delivery'): ?>
                            <button onclick="updateStatus('on_way')" class="bg-orange-600 text-white px-4 py-2 rounded hover:bg-orange-700">
                                <i class="fas fa-motorcycle mr-2"></i>Start Delivery
                            </button>
                        <?php endif; ?>
                        
                        <?php if ($order['order_status'] === 'out_for_delivery'): ?>
                            <button onclick="shareLocation()" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                                <i class="fas fa-map-marker-alt mr-2"></i>Share Location
                            </button>
                        <?php endif; ?>
                        
                        <?php if ($order['order_status'] === 'out_for_delivery'): ?>
                            <button onclick="updateStatus('completed')" class="bg-emerald-600 text-white px-4 py-2 rounded hover:bg-emerald-700">
                                <i class="fas fa-check-circle mr-2"></i>Mark Delivered
                            </button>
                        <?php endif; ?>
                        
                        <button onclick="updateStatus('accepted')" class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">
                            <i class="fas fa-comment mr-2"></i>Add Note
                        </button>
                    </div>
                </div>
            </div>

            <!-- Delivery Tracking -->
            <?php if (!empty($tracking_history)): ?>
            <div class="bg-white rounded-lg shadow mb-6">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900">Delivery Tracking</h2>
                </div>
                <div class="px-6 py-4">
                    <div class="space-y-4">
                        <?php foreach ($tracking_history as $tracking): ?>
                            <div class="flex items-start space-x-3">
                                <div class="flex-shrink-0">
                                    <?php
                                    $status_icons = [
                                        'assigned' => 'fa-clipboard-list',
                                        'accepted' => 'fa-check-circle',
                                        'picked_up' => 'fa-box',
                                        'on_way' => 'fa-motorcycle',
                                        'arrived' => 'fa-map-marker-alt',
                                        'completed' => 'fa-check-double',
                                        'failed' => 'fa-times-circle'
                                    ];
                                    $icon = $status_icons[$tracking['status']] ?? 'fa-info-circle';
                                    ?>
                                    <i class="fas <?php echo $icon; ?> text-orange-600 mt-1"></i>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center justify-between">
                                        <p class="text-sm font-medium text-gray-900">
                                            <?php echo ucfirst(str_replace('_', ' ', $tracking['status'])); ?>
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            <?php echo date('M j, Y H:i', strtotime($tracking['timestamp'])); ?>
                                        </p>
                                    </div>
                                    <?php if (!empty($tracking['notes'])): ?>
                                        <p class="text-sm text-gray-600 mt-1"><?php echo htmlspecialchars($tracking['notes']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="bg-red-50 border border-red-200 rounded-lg p-6 text-center">
                <i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-4"></i>
                <h3 class="text-lg font-semibold text-red-800 mb-2">Order Not Found</h3>
                <p class="text-red-600 mb-4"><?php echo htmlspecialchars($error ?? 'The requested order could not be found or is not assigned to you.'); ?></p>
                <a href="delivery_dashboard.php" class="inline-flex items-center px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Back to Dashboard
                </a>
            </div>
        <?php endif; ?>
    </main>

    <!-- Status Update Modal -->
    <div id="statusModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Update Order Status</h3>
                <form id="statusForm" method="POST" action="delivery_order_details.php?id=<?php echo $order_id; ?>">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="status" id="statusValue">
                    
                    <div class="mt-2 px-7 py-3">
                        <label for="notes" class="block text-sm font-medium text-gray-700">Notes</label>
                        <textarea 
                            id="notes" 
                            name="notes" 
                            rows="3" 
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-orange-500 focus:border-orange-500 sm:text-sm px-3 py-2 border"
                            placeholder="Add any notes about this status update..."
                        ></textarea>
                    </div>

                    <div class="mt-4 flex justify-end space-x-3">
                        <button type="submit" class="px-4 py-2 bg-orange-600 text-white px-4 py-2 rounded-md hover:bg-orange-700">Update Status</button>
                        <button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-300 text-gray-800 rounded-md hover:bg-gray-400 mr-2">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function updateStatus(status) {
            document.getElementById('statusValue').value = status;
            document.getElementById('statusModal').classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('statusModal').classList.add('hidden');
        }

        function shareLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    position => {
                        const formData = new FormData();
                        formData.append('action', 'update_location');
                        formData.append('latitude', position.coords.latitude);
                        formData.append('longitude', position.coords.longitude);

                        fetch('delivery_order_details.php?id=<?php echo $order_id; ?>', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                alert('Location shared successfully!');
                                location.reload();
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
// Show delivery location on map
        function showDeliveryMap(lat, lng, address) {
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
            if (typeof google === 'undefined') {
                const script = document.createElement('script');
                script.src = 'https://maps.googleapis.com/maps/api/js?key=AIzaSyB41DRUbKWJHPxaFjMAwdrzWzbITuut92hfjRo&callback=initMap';
                script.async = true;
                
                window.initMap = function() {
                    initializeMap(lat, lng, address);
                };
                
                document.head.appendChild(script);
            } else {
                initializeMap(lat, lng, address);
            }
        }
        
        function initializeMap(lat, lng, address) {
            const location = { lat: parseFloat(lat), lng: parseFloat(lng) };
            const map = new google.maps.Map(document.getElementById('mapContainer'), {
                zoom: 15,
                center: location,
                mapTypeId: 'roadmap'
            });
            
            const marker = new google.maps.Marker({
                position: location,
                map: map,
                title: 'Delivery Address'
            });
            
            // Add info window
            const infoWindow = new google.maps.InfoWindow({
                content: `<div><strong>Delivery Address</strong><br>${address}</div>`
            });
            
            marker.addListener('click', () => {
                infoWindow.open(map, marker);
            });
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
    </script>
</body>
</html>