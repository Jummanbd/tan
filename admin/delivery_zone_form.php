<?php
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Security.php';

$auth = new Auth();
$auth->requireAuth();

require_once __DIR__ . '/../config/Database.php';
$db = Database::getInstance();

// Get zones for dropdown
try {
    $stmt = $db->prepare("SELECT id, name FROM delivery_zones WHERE is_active = 1 ORDER BY name");
    $stmt->execute();
    $zones = $stmt->fetchAll();
} catch (Exception $e) {
    $zones = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $edit_mode ? 'Edit' : 'Add'; ?> Delivery Zone - Restaurant Menu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <?php include 'header.php'; ?>

    <main class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <div class="px-4 py-6 sm:px-0 max-w-2xl mx-auto">
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-medium text-gray-900">
                        <?php echo $edit_mode ? 'Edit' : 'Add'; ?> Delivery Zone
                    </h2>
                </div>

                <?php if (isset($errors) && !empty($errors)): ?>
                    <div class="px-6 py-4 bg-red-50 border-l-4 border-red-400">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-exclamation-circle text-red-400"></i>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-red-800">Error</h3>
                                <div class="mt-2 text-sm text-red-700">
                                    <?php foreach ($errors as $error): ?>
                                        <p><?php echo htmlspecialchars($error); ?></p>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="delivery_zones_handler.php" class="px-6 py-4 space-y-6">
                    <input type="hidden" name="action" value="<?php echo $edit_mode ? 'edit' : 'add'; ?>">
                    <?php if ($edit_mode): ?>
                        <input type="hidden" name="zone_id" value="<?php echo $zone['id']; ?>">
                    <?php endif; ?>
                    <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">

                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700">
                            Zone Name *
                        </label>
                        <input 
                            type="text" 
                            id="name" 
                            name="name" 
                            required
                            value="<?php echo $edit_mode ? htmlspecialchars($zone['name']) : ''; ?>"
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                            placeholder="Enter zone name"
                        >
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700">
                            Description
                        </label>
                        <textarea 
                            id="description" 
                            name="description" 
                            rows="3"
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                            placeholder="Enter zone description"
                        ><?php echo $edit_mode ? htmlspecialchars($zone['description']) : ''; ?></textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="delivery_charge" class="block text-sm font-medium text-gray-700">
                                Delivery Charge (₹) *
                            </label>
                            <input 
                                type="number" 
                                id="delivery_charge" 
                                name="delivery_charge" 
                                step="0.01"
                                min="0"
                                required
                                value="<?php echo $edit_mode ? $zone['delivery_charge'] : ''; ?>"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                                placeholder="0.00"
                            >
                        </div>

                        <div>
                            <label for="estimated_time" class="block text-sm font-medium text-gray-700">
                                Estimated Time (minutes) *
                            </label>
                            <input 
                                type="number" 
                                id="estimated_time" 
                                name="estimated_time" 
                                min="1"
                                required
                                value="<?php echo $edit_mode ? $zone['estimated_time'] : ''; ?>"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                                placeholder="30"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="area_coverage" class="block text-sm font-medium text-gray-700">
                            Coverage Areas
                        </label>
                        <textarea 
                            id="area_coverage" 
                            name="area_coverage" 
                            rows="3"
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                            placeholder="Enter area names, separated by commas"
                        ><?php echo $edit_mode ? htmlspecialchars($zone['area_coverage']) : ''; ?></textarea>
                        <p class="mt-1 text-sm text-gray-500">Enter area names separated by commas (e.g., "Andheri, Juhu, Bandra")</p>
                    </div>

                    <div class="space-y-4">
                        <div class="flex items-center">
                            <input 
                                type="checkbox" 
                                id="is_active" 
                                name="is_active"
                                <?php echo (!$edit_mode || $zone['is_active']) ? 'checked' : ''; ?>
                                class="h-4 w-4 text-purple-600 focus:ring-purple-500 border-gray-300 rounded"
                            >
                            <label for="is_active" class="ml-2 block text-sm text-gray-700">
                                Active
                            </label>
                        </div>
                        <p class="mt-1 text-sm text-gray-500">Only active zones will be available for delivery assignment</p>
                    </div>

                    <div class="flex justify-end space-x-3">
                        <a href="delivery_zones.php" class="bg-gray-300 text-gray-800 px-4 py-2 rounded-md hover:bg-gray-400 text-sm">
                            Cancel
                        </a>
                        <button type="submit" class="bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-700 text-sm">
                            <?php echo $edit_mode ? 'Update Zone' : 'Add Zone'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>