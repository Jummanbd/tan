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
    <title><?php echo $edit_mode ? 'Edit' : 'Add'; ?> Customer - Restaurant Menu</title>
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
                        <?php echo $edit_mode ? 'Edit' : 'Add'; ?> Customer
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

                <form method="POST" action="customers_handler.php" class="px-6 py-4 space-y-6">
                    <input type="hidden" name="action" value="<?php echo $edit_mode ? 'edit' : 'add'; ?>">
                    <?php if ($edit_mode): ?>
                        <input type="hidden" name="customer_id" value="<?php echo $customer['id']; ?>">
                    <?php endif; ?>
                    <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">

                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700">
                            Customer Name *
                        </label>
                        <input 
                            type="text" 
                            id="name" 
                            name="name" 
                            required
                            value="<?php echo $edit_mode ? htmlspecialchars($customer['name']) : ''; ?>"
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                            placeholder="Enter customer name"
                        >
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-700">
                                Phone Number *
                            </label>
                            <input 
                                type="tel" 
                                id="phone" 
                                name="phone" 
                                required
                                value="<?php echo $edit_mode ? htmlspecialchars($customer['phone']) : ''; ?>"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                                placeholder="Enter phone number"
                            >
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700">
                                Email Address
                            </label>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                value="<?php echo $edit_mode ? htmlspecialchars($customer['email']) : ''; ?>"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                                placeholder="Enter email address"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="address" class="block text-sm font-medium text-gray-700">
                            Address *
                        </label>
                        <textarea 
                            id="address" 
                            name="address" 
                            rows="3"
                            required
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                            placeholder="Enter full address"
                        ><?php echo $edit_mode ? htmlspecialchars($customer['address']) : ''; ?></textarea>
                    </div>

                    <?php if ($edit_mode): ?>
                    <div class="bg-gray-50 rounded-lg p-4 space-y-3">
                        <h3 class="text-sm font-medium text-gray-900 mb-2">Customer Statistics</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                            <div>
                                <span class="text-gray-500">Total Orders:</span>
                                <span class="font-medium text-gray-900"><?php echo $customer['total_orders']; ?></span>
                            </div>
                            <div>
                                <span class="text-gray-500">Total Spent:</span>
                                <span class="font-medium text-gray-900">₹<?php echo number_format($customer['total_spent'], 2); ?></span>
                            </div>
                            <div>
                                <span class="text-gray-500">Status:</span>
                                <?php if ($customer['is_blocked']): ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">Blocked</span>
                                    <?php if ($customer['blocked_reason']): ?>
                                    <div class="text-xs text-gray-600 mt-1"><?php echo htmlspecialchars($customer['blocked_reason']); ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Active</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if ($customer['last_order_at']): ?>
                        <div class="mt-3 pt-3 border-t">
                            <span class="text-gray-500">Last Order:</span>
                            <span class="font-medium text-gray-900"><?php echo date('F j, Y g:i A', strtotime($customer['last_order_at'])); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <div class="flex justify-end space-x-3">
                        <a href="customers.php" class="bg-gray-300 text-gray-800 px-4 py-2 rounded-md hover:bg-gray-400 text-sm">
                            Cancel
                        </a>
                        <button type="submit" class="bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-700 text-sm">
                            <?php echo $edit_mode ? 'Update Customer' : 'Add Customer'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>