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
    <title><?php echo $edit_mode ? 'Edit' : 'Add'; ?> Delivery Staff - Restaurant Menu</title>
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
                        <?php echo $edit_mode ? 'Edit' : 'Add'; ?> Delivery Staff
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

                <form method="POST" action="delivery_staff_handler.php" class="px-6 py-4 space-y-6">
                    <input type="hidden" name="action" value="<?php echo $edit_mode ? 'edit' : 'add'; ?>">
                    <?php if ($edit_mode): ?>
                        <input type="hidden" name="staff_id" value="<?php echo $staff['id']; ?>">
                    <?php endif; ?>
                    <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700">
                                Name *
                            </label>
                            <input 
                                type="text" 
                                id="name" 
                                name="name" 
                                required
                                value="<?php echo $edit_mode ? htmlspecialchars($staff['name']) : ''; ?>"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                                placeholder="Enter delivery staff name"
                            >
                        </div>

                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-700">
                                Phone *
                            </label>
                            <input 
                                type="tel" 
                                id="phone" 
                                name="phone" 
                                required
                                value="<?php echo $edit_mode ? htmlspecialchars($staff['phone']) : ''; ?>"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                                placeholder="Enter phone number"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700">
                                Email
                            </label>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                value="<?php echo $edit_mode ? htmlspecialchars($staff['email']) : ''; ?>"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                                placeholder="Enter email address"
                            >
                        </div>

                        <div>
                            <label for="zone_id" class="block text-sm font-medium text-gray-700">
                                Delivery Zone
                            </label>
                            <select 
                                id="zone_id" 
                                name="zone_id"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                            >
                                <option value="">Select Zone</option>
                                <?php foreach ($zones as $zone): ?>
                                <option value="<?php echo $zone['id']; ?>" <?php echo ($edit_mode && $staff['zone_id'] == $zone['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($zone['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="flex items-center">
                            <input 
                                type="checkbox" 
                                id="is_available" 
                                name="is_available"
                                <?php echo (!$edit_mode || $staff['is_available']) ? 'checked' : ''; ?>
                                class="h-4 w-4 text-purple-600 focus:ring-purple-500 border-gray-300 rounded"
                            >
                            <label for="is_available" class="ml-2 block text-sm text-gray-700">
                                Available for deliveries
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3">
                        <a href="delivery_staff.php" class="bg-gray-300 text-gray-800 px-4 py-2 rounded-md hover:bg-gray-400 text-sm">
                            Cancel
                        </a>
                        <button type="submit" class="bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-700 text-sm">
                            <?php echo $edit_mode ? 'Update Staff' : 'Add Staff'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>