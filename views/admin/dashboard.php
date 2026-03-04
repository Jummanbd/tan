<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/Security.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../controllers/AdminController.php';
require_once __DIR__ . '/../../core/AuthAdmin.php';
require_once __DIR__ . '/../../core/Helpers.php';

$currentUser = AuthAdmin::requireAuth();

// Initialize AdminController and get dashboard stats
$adminController = new AdminController();
$dashboardStats = $adminController->getDashboardStats();

// Extract variables for template usage
extract($dashboardStats, EXTR_SKIP);

// Prepare chart data with proper validation
$chartLabels = [];
$chartRevenue = [];
foreach ($weeklyRevenue as $data) {
    $date = strtotime($data['date']);
    if ($date !== false) {
        $chartLabels[] = date('M j', $date);
        $chartRevenue[] = (float)$data['revenue'];
    }
}

$pendingCount = isset($orderStats['pendingOrders']['count']) ? (int)$orderStats['pendingOrders']['count'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Restaurant Management System Admin Dashboard">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Dashboard - Restaurant Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    screens: {
                        'xs': '480px',
                        'sm': '576px',
                        '3xl': '1440px',
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .card-hover {
            transition: all 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .sidebar-link {
            transition: all 0.2s ease;
        }
        .sidebar-link:hover {
            background-color: rgba(99, 102, 241, 0.1);
            border-left: 3px solid #6366f1;
        }
        .sidebar-link.active {
            background-color: rgba(99, 102, 241, 0.1);
            border-left: 3px solid #6366f1;
        }
        .stat-card {
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
        }
        .quick-action-btn {
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .quick-action-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.5);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        .quick-action-btn:hover::before {
            width: 300px;
            height: 300px;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Top Header -->
    <header class="gradient-bg shadow-lg sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-2 sm:px-4 lg:px-8">
            <div class="flex justify-between items-center py-2 sm:py-4">
                <div class="flex items-center flex-1">
                    <!-- Mobile Hamburger Button -->
                    <button id="sidebarToggle" class="lg:hidden text-white mr-2 sm:mr-4 p-1.5 sm:p-2 hover:bg-white/10 rounded-lg transition-all duration-300" aria-label="Toggle sidebar">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                    <i class="fas fa-utensils text-white text-lg sm:text-2xl mr-2 sm:mr-3"></i>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-lg md:text-xl font-bold text-white truncate">Restaurant Management</h1>
                        <p class="text-indigo-100 text-xs sm:text-sm hidden sm:block">Admin Dashboard</p>
                    </div>
                </div>
                
                <div class="flex items-center space-x-2 sm:space-x-4">
                    <div class="text-white text-right hidden md:block">
                        <p class="text-xs sm:text-sm text-indigo-100">Welcome back</p>
                        <p class="font-semibold text-sm"><?php echo htmlspecialchars($currentUser['name'] ?? $currentUser['username'] ?? 'Admin', ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <div class="relative">
                        <button class="text-white hover:text-indigo-200 p-1.5 sm:p-2">
                            <i class="fas fa-bell text-lg sm:text-xl"></i>
                            <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-4 w-4 sm:h-5 sm:w-5 flex items-center justify-center">3</span>
                        </button>
                    </div>
                    <div class="relative hidden md:block">
                        <button class="text-white hover:text-indigo-200 p-1.5 sm:p-2">
                            <i class="fas fa-user-circle text-lg sm:text-xl"></i>
                        </button>
                    </div>
                    <a href="<?= BASE_URL ?>/admin/logout" class="text-white hover:text-indigo-200 p-1.5 sm:p-2" title="Logout">
                        <i class="fas fa-sign-out-alt text-lg sm:text-xl"></i>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Mobile Overlay -->
    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-40 lg:hidden hidden transition-opacity duration-300 opacity-0" onclick="closeMobileSidebar()"></div>

    <!-- Main Container -->
    <div class="flex min-h-screen">
        <!-- Sidebar - Professional Design -->
        <aside id="sidebar" class="w-64 bg-gradient-to-b from-white to-gray-50 shadow-xl h-screen fixed left-0 top-0 z-50 border-r border-gray-200 transform transition-transform duration-300 ease-in-out -translate-x-full lg:translate-x-0">
            <!-- Sidebar Header -->
            <div class="flex items-center justify-between h-16 px-4 bg-gradient-to-r from-indigo-600 to-purple-600 shadow-lg">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                        <i class="fas fa-utensils text-white text-lg"></i>
                    </div>
                    <div>
                        <span class="text-white font-bold text-lg tracking-tight">Admin Panel</span>
                        <p class="text-indigo-200 text-xs">Restaurant System</p>
                    </div>
                </div>
                <!-- Mobile Close Button -->
                <button onclick="closeMobileSidebar()" class="lg:hidden text-white hover:text-gray-200 p-1.5 rounded-lg hover:bg-white/10 transition-all duration-300">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
            <!-- User Info Card -->
            <div class="px-4 py-4 border-b border-gray-100">
                <div class="flex items-center space-x-3 p-3 bg-indigo-50 rounded-xl">
                    <div class="w-10 h-10 bg-indigo-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-user text-indigo-600"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-gray-800 truncate"><?php echo htmlspecialchars($currentUser['name'] ?? $currentUser['username'] ?? 'Admin'); ?></p>
                        <p class="text-xs text-gray-500 truncate">Administrator</p>
                    </div>
                </div>
            </div>

            <!-- Navigation -->
            <nav class="px-3 py-4 space-y-1 overflow-y-auto h-[calc(100vh-180px)]">
                <!-- Main Menu Section -->
                <div class="px-3 mb-3">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Main</p>
                </div>
                
                <a href="<?= BASE_URL ?>/admin/dashboard" class="sidebar-link group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 <?= (basename($_SERVER['PHP_SELF'] ?? '') === 'dashboard.php') ? 'bg-indigo-50 text-indigo-600' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'; ?>">
                    <span class="inline-flex items-center justify-center w-8 h-8 mr-3 rounded-lg <?= (basename($_SERVER['PHP_SELF'] ?? '') === 'dashboard.php') ? 'bg-indigo-100 text-indigo-600' : 'bg-gray-100 text-gray-500 group-hover:bg-indigo-100 group-hover:text-indigo-600'; ?> transition-colors duration-200">
                        <i class="fas fa-tachometer-alt text-sm"></i>
                    </span>
                    Dashboard
                </a>

                <!-- Menu Management Section -->
                <div class="px-3 mt-6 mb-3">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Menu Management</p>
                </div>

                <a href="<?= BASE_URL ?>/admin/categories" class="sidebar-link group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 <?= (strpos($_SERVER['REQUEST_URI'] ?? '', 'categories') !== false) ? 'bg-indigo-50 text-indigo-600' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'; ?>">
                    <span class="inline-flex items-center justify-center w-8 h-8 mr-3 rounded-lg <?= (strpos($_SERVER['REQUEST_URI'] ?? '', 'categories') !== false) ? 'bg-indigo-100 text-indigo-600' : 'bg-gray-100 text-gray-500 group-hover:bg-indigo-100 group-hover:text-indigo-600'; ?> transition-colors duration-200">
                        <i class="fas fa-list text-sm"></i>
                    </span>
                    Categories
                </a>

                <a href="<?= BASE_URL ?>/admin/menu-items" class="sidebar-link group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 <?= (strpos($_SERVER['REQUEST_URI'] ?? '', 'menu-items') !== false) ? 'bg-indigo-50 text-indigo-600' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'; ?>">
                    <span class="inline-flex items-center justify-center w-8 h-8 mr-3 rounded-lg <?= (strpos($_SERVER['REQUEST_URI'] ?? '', 'menu-items') !== false) ? 'bg-indigo-100 text-indigo-600' : 'bg-gray-100 text-gray-500 group-hover:bg-indigo-100 group-hover:text-indigo-600'; ?> transition-colors duration-200">
                        <i class="fas fa-utensils text-sm"></i>
                    </span>
                    Menu Items
                </a>

                <!-- Order Management Section -->
                <div class="px-3 mt-6 mb-3">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Orders</p>
                </div>

                <a href="<?= BASE_URL ?>/admin/orders" class="sidebar-link group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 <?= (strpos($_SERVER['REQUEST_URI'] ?? '', 'orders') !== false) ? 'bg-indigo-50 text-indigo-600' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'; ?>">
                    <span class="inline-flex items-center justify-center w-8 h-8 mr-3 rounded-lg <?= (strpos($_SERVER['REQUEST_URI'] ?? '', 'orders') !== false) ? 'bg-indigo-100 text-indigo-600' : 'bg-gray-100 text-gray-500 group-hover:bg-indigo-100 group-hover:text-indigo-600'; ?> transition-colors duration-200">
                        <i class="fas fa-shopping-bag text-sm"></i>
                    </span>
                    Orders
                    <span class="ml-auto bg-red-100 text-red-600 py-0.5 px-2 rounded-full text-xs font-semibold"><?php echo $pendingCount ?? 0; ?></span>
                </a>

                <a href="<?= BASE_URL ?>/admin/customers" class="sidebar-link group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 <?= (strpos($_SERVER['REQUEST_URI'] ?? '', 'customers') !== false) ? 'bg-indigo-50 text-indigo-600' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'; ?>">
                    <span class="inline-flex items-center justify-center w-8 h-8 mr-3 rounded-lg <?= (strpos($_SERVER['REQUEST_URI'] ?? '', 'customers') !== false) ? 'bg-indigo-100 text-indigo-600' : 'bg-gray-100 text-gray-500 group-hover:bg-indigo-100 group-hover:text-indigo-600'; ?> transition-colors duration-200">
                        <i class="fas fa-users text-sm"></i>
                    </span>
                    Customers
                </a>

                <!-- System Section -->
                <div class="px-3 mt-6 mb-3">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">System</p>
                </div>

                <a href="#" class="sidebar-link group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-all duration-200">
                    <span class="inline-flex items-center justify-center w-8 h-8 mr-3 rounded-lg bg-gray-100 text-gray-500 group-hover:bg-indigo-100 group-hover:text-indigo-600 transition-colors duration-200">
                        <i class="fas fa-chart-line text-sm"></i>
                    </span>
                    Reports
                </a>

                <a href="#" class="sidebar-link group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-all duration-200">
                    <span class="inline-flex items-center justify-center w-8 h-8 mr-3 rounded-lg bg-gray-100 text-gray-500 group-hover:bg-indigo-100 group-hover:text-indigo-600 transition-colors duration-200">
                        <i class="fas fa-cog text-sm"></i>
                    </span>
                    Settings
                </a>

                <a href="<?= BASE_URL ?>/" target="_blank" class="sidebar-link group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-all duration-200">
                    <span class="inline-flex items-center justify-center w-8 h-8 mr-3 rounded-lg bg-gray-100 text-gray-500 group-hover:bg-indigo-100 group-hover:text-indigo-600 transition-colors duration-200">
                        <i class="fas fa-external-link-alt text-sm"></i>
                    </span>
                    View Website
                </a>
            </nav>

            <!-- Footer -->
            <div class="absolute bottom-0 left-0 right-0 p-4 border-t border-gray-100 bg-white">
                <a href="<?= BASE_URL ?>/admin/logout" class="flex items-center justify-center w-full px-4 py-2.5 text-sm font-medium text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition-colors duration-200">
                    <i class="fas fa-sign-out-alt mr-2"></i>
                    Logout
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 lg:pl-64 p-3 sm:p-4 xs:p-6 lg:p-8 3xl:p-10 3xl:pl-64 ml-8 sm:ml-0">
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 xs:gap-6 mb-6 sm:mb-8">
                <div class="card-hover stat-card bg-white rounded-xl shadow-md p-3 sm:p-4 xs:p-6">
                    <div class="flex items-center justify-between">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs sm:text-sm font-medium text-gray-600 truncate">Today's Orders</p>
                            <p class="text-xl sm:text-2xl xs:text-3xl font-bold text-gray-900 mt-1"><?php echo (int)($todayOrders['count'] ?? 0); ?></p>
                            <p class="text-xs text-green-600 mt-1 sm:mt-2">
                                <i class="fas fa-arrow-up"></i> 12% from yesterday
                            </p>
                        </div>
                        <div class="p-2 sm:p-3 bg-blue-100 rounded-full flex-shrink-0">
                            <i class="fas fa-shopping-bag text-blue-600 text-lg sm:text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="card-hover stat-card bg-white rounded-xl shadow-md p-3 sm:p-4 xs:p-6">
                    <div class="flex items-center justify-between">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs sm:text-sm font-medium text-gray-600 truncate">Today's Revenue</p>
                            <p class="text-xl sm:text-2xl xs:text-3xl font-bold text-gray-900 mt-1">₹<?php echo number_format((float)($todayRevenue['revenue'] ?? 0), 0); ?></p>
                            <p class="text-xs text-green-600 mt-1 sm:mt-2">
                                <i class="fas fa-arrow-up"></i> 8% from yesterday
                            </p>
                        </div>
                        <div class="p-2 sm:p-3 bg-green-100 rounded-full flex-shrink-0">
                            <i class="fas fa-rupee-sign text-green-600 text-lg sm:text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="card-hover stat-card bg-white rounded-xl shadow-md p-3 sm:p-4 xs:p-6">
                    <div class="flex items-center justify-between">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs sm:text-sm font-medium text-gray-600 truncate">Total Customers</p>
                            <p class="text-xl sm:text-2xl xs:text-3xl font-bold text-gray-900 mt-1"><?php echo (int)($totalCustomers['count'] ?? 0); ?></p>
                            <p class="text-xs text-blue-600 mt-1 sm:mt-2">
                                <i class="fas fa-user-plus"></i> <?php echo (int)($newCustomers['count'] ?? 0); ?> new today
                            </p>
                        </div>
                        <div class="p-2 sm:p-3 bg-purple-100 rounded-full flex-shrink-0">
                            <i class="fas fa-users text-purple-600 text-lg sm:text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="card-hover stat-card bg-white rounded-xl shadow-md p-3 sm:p-4 xs:p-6">
                    <div class="flex items-center justify-between">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs sm:text-sm font-medium text-gray-600 truncate">Active Deliveries</p>
                            <p class="text-xl sm:text-2xl xs:text-3xl font-bold text-gray-900 mt-1"><?php echo (int)($activeDeliveries['count'] ?? 0); ?></p>
                            <p class="text-xs text-orange-600 mt-1 sm:mt-2">
                                <i class="fas fa-motorcycle"></i> <?php echo (int)($deliveryStaff['count'] ?? 0); ?> staff online
                            </p>
                        </div>
                        <div class="p-2 sm:p-3 bg-orange-100 rounded-full flex-shrink-0">
                            <i class="fas fa-truck text-orange-600 text-lg sm:text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Revenue Chart & Quick Actions -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 xs:gap-6 mb-6 xs:mb-8">
                <!-- Revenue Chart -->
                <div class="lg:col-span-2 bg-white rounded-xl shadow-md p-4 xs:p-6">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4 xs:mb-6 space-y-2 sm:space-y-0">
                        <h2 class="text-lg font-semibold text-gray-900">Weekly Revenue</h2>
                        <select class="text-sm border border-gray-300 rounded-lg px-3 py-1.5 xs:py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option>Last 7 days</option>
                            <option>Last 30 days</option>
                            <option>Last 3 months</option>
                        </select>
                    </div>
                    <div class="h-48 xs:h-64">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="bg-white rounded-xl shadow-md p-4 xs:p-6">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h2>
                    <div class="space-y-2 xs:space-y-3">
                        <a href="<?= BASE_URL ?>/admin/menu-items?action=add" class="quick-action-btn flex items-center justify-center w-full p-3 xs:p-4 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg hover:from-blue-100 hover:to-indigo-100 transition-all">
                            <i class="fas fa-plus-circle text-indigo-600 mr-2"></i>
                            <span class="text-sm font-medium text-gray-700">Add Menu Item</span>
                        </a>
                        
                        <a href="<?= BASE_URL ?>/admin/orders/new" class="quick-action-btn flex items-center justify-center w-full p-3 xs:p-4 bg-gradient-to-r from-orange-50 to-red-50 rounded-lg hover:from-orange-100 hover:to-red-100 transition-all">
                            <i class="fas fa-clipboard-list text-orange-600 mr-2"></i>
                            <span class="text-sm font-medium text-gray-700">View Orders</span>
                        </a>
                        <a href="#" class="quick-action-btn flex items-center justify-center w-full p-3 xs:p-4 bg-gradient-to-r from-cyan-50 to-blue-50 rounded-lg hover:from-cyan-100 hover:to-blue-100 transition-all">
                            <i class="fas fa-chart-line text-cyan-600 mr-2"></i>
                            <span class="text-sm font-medium text-gray-700">Reports</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Menu Stats & Recent Orders -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <!-- Menu Stats -->
                <div class="bg-white rounded-xl shadow-md p-6">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Menu Stats</h2>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                            <span class="text-sm text-gray-600">Categories</span>
                            <span class="text-lg font-bold text-gray-900"><?php echo (int)($categories['count'] ?? 0); ?></span>
                        </div>
                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                            <span class="text-sm text-gray-600">Total Items</span>
                            <span class="text-lg font-bold text-gray-900"><?php echo (int)($menuItems['count'] ?? 0); ?></span>
                        </div>
                        <div class="flex justify-between items-center p-3 bg-green-50 rounded-lg">
                            <span class="text-sm text-gray-600">Available</span>
                            <span class="text-lg font-bold text-green-600"><?php echo (int)($availableItems['count'] ?? 0); ?></span>
                        </div>
                        <div class="flex justify-between items-center p-3 bg-red-50 rounded-lg">
                            <span class="text-sm text-gray-600">Out of Stock</span>
                            <span class="text-lg font-bold text-red-600"><?php echo (int)($outOfStock['count'] ?? 0); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Recent Orders -->
                <div class="lg:col-span-2 bg-white rounded-xl shadow-md p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-lg font-semibold text-gray-900">Recent Orders</h2>
                        <a href="<?= BASE_URL ?>/admin/orders" class="text-sm text-indigo-600 hover:text-indigo-800">View all</a>
                    </div>
                    <div class="space-y-3">
                        <?php if (!empty($recentOrders)): ?>
                            <?php foreach ($recentOrders as $order): ?>
                                <div class="flex justify-between items-center p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                                    <div>
                                        <p class="font-semibold text-gray-900">#<?php echo htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8'); ?></p>
                                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($order['customer_name'] ?? 'Guest', ENT_QUOTES, 'UTF-8'); ?></p>
                                        <p class="text-xs text-gray-500 mt-1"><?php echo date('M j, Y H:i', strtotime($order['created_at'])); ?></p>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-semibold text-gray-900">₹<?php echo number_format((float)$order['total_amount'], 0); ?></p>
                                        <span class="inline-block mt-1 text-xs px-3 py-1 rounded-full font-medium <?php
                                            $statusClass = '';
                                            $status = $order['order_status'] ?? '';
                                            if ($status === 'delivered') {
                                                $statusClass = 'bg-green-100 text-green-800';
                                            } elseif ($status === 'pending') {
                                                $statusClass = 'bg-yellow-100 text-yellow-800';
                                            } elseif ($status === ORDER_CANCELLED) {
                                                $statusClass = 'bg-red-100 text-red-800';
                                            } else {
                                                $statusClass = 'bg-blue-100 text-blue-800';
                                            }
                                            echo $statusClass;
                                        ?>">
                                            <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $status)), ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-8 text-gray-500">
                                <i class="fas fa-inbox text-4xl mb-4 text-gray-300"></i>
                                <p>No orders yet</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Popular Items -->
            <div class="bg-white rounded-xl shadow-md p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Popular Items</h2>
                <div class="space-y-3">
                    <?php if (!empty($popularItems)): ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <?php foreach ($popularItems as $item): ?>
                                <div class="flex justify-between items-center p-4 bg-gradient-to-r from-indigo-50 to-purple-50 rounded-lg hover:from-indigo-100 hover:to-purple-100 transition-all">
                                    <div class="flex-1">
                                        <p class="font-semibold text-gray-900"><?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                        <p class="text-sm text-gray-600">₹<?php echo number_format((float)$item['price'], 0); ?></p>
                                    </div>
                                    <div class="text-right ml-4">
                                        <p class="text-2xl font-bold text-indigo-600"><?php echo (int)$item['order_count']; ?></p>
                                        <p class="text-xs text-gray-500">orders</p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-utensils text-4xl mb-4 text-gray-300"></i>
                            <p>No data available</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Revenue Chart with enhanced configuration
        const ctx = document.getElementById('revenueChart').getContext('2d');
        const chartData = {
            labels: <?php echo json_encode($chartLabels); ?>,
            revenues: <?php echo json_encode($chartRevenue); ?>
        };
        
        const revenueChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartData.labels,
                datasets: [{
                    label: 'Revenue',
                    data: chartData.revenues,
                    borderColor: 'rgb(99, 102, 241)',
                    backgroundColor: 'rgba(99, 102, 241, 0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: 'rgb(99, 102, 241)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 12,
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: 'rgb(99, 102, 241)',
                        borderWidth: 1,
                        displayColors: false,
                        callbacks: {
                            label: function(context) {
                                return 'Revenue: ₹' + context.parsed.y.toLocaleString('en-IN');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: '#6b7280',
                            font: {
                                size: 12
                            }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            color: '#6b7280',
                            font: {
                                size: 12
                            },
                            callback: function(value) {
                                return '₹' + value.toLocaleString('en-IN');
                            }
                        }
                    }
                }
            }
        });

        // Auto-refresh functionality - optimized to prevent excessive requests
        let refreshInterval;
        let isVisible = true;
        
        // Only refresh when page is visible to save resources
        document.addEventListener('visibilitychange', () => {
            isVisible = !document.hidden;
            if (isVisible) {
                startAutoRefresh();
            } else {
                stopAutoRefresh();
            }
        });
        
        function startAutoRefresh() {
            if (refreshInterval) clearInterval(refreshInterval);
            refreshInterval = setInterval(() => {
                if (isVisible && navigator.onLine) {
                    // Only refresh critical data to minimize server load
                    console.log('Refreshing critical dashboard stats...');
                }
            }, 30000); // 30 seconds
        }
        
        function stopAutoRefresh() {
            if (refreshInterval) {
                clearInterval(refreshInterval);
                refreshInterval = null;
            }
        }
        
        // Start auto-refresh
        startAutoRefresh();
        
        // Mobile Sidebar Functionality
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        function openMobileSidebar() {
            if (sidebar && sidebarOverlay) {
                sidebar.classList.remove('-translate-x-full');
                sidebarOverlay.classList.remove('hidden');
                setTimeout(() => sidebarOverlay.classList.remove('opacity-0'), 10);
                document.body.classList.add('overflow-hidden');
            }
        }

        function closeMobileSidebar() {
            if (sidebar && sidebarOverlay) {
                sidebarOverlay.classList.add('opacity-0');
                sidebar.classList.add('-translate-x-full');
                setTimeout(() => {
                    sidebarOverlay.classList.add('hidden');
                }, 300);
                document.body.classList.remove('overflow-hidden');
            }
        }

        // Toggle mobile sidebar on hamburger click
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function(e) {
                e.preventDefault();
                if (sidebar.classList.contains('-translate-x-full')) {
                    openMobileSidebar();
                } else {
                    closeMobileSidebar();
                }
            });
        }

        // Close mobile sidebar on overlay click
        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', closeMobileSidebar);
        }

        // Close mobile sidebar on link click
        document.querySelectorAll('.sidebar-link').forEach(function(link) {
            link.addEventListener('click', function() {
                if (window.innerWidth < 1024) {
                    closeMobileSidebar();
                }
            });
        });

        // Close mobile sidebar on window resize to lg breakpoint
        window.addEventListener('resize', function() {
            if (window.innerWidth >= 1024) {
                closeMobileSidebar();
            }
        });

        // Close on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && sidebar && !sidebar.classList.contains('-translate-x-full')) {
                closeMobileSidebar();
            }
        });
    </script>
</body>
</html>