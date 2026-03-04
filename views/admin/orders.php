<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/Security.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../controllers/AdminController.php';
require_once __DIR__ . '/../../core/AuthAdmin.php';
require_once __DIR__ . '/../../core/Helpers.php';

$currentUser = AuthAdmin::requireAuth();

// Initialize AdminController and get orders data
try {
    $adminController = new AdminController();
} catch (Exception $e) {
    error_log("Error initializing AdminController: " . $e->getMessage());
    Helpers::setFlashMessage('Failed to load orders page. Please try again.', FLASH_ERROR);
    header('Location: ' . BASE_URL . '/admin/dashboard');
    exit;
}

// Handle different actions
$action = $_GET['action'] ?? 'list';
$orderId = $_GET['id'] ?? null;

// Enhanced API request handler
function handleApiRequest($action, $adminController) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $method = $_SERVER['REQUEST_METHOD'];
    header('Content-Type: application/json');
    
    try {
        switch ($action) {
            case 'get_orders':
                if ($method === 'GET') {
                    $adminController->orders();
                } else {
                    http_response_code(405);
                    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                }
                exit;
                
            case 'get_order_details':
                if ($method === 'GET') {
                    $orderId = $_GET['id'] ?? null;
                    if ($orderId) {
                        $adminController->orderDetails($orderId);
                    } else {
                        http_response_code(400);
                        echo json_encode(['success' => false, 'error' => 'Order ID required']);
                    }
                } else {
                    http_response_code(405);
                    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                }
                exit;
                
            case 'update_status':
                if ($method === 'POST') {
                    $adminController->updateOrderStatusPost();
                } else {
                    http_response_code(405);
                    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                }
                exit;
                
            case 'bulk_update':
                if ($method === 'POST') {
                    $adminController->bulkUpdateOrders();
                } else {
                    http_response_code(405);
                    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                }
                exit;
                
            case 'get_order_items':
                if ($method === 'GET') {
                    $orderId = $_GET['order_id'] ?? null;
                    if ($orderId) {
                        $adminController->getOrderItems($orderId);
                    } else {
                        http_response_code(400);
                        echo json_encode(['success' => false, 'error' => 'Order ID required']);
                    }
                } else {
                    http_response_code(405);
                    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                }
                exit;
                
            case 'update_customer':
                if ($method === 'POST') {
                    $adminController->updateOrderCustomer();
                } else {
                    http_response_code(405);
                    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                }
                exit;
                
            case 'update_order_details':
                if ($method === 'POST') {
                    $adminController->updateOrderDetails();
                } else {
                    http_response_code(405);
                    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                }
                exit;
                
            case 'print_invoice':
                if ($method === 'GET') {
                    $orderId = $_GET['id'] ?? null;
                    if ($orderId) {
                        $adminController->printInvoice($orderId);
                    } else {
                        http_response_code(400);
                        echo json_encode(['success' => false, 'error' => 'Order ID required']);
                    }
                } else {
                    http_response_code(405);
                    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                }
                exit;
                
            default:
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Action not found']);
                exit;
        }
    } catch (Exception $e) {
        error_log("API Error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Internal server error']);
        exit;
    }
}

// Handle API requests
if (isset($_GET['action']) && in_array($_GET['action'], ['get_orders', 'get_order_details', 'update_status', 'bulk_update', 'get_order_items', 'update_customer', 'update_order_details', 'print_invoice'])) {
    handleApiRequest($_GET['action'], $adminController);
}

// Handle export separately (not via AJAX)
if (isset($_GET['action']) && $_GET['action'] === 'export') {
    $adminController->exportOrders();
    exit;
}

// Get order statistics
try {
    $orderStats = $adminController->getOrderStats();
} catch (Exception $e) {
    error_log("Error loading order stats: " . $e->getMessage());
    $orderStats = [
        'totalOrders' => ['count' => 0],
        'pendingOrders' => ['count' => 0],
        'deliveredOrders' => ['count' => 0],
        'cancelledOrders' => ['count' => 0],
        'todayRevenue' => ['revenue' => 0]
    ];
    Helpers::setFlashMessage('Warning: Could not load order statistics.', FLASH_WARNING);
}

