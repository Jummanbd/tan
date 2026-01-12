<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/AuthAdmin.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// DISABLED: Check if admin is logged in
// $auth = new AuthAdmin();
// if (!$auth->isLoggedIn()) {
//     header('Location: ../login.php');
//     exit();
// }

// Get current admin (bypassed)
$currentUser = [
    'id' => $_SESSION['admin_id'] ?? 1,
    'username' => $_SESSION['admin_username'] ?? 'admin',
    'email' => $_SESSION['admin_email'] ?? 'admin@restaurant.com',
    'role' => $_SESSION['admin_role'] ?? 'super_admin'
];
?>

<header class="bg-white shadow-sm border-b">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center">
                <i class="fas fa-utensils text-purple-600 text-2xl mr-3"></i>
                <h1 class="text-xl font-semibold text-gray-900">Restaurant Admin</h1>
            </div>
            
            <div class="flex items-center space-x-4">
                <span class="text-sm text-gray-600">
                    Welcome, <span class="font-medium"><?php echo htmlspecialchars($currentUser['username']); ?></span>
                </span>
                <span class="px-2 py-1 text-xs rounded-full bg-purple-100 text-purple-800">
                    <?php echo htmlspecialchars($currentUser['role']); ?>
                </span>
                <a href="../logout.php" class="text-red-600 hover:text-red-800 text-sm">
                    <i class="fas fa-sign-out-alt mr-1"></i> Logout
                </a>
            </div>
        </div>
    </div>
</header>

<nav class="bg-white shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex space-x-8">
                <a href="dashboard.php" class="py-4 px-1 border-b-2 border-transparent text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300">
                    <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
                </a>
                <a href="categories.php" class="py-4 px-1 border-b-2 border-transparent text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300">
                    <i class="fas fa-list mr-2"></i> Categories
                </a>
                <a href="menu_items.php" class="py-4 px-1 border-b-2 border-transparent text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300">
                    <i class="fas fa-hamburger mr-2"></i> Menu Items
                </a>
                <a href="orders.php" class="py-4 px-1 border-b-2 border-transparent text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300">
                    <i class="fas fa-shopping-cart mr-2"></i> Orders
                </a>
                <a href="delivery_staff.php" class="py-4 px-1 border-b-2 border-purple-500 text-sm font-medium text-purple-600">
                    <i class="fas fa-truck mr-2"></i> Delivery Staff
                </a>
                <a href="delivery_zones.php" class="py-4 px-1 border-b-2 border-transparent text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300">
                    <i class="fas fa-map-marked-alt mr-2"></i> Delivery Zones
                </a>
                <a href="customers.php" class="py-4 px-1 border-b-2 border-purple-500 text-sm font-medium text-purple-600">
                    <i class="fas fa-users mr-2"></i> Customers
                </a>
                <a href="../index.php" target="_blank" class="py-4 px-1 border-b-2 border-transparent text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300">
                    <i class="fas fa-eye mr-2"></i> View Menu
                </a>
            </div>
    </div>
</nav>