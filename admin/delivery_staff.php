<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';

// Check admin authentication
requireAdminAuth();

$db = new Database();

// Handle GET requests for filters
$zone_filter = $_GET['zone'] ?? 'all';
$status_filter = $_GET['status'] ?? 'all';

// Get delivery staff with zone information
try {
    $where_clause = "1=1";
    $params = [];
    
    if ($zone_filter !== 'all') {
        $where_clause .= " AND ds.zone_id = ?";
        $params[] = $zone_filter;
    }
    
    if ($status_filter !== 'all') {
        $where_clause .= " AND ds.is_active = ?";
        $params[] = ($status_filter === 'active');
    }
    
    $stmt = $db->prepare("
        SELECT ds.*, dz.name as zone_name, dz.delivery_fee as delivery_charge,
               COUNT(o.id) as active_orders,
               COALESCE(SUM(CASE WHEN o.order_status = 'delivered' THEN 1 ELSE 0 END), 0) as delivered_today
        FROM delivery_staff ds
        LEFT JOIN delivery_zones dz ON ds.zone_id = dz.id
        LEFT JOIN orders o ON ds.id = o.delivery_staff_id 
                           AND DATE(o.created_at) = CURDATE()
                           AND o.order_status NOT IN ('delivered', 'cancelled')
        WHERE $where_clause
        GROUP BY ds.id, ds.name, ds.phone, ds.email, ds.zone_id, ds.is_active, ds.is_online,
                 ds.created_at, ds.updated_at, dz.name, dz.delivery_fee
        ORDER BY ds.name ASC
    ");
    $stmt->execute($params);
    $delivery_staff = $stmt->fetchAll();
    
    // Get zones for filter dropdown
    $stmt = $db->prepare("SELECT id, name FROM delivery_zones WHERE is_active = 1 ORDER BY name");
    $stmt->execute();
    $zones = $stmt->fetchAll();
    
} catch (Exception $e) {
    $delivery_staff = [];
    $zones = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Staff Management - Restaurant Menu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <?php include 'header.php'; ?>

    <main class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <div class="px-4 py-6 sm:px-0">
            <!-- Success/Error Messages -->
            <?php if (isset($_GET['success'])): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <i class="fas fa-check-circle mr-2"></i><?php echo htmlspecialchars($_GET['success']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <i class="fas fa-exclamation-circle mr-2"></i><?php echo htmlspecialchars($_GET['error']); ?>
                </div>
            <?php endif; ?>

            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                    <h2 class="text-lg font-medium text-gray-900">Delivery Staff Management</h2>
                    <div class="flex items-center space-x-4">
                        <!-- Zone Filter -->
                        <select onchange="location.href='delivery_staff.php?zone=' + this.value + '&status=<?php echo $status_filter; ?>'" 
                                class="border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border">
                            <option value="all" <?php echo $zone_filter === 'all' ? 'selected' : ''; ?>>All Zones</option>
                            <?php foreach ($zones as $zone): ?>
                            <option value="<?php echo $zone['id']; ?>" <?php echo $zone_filter == $zone['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($zone['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        
                        <!-- Status Filter -->
                        <select onchange="location.href='delivery_staff.php?zone=<?php echo $zone_filter; ?>&status=' + this.value" 
                                class="border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border">
                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                        
                        <a href="delivery_staff_handler.php?action=add" class="bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-700 text-sm">
                            <i class="fas fa-plus mr-2"></i>Add Delivery Staff
                        </a>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Zone</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Delivery Charge</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Active Orders</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($delivery_staff as $staff): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($staff['name']); ?></div>
                                    <?php if ($staff['delivered_today'] > 0): ?>
                                    <div class="text-xs text-green-600"><?php echo $staff['delivered_today']; ?> delivered today</div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($staff['phone']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($staff['email']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo htmlspecialchars($staff['zone_name'] ?: 'Not Assigned'); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php if ($staff['delivery_charge']): ?>₹<?php echo number_format($staff['delivery_charge'], 2); ?><?php else: ?>-<?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo $staff['active_orders']; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if ($staff['is_active'] && $staff['is_online']): ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                    <?php elseif ($staff['is_active']): ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Offline</span>
                                    <?php else: ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                    <a href="delivery_staff_handler.php?action=edit&id=<?php echo $staff['id']; ?>" class="text-purple-600 hover:text-purple-900">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <button onclick="toggleStaffStatus(<?php echo $staff['id']; ?>, <?php echo $staff['is_active'] ? '0' : '1'; ?>)" 
                                            class="text-<?php echo $staff['is_active'] ? 'red' : 'green'; ?>-600 hover:text-<?php echo $staff['is_active'] ? 'red' : 'green'; ?>-900" 
                                            title="<?php echo $staff['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                        <i class="fas fa-<?php echo $staff['is_active'] ? 'user-slash' : 'user-check'; ?>"></i>
                                    </button>
                                    <button onclick="deleteStaff(<?php echo $staff['id']; ?>, '<?php echo htmlspecialchars($staff['name']); ?>')" 
                                            class="text-red-600 hover:text-red-900" title="Delete Staff">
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

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                    <i class="fas fa-exclamation-triangle text-red-600"></i>
                </div>
                <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Delete Delivery Staff</h3>
                <div class="mt-2 px-7 py-3">
                    <p class="text-sm text-gray-500">Are you sure you want to delete "<span id="deleteStaffName"></span>"? This action cannot be undone.</p>
                </div>
                <div class="items-center px-4 py-3">
                    <form id="deleteForm" method="POST" action="delivery_staff_handler.php">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="staff_id" id="deleteStaffId">
                        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                        <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-300 text-gray-800 rounded-md hover:bg-gray-400 mr-2">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Toggle Form (Hidden) -->
    <form id="statusForm" method="POST" action="delivery_staff_handler.php">
        <input type="hidden" name="action" value="toggle_status">
        <input type="hidden" name="staff_id" id="statusStaffId">
        <input type="hidden" name="is_available" id="isAvailableStatus">
        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
    </form>

    <script>
        function toggleStaffStatus(staffId, isAvailable) {
            const action = isAvailable ? 'activate' : 'deactivate';
            if (confirm('Are you sure you want to ' + action + ' this delivery staff member?')) {
                document.getElementById('statusStaffId').value = staffId;
                document.getElementById('isAvailableStatus').value = isAvailable;
                document.getElementById('statusForm').submit();
            }
        }

        function deleteStaff(staffId, name) {
            document.getElementById('deleteStaffId').value = staffId;
            document.getElementById('deleteStaffName').textContent = name;
            document.getElementById('deleteModal').classList.remove('hidden');
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.add('hidden');
        }
    </script>
</body>
</html>