// Handle search and filters
$search = Security::sanitizeInput($_GET['search'] ?? '');
$status = Security::sanitizeInput($_GET['status'] ?? '');
$paymentStatus = Security::sanitizeInput($_GET['payment_status'] ?? '');
$startDate = Security::sanitizeInput($_GET['start_date'] ?? '');
$endDate = Security::sanitizeInput($_GET['end_date'] ?? '');
$paymentMethod = Security::sanitizeInput($_GET['payment_method'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Restaurant Management System - Orders">
    <meta name="robots" content="noindex, nofollow">
    <title>Orders - Restaurant Management System</title>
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
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
        .fade-in {
            animation: fadeIn 0.3s ease-in;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            animation: fadeIn 0.3s ease-in;
        }
        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 10000;
            min-width: 300px;
            animation: slideIn 0.3s ease-out;
        }
        @keyframes slideIn {
            from { transform: translateX(100%); }
            to { transform: translateX(0); }
        }
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .order-status-pending { background: #fef3c7; color: #92400e; }
        .order-status-confirmed { background: #dbeafe; color: #1e40af; }
        .order-status-preparing { background: #e0e7ff; color: #3730a3; }
        .order-status-ready { background: #fce7f3; color: #9f1239; }
        .order-status-out_for_delivery { background: #e9d5ff; color: #6b21a8; }
        .order-status-delivered { background: #d1fae5; color: #065f46; }
        .order-status-cancelled { background: #fee2e2; color: #991b1b; }
        
        .payment-status-pending { background: #fef3c7; color: #92400e; }
        .payment-status-paid { background: #d1fae5; color: #065f46; }
        .payment-status-failed { background: #fee2e2; color: #991b1b; }
        .payment-status-refunded { background: #e5e7eb; color: #374151; }
        
        .timeline-item {
            position: relative;
            padding-left: 40px;
            padding-bottom: 20px;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: 8px;
            top: 8px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #e5e7eb;
            border: 2px solid #9ca3af;
            z-index: 1;
        }
        .timeline-item.completed::before {
            background: #10b981;
            border-color: #10b981;
        }
        .timeline-item.active::before {
            background: #3b82f6;
            border-color: #3b82f6;
            animation: pulse 2s infinite;
        }
        .timeline-item::after {
            content: '';
            position: absolute;
            left: 13px;
            top: 20px;
            width: 2px;
            height: calc(100% + 8px);
            background: #e5e7eb;
        }
        .timeline-item:last-child::after {
            display: none;
        }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.5); }
            70% { box-shadow: 0 0 0 8px rgba(59, 130, 246, 0); }
            100% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0); }
        }
        .bulk-checkbox {
            width: 18px;
            height: 18px;
        }
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }
        .animate-slide-in {
            animation: slideIn 0.3s ease-out;
        }
    </style>
</head>
<body class="bg-gray-50">
<?php
$flash = Helpers::getFlashMessage();
if ($flash) {
    $typeClass = Helpers::getFlashTypeClass($flash['type']);
    $icon = Helpers::getFlashIcon($flash['type']);
?>
    <div class="flash-message <?= $typeClass ?> fixed top-4 right-4 z-50 px-6 py-4 rounded-lg shadow-xl flex items-center space-x-3 animate-slide-in">
        <i class="<?= $icon ?> text-lg"></i>
        <span class="font-medium"><?= htmlspecialchars($flash['message']) ?></span>
        <button onclick="this.parentElement.remove()" class="ml-4 hover:opacity-70 transition-opacity">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <script>
        setTimeout(() => {
            const flashMsg = document.querySelector('.flash-message');
            if (flashMsg) {
                flashMsg.style.animation = 'fadeOut 0.3s ease-out forwards';
                setTimeout(() => flashMsg.remove(), 300);
            }
        }, 5000);
    </script>
<?php } ?>
    <!-- Toast Notification Container -->
    <div id="toastContainer"></div>

    <!-- Header -->
    <header class="gradient-bg shadow-lg sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-4">
                    <!-- Mobile Hamburger Button -->
                    <button id="sidebarToggle" class="lg:hidden text-white mr-4 p-2 hover:bg-white/10 rounded-lg transition-all duration-300" aria-label="Toggle sidebar">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-shopping-cart text-white text-2xl"></i>
                        <div>
                            <h1 class="text-white text-xl font-bold">Orders Management</h1>
                            <p class="text-purple-100 text-sm">Manage customer orders</p>
                        </div>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <button class="text-white hover:text-gray-200 relative">
                        <i class="fas fa-bell text-xl"></i>
                        <span class="absolute -top-2 -right-2 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center"><?php echo $orderStats['pendingOrders']['count']; ?></span>
                    </button>
                    <div class="flex items-center space-x-3 text-white">
                        <img src="https://picsum.photos/seed/admin/40/40.jpg" alt="Admin" class="w-10 h-10 rounded-full border-2 border-white">
                        <div>
                            <p class="font-semibold"><?php echo htmlspecialchars($currentUser['name'] ?? $currentUser['username'] ?? 'Admin', ENT_QUOTES, 'UTF-8'); ?></p>
                            <p class="text-xs text-purple-100"><?php echo htmlspecialchars($currentUser['role']); ?></p>
                        </div>
                    </div>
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
                
                <a href="<?= BASE_URL ?>/admin/dashboard" class="sidebar-link group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 text-gray-600 hover:bg-gray-100 hover:text-gray-900">
                    <span class="inline-flex items-center justify-center w-8 h-8 mr-3 rounded-lg bg-gray-100 text-gray-500 group-hover:bg-indigo-100 group-hover:text-indigo-600 transition-colors duration-200">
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

    <div class="flex">
        <!-- Main Content -->
        <main class="flex-1 lg:pl-64 p-4 xs:p-6 sm:p-6 lg:p-8 3xl:p-8 3xl:pl-64 xs:m-0 xl:m-9 m-0 ">
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 sm:gap-6 mb-6 sm:mb-8">
                <div class="card-hover bg-white rounded-xl shadow-md p-4 sm:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Total Orders</p>
                            <p class="text-xl sm:text-2xl font-bold text-gray-800"><?php echo $orderStats['totalOrders']['count']; ?></p>
                            <p class="text-xs text-green-600 mt-2">+12% from last month</p>
                        </div>
                        <div class="bg-blue-100 p-2 sm:p-3 rounded-full">
                            <i class="fas fa-shopping-cart text-blue-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="card-hover bg-white rounded-xl shadow-md p-4 sm:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Pending</p>
                            <p class="text-xl sm:text-2xl font-bold text-yellow-600"><?php echo $orderStats['pendingOrders']['count']; ?></p>
                            <p class="text-xs text-gray-500 mt-2">Needs attention</p>
                        </div>
                        <div class="bg-yellow-100 p-2 sm:p-3 rounded-full">
                            <i class="fas fa-clock text-yellow-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="card-hover bg-white rounded-xl shadow-md p-4 sm:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Delivered</p>
                            <p class="text-xl sm:text-2xl font-bold text-green-600"><?php echo $orderStats['deliveredOrders']['count']; ?></p>
                            <p class="text-xs text-gray-500 mt-2">Completed today</p>
                        </div>
                        <div class="bg-green-100 p-2 sm:p-3 rounded-full">
                            <i class="fas fa-check-circle text-green-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="card-hover bg-white rounded-xl shadow-md p-4 sm:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Revenue</p>
                            <p class="text-xl sm:text-2xl font-bold text-purple-600">₹<?php echo number_format($orderStats['todayRevenue']['revenue'], 2); ?></p>
                            <p class="text-xs text-green-600 mt-2">+8% from yesterday</p>
                        </div>
                        <div class="bg-purple-100 p-2 sm:p-3 rounded-full">
                            <i class="fas fa-rupee-sign text-purple-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="card-hover bg-white rounded-xl shadow-md p-4 sm:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Cancelled</p>
                            <p class="text-xl sm:text-2xl font-bold text-red-600"><?php echo $orderStats['cancelledOrders']['count']; ?></p>
                            <p class="text-xs text-gray-500 mt-2">This week</p>
                        </div>
                        <div class="bg-red-100 p-2 sm:p-3 rounded-full">
                            <i class="fas fa-times-circle text-red-600"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Revenue Chart -->
            <div class="bg-white rounded-xl shadow-md p-6 mb-8">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Revenue Overview</h3>
                <!-- <canvas id="revenueChart" height="80"></canvas> -->
            </div>

            <!-- Actions and Filters -->
            <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 mb-6">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
                    <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-4">
                        <button onclick="refreshOrders()" class="bg-blue-500 text-white px-4 sm:px-6 py-2 sm:py-2.5 rounded-lg hover:bg-blue-600 transition-colors duration-200 flex items-center justify-center space-x-2 text-sm sm:text-base">
                            <i class="fas fa-sync-alt"></i>
                            <span>Refresh</span>
                        </button>
                        
                        <button onclick="exportOrders()" class="bg-green-500 text-white px-4 sm:px-6 py-2 sm:py-2.5 rounded-lg hover:bg-green-600 transition-colors duration-200 flex items-center justify-center space-x-2 text-sm sm:text-base">
                            <i class="fas fa-download"></i>
                            <span>Export</span>
                        </button>
                        
                        <button onclick="toggleBulkActions()" class="bg-gray-500 text-white px-4 sm:px-6 py-2 sm:py-2.5 rounded-lg hover:bg-gray-600 transition-colors duration-200 flex items-center justify-center space-x-2 text-sm sm:text-base">
                            <i class="fas fa-check-square"></i>
                            <span>Bulk Actions</span>
                        </button>
                    </div>
                    
                    <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-4">
                        <div class="relative">
                            <input type="text" id="searchInput" placeholder="Search orders..." value="<?php echo htmlspecialchars($search); ?>" 
                                   class="pl-10 pr-4 py-2 text-sm sm:text-base border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <i class="fas fa-search absolute left-3 top-2.5 sm:top-3 text-gray-400"></i>
                        </div>
                        
                        <select id="statusFilter" class="px-3 sm:px-4 py-2 text-sm sm:text-base border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="confirmed" <?php echo $status === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="preparing" <?php echo $status === 'preparing' ? 'selected' : ''; ?>>Preparing</option>
                            <option value="ready" <?php echo $status === 'ready' ? 'selected' : ''; ?>>Ready</option>
                            <option value="out_for_delivery" <?php echo $status === 'out_for_delivery' ? 'selected' : ''; ?>>Out for Delivery</option>
                            <option value="delivered" <?php echo $status === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                            <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                        
                        <select id="paymentStatusFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">All Payment Status</option>
                            <option value="pending" <?php echo $paymentStatus === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="paid" <?php echo $paymentStatus === 'paid' ? 'selected' : ''; ?>>Paid</option>
                            <option value="failed" <?php echo $paymentStatus === 'failed' ? 'selected' : ''; ?>>Failed</option>
                            <option value="refunded" <?php echo $paymentStatus === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                        </select>
                        
                        <input type="date" id="startDate" placeholder="Start Date" value="<?php echo htmlspecialchars($startDate); ?>" 
                               class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        
                        <input type="date" id="endDate" placeholder="End Date" value="<?php echo htmlspecialchars($endDate); ?>" 
                               class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                </div>
                
                <!-- Bulk Actions Panel -->
                <div id="bulkActionsPanel" class="hidden mt-4 p-4 bg-gray-50 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-4">
                            <input type="checkbox" id="selectAll" class="bulk-checkbox">
                            <label for="selectAll" class="text-sm font-medium text-gray-700">Select All</label>
                            <span id="selectedCount" class="text-sm text-gray-500">0 orders selected</span>
                        </div>
                        <div class="flex space-x-2">
                            <select id="bulkStatusUpdate" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                <option value="">Update Status</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="preparing">Preparing</option>
                                <option value="ready">Ready</option>
                                <option value="out_for_delivery">Out for Delivery</option>
                                <option value="delivered">Delivered</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                            <button onclick="bulkUpdateStatus()" class="bg-blue-500 text-white px-4 py-2 rounded text-sm hover:bg-blue-600">Update</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Orders Table -->
            <div class="bg-white rounded-xl shadow-md overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="bulk-action-cell hidden px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <input type="checkbox" class="bulk-checkbox">
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order #</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Items</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="ordersTableBody" class="bg-white divide-y divide-gray-200">
                            <!-- Orders will be loaded here via AJAX -->
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <div class="bg-gray-50 px-6 py-3 border-t border-gray-200">
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-700">
                            Showing <span id="showingStart">0</span> to <span id="showingEnd">0</span> of <span id="totalOrders">0</span> results
                        </div>
                        <div class="flex space-x-2">
                            <button id="prevPage" onclick="changePage('prev')" class="px-3 py-1 border border-gray-300 rounded-lg text-sm hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <div id="pageNumbers" class="flex space-x-1">
                                <!-- Page numbers will be inserted here -->
                            </div>
                            <button id="nextPage" onclick="changePage('next')" class="px-3 py-1 border border-gray-300 rounded-lg text-sm hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Order Details Modal -->
    <div id="orderModal" class="modal">
        <div class="bg-white rounded-xl shadow-2xl max-w-5xl w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="gradient-bg text-white p-6 rounded-t-xl">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl font-bold" id="modalTitle">Order Details</h3>
                    <button onclick="closeModal()" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            
            <div id="orderDetailsContent" class="p-6">
                <!-- Order details will be loaded here via AJAX -->
            </div>
        </div>
    </div>

    <!-- Cancel Order Modal -->
    <div id="cancelOrderModal" class="modal">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 overflow-hidden transform transition-all">
            <div class="bg-gradient-to-r from-red-500 to-red-600 p-6 text-center">
                <div class="mx-auto w-16 h-16 bg-white/20 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-exclamation-triangle text-white text-3xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-white">Cancel Order</h3>
                <p class="text-red-100 mt-2">This action cannot be undone</p>
            </div>
            <div class="p-6">
                <div class="mb-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Order Number</label>
                    <div id="cancelOrderNumber" class="bg-gray-50 border border-gray-200 rounded-lg px-4 py-3 text-gray-800 font-medium">
                        Loading...
                    </div>
                </div>
                <div class="mb-6">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Reason for Cancellation <span class="text-red-500">*</span></label>
                    <textarea id="cancelReason" rows="3" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition-colors resize-none"
                        placeholder="Please provide a reason for cancelling this order..."></textarea>
                </div>
                <div class="flex space-x-3">
                    <button onclick="closeCancelOrderModal()" class="flex-1 bg-gray-100 text-gray-700 px-6 py-3 rounded-xl font-semibold hover:bg-gray-200 transition-colors">
                        Keep Order
                    </button>
                    <button onclick="confirmCancelOrder()" class="flex-1 bg-gradient-to-r from-red-500 to-red-600 text-white px-6 py-3 rounded-xl font-semibold hover:from-red-600 hover:to-red-700 transition-all shadow-lg hover:shadow-xl">
                        Yes, Cancel
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Global variables
        let currentPage = 1;
        let totalPages = 1;
        let totalOrders = 0;
        let selectedOrders = [];
        
        // Initialize page
        $(document).ready(function() {
            initializeFilters();
            initializeBulkActions();
            loadOrders();
            initializeRevenueChart();
        });
        
        // Initialize filters
        function initializeFilters() {
            $('#searchInput').on('input', debounce(function() {
                currentPage = 1;
                loadOrders();
            }, 300));
            
            $('#statusFilter, #paymentStatusFilter, #startDate, #endDate').on('change', function() {
                currentPage = 1;
                loadOrders();
            });
        }
        
        // Initialize bulk actions
        function initializeBulkActions() {
            $('#selectAll').on('change', function() {
                $('.order-checkbox').prop('checked', this.checked);
                updateSelectedCount();
            });
            
            $(document).on('change', '.order-checkbox', function() {
                updateSelectedCount();
            });
        }
        
        // Load orders via AJAX
        function loadOrders() {
            const search = $('#searchInput').val();
            const status = $('#statusFilter').val();
            const paymentStatus = $('#paymentStatusFilter').val();
            const startDate = $('#startDate').val();
            const endDate = $('#endDate').val();
            
            const params = new URLSearchParams({
                action: 'get_orders',
                page: currentPage,
                limit: 20,
                search: search,
                status: status,
                payment_status: paymentStatus,
                start_date: startDate,
                end_date: endDate
            });
            
            $.ajax({
                url: '<?= BASE_URL ?>/admin/orders?action=get_orders&' + params.toString(),
                method: 'GET',
                success: function(response) {
                    if (response.success) {
                        renderOrdersTable(response.data);
                        updatePagination(response.pagination);
                    } else {
                        showToast(response.error || 'Failed to load orders', 'error');
                    }
                },
                error: function() {
                    showToast('Error loading orders', 'error');
                }
            });
        }
        
        // Render orders table
        function renderOrdersTable(orders) {
            const tbody = $('#ordersTableBody');
            
            if (orders.length === 0) {
                tbody.html(`
                    <tr>
                        <td colspan="9" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-shopping-cart text-4xl mb-4 text-gray-300"></i>
                            <p class="text-lg font-medium">No orders found</p>
                            <p class="text-sm text-gray-400 mt-1">Try adjusting your filters or search criteria</p>
                        </td>
                    </tr>
                `);
                return;
            }
            
            tbody.empty();
            
            orders.forEach(order => {
                const row = `
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="bulk-action-cell hidden px-6 py-4 whitespace-nowrap">
                            <input type="checkbox" class="bulk-checkbox order-checkbox" data-id="${order.id}">
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div>
                                <div class="text-sm font-medium text-gray-900">${order.order_number}</div>
                                <div class="text-xs text-gray-500">#${order.id}</div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div>
                                <div class="text-sm font-medium text-gray-900">${order.customer_name || 'Guest'}</div>
                                <div class="text-sm text-gray-500">${order.customer_email || 'No email'}</div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <button onclick="viewOrderItems(${order.id})" class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fas fa-eye mr-1"></i>View Items
                            </button>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">₹${parseFloat(order.total_amount).toFixed(2)}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div>
                                <span class="status-badge payment-status-${order.payment_status}">${order.payment_status}</span>
                                <div class="text-xs text-gray-500 mt-1">${getPaymentMethodLabel(order.payment_method)}</div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="status-badge order-status-${order.order_status}">${getStatusLabel(order.order_status)}</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            ${formatDate(order.created_at)}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex space-x-2">
                                <button onclick="viewOrderDetails(${order.id})" class="text-blue-600 hover:text-blue-800" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button onclick="showStatusModal(${order.id}, '${order.order_status}')" class="text-green-600 hover:text-green-800" title="Update Status">
                                    <i class="fas fa-edit"></i>
                                </button>
                                ${order.order_status === 'cancelled' || order.order_status === 'delivered' ? '' : 
                                  `<button onclick="cancelOrder(${order.id}, '${order.order_number}')" class="text-red-600 hover:text-red-800" title="Cancel Order">
                                   <i class="fas fa-times"></i>
                                   </button>`}
                            </div>
                        </td>
                    </tr>
                `;
                tbody.append(row);
            });
        }
        
        // Update pagination
        function updatePagination(pagination) {
            currentPage = pagination.current_page;
            totalPages = pagination.total_pages;
            totalOrders = pagination.total_orders;
            
            // Update showing info
            const start = (currentPage - 1) * pagination.per_page + 1;
            const end = Math.min(currentPage * pagination.per_page, totalOrders);
            $('#showingStart').text(start);
            $('#showingEnd').text(end);
            $('#totalOrders').text(totalOrders);
            
            // Update pagination buttons
            $('#prevPage').prop('disabled', currentPage <= 1);
            $('#nextPage').prop('disabled', currentPage >= totalPages);
            
            // Update page numbers
            const pageNumbers = $('#pageNumbers');
            pageNumbers.empty();
            
            let startPage = Math.max(1, currentPage - 2);
            let endPage = Math.min(totalPages, currentPage + 2);
            
            if (startPage > 1) {
                pageNumbers.append(`<button onclick="goToPage(1)" class="px-3 py-1 border border-gray-300 rounded-lg text-sm hover:bg-gray-100">1</button>`);
                if (startPage > 2) {
                    pageNumbers.append('<span class="px-2">...</span>');
                }
            }
            
            for (let i = startPage; i <= endPage; i++) {
                const buttonClass = i === currentPage ? 'bg-blue-500 text-white' : 'border border-gray-300 hover:bg-gray-100';
                pageNumbers.append(`<button onclick="goToPage(${i})" class="px-3 py-1 rounded-lg text-sm ${buttonClass}">${i}</button>`);
            }
            
            if (endPage < totalPages) {
                if (endPage < totalPages - 1) {
                    pageNumbers.append('<span class="px-2">...</span>');
                }
                pageNumbers.append(`<button onclick="goToPage(${totalPages})" class="px-3 py-1 border border-gray-300 rounded-lg text-sm hover:bg-gray-100">${totalPages}</button>`);
            }
        }
        
        // View order details
        function viewOrderDetails(orderId) {
            console.log('Loading order details for ID:', orderId);
            $.ajax({
                url: `<?= BASE_URL ?>/admin/orders?action=get_order_details&id=${orderId}`,
                method: 'GET',
                dataType: 'json',
                success: function(response) {
                    console.log('Order details response:', response);
                    if (response.success) {
                        renderOrderDetails(response.data);
                        $('#orderModal').addClass('show');
                    } else {
                        showToast(response.error || 'Failed to load order details', 'error');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Order details error:', xhr.status, xhr.responseText);
                    showToast('Error loading order details: ' + (xhr.responseJSON?.error || error), 'error');
                }
            });
        }
        
        // Render order details
        function renderOrderDetails(order) {
            const content = `
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Left Column - Order & Customer Info -->
                    <div class="lg:col-span-2 space-y-6">
                        <!-- Order Information Card -->
                        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                            <div class="bg-gradient-to-r from-indigo-500 to-purple-600 px-6 py-4 flex justify-between items-center">
                                <h4 class="text-lg font-semibold text-white flex items-center">
                                    <i class="fas fa-receipt mr-2"></i>Order Information
                                </h4>
                                <span class="bg-white/20 text-white px-3 py-1 rounded-full text-sm font-medium">#${order.order_number}</span>
                            </div>
                            <div class="p-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="flex items-start space-x-3">
                                        <div class="bg-indigo-100 p-2 rounded-lg">
                                            <i class="fas fa-calendar-alt text-indigo-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500">Order Date</p>
                                            <p class="font-semibold text-gray-800">${formatDate(order.created_at)}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start space-x-3">
                                        <div class="bg-purple-100 p-2 rounded-lg">
                                            <i class="fas fa-credit-card text-purple-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500">Payment Method</p>
                                            <p class="font-semibold text-gray-800">${getPaymentMethodLabel(order.payment_method)}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start space-x-3">
                                        <div class="bg-green-100 p-2 rounded-lg">
                                            <i class="fas fa-money-bill-wave text-green-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500">Payment Status</p>
                                            <span class="status-badge payment-status-${order.payment_status}">${order.payment_status}</span>
                                        </div>
                                    </div>
                                    <div class="flex items-start space-x-3">
                                        <div class="bg-blue-100 p-2 rounded-lg">
                                            <i class="fas fa-info-circle text-blue-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500">Order Status</p>
                                            <span class="status-badge order-status-${order.order_status}">${getStatusLabel(order.order_status)}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Customer Information Card -->
                        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                            <div class="bg-gradient-to-r from-blue-500 to-cyan-600 px-6 py-4 flex justify-between items-center">
                                <h4 class="text-lg font-semibold text-white flex items-center">
                                    <i class="fas fa-user mr-2"></i>Customer Information
                                </h4>
                                <button onclick="showEditCustomerModal(${order.id}, '${order.customer_name || ''}', '${order.customer_email || ''}', '${order.contact_phone || order.customer_phone || ''}', '${order.delivery_address || ''}')" class="bg-white/20 text-white px-3 py-1 rounded-lg text-sm hover:bg-white/30 transition-colors">
                                    <i class="fas fa-edit mr-1"></i>Edit
                                </button>
                            </div>
                            <div class="p-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="flex items-start space-x-3">
                                        <div class="bg-blue-100 p-2 rounded-lg">
                                            <i class="fas fa-user text-blue-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500">Customer Name</p>
                                            <p class="font-semibold text-gray-800">${order.customer_name || 'Guest'}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start space-x-3">
                                        <div class="bg-gray-100 p-2 rounded-lg">
                                            <i class="fas fa-envelope text-gray-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500">Email Address</p>
                                            <p class="font-semibold text-gray-800">${order.customer_email || 'No email'}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start space-x-3">
                                        <div class="bg-green-100 p-2 rounded-lg">
                                            <i class="fas fa-phone text-green-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500">Phone Number</p>
                                            <p class="font-semibold text-gray-800">${order.contact_phone || order.customer_phone || 'No phone'}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start space-x-3">
                                        <div class="bg-purple-100 p-2 rounded-lg">
                                            <i class="fas fa-hashtag text-purple-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500">Customer ID</p>
                                            <p class="font-semibold text-gray-800">#${order.user_id || 'N/A'}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Order Type & Address Card -->
                        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                            <div class="bg-gradient-to-r from-indigo-500 to-purple-600 px-6 py-4 flex justify-between items-center">
                                <h4 class="text-lg font-semibold text-white flex items-center">
                                    <i class="fas ${order.order_type === 'pickup' ? 'fa-store' : order.order_type === 'dine_in' ? 'fa-utensils' : 'fa-truck mr-2'}"></i>
                                    ${order.order_type === 'pickup' ? 'Pickup Details' : order.order_type === 'dine_in' ? 'Dine In' : 'Delivery Details'}
                                </h4>
                                <button onclick="showEditOrderTypeModal(${order.id}, '${order.order_type}', '${order.customer_name || ''}', '${order.customer_email || ''}', '${order.contact_phone || order.customer_phone || ''}', '${order.delivery_address || ''}', '${order.delivery_instructions || ''}')" class="bg-white/20 text-white px-3 py-1 rounded-lg text-sm hover:bg-white/30 transition-colors">
                                    <i class="fas fa-edit mr-1"></i>Change
                                </button>
                            </div>
                            <div class="p-6">
                                <!-- Order Type Badge -->
                                <div class="flex items-center justify-center mb-4">
                                    <span class="px-4 py-2 rounded-full text-sm font-semibold ${order.order_type === 'pickup' ? 'bg-green-100 text-green-700' : order.order_type === 'dine_in' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'}">
                                        <i class="fas ${order.order_type === 'pickup' ? 'fa-store' : order.order_type === 'dine_in' ? 'fa-utensils' : 'fa-truck'} mr-2"></i>
                                        ${order.order_type === 'pickup' ? 'PICKUP' : order.order_type === 'dine_in' ? 'DINE IN' : 'DELIVERY'}
                                    </span>
                                </div>
                                
                                ${order.order_type === 'pickup' ? `
                                <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                                    <div class="flex items-start space-x-3">
                                        <div class="bg-green-100 p-2 rounded-lg mt-1">
                                            <i class="fas fa-user text-green-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500">Pickup By</p>
                                            <p class="font-semibold text-gray-800">${order.customer_name || 'Guest'}</p>
                                            <p class="text-sm text-gray-600 mt-1">${order.contact_phone || order.customer_phone || 'No phone'}</p>
                                        </div>
                                    </div>
                                </div>
                                ` : order.order_type === 'dine_in' ? `
                                <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
                                    <div class="flex items-start space-x-3">
                                        <div class="bg-purple-100 p-2 rounded-lg mt-1">
                                            <i class="fas fa-utensils text-purple-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500">Dine In</p>
                                            <p class="font-semibold text-gray-800">${order.customer_name || 'Guest'}</p>
                                            <p class="text-sm text-gray-600 mt-1">${order.contact_phone || order.customer_phone || 'No phone'}</p>
                                        </div>
                                    </div>
                                </div>
                                ` : `
                                <div class="flex items-start space-x-3">
                                    <div class="bg-orange-100 p-2 rounded-lg mt-1">
                                        <i class="fas fa-location-arrow text-orange-600"></i>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-gray-800">${order.delivery_address || 'No address provided'}</p>
                                        <p class="text-sm text-gray-500 mt-1">${order.customer_name || 'Guest'} | ${order.contact_phone || order.customer_phone || 'No phone'}</p>
                                    </div>
                                </div>
                                `}
                                
                                ${order.delivery_instructions ? `
                                <div class="mt-4 bg-amber-50 border border-amber-200 rounded-lg p-3">
                                    <p class="text-sm text-amber-800">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        ${order.delivery_instructions}
                                    </p>
                                </div>
                                ` : ''}
                            </div>
                        </div>
                        
                        <!-- Order Items Card -->
                        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                            <div class="bg-gradient-to-r from-teal-500 to-emerald-600 px-6 py-4 flex justify-between items-center">
                                <h4 class="text-lg font-semibold text-white flex items-center">
                                    <i class="fas fa-utensils mr-2"></i>Order Items
                                </h4>
                                <span class="bg-white/20 text-white px-3 py-1 rounded-full text-sm">${order.items ? order.items.length : 0} items</span>
                            </div>
                            <div class="p-0">
                                <div class="overflow-x-auto">
                                    <table class="w-full">
                                        <thead class="bg-gray-50 border-b border-gray-200">
                                            <tr>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Item</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Qty</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody id="orderItemsBody" class="divide-y divide-gray-100">
                                            <!-- Order items will be loaded here -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Special Instructions -->
                        ${order.special_instructions ? `
                        <div class="bg-amber-50 border border-amber-200 rounded-xl overflow-hidden">
                            <div class="bg-amber-100 px-6 py-3 flex items-center">
                                <i class="fas fa-exclamation-triangle text-amber-600 mr-2"></i>
                                <span class="font-semibold text-amber-800">Special Instructions</span>
                            </div>
                            <div class="p-4">
                                <p class="text-amber-900">${order.special_instructions}</p>
                            </div>
                        </div>
                        ` : ''}
                    </div>
                    
                    <!-- Right Column - Status, Price & Actions -->
                    <div class="space-y-6">
                        <!-- Order Status Card -->
                        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                            <div class="bg-gradient-to-r from-indigo-500 to-purple-600 px-6 py-4">
                                <h4 class="text-lg font-semibold text-white flex items-center">
                                    <i class="fas fa-tasks mr-2"></i>Order Status
                                </h4>
                            </div>
                            <div class="p-6">
                                <div class="flex items-center justify-center mb-4">
                                    <span class="status-badge order-status-${order.order_status} text-base px-4 py-2">${getStatusLabel(order.order_status)}</span>
                                </div>
                                <div id="statusTimeline" class="space-y-2">
                                    <!-- Status timeline will be rendered here -->
                                </div>
                            </div>
                        </div>
                        
                        <!-- Price Breakdown Card -->
                        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                            <div class="bg-gradient-to-r from-green-500 to-emerald-600 px-6 py-4">
                                <h4 class="text-lg font-semibold text-white flex items-center">
                                    <i class="fas fa-calculator mr-2"></i>Price Breakdown
                                </h4>
                            </div>
                            <div class="p-6">
                                <div class="space-y-3">
                                    <div class="flex justify-between items-center">
                                        <span class="text-gray-600">Subtotal</span>
                                        <span class="font-medium text-gray-800">₹${parseFloat(order.subtotal || 0).toFixed(2)}</span>
                                    </div>
                                    ${order.discount_amount > 0 ? `
                                    <div class="flex justify-between items-center text-green-600">
                                        <span>Discount</span>
                                        <span class="font-medium">-₹${parseFloat(order.discount_amount).toFixed(2)}</span>
                                    </div>
                                    ` : ''}
                                    <div class="border-t-2 border-gray-200 pt-3 flex justify-between items-center">
                                        <span class="text-lg font-semibold text-gray-800">Total</span>
                                        <span class="text-xl font-bold text-indigo-600">₹${parseFloat(order.total_amount).toFixed(2)}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Quick Actions Card -->
                        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                            <div class="bg-gradient-to-r from-gray-600 to-gray-700 px-6 py-4">
                                <h4 class="text-lg font-semibold text-white flex items-center">
                                    <i class="fas fa-bolt mr-2"></i>Quick Actions
                                </h4>
                            </div>
                            <div class="p-6 space-y-3">
                                ${order.order_status !== 'delivered' && order.order_status !== 'cancelled' ? `
                                <button onclick="showStatusUpdateModal(${order.id}, '${order.order_status}')" class="w-full bg-indigo-500 text-white px-4 py-3 rounded-lg hover:bg-indigo-600 transition-all duration-200 flex items-center justify-center space-x-2 shadow-md hover:shadow-lg">
                                    <i class="fas fa-sync-alt"></i>
                                    <span>Update Status</span>
                                </button>
                                ` : ''}
                                ${order.order_status !== 'delivered' && order.order_status !== 'cancelled' ? `
                                <button onclick="printOrder(${order.id})" class="w-full bg-gray-500 text-white px-4 py-3 rounded-lg hover:bg-gray-600 transition-all duration-200 flex items-center justify-center space-x-2 shadow-md hover:shadow-lg">
                                    <i class="fas fa-print"></i>
                                    <span>Print Invoice</span>
                                </button>
                                <button onclick="cancelOrder(${order.id}, '${order.order_number}')" class="w-full bg-red-500 text-white px-4 py-3 rounded-lg hover:bg-red-600 transition-all duration-200 flex items-center justify-center space-x-2 shadow-md hover:shadow-lg">
                                    <i class="fas fa-times-circle"></i>
                                    <span>Cancel Order</span>
                                </button>
                                ` : ''}
                                ${order.order_status === 'delivered' ? `
                                <button onclick="printOrder(${order.id})" class="w-full bg-gray-500 text-white px-4 py-3 rounded-lg hover:bg-gray-600 transition-all duration-200 flex items-center justify-center space-x-2 shadow-md hover:shadow-lg">
                                    <i class="fas fa-print"></i>
                                    <span>Print Invoice</span>
                                </button>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            $('#orderDetailsContent').html(content);
            
            // Load order items
            loadOrderItems(order.id);
            
            // Render status timeline
            renderStatusTimeline(order.order_status, order.created_at);
        }
        
        // Load order items
        function loadOrderItems(orderId) {
            $.ajax({
                url: `<?= BASE_URL ?>/admin/orders?action=get_order_items&order_id=${orderId}`,
                method: 'GET',
                dataType: 'json',
                timeout: 10000,
                success: function(response) {
                    console.log('Load order items response:', response);
                    if (response.success && response.data && Array.isArray(response.data)) {
                        renderOrderItems(response.data);
                    } else {
                        $('#orderItemsBody').html('<tr><td colspan="4" class="px-6 py-4 text-center text-gray-500">No items found</td></tr>');
                        showToast('No items found for this order', 'info');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Failed to load order items:', error);
                    $('#orderItemsBody').html('<tr><td colspan="4" class="px-6 py-4 text-center text-red-500">Error loading items</td></tr>');
                    showToast('Error loading order items', 'error');
                }
            });
        }
        
        // View order items (for table column)
        function viewOrderItems(orderId) {
            if (!orderId) {
                showToast('Invalid order ID', 'error');
                return;
            }
            
            $('#orderItemsModal').remove();
            
            showToast('Loading order items...', 'info');
            
            $.ajax({
                url: `<?= BASE_URL ?>/admin/orders?action=get_order_items&order_id=${orderId}`,
                method: 'GET',
                dataType: 'json',
                timeout: 10000,
                success: function(response) {
                    $('.toast').last().remove();
                    console.log('Order items response:', response);
                    
                    if (response.success) {
                        if (response.data && Array.isArray(response.data) && response.data.length > 0) {
                            showOrderItemsModal(response.data);
                        } else {
                            showToast('No items found for this order', 'warning');
                        }
                    } else {
                        showToast(response.error || 'Failed to load order items', 'error');
                    }
                },
                error: function(xhr, status, error) {
                    $('.toast').last().remove();
                    console.error('Failed to load order items:', xhr.status, xhr.responseText);
                    let errorMsg = 'Error loading order items';
                    if (xhr.responseJSON && xhr.responseJSON.error) {
                        errorMsg = xhr.responseJSON.error;
                    } else if (xhr.status === 401) {
                        errorMsg = 'Session expired. Please refresh the page.';
                    } else if (xhr.status === 0) {
                        errorMsg = 'Network error. Please check your connection.';
                    }
                    showToast(errorMsg, 'error');
                }
            });
        }
        
        // Show order items in modal
        function showOrderItemsModal(items) {
            $('#orderItemsModal').remove();
            
            console.log('Modal items:', items);
            let itemsHtml = '';
            
            if (!Array.isArray(items) || items.length === 0) {
                itemsHtml = '<tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">No items found</td></tr>';
            } else {
                items.forEach(item => {
                    const qty = parseInt(item.quantity) || 1;
                    let unitPrice = parseFloat(item.unit_price) || 0;
                    let totalPrice = parseFloat(item.subtotal) || parseFloat(item.total_price) || 0;
                    
                    if (unitPrice === 0 && item.menu_item_price) {
                        unitPrice = parseFloat(item.menu_item_price);
                    }
                    
                    if (totalPrice === 0 && unitPrice > 0 && qty > 0) {
                        totalPrice = unitPrice * qty;
                    }
                    
                    const productName = item.product_name || item.name || 'Unknown Product';
                    
                    itemsHtml += `
                        <tr class="border-b border-gray-100 hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <div class="font-medium text-sm text-gray-900">${escapeHtml(productName)}</div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">${qty}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">₹${unitPrice.toFixed(2)}</td>
                            <td class="px-4 py-3 text-sm font-medium text-gray-900">₹${totalPrice.toFixed(2)}</td>
                        </tr>
                    `;
                });
            }
            
            const totalAmount = items.reduce((sum, item) => {
                const qty = parseInt(item.quantity) || 1;
                let price = parseFloat(item.subtotal) || parseFloat(item.total_price) || 0;
                if (price === 0) {
                    price = parseFloat(item.unit_price || item.menu_item_price || 0) * qty;
                }
                return sum + price;
            }, 0);
            
            const modalHtml = `
                <div id="orderItemsModal" class="modal show" style="display: flex; z-index: 99999;" onclick="closeOrderItemsModal(event)">
                    <div class="bg-white rounded-xl shadow-2xl max-w-lg w-full mx-4 overflow-hidden" onclick="event.stopPropagation()">
                        <div class="bg-gradient-to-r from-teal-500 to-emerald-600 text-white p-4 rounded-t-xl flex justify-between items-center">
                            <h3 class="text-lg font-bold"><i class="fas fa-utensils mr-2"></i>Order Items</h3>
                            <button onclick="closeOrderItemsModalDirect()" class="text-white hover:text-gray-200 transition-colors">
                                <i class="fas fa-times text-xl"></i>
                            </button>
                        </div>
                        <div class="p-0 max-h-[60vh] overflow-y-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50 sticky top-0">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Item</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Qty</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Price</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    ${itemsHtml}
                                </tbody>
                            </table>
                        </div>
                        <div class="bg-gray-50 px-4 py-3 border-t border-gray-200 flex justify-between items-center">
                            <span class="text-sm font-medium text-gray-600">Total Items: ${items.length}</span>
                            <span class="text-lg font-bold text-teal-600">₹${totalAmount.toFixed(2)}</span>
                        </div>
                    </div>
                </div>
            `;
            
            $('body').append(modalHtml);
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        function closeOrderItemsModal(event) {
            if (event.target.classList.contains('modal')) {
                $('#orderItemsModal').remove();
            }
        }
        
        function closeOrderItemsModalDirect() {
            $('#orderItemsModal').remove();
        }
        
        // Render order items
        function renderOrderItems(items) {
            const tbody = $('#orderItemsBody');
            tbody.empty();
            
            console.log('Rendering items:', items);
            
            if (!items || items.length === 0) {
                tbody.html('<tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">No items found for this order</td></tr>');
                return;
            }
            
            items.forEach(item => {
                const qty = parseInt(item.quantity) || 1;
                let unitPrice = parseFloat(item.unit_price) || 0;
                let totalPrice = parseFloat(item.subtotal) || parseFloat(item.total_price) || 0;
                
                // If prices are 0, try to get from menu_item_price
                if (unitPrice === 0 && item.menu_item_price) {
                    unitPrice = parseFloat(item.menu_item_price);
                }
                
                // Calculate total if still 0
                if (totalPrice === 0 && unitPrice > 0 && qty > 0) {
                    totalPrice = unitPrice * qty;
                }
                
                const displayUnitPrice = unitPrice > 0 ? unitPrice : (totalPrice > 0 && qty > 0 ? totalPrice / qty : 0);
                const row = `
                    <tr class="border-b border-gray-100">
                        <td class="px-4 py-3">
                            <div>
                                <div class="font-medium text-sm">${item.product_name || 'Unknown Product'}</div>
                                ${item.customizations ? `<div class="text-xs text-gray-500">${item.customizations}</div>` : ''}
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm">${qty}</td>
                        <td class="px-4 py-3 text-sm">₹${displayUnitPrice.toFixed(2)}</td>
                        <td class="px-4 py-3 text-sm font-medium">₹${totalPrice.toFixed(2)}</td>
                    </tr>
                `;
                tbody.append(row);
            });
        }
        
        // Render status timeline
        function renderStatusTimeline(currentStatus, createdAt) {
            const timeline = [
                { status: 'pending', label: 'Order Placed', icon: 'fa-shopping-cart' },
                { status: 'confirmed', label: 'Order Confirmed', icon: 'fa-check-circle' },
                { status: 'preparing', label: 'Preparing', icon: 'fa-utensils' },
                { status: 'ready', label: 'Ready for Pickup', icon: 'fa-box' },
                { status: 'out_for_delivery', label: 'Out for Delivery', icon: 'fa-truck' },
                { status: 'delivered', label: 'Delivered', icon: 'fa-check-double' }
            ];
            
            const statusIndex = timeline.findIndex(item => item.status === currentStatus);
            
            const timelineHtml = timeline.map((item, index) => {
                let className = 'timeline-item';
                if (index < statusIndex) {
                    className += ' completed';
                } else if (index === statusIndex) {
                    className += ' active';
                }
                
                return `
                    <div class="${className}">
                        <div class="flex items-center">
                            <i class="fas ${item.icon} text-sm ${index <= statusIndex ? 'text-blue-600' : 'text-gray-400'} mr-3"></i>
                            <div>
                                <p class="text-sm font-medium ${index <= statusIndex ? 'text-gray-900' : 'text-gray-500'}">${item.label}</p>
                                <p class="text-xs text-gray-500">${index === 0 ? formatDate(createdAt) : ''}</p>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
            
            $('#statusTimeline').html(timelineHtml);
        }
        
        // Show status update modal
        function showStatusUpdateModal(orderId, currentStatus) {
            const options = [
                { value: 'pending', label: 'Pending' },
                { value: 'confirmed', label: 'Confirmed' },
                { value: 'preparing', label: 'Preparing' },
                { value: 'ready', label: 'Ready' },
                { value: 'out_for_delivery', label: 'Out for Delivery' },
                { value: 'delivered', label: 'Delivered' },
                { value: 'cancelled', label: 'Cancelled' }
            ];
            
            const optionsHtml = options.map(option => 
                `<option value="${option.value}" ${option.value === currentStatus ? 'selected' : ''}>${option.label}</option>`
            ).join('');
            
            const statusColors = {
                'pending': 'from-yellow-400 to-orange-500',
                'confirmed': 'from-blue-400 to-blue-600',
                'preparing': 'from-indigo-400 to-purple-500',
                'ready': 'from-pink-400 to-rose-500',
                'out_for_delivery': 'from-purple-400 to-violet-600',
                'delivered': 'from-green-400 to-emerald-600',
                'cancelled': 'from-red-400 to-red-600'
            };
            
            const modalHtml = `
                <div id="statusUpdateModal" class="modal show">
                    <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4 overflow-hidden">
                        <div class="bg-gradient-to-r ${statusColors[currentStatus] || 'from-gray-400 to-gray-600'} px-6 py-4">
                            <div class="flex justify-between items-center">
                                <h3 class="text-lg font-semibold text-white flex items-center">
                                    <i class="fas fa-sync-alt mr-2"></i>Update Order Status
                                </h3>
                                <button onclick="closeStatusModal()" class="text-white/80 hover:text-white">
                                    <i class="fas fa-times text-xl"></i>
                                </button>
                            </div>
                        </div>
                        <div class="p-6">
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Current Status</label>
                                <div class="flex items-center space-x-2">
                                    <span class="status-badge order-status-${currentStatus}">${getStatusLabel(currentStatus)}</span>
                                    <i class="fas fa-arrow-right text-gray-400"></i>
                                    <span class="text-gray-500">→</span>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">New Status</label>
                                <select id="newOrderStatus" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent bg-white">
                                    ${optionsHtml}
                                </select>
                            </div>
                            <div class="mb-6">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Notes (Optional)</label>
                                <textarea id="statusNotes" rows="3" placeholder="Add notes about this status change..." class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent resize-none"></textarea>
                            </div>
                            <div class="flex justify-end space-x-3 pt-4 border-t border-gray-100">
                                <button onclick="closeStatusModal()" class="px-6 py-2.5 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors font-medium">
                                    Cancel
                                </button>
                                <button onclick="updateOrderStatus(${orderId})" class="px-6 py-2.5 bg-gradient-to-r from-indigo-500 to-purple-600 text-white rounded-lg hover:from-indigo-600 hover:to-purple-700 transition-all duration-200 font-medium shadow-md">
                                    <i class="fas fa-check mr-2"></i>Update Status
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            $('body').append(modalHtml);
        }
        
        // Update order status
        function updateOrderStatus(orderId) {
            const newStatus = $('#newOrderStatus').val();
            const notes = $('#statusNotes').val();
            
            $('#statusUpdateModal').find('button').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i>Updating...');
            
            $.ajax({
                url: '<?= BASE_URL ?>/admin/orders?action=update_status',
                method: 'POST',
                data: {
                    id: orderId,
                    status: newStatus,
                    notes: notes
                },
                success: function(response) {
                    if (response.success) {
                        showToast('Order status updated successfully', 'success');
                        closeStatusModal();
                        closeModal();
                        loadOrders();
                    } else {
                        showToast(response.error || 'Failed to update status', 'error');
                        $('#statusUpdateModal').find('button').prop('disabled', false).html('Update Status');
                    }
                },
                error: function() {
                    showToast('Error updating order status', 'error');
                    $('#statusUpdateModal').find('button').prop('disabled', false).html('Update Status');
                }
            });
        }
        
        // Show edit customer modal
        function showEditCustomerModal(orderId, name, email, phone, address) {
            const modalHtml = `
                <div id="editCustomerModal" class="modal show">
                    <div class="bg-white rounded-xl shadow-2xl max-w-lg w-full mx-4">
                        <div class="bg-gradient-to-r from-blue-500 to-cyan-600 text-white p-6 rounded-t-xl">
                            <div class="flex justify-between items-center">
                                <h3 class="text-xl font-bold"><i class="fas fa-user-edit mr-2"></i>Edit Customer Details</h3>
                                <button onclick="closeEditCustomerModal()" class="text-white hover:text-gray-200">
                                    <i class="fas fa-times text-xl"></i>
                                </button>
                            </div>
                        </div>
                        <div class="p-6">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Customer Name</label>
                                    <input type="text" id="editCustomerName" value="${name}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                                    <input type="email" id="editCustomerEmail" value="${email}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Phone Number</label>
                                    <input type="tel" id="editCustomerPhone" value="${phone}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Delivery Address</label>
                                    <textarea id="editCustomerAddress" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">${address}</textarea>
                                </div>
                            </div>
                            <div class="flex justify-end space-x-3 mt-6">
                                <button onclick="closeEditCustomerModal()" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                                    Cancel
                                </button>
                                <button onclick="updateCustomerDetails(${orderId})" class="px-6 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors">
                                    <i class="fas fa-save mr-2"></i>Save Changes
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            $('body').append(modalHtml);
        }
        
        // Show edit order type modal (delivery/pickup)
        function showEditOrderTypeModal(orderId, orderType, name, email, phone, address, instructions) {
            const deliveryChecked = orderType === 'delivery' ? 'checked' : '';
            const pickupChecked = orderType === 'pickup' ? 'checked' : '';
            const dineInChecked = orderType === 'dine_in' ? 'checked' : '';
            
            const modalHtml = `
                <div id="editOrderTypeModal" class="modal show">
                    <div class="bg-white rounded-xl shadow-2xl max-w-lg w-full mx-4">
                        <div class="bg-gradient-to-r from-indigo-500 to-purple-600 text-white p-6 rounded-t-xl">
                            <div class="flex justify-between items-center">
                                <h3 class="text-xl font-bold"><i class="fas fa-truck mr-2"></i>Change Order Type</h3>
                                <button onclick="closeEditOrderTypeModal()" class="text-white hover:text-gray-200">
                                    <i class="fas fa-times text-xl"></i>
                                </button>
                            </div>
                            <p class="text-indigo-100 mt-1">Update delivery or pickup details</p>
                        </div>
                        <div class="p-6">
                            <!-- Order Type Selection -->
                            <div class="mb-6">
                                <label class="block text-sm font-medium text-gray-700 mb-3">Select Order Type</label>
                                <div class="grid grid-cols-3 gap-3">
                                    <label class="cursor-pointer">
                                        <input type="radio" name="editOrderType" value="delivery" ${deliveryChecked} class="peer sr-only" onchange="toggleOrderTypeFields('delivery')">
                                        <div class="p-4 rounded-lg border-2 border-gray-200 peer-checked:border-blue-500 peer-checked:bg-blue-50 transition-all text-center">
                                            <i class="fas fa-truck text-2xl text-blue-500 mb-2"></i>
                                            <p class="font-medium text-gray-700">Delivery</p>
                                        </div>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="editOrderType" value="pickup" ${pickupChecked} class="peer sr-only" onchange="toggleOrderTypeFields('pickup')">
                                        <div class="p-4 rounded-lg border-2 border-gray-200 peer-checked:border-green-500 peer-checked:bg-green-50 transition-all text-center">
                                            <i class="fas fa-store text-2xl text-green-500 mb-2"></i>
                                            <p class="font-medium text-gray-700">Pickup</p>
                                        </div>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="editOrderType" value="dine_in" ${dineInChecked} class="peer sr-only" onchange="toggleOrderTypeFields('dine_in')">
                                        <div class="p-4 rounded-lg border-2 border-gray-200 peer-checked:border-purple-500 peer-checked:bg-purple-50 transition-all text-center">
                                            <i class="fas fa-utensils text-2xl text-purple-500 mb-2"></i>
                                            <p class="font-medium text-gray-700">Dine In</p>
                                        </div>
                                    </label>
                                </div>
                            </div>
                            
                            <!-- Customer Info -->
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Customer Name</label>
                                    <input type="text" id="editOrderCustomerName" value="${name}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Phone Number</label>
                                    <input type="tel" id="editOrderCustomerPhone" value="${phone}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                                </div>
                                
                                <!-- Delivery Address (show only for delivery) -->
                                <div id="deliveryAddressSection" class="${orderType !== 'delivery' ? 'hidden' : ''}">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Delivery Address</label>
                                    <textarea id="editOrderDeliveryAddress" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">${address}</textarea>
                                </div>
                                
                                <!-- Delivery Instructions -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Delivery/Pickup Instructions (Optional)</label>
                                    <textarea id="editOrderInstructions" rows="2" placeholder="e.g., Ring doorbell, Leave at door, Call when ready..." class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">${instructions}</textarea>
                                </div>
                            </div>
                            
                            <div class="flex justify-end space-x-3 mt-6">
                                <button onclick="closeEditOrderTypeModal()" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                                    Cancel
                                </button>
                                <button onclick="updateOrderTypeDetails(${orderId})" class="px-6 py-2 bg-indigo-500 text-white rounded-lg hover:bg-indigo-600 transition-colors">
                                    <i class="fas fa-save mr-2"></i>Save Changes
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            $('body').append(modalHtml);
        }
        
        // Toggle order type fields
        function toggleOrderTypeFields(type) {
            const deliverySection = $('#deliveryAddressSection');
            if (type === 'delivery') {
                deliverySection.removeClass('hidden');
            } else {
                deliverySection.addClass('hidden');
            }
        }
        
        // Close edit order type modal
        function closeEditOrderTypeModal() {
            $('#editOrderTypeModal').remove();
        }
        
        // Update order type and details
        function updateOrderTypeDetails(orderId) {
            const orderType = $('input[name="editOrderType"]:checked').val();
            const name = $('#editOrderCustomerName').val();
            const phone = $('#editOrderCustomerPhone').val();
            const address = $('#editOrderDeliveryAddress').val();
            const instructions = $('#editOrderInstructions').val();
            
            if (!name.trim()) {
                showToast('Please enter customer name', 'warning');
                return;
            }
            
            if (!phone.trim()) {
                showToast('Please enter phone number', 'warning');
                return;
            }
            
            if (orderType === 'delivery' && !address.trim()) {
                showToast('Please enter delivery address', 'warning');
                return;
            }
            
            $('#editOrderTypeModal').find('button:last').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i>Saving...');
            
            $.ajax({
                url: '<?= BASE_URL ?>/admin/orders?action=update_customer',
                method: 'POST',
                data: {
                    order_id: orderId,
                    order_type: orderType,
                    name: name,
                    phone: phone,
                    address: address,
                    delivery_instructions: instructions
                },
                success: function(response) {
                    if (response.success) {
                        showToast('Order details updated successfully', 'success');
                        closeEditOrderTypeModal();
                        viewOrderDetails(orderId);
                        loadOrders();
                    } else {
                        showToast(response.error || 'Failed to update order details', 'error');
                        $('#editOrderTypeModal').find('button:last').prop('disabled', false).html('<i class="fas fa-save mr-2"></i>Save Changes');
                    }
                },
                error: function() {
                    showToast('Error updating order details', 'error');
                    $('#editOrderTypeModal').find('button:last').prop('disabled', false).html('<i class="fas fa-save mr-2"></i>Save Changes');
                }
            });
        }
        
        // Close edit customer modal
        function closeEditCustomerModal() {
            $('#editCustomerModal').remove();
        }
        
        // Update customer details
        function updateCustomerDetails(orderId) {
            const name = $('#editCustomerName').val();
            const email = $('#editCustomerEmail').val();
            const phone = $('#editCustomerPhone').val();
            const address = $('#editCustomerAddress').val();
            
            if (!name.trim()) {
                showToast('Please enter customer name', 'warning');
                return;
            }
            
            $('#editCustomerModal').find('button:last').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i>Saving...');
            
            $.ajax({
                url: '<?= BASE_URL ?>/admin/orders?action=update_customer',
                method: 'POST',
                data: {
                    order_id: orderId,
                    name: name,
                    email: email,
                    phone: phone,
                    address: address
                },
                success: function(response) {
                    if (response.success) {
                        showToast('Customer details updated successfully', 'success');
                        closeEditCustomerModal();
                        viewOrderDetails(orderId);
                    } else {
                        showToast(response.error || 'Failed to update customer details', 'error');
                        $('#editCustomerModal').find('button:last').prop('disabled', false).html('<i class="fas fa-save mr-2"></i>Save Changes');
                    }
                },
                error: function() {
                    showToast('Error updating customer details', 'error');
                    $('#editCustomerModal').find('button:last').prop('disabled', false).html('<i class="fas fa-save mr-2"></i>Save Changes');
                }
            });
        }
        
// Print thermal printer receipt
        function printOrder(orderId) {
            $.ajax({
                url: `<?= BASE_URL ?>/admin/orders?action=get_order_details&id=${orderId}`,
                method: 'GET',
                success: function(response) {
                    if (response.success) {
                        const order = response.data;
                        const printWindow = window.open('', '_blank', 'width=400,height=600');
                        
                        let itemsHtml = '';
                        if (order.items && order.items.length > 0) {
                            order.items.forEach(function(item) {
                                const qty = item.quantity || 1;
                                const price = parseFloat(item.unit_price || 0);
                                const total = qty * price;
                                itemsHtml += `
                                    <tr>
                                        <td style="width: 50%; font-size: 11px;">${item.product_name || item.name || 'Item'}</td>
                                        <td style="width: 15%; text-align: center; font-size: 11px;">${qty}</td>
                                        <td style="width: 35%; text-align: right; font-size: 11px;">₹${total.toFixed(2)}</td>
                                    </tr>
                                `;
                            });
                        }
                        
                        const subtotal = parseFloat(order.subtotal || 0);
                        const discount = parseFloat(order.discount_amount || order.discount || 0);
                        const total = parseFloat(order.total_amount || order.total || 0);
                        const orderDate = new Date(order.created_at).toLocaleString('en-IN', {
                            day: '2-digit', month: 'short', year: 'numeric',
                            hour: '2-digit', minute: '2-digit'
                        });
                        
                        const customerName = order.customer_name || 'N/A';
                        const customerPhone = order.contact_phone || order.customer_phone || 'N/A';
                        const deliveryAddress = order.delivery_address || order.delivery_instructions || 'N/A';
                        const orderType = order.order_type || 'delivery';
                        
                        printWindow.document.write(`
                            <!DOCTYPE html>
                            <html>
                            <head>
                                <title>Receipt #${order.order_number}</title>
                                <style>
                                    * { margin: 0; padding: 0; box-sizing: border-box; }
                                    body { 
                                        font-family: 'Courier New', monospace; 
                                        width: 76mm; 
                                        padding: 5mm;
                                        font-size: 11px;
                                        color: #000;
                                    }
                                    .text-center { text-align: center; }
                                    .text-right { text-align: right; }
                                    .bold { font-weight: bold; }
                                    .border-bottom { border-bottom: 1px dashed #000; padding-bottom: 5px; margin-bottom: 10px; }
                                    .border-top { border-top: 1px dashed #000; padding-top: 5px; margin-top: 10px; }
                                    table { width: 100%; border-collapse: collapse; }
                                    .header { text-align: center; margin-bottom: 10px; }
                                    .header h2 { font-size: 16px; margin-bottom: 2px; }
                                    .header p { font-size: 10px; }
                                    .info { margin-bottom: 10px; font-size: 10px; }
                                    .info p { margin-bottom: 2px; }
                                    .items-table { width: 100%; margin-bottom: 10px; }
                                    .totals { margin-top: 10px; }
                                    .totals .row { display: flex; justify-content: space-between; margin-bottom: 3px; font-size: 11px; }
                                    .totals .total { font-size: 14px; font-weight: bold; border-top: 1px dashed #000; padding-top: 5px; margin-top: 5px; }
                                    .footer { text-align: center; margin-top: 15px; font-size: 10px; }
                                    @media print {
                                        body { width: 76mm; margin: 0; padding: 2mm; }
                                        @page { margin: 0; size: 76mm auto; }
                                    }
                                </style>
                            </head>
                            <body>
                                <div class="header">
                                    <h2 class="bold">TANONE</h2>
                                    <p>123 Main Street, Downtown</p>
                                    <p>City, State 123456</p>
                                    <p>Phone: +91 9876543210</p>
                                </div>
                                
                                <div class="border-bottom"></div>
                                
                                <div class="info">
                                    <p><span class="bold">Order No:</span> ${order.order_number}</p>
                                    <p><span class="bold">Date:</span> ${orderDate}</p>
                                    <p><span class="bold">Type:</span> ${orderType.charAt(0).toUpperCase() + orderType.slice(1)}</p>
                                </div>
                                
                                <div class="border-bottom"></div>
                                
                                <div class="info">
                                    <p class="bold">Customer Details:</p>
                                    <p>${customerName}</p>
                                    <p>${customerPhone}</p>
                                    ${orderType === 'delivery' ? `<p>${deliveryAddress}</p>` : ''}
                                </div>
                                
                                <div class="border-bottom"></div>
                                
                                <table class="items-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 50%; text-align: left; font-size: 10px;">Item</th>
                                            <th style="width: 15%; text-align: center; font-size: 10px;">Qty</th>
                                            <th style="width: 35%; text-align: right; font-size: 10px;">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${itemsHtml}
                                    </tbody>
                                </table>
                                
                                <div class="border-top"></div>
                                
                                <div class="totals">
                                    <div class="row">
                                        <span>Subtotal:</span>
                                        <span>₹${subtotal.toFixed(2)}</span>
                                    </div>
                                    ${discount > 0 ? `
                                    <div class="row">
                                        <span>Discount:</span>
                                        <span>-₹${discount.toFixed(2)}</span>
                                    </div>
                                    ` : ''}
                                    <div class="row total">
                                        <span>TOTAL:</span>
                                        <span>₹${total.toFixed(2)}</span>
                                    </div>
                                </div>
                                
                                <div class="border-top"></div>
                                
                                <div class="footer">
                                    <p class="bold">Thank You!</p>
                                    <p>Please visit again</p>
                                    <p style="margin-top: 5px; font-size: 9px;">Powered by Restaurant Management System</p>
                                </div>
                                
                                <script>
                                    window.onload = function() {
                                        window.print();
                                        window.close();
                                    };
                                <\/script>
                            </body>
                            </html>
                        `);
                        printWindow.document.close();
                    } else {
                        alert('Failed to load order details: ' + (response.error || 'Unknown error'));
                    }
                },
                error: function() {
                    alert('Error loading order details');
                }
            });
        }
        
        // Cancel order - show modal
        let cancelOrderId = null;
        
        function cancelOrder(orderId, orderNumber = '') {
            cancelOrderId = orderId;
            $('#cancelOrderNumber').text(orderNumber || '#' + orderId);
            $('#cancelReason').val('');
            $('#cancelOrderModal').addClass('show');
        }
        
        function closeCancelOrderModal() {
            cancelOrderId = null;
            $('#cancelOrderModal').removeClass('show');
        }
        
        function confirmCancelOrder() {
            if (!cancelOrderId) {
                showToast('Invalid order', 'error');
                return;
            }
            
            const reason = $('#cancelReason').val().trim();
            if (!reason) {
                showToast('Please provide a reason for cancellation', 'warning');
                $('#cancelReason').focus();
                return;
            }
            
            $.ajax({
                url: '<?= BASE_URL ?>/admin/orders?action=update_status',
                method: 'POST',
                data: {
                    id: cancelOrderId,
                    status: 'cancelled',
                    notes: reason
                },
                success: function(response) {
                    closeCancelOrderModal();
                    if (response.success) {
                        showToast('Order cancelled successfully', 'success');
                        loadOrders();
                    } else {
                        showToast(response.error || 'Failed to cancel order', 'error');
                    }
                },
                error: function() {
                    closeCancelOrderModal();
                    showToast('Error cancelling order', 'error');
                }
            });
        }
        
        // Pagination functions
        function changePage(direction) {
            if (direction === 'prev' && currentPage > 1) {
                currentPage--;
                loadOrders();
            } else if (direction === 'next' && currentPage < totalPages) {
                currentPage++;
                loadOrders();
            }
        }
        
        function goToPage(page) {
            currentPage = page;
            loadOrders();
        }
        
        // Bulk actions
        function toggleBulkActions() {
            $('#bulkActionsPanel').toggleClass('hidden');
            $('.bulk-action-cell').toggleClass('hidden');
        }
        
        function updateSelectedCount() {
            selectedOrders = $('.order-checkbox:checked').map(function() {
                return $(this).data('id');
            }).get();
            
            $('#selectedCount').text(`${selectedOrders.length} orders selected`);
        }
        
        function bulkUpdateStatus() {
            const newStatus = $('#bulkStatusUpdate').val();
            
            if (selectedOrders.length === 0) {
                showToast('Please select orders to update', 'warning');
                return;
            }
            
            if (!newStatus) {
                showToast('Please select a status', 'warning');
                return;
            }
            
            if (!confirm(`Update ${selectedOrders.length} orders to status: ${newStatus}?`)) {
                return;
            }
            
            $.ajax({
                url: '<?= BASE_URL ?>/admin/orders?action=bulk_update',
                method: 'POST',
                data: {
                    ids: selectedOrders,
                    action: 'status',
                    value: newStatus
                },
                success: function(response) {
                    if (response.success) {
                        showToast(response.message || 'Orders updated successfully', 'success');
                        loadOrders();
                        toggleBulkActions();
                    } else {
                        showToast(response.error || 'Failed to update orders', 'error');
                    }
                },
                error: function() {
                    showToast('Error updating orders', 'error');
                }
            });
        }
        
        // Export functionality
        function exportOrders() {
            const params = new URLSearchParams({
                action: 'export',
                search: $('#searchInput').val(),
                status: $('#statusFilter').val(),
                payment_status: $('#paymentStatusFilter').val(),
                start_date: $('#startDate').val(),
                end_date: $('#endDate').val()
            });
            
            window.open('orders.php?' + params.toString(), '_blank');
        }
        
        // Refresh orders
        function refreshOrders() {
            loadOrders();
            showToast('Orders refreshed', 'info');
        }
        
        // Initialize revenue chart
        function initializeRevenueChart() {
            const ctx = document.getElementById('revenueChart').getContext('2d');
            const chart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode(array_map(function($date) { return date('M j', strtotime($date)); }, array_column($orderStats['weeklyRevenue'] ?? [], 'date'))); ?>,
                    datasets: [{
                        label: 'Revenue',
                        data: <?php echo json_encode(array_column($orderStats['weeklyRevenue'] ?? [], 'revenue')); ?>,
                        borderColor: 'rgb(99, 102, 241)',
                        backgroundColor: 'rgba(99, 102, 241, 0.1)',
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '₹' + value;
                                }
                            }
                        }
                    }
                }
            });
        }
        
        // Modal functions
        function closeModal() {
            $('#orderModal').removeClass('show');
        }
        
        function closeStatusModal() {
            $('#statusUpdateModal').remove();
        }
        
        // Utility functions
        function getStatusLabel(status) {
            const labels = {
                'pending': 'Pending',
                'confirmed': 'Confirmed',
                'preparing': 'Preparing',
                'ready': 'Ready',
                'out_for_delivery': 'Out for Delivery',
                'delivered': 'Delivered',
                'cancelled': 'Cancelled'
            };
            return labels[status] || status;
        }
        
        function getPaymentMethodLabel(method) {
            const labels = {
                'cash_on_delivery': 'Cash on Delivery',
                'credit_card': 'Credit Card',
                'upi': 'UPI',
                'wallet': 'Wallet'
            };
            return labels[method] || method;
        }
        
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }
        
        function debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }
        
        // Toast notification
        function showToast(message, type = 'success') {
            const toastConfig = {
                success: { bg: 'bg-gradient-to-r from-green-500 to-green-600', icon: 'fa-check-circle', title: 'Success' },
                error: { bg: 'bg-gradient-to-r from-red-500 to-red-600', icon: 'fa-exclamation-circle', title: 'Error' },
                warning: { bg: 'bg-gradient-to-r from-yellow-500 to-orange-500', icon: 'fa-exclamation-triangle', title: 'Warning' },
                info: { bg: 'bg-gradient-to-r from-blue-500 to-indigo-600', icon: 'fa-info-circle', title: 'Info' }
            };
            
            const config = toastConfig[type] || toastConfig.info;
            
            const toast = $(`
                <div class="toast ${config.bg} text-white px-6 py-4 rounded-xl shadow-2xl flex items-start space-x-3 transform transition-all duration-300 ease-out translate-x-0 opacity-100" 
                     style="min-width: 300px; max-width: 400px;">
                    <div class="flex-shrink-0 mt-0.5">
                        <i class="fas ${config.icon} text-xl"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-sm">${config.title}</p>
                        <p class="text-sm opacity-90 mt-0.5">${message}</p>
                    </div>
                    <button onclick="dismissToast(this)" class="flex-shrink-0 text-white/80 hover:text-white transition-colors">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `);
            
            $('#toastContainer').append(toast);
            
            setTimeout(() => {
                dismissToast(toast.find('button')[0]);
            }, 4000);
        }
        
        function dismissToast(button) {
            const toast = $(button).closest('.toast');
            toast.css('transform', 'translateX(100%)');
            toast.css('opacity', '0');
            setTimeout(() => toast.remove(), 300);
        }
        
        // Close modal on ESC key
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
                closeStatusModal();
                closeEditCustomerModal();
                closeEditOrderTypeModal();
                closeEditOrderModal();
                closeOrderItemsModalDirect();
                closeCancelOrderModal();
            }
        });
        
        // Close modal on outside click
        $('#orderModal').on('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
        
        // Close cancel order modal on outside click
        $('#cancelOrderModal').on('click', function(e) {
            if (e.target === this) {
                closeCancelOrderModal();
            }
        });
        
        // Close edit modals on outside click
        $(document).on('click', function(e) {
            if ($(e.target).hasClass('modal') && $(e.target).hasClass('show')) {
                if ($(e.target).attr('id') === 'editCustomerModal') closeEditCustomerModal();
                if ($(e.target).attr('id') === 'editOrderTypeModal') closeEditOrderTypeModal();
                if ($(e.target).attr('id') === 'orderItemsModal') closeOrderItemsModalDirect();
            }
        });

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

        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', closeMobileSidebar);
        }

        document.querySelectorAll('.sidebar-link').forEach(function(link) {
            link.addEventListener('click', function() {
                if (window.innerWidth < 1024) {
                    closeMobileSidebar();
                }
            });
        });

        window.addEventListener('resize', function() {
            if (window.innerWidth >= 1024) {
                closeMobileSidebar();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && sidebar && !sidebar.classList.contains('-translate-x-full')) {
                closeMobileSidebar();
            }
        });
    </script>
</body>
</html>