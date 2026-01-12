<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/AuthAdmin.php';

// Check admin authentication (disabled)
requireAdminAuth();

// Get current admin user
$currentUser = [
    'id' => $_SESSION['admin_id'] ?? 1,
    'username' => $_SESSION['admin_username'] ?? 'admin',
    'email' => $_SESSION['admin_email'] ?? 'admin@restaurant.com',
    'role' => $_SESSION['admin_role'] ?? 'super_admin'
];

$db = new Database();

// Get comprehensive dashboard stats
try {
    // Menu stats - use correct table and column names
    try {
        $categoriesStmt = $db->query("SELECT COUNT(*) as count FROM menu_categories WHERE is_active = 1");
        $categories = $categoriesStmt->fetch();
    } catch (Exception $e) {
        $categories = ['count' => 0];
    }
    
    try {
        $menuItemsStmt = $db->query("SELECT COUNT(*) as count FROM menu_items WHERE 1=1");
        $menuItems = $menuItemsStmt->fetch();
    } catch (Exception $e) {
        $menuItems = ['count' => 0];
    }
    
    try {
        $availableItemsStmt = $db->query("SELECT COUNT(*) as count FROM menu_items WHERE availability = 1");
        $availableItems = $availableItemsStmt->fetch();
    } catch (Exception $e) {
        $availableItems = ['count' => 0];
    }
    
    try {
        $outOfStockStmt = $db->query("SELECT COUNT(*) as count FROM menu_items WHERE stock_status = 'out_of_stock'");
        $outOfStock = $outOfStockStmt->fetch();
    } catch (Exception $e) {
        $outOfStock = ['count' => 0];
    }
    
    // Orders stats (today)
    try {
        $todayOrdersStmt = $db->query("SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = CURDATE()");
        $todayOrders = $todayOrdersStmt->fetch();
    } catch (Exception $e) {
        $todayOrders = ['count' => 0];
    }
    
    try {
        $todayRevenueStmt = $db->query("SELECT COALESCE(SUM(total_amount), 0) as revenue FROM orders WHERE DATE(created_at) = CURDATE()");
        $todayRevenue = $todayRevenueStmt->fetch();
    } catch (Exception $e) {
        $todayRevenue = ['revenue' => 0];
    }
    
    // Customer stats
    try {
        $totalCustomersStmt = $db->query("SELECT COUNT(*) as count FROM users");
        $totalCustomers = $totalCustomersStmt->fetch();
    } catch (Exception $e) {
        $totalCustomers = ['count' => 0];
    }
    
    try {
        $newCustomersStmt = $db->query("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE()");
        $newCustomers = $newCustomersStmt->fetch();
    } catch (Exception $e) {
        $newCustomers = ['count' => 0];
    }
    
    // Delivery stats
    try {
        $deliveryStaffStmt = $db->query("SELECT COUNT(*) as count FROM delivery_staff WHERE is_available = 1");
        $deliveryStaff = $deliveryStaffStmt->fetch();
    } catch (Exception $e) {
        $deliveryStaff = ['count' => 0];
    }
    
    try {
        $activeDeliveriesStmt = $db->query("SELECT COUNT(*) as count FROM orders WHERE order_status = 'out_for_delivery'");
        $activeDeliveries = $activeDeliveriesStmt->fetch();
    } catch (Exception $e) {
        $activeDeliveries = ['count' => 0];
    }
    
    // Recent orders
    try {
        $recentOrdersStmt = $db->query("
            SELECT o.id, o.order_number, o.total_amount, o.order_status, o.created_at,
                   u.name as customer_name, u.phone as customer_phone
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            ORDER BY o.created_at DESC
            LIMIT 5
        ");
        $recentOrders = $recentOrdersStmt->fetchAll();
    } catch (Exception $e) {
        $recentOrders = [];
    }
    
    // Popular items
    try {
        $popularItemsStmt = $db->query("
            SELECT mi.name, mi.price, COUNT(oi.id) as order_count
            FROM menu_items mi
            LEFT JOIN order_items oi ON mi.id = oi.order_id
            GROUP BY mi.id, mi.name, mi.price
            ORDER BY order_count DESC
            LIMIT 5
        ");
        $popularItems = $popularItemsStmt->fetchAll();
    } catch (Exception $e) {
        $popularItems = [];
    }
    
} catch (Exception $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
    // Set default values
    $categories = ['count' => 0];
    $menuItems = ['count' => 0];
    $availableItems = ['count' => 0];
    $outOfStock = ['count' => 0];
    $todayOrders = ['count' => 0];
    $todayRevenue = ['revenue' => 0];
    $totalCustomers = ['count' => 0];
    $newCustomers = ['count' => 0];
    $deliveryStaff = ['count' => 0];
    $activeDeliveries = ['count' => 0];
    $recentOrders = [];
    $popularItems = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Restaurant Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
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
    </style>
</head>
<body class="bg-gray-50">
    <!-- Top Header -->
    <header class="gradient-bg shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <button id="sidebarToggle" class="lg:hidden text-white mr-4">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <i class="fas fa-utensils text-white text-2xl mr-3"></i>
                    <div>
                        <h1 class="text-xl font-bold text-white">Restaurant Management</h1>
                        <p class="text-indigo-100 text-sm">Admin Dashboard</p>
                    </div>
                </div>
                
                <div class="flex items-center space-x-4">
                    <div class="text-white text-right hidden sm:block">
                        <p class="text-sm text-indigo-100">Welcome back</p>
                        <p class="font-semibold"><?php echo htmlspecialchars($currentUser['username']); ?></p>
                    </div>
                    <div class="relative">
                        <button class="text-white hover:text-indigo-200 relative">
                            <i class="fas fa-bell text-xl"></i>
                            <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">3</span>
                        </button>
                    </div>
                    <div class="relative">
                        <button class="text-white hover:text-indigo-200">
                            <i class="fas fa-user-circle text-xl"></i>
                        </button>
                    </div>
                    <a href="../logout.php" class="text-white hover:text-indigo-200" title="Logout">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <div class="flex">
        <!-- Sidebar -->
        <aside id="sidebar" class="w-64 bg-white shadow-lg h-screen sticky top-0 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out">
            <nav class="mt-8">
                <div class="px-4">
                    <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Main Menu</h3>
                </div>
                
                <a href="dashboard.php" class="sidebar-link active flex items-center px-4 py-3 text-gray-700 hover:text-indigo-600">
                    <i class="fas fa-tachometer-alt w-5 mr-3"></i>
                    <span>Dashboard</span>
                </a>
                
                <div class="px-4 mt-6">
                    <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Menu Management</h3>
                </div>
                
                <a href="categories.php" class="sidebar-link flex items-center px-4 py-3 text-gray-700 hover:text-indigo-600">
                    <i class="fas fa-list w-5 mr-3"></i>
                    <span>Categories</span>
                </a>
                
                <a href="menu_items.php" class="sidebar-link flex items-center px-4 py-3 text-gray-700 hover:text-indigo-600">
                    <i class="fas fa-hamburger w-5 mr-3"></i>
                    <span>Menu Items</span>
                </a>
                
                <div class="px-4 mt-6">
                    <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Order Management</h3>
                </div>
                
                <a href="orders.php" class="sidebar-link flex items-center px-4 py-3 text-gray-700 hover:text-indigo-600">
                    <i class="fas fa-shopping-cart w-5 mr-3"></i>
                    <span>Orders</span>
                </a>
                
                <a href="customers.php" class="sidebar-link flex items-center px-4 py-3 text-gray-700 hover:text-indigo-600">
                    <i class="fas fa-users w-5 mr-3"></i>
                    <span>Customers</span>
                </a>
                
                <div class="px-4 mt-6">
                    <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Delivery</h3>
                </div>
                
                <a href="delivery_staff.php" class="sidebar-link flex items-center px-4 py-3 text-gray-700 hover:text-indigo-600">
                    <i class="fas fa-motorcycle w-5 mr-3"></i>
                    <span>Delivery Staff</span>
                </a>
                
                <a href="delivery_zones.php" class="sidebar-link flex items-center px-4 py-3 text-gray-700 hover:text-indigo-600">
                    <i class="fas fa-map-marked-alt w-5 mr-3"></i>
                    <span>Delivery Zones</span>
                </a>
                
                <div class="px-4 mt-6">
                    <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">System</h3>
                </div>
                
                <a href="#" class="sidebar-link flex items-center px-4 py-3 text-gray-700 hover:text-indigo-600">
                    <i class="fas fa-chart-bar w-5 mr-3"></i>
                    <span>Reports</span>
                </a>
                
                <a href="#" class="sidebar-link flex items-center px-4 py-3 text-gray-700 hover:text-indigo-600">
                    <i class="fas fa-cog w-5 mr-3"></i>
                    <span>Settings</span>
                </a>
                
                <a href="../index.php" target="_blank" class="sidebar-link flex items-center px-4 py-3 text-gray-700 hover:text-indigo-600">
                    <i class="fas fa-external-link-alt w-5 mr-3"></i>
                    <span>View Website</span>
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 p-6 lg:p-8">
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="card-hover bg-white rounded-xl shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Today's Orders</p>
                            <p class="text-2xl font-bold text-gray-900"><?php echo $todayOrders['count'] ?? 0; ?></p>
                            <p class="text-xs text-green-600 mt-1">
                                <i class="fas fa-arrow-up"></i> 12% from yesterday
                            </p>
                        </div>
                        <div class="p-3 bg-blue-100 rounded-full">
                            <i class="fas fa-shopping-bag text-blue-600 text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="card-hover bg-white rounded-xl shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Today's Revenue</p>
                            <p class="text-2xl font-bold text-gray-900">₹<?php echo number_format($todayRevenue['revenue'] ?? 0, 0); ?></p>
                            <p class="text-xs text-green-600 mt-1">
                                <i class="fas fa-arrow-up"></i> 8% from yesterday
                            </p>
                        </div>
                        <div class="p-3 bg-green-100 rounded-full">
                            <i class="fas fa-rupee-sign text-green-600 text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="card-hover bg-white rounded-xl shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Total Customers</p>
                            <p class="text-2xl font-bold text-gray-900"><?php echo $totalCustomers['count'] ?? 0; ?></p>
                            <p class="text-xs text-blue-600 mt-1">
                                <i class="fas fa-user-plus"></i> <?php echo $newCustomers['count'] ?? 0; ?> new today
                            </p>
                        </div>
                        <div class="p-3 bg-purple-100 rounded-full">
                            <i class="fas fa-users text-purple-600 text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="card-hover bg-white rounded-xl shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Active Deliveries</p>
                            <p class="text-2xl font-bold text-gray-900"><?php echo $activeDeliveries['count'] ?? 0; ?></p>
                            <p class="text-xs text-orange-600 mt-1">
                                <i class="fas fa-motorcycle"></i> <?php echo $deliveryStaff['count'] ?? 0; ?> staff online
                            </p>
                        </div>
                        <div class="p-3 bg-orange-100 rounded-full">
                            <i class="fas fa-truck text-orange-600 text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions & Menu Stats -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <!-- Quick Actions -->
                <div class="lg:col-span-2 bg-white rounded-xl shadow-md p-6">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h2>
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                        <a href="menu_items.php?action=add" class="flex flex-col items-center justify-center p-4 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg hover:from-blue-100 hover:to-indigo-100 transition-all">
                            <i class="fas fa-plus-circle text-2xl text-blue-600 mb-2"></i>
                            <span class="text-sm font-medium text-gray-700">Add Menu Item</span>
                        </a>
                        <a href="categories.php?action=add" class="flex flex-col items-center justify-center p-4 bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg hover:from-green-100 hover:to-emerald-100 transition-all">
                            <i class="fas fa-folder-plus text-2xl text-green-600 mb-2"></i>
                            <span class="text-sm font-medium text-gray-700">Add Category</span>
                        </a>
                        <a href="delivery_staff.php?action=add" class="flex flex-col items-center justify-center p-4 bg-gradient-to-r from-purple-50 to-pink-50 rounded-lg hover:from-purple-100 hover:to-pink-100 transition-all">
                            <i class="fas fa-user-plus text-2xl text-purple-600 mb-2"></i>
                            <span class="text-sm font-medium text-gray-700">Add Staff</span>
                        </a>
                        <a href="orders.php" class="flex flex-col items-center justify-center p-4 bg-gradient-to-r from-orange-50 to-red-50 rounded-lg hover:from-orange-100 hover:to-red-100 transition-all">
                            <i class="fas fa-clipboard-list text-2xl text-orange-600 mb-2"></i>
                            <span class="text-sm font-medium text-gray-700">View Orders</span>
                        </a>
                        <a href="#" class="flex flex-col items-center justify-center p-4 bg-gradient-to-r from-cyan-50 to-blue-50 rounded-lg hover:from-cyan-100 hover:to-blue-100 transition-all">
                            <i class="fas fa-chart-line text-2xl text-cyan-600 mb-2"></i>
                            <span class="text-sm font-medium text-gray-700">Reports</span>
                        </a>
                        <a href="#" class="flex flex-col items-center justify-center p-4 bg-gradient-to-r from-gray-50 to-slate-50 rounded-lg hover:from-gray-100 hover:to-slate-100 transition-all">
                            <i class="fas fa-cog text-2xl text-gray-600 mb-2"></i>
                            <span class="text-sm font-medium text-gray-700">Settings</span>
                        </a>
                    </div>
                </div>

                <!-- Menu Stats -->
                <div class="bg-white rounded-xl shadow-md p-6">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Menu Stats</h2>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600">Categories</span>
                            <span class="text-lg font-bold text-gray-900"><?php echo $categories['count'] ?? 0; ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600">Total Items</span>
                            <span class="text-lg font-bold text-gray-900"><?php echo $menuItems['count'] ?? 0; ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600">Available</span>
                            <span class="text-lg font-bold text-green-600"><?php echo $availableItems['count'] ?? 0; ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600">Out of Stock</span>
                            <span class="text-lg font-bold text-red-600"><?php echo $outOfStock['count'] ?? 0; ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Orders & Popular Items -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Recent Orders -->
                <div class="bg-white rounded-xl shadow-md p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-lg font-semibold text-gray-900">Recent Orders</h2>
                        <a href="orders.php" class="text-sm text-indigo-600 hover:text-indigo-800">View all</a>
                    </div>
                    <div class="space-y-3">
                        <?php if (!empty($recentOrders)): ?>
                            <?php foreach ($recentOrders as $order): ?>
                                <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                    <div>
                                        <p class="font-medium text-gray-900">#<?php echo $order['order_number']; ?></p>
                                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($order['customer_name'] ?? 'Guest'); ?></p>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-medium text-gray-900">₹<?php echo number_format($order['total_amount'], 0); ?></p>
                                        <span class="text-xs px-2 py-1 rounded-full <?php
                                            $statusClass = $order['order_status'] === 'completed' ? 'bg-green-100 text-green-800' : 
                                                          ($order['order_status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : 
                                                          'bg-blue-100 text-blue-800');
                                            echo $statusClass;
                                        ?>">
                                            <?php echo ucfirst($order['order_status']); ?>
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

                <!-- Popular Items -->
                <div class="bg-white rounded-xl shadow-md p-6">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Popular Items</h2>
                    <div class="space-y-3">
                        <?php if (!empty($popularItems)): ?>
                            <?php foreach ($popularItems as $item): ?>
                                <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                    <div class="flex-1">
                                        <p class="font-medium text-gray-900"><?php echo htmlspecialchars($item['name']); ?></p>
                                        <p class="text-sm text-gray-600">₹<?php echo number_format($item['price'], 0); ?></p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-2xl font-bold text-indigo-600"><?php echo $item['order_count']; ?></p>
                                        <p class="text-xs text-gray-500">orders</p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-8 text-gray-500">
                                <i class="fas fa-utensils text-4xl mb-4 text-gray-300"></i>
                                <p>No data available</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Mobile Sidebar Overlay -->
    <div id="sidebarOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 lg:hidden hidden"></div>

    <script>
        // Sidebar toggle for mobile
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('-translate-x-full');
            sidebarOverlay.classList.toggle('hidden');
        });

        sidebarOverlay.addEventListener('click', () => {
            sidebar.classList.add('-translate-x-full');
            sidebarOverlay.classList.add('hidden');
        });

        // Auto-refresh dashboard stats every 30 seconds
        setInterval(() => {
            // Add auto-refresh logic here if needed
            console.log('Refreshing dashboard stats...');
        }, 30000);
    </script>
</body>
</html>