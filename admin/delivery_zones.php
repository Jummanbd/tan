<?php
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Security.php';

$auth = new Auth();
$auth->requireAuth();

// Get database connection from Auth instance (which includes Database class)
$db = Database::getInstance();

// Get all delivery zones
try {
    $stmt = $db->prepare("
        SELECT dz.*, 
               COUNT(ds.id) as staff_count,
               COALESCE(AVG(ds.completed_orders_today), 0) as avg_daily_deliveries
        FROM delivery_zones dz
        LEFT JOIN delivery_staff ds ON dz.id = ds.zone_id AND ds.is_available = 1
        GROUP BY dz.id, dz.name, dz.description, dz.delivery_charge, dz.estimated_time, 
                 dz.area_coverage, dz.is_active, dz.created_at, dz.updated_at
        ORDER BY dz.name ASC
    ");
    $stmt->execute();
    $delivery_zones = $stmt->fetchAll();
    
} catch (Exception $e) {
    $delivery_zones = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Zones Management - Restaurant Menu</title>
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
                    <h2 class="text-lg font-medium text-gray-900">Delivery Zones Management</h2>
                    <a href="delivery_zones_handler.php?action=add" class="bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-700 text-sm">
                        <i class="fas fa-plus mr-2"></i>Add Delivery Zone
                    </a>
                </div>
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 p-6">
                    <?php foreach ($delivery_zones as $zone): ?>
                    <div class="bg-gray-50 rounded-lg p-6 border border-gray-200">
                        <div class="flex justify-between items-start mb-4">
                            <h3 class="text-lg font-semibold text-gray-900">
                                <?php echo htmlspecialchars($zone['name']); ?>
                            </h3>
                            <div class="flex items-center space-x-2">
                                <?php if ($zone['is_active']): ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Active</span>
                                <?php else: ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">Inactive</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm font-medium text-gray-500">Description</label>
                                <p class="text-gray-900"><?php echo htmlspecialchars($zone['description']); ?></p>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="text-sm font-medium text-gray-500">Delivery Charge</label>
                                    <p class="text-lg font-semibold text-purple-600">₹<?php echo number_format($zone['delivery_charge'], 2); ?></p>
                                </div>
                                <div>
                                    <label class="text-sm font-medium text-gray-500">Estimated Time</label>
                                    <p class="text-lg font-semibold text-gray-900"><?php echo $zone['estimated_time']; ?> min</p>
                                </div>
                            </div>
                            
                            <div>
                                <label class="text-sm font-medium text-gray-500">Coverage Areas</label>
                                <p class="text-gray-900 text-sm">
                                    <?php 
                                    if ($zone['area_coverage']) {
                                        $areas = json_decode($zone['area_coverage'], true);
                                        if ($areas && is_array($areas)) {
                                            echo implode(', ', array_slice($areas, 0, 5));
                                            if (count($areas) > 5) {
                                                echo '... +' . (count($areas) - 5) . ' more';
                                            }
                                        }
                                    }
                                    ?>
                                </p>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4 pt-4 border-t">
                                <div>
                                    <label class="text-sm font-medium text-gray-500">Available Staff</label>
                                    <p class="text-2xl font-bold text-green-600"><?php echo $zone['staff_count']; ?></p>
                                </div>
                                <div>
                                    <label class="text-sm font-medium text-gray-500">Avg Daily Orders</label>
                                    <p class="text-2xl font-bold text-purple-600"><?php echo round($zone['avg_daily_deliveries']); ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex justify-end space-x-2 pt-4 border-t">
                            <a href="delivery_zones_handler.php?action=edit&id=<?php echo $zone['id']; ?>" 
                                   class="text-blue-600 hover:text-blue-900 text-sm font-medium">
                                <i class="fas fa-edit mr-1"></i>Edit
                            </a>
                            <button onclick="toggleZoneStatus(<?php echo $zone['id']; ?>, <?php echo $zone['is_active'] ? '0' : '1'; ?>)" 
                                    class="text-<?php echo $zone['is_active'] ? 'red' : 'green'; ?>-600 hover:text-<?php echo $zone['is_active'] ? 'red' : 'green'; ?>-900 text-sm font-medium" 
                                    title="<?php echo $zone['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                <i class="fas fa-<?php echo $zone['is_active'] ? 'pause' : 'play'; ?>"></i>
                                <?php echo $zone['is_active'] ? 'Deactivate' : 'Activate'; ?>
                            </button>
                            <button onclick="deleteZone(<?php echo $zone['id']; ?>, '<?php echo htmlspecialchars($zone['name']); ?>')" 
                                    class="text-red-600 hover:text-red-900 text-sm font-medium">
                                <i class="fas fa-trash mr-1"></i>Delete
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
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
                <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Delete Delivery Zone</h3>
                <div class="mt-2 px-7 py-3">
                    <p class="text-sm text-gray-500">Are you sure you want to delete "<span id="deleteZoneName"></span>"? This action cannot be undone.</p>
                </div>
                <div class="items-center px-4 py-3">
                    <form id="deleteForm" method="POST" action="delivery_zones_handler.php">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="zone_id" id="deleteZoneId">
                        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                        <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-300 text-gray-800 rounded-md hover:bg-gray-400 mr-2">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Toggle Form (Hidden) -->
    <form id="statusForm" method="POST" action="delivery_zones_handler.php">
        <input type="hidden" name="action" value="toggle_status">
        <input type="hidden" name="zone_id" id="statusZoneId">
        <input type="hidden" name="is_active" id="isActiveStatus">
        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
    </form>

    <script>
        function toggleZoneStatus(zoneId, isActive) {
            const action = isActive ? 'activate' : 'deactivate';
            const message = 'Are you sure you want to ' + action + ' this delivery zone?';
            if (confirm(message)) {
                document.getElementById('statusZoneId').value = zoneId;
                document.getElementById('isActiveStatus').value = isActive;
                document.getElementById('statusForm').submit();
            }
        }

        function deleteZone(zoneId, name) {
            document.getElementById('deleteZoneId').value = zoneId;
            document.getElementById('deleteZoneName').textContent = name;
            document.getElementById('deleteModal').classList.remove('hidden');
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.add('hidden');
        }
    </script>
</body>
</html>