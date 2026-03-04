<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/Security.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../controllers/AdminController.php';
require_once __DIR__ . '/../../core/AuthAdmin.php';
require_once __DIR__ . '/../../core/Helpers.php';

$currentUser = AuthAdmin::requireAuth();

$adminController = new AdminController();

$action = $_GET['action'] ?? 'list';
$itemId = $_GET['id'] ?? null;

function handleApiRequest($action, $adminController) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $method = $_SERVER['REQUEST_METHOD'];
    header('Content-Type: application/json');
    
    try {
        switch ($action) {
            case 'create':
                if ($method === 'POST') {
                    $adminController->createMenuItem();
                } else {
                    http_response_code(405);
                    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                }
                exit;
                
            case 'update':
                if ($method === 'POST') {
                    $adminController->updateMenuItem();
                } else {
                    http_response_code(405);
                    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                }
                exit;
                
            case 'delete':
                $isDelete = $method === 'DELETE' || ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'DELETE');
                if ($isDelete) {
                    $adminController->deleteMenuItem();
                } else {
                    http_response_code(405);
                    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                }
                exit;
                
            case 'toggle_availability':
                if ($method === 'POST') {
                    $adminController->toggleMenuItemAvailability();
                } else {
                    http_response_code(405);
                    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                }
                exit;
                
            case 'bulk_update':
                if ($method === 'POST') {
                    $adminController->bulkUpdateMenuItems();
                } else {
                    http_response_code(405);
                    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                }
                exit;
                
            case 'get_item':
                if ($method === 'GET') {
                    $itemId = $_GET['id'] ?? null;
                    if ($itemId) {
                        $adminController->getMenuItem($itemId);
                    } else {
                        http_response_code(400);
                        echo json_encode(['success' => false, 'error' => 'Item ID required']);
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
if (isset($_GET['action']) && in_array($_GET['action'], ['create', 'update', 'delete', 'toggle_availability', 'bulk_update', 'get_item'])) {
    try {
        handleApiRequest($_GET['action'], $adminController);
    } catch (Exception $e) {
        error_log("API Request Error: " . $e->getMessage());
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
        exit;
    }
}

// Get menu items and categories for display
$menuItems = $adminController->getAllMenuItems();
$categories = $adminController->getAllCategories();
$menuStats = Product::getMenuStats();

// Handle search and filters
$search = Security::sanitizeInput($_GET['search'] ?? '');
$categoryId = (int)($_GET['category'] ?? 0);
$availability = Security::sanitizeInput($_GET['availability'] ?? '');

// Apply filters
if ($search || $categoryId || $availability) {
    $menuItems = $adminController->getFilteredMenuItems($search, $categoryId, $availability);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Restaurant Management System - Menu Items">
    <meta name="robots" content="noindex, nofollow">
    <title>Menu Items - Restaurant Management System</title>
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
        .food-type-veg { color: #10b981; }
        .food-type-non-veg { color: #ef4444; }
        .food-type-vegan { color: #8b5cf6; }
        .food-type-egg { color: #f59e0b; }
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
        .animate-slide-in {
            animation: slideIn 0.3s ease-out;
        }
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .image-preview {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
        .bulk-checkbox {
            width: 18px;
            height: 18px;
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php
    $flash = Helpers::getFlashMessage();
    if ($flash): ?>
        <div id="flashMessage" class="fixed top-4 right-4 z-50 animate-slide-in">
            <div class="flex items-center p-4 mb-4 text-sm <?php echo $flash['type'] === FLASH_SUCCESS ? 'bg-green-100 text-green-700 border-green-500' : ($flash['type'] === FLASH_ERROR ? 'bg-red-100 text-red-700 border-red-500' : ($flash['type'] === FLASH_WARNING ? 'bg-yellow-100 text-yellow-700 border-yellow-500' : 'bg-blue-100 text-blue-700 border-blue-500')); ?> rounded-lg border-l-4 shadow-lg" role="alert">
                <div class="mr-3">
                    <?php if ($flash['type'] === FLASH_SUCCESS): ?>
                        <i class="fas fa-check-circle text-lg"></i>
                    <?php elseif ($flash['type'] === FLASH_ERROR): ?>
                        <i class="fas fa-exclamation-circle text-lg"></i>
                    <?php elseif ($flash['type'] === FLASH_WARNING): ?>
                        <i class="fas fa-exclamation-triangle text-lg"></i>
                    <?php else: ?>
                        <i class="fas fa-info-circle text-lg"></i>
                    <?php endif; ?>
                </div>
                <div>
                    <p class="font-medium"><?php echo htmlspecialchars($flash['message']); ?></p>
                </div>
                <button type="button" class="ml-4 text-current opacity-70 hover:opacity-100" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    <?php endif; ?>

    <!-- Toast Notification Container -->
    <div id="toastContainer"></div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4">
            <div class="p-6 text-center">
                <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-red-100 mb-4">
                    <i class="fas fa-exclamation-triangle text-red-600 text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Delete Menu Item</h3>
                <p class="text-gray-500 mb-2">Are you sure you want to delete</p>
                <p id="deleteItemName" class="text-lg font-semibold text-gray-800 mb-6"></p>
                <p class="text-sm text-red-500 mb-6">This action cannot be undone.</p>
                
                <div class="flex space-x-4 justify-center">
                    <button type="button" onclick="closeDeleteModal()" 
                            class="px-6 py-2.5 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors font-medium">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </button>
                    <button type="button" onclick="confirmDelete()" 
                            class="px-6 py-2.5 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors font-medium">
                        <i class="fas fa-trash mr-2"></i>Delete
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bulk Delete Confirmation Modal -->
    <div id="bulkDeleteModal" class="modal">
        <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4">
            <div class="p-6 text-center">
                <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-red-100 mb-4">
                    <i class="fas fa-exclamation-triangle text-red-600 text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Delete Multiple Items</h3>
                <p class="text-gray-500 mb-2">Are you sure you want to delete</p>
                <p id="bulkDeleteCount" class="text-lg font-semibold text-gray-800 mb-6"></p>
                <p class="text-sm text-red-500 mb-6">This action cannot be undone.</p>
                
                <div class="flex space-x-4 justify-center">
                    <button type="button" onclick="closeBulkDeleteModal()" 
                            class="px-6 py-2.5 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors font-medium">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </button>
                    <button type="button" onclick="confirmBulkDelete()" 
                            class="px-6 py-2.5 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors font-medium">
                        <i class="fas fa-trash mr-2"></i>Delete All
                    </button>
                </div>
            </div>
        </div>
    </div>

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
                        <i class="fas fa-utensils text-white text-2xl"></i>
                        <div>
                            <h1 class="text-white text-xl font-bold">Menu Items</h1>
                            <p class="text-purple-100 text-sm">Manage restaurant menu</p>
                        </div>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <button class="text-white hover:text-gray-200 relative">
                        <i class="fas fa-bell text-xl"></i>
                        <span class="absolute -top-2 -right-2 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">3</span>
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
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-6 sm:mb-8">
                <div class="card-hover bg-white rounded-xl shadow-md p-4 sm:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Total Items</p>
                            <p class="text-xl sm:text-2xl font-bold text-gray-800"><?php echo $menuStats['menuItems']['count']; ?></p>
                        </div>
                        <div class="bg-blue-100 p-2 sm:p-3 rounded-full">
                            <i class="fas fa-utensils text-blue-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="card-hover bg-white rounded-xl shadow-md p-4 sm:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Available</p>
                            <p class="text-xl sm:text-2xl font-bold text-green-600"><?php echo $menuStats['availableItems']['count']; ?></p>
                        </div>
                        <div class="bg-green-100 p-2 sm:p-3 rounded-full">
                            <i class="fas fa-check-circle text-green-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="card-hover bg-white rounded-xl shadow-md p-4 sm:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Categories</p>
                            <p class="text-xl sm:text-2xl font-bold text-purple-600"><?php echo $menuStats['categories']['count']; ?></p>
                        </div>
                        <div class="bg-purple-100 p-2 sm:p-3 rounded-full">
                            <i class="fas fa-tags text-purple-600"></i>
                        </div>
                    </div>
                </div>
                
                <div class="card-hover bg-white rounded-xl shadow-md p-4 sm:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Out of Stock</p>
                            <p class="text-xl sm:text-2xl font-bold text-red-600"><?php echo $menuStats['outOfStock']['count']; ?></p>
                        </div>
                        <div class="bg-red-100 p-2 sm:p-3 rounded-full">
                            <i class="fas fa-times-circle text-red-600"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actions and Filters -->
            <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 mb-6">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
                    <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-4">
                        <button onclick="openAddModal()" class="bg-gradient-to-r from-blue-500 to-purple-600 text-white px-4 sm:px-6 py-2 sm:py-2.5 rounded-lg hover:from-blue-600 hover:to-purple-700 transition-all duration-200 flex items-center justify-center space-x-2 text-sm sm:text-base">
                            <i class="fas fa-plus"></i>
                            <span>Add Item</span>
                        </button>
                        
                        <button onclick="exportMenuItems()" class="bg-green-500 text-white px-4 sm:px-6 py-2 sm:py-2.5 rounded-lg hover:bg-green-600 transition-colors duration-200 flex items-center justify-center space-x-2 text-sm sm:text-base">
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
                            <input type="text" id="searchInput" placeholder="Search menu items..." value="<?php echo htmlspecialchars($search); ?>" 
                                   class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                        </div>
                        
                        <select id="categoryFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>" <?php echo $categoryId == $category['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        
                        <select id="availabilityFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">All Status</option>
                            <option value="1" <?php echo $availability === '1' ? 'selected' : ''; ?>>Available</option>
                            <option value="0" <?php echo $availability === '0' ? 'selected' : ''; ?>>Unavailable</option>
                        </select>
                    </div>
                </div>
                
                <!-- Bulk Actions Panel -->
                <div id="bulkActionsPanel" class="hidden mt-4 p-4 bg-gray-50 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-4">
                            <input type="checkbox" id="selectAll" class="bulk-checkbox">
                            <label for="selectAll" class="text-sm font-medium text-gray-700">Select All</label>
                            <span id="selectedCount" class="text-sm text-gray-500">0 items selected</span>
                        </div>
                        <div class="flex space-x-2">
                            <button onclick="bulkUpdateAvailability(1)" class="bg-green-500 text-white px-4 py-2 rounded text-sm hover:bg-green-600">Mark Available</button>
                            <button onclick="bulkUpdateAvailability(0)" class="bg-red-500 text-white px-4 py-2 rounded text-sm hover:bg-red-600">Mark Unavailable</button>
                            <button onclick="bulkDelete()" class="bg-red-600 text-white px-4 py-2 rounded text-sm hover:bg-red-700">Delete Selected</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Menu Items Table -->
            <div class="bg-white rounded-xl shadow-md overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="bulk-action-cell hidden px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <input type="checkbox" class="bulk-checkbox">
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Image</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Item</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (empty($menuItems)): ?>
                                <tr>
                                    <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                        <i class="fas fa-utensils text-4xl mb-4 text-gray-300"></i>
                                        <p class="text-lg font-medium">No menu items found</p>
                                        <p class="text-sm text-gray-400 mt-1">Get started by adding your first menu item</p>
                                        <button onclick="openAddModal()" class="mt-4 bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600 transition-colors">
                                            <i class="fas fa-plus mr-2"></i>Add Menu Item
                                        </button>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($menuItems as $item): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="bulk-action-cell hidden px-6 py-4 whitespace-nowrap">
                                            <input type="checkbox" class="bulk-checkbox item-checkbox" data-id="<?php echo $item['id']; ?>">
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php 
                                            $imgSrc = !empty($item['image_url']) ? 
                                                (strpos($item['image_url'], 'http') === 0 ? $item['image_url'] : BASE_URL. "/public" . $item['image_url']) : 
                                                'https://picsum.photos/seed/item' . $item['id'] . '/60/60.jpg';
                                            ?>
                                            <img src="<?php echo htmlspecialchars($imgSrc); ?>" 
                                                 alt="<?php echo htmlspecialchars($item['name']); ?>" class="image-preview">
                                        </td>
                                        <td class="px-6 py-4">
                                            <div>
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($item['name']); ?></div>
                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars(substr($item['description'], 0, 50)) . '...'; ?></div>
                                                <?php if ($item['preparation_time']): ?>
                                                    <div class="text-xs text-gray-400 mt-1">
                                                        <i class="fas fa-clock mr-1"></i><?php echo $item['preparation_time']; ?> mins
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 py-1 text-xs font-medium bg-purple-100 text-purple-800 rounded-full">
                                                <?php echo htmlspecialchars($item['category_name'] ?? 'Uncategorized'); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-medium text-gray-900">₹<?php echo number_format($item['price'], 2); ?></div>
                                            <?php if ($item['original_price'] && $item['original_price'] > $item['price']): ?>
                                                <div class="text-sm text-red-500 line-through">₹<?php echo number_format($item['original_price'], 2); ?></div>
                                                <div class="text-xs text-green-600 font-medium">
                                                    <?php echo round((($item['original_price'] - $item['price']) / $item['original_price']) * 100); ?>% OFF
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php if ($item['is_available']): ?>
                                                <span class="status-badge bg-green-100 text-green-800">Available</span>
                                            <?php else: ?>
                                                <span class="status-badge bg-red-100 text-red-800">Unavailable</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <div class="flex space-x-2">
                                                <button onclick="toggleAvailability(<?php echo $item['id']; ?>, <?php echo $item['is_available']; ?>)" 
                                                        class="text-<?php echo $item['is_available'] ? 'green' : 'red'; ?>-600 hover:text-<?php echo $item['is_available'] ? 'green' : 'red'; ?>-800">
                                                    <i class="fas fa-power-off"></i>
                                                </button>
                                                <button onclick="editItem(<?php echo $item['id']; ?>)" class="text-blue-600 hover:text-blue-800">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button onclick="deleteItem(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['name']); ?>')" class="text-red-600 hover:text-red-800">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Add/Edit Menu Item Modal -->
    <div id="menuItemModal" class="modal">
        <div class="bg-white rounded-xl shadow-2xl max-w-4xl w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="gradient-bg text-white p-6 rounded-t-xl">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl font-bold" id="modalTitle">Add Menu Item</h3>
                    <button onclick="closeModal()" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            
            <form id="menuItemForm" class="p-6" enctype="multipart/form-data">
                <input type="hidden" id="itemId" name="id">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Basic Information -->
                    <div class="space-y-4">
                        <h4 class="text-lg font-semibold text-gray-800">Basic Information</h4>
                        
                        <div>
                            <label for="itemName" class="block text-sm font-medium text-gray-700 mb-1">Item Name *</label>
                            <input type="text" id="itemName" name="name" required 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        
                        <div>
                            <label for="itemDescription" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                            <textarea id="itemDescription" name="description" rows="4" 
                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"></textarea>
                        </div>
                        
                        <div>
                            <label for="itemCategory" class="block text-sm font-medium text-gray-700 mb-1">Category *</label>
                            <select id="itemCategory" name="category_id" required 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Pricing and Availability -->
                    <div class="space-y-4">
                        <h4 class="text-lg font-semibold text-gray-800">Pricing & Availability</h4>
                        
                        <div>
                            <label for="itemPrice" class="block text-sm font-medium text-gray-700 mb-1">Price (₹) *</label>
                            <input type="number" id="itemPrice" name="price" step="0.01" min="0" required 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        
                        <div>
                            <label for="itemOriginalPrice" class="block text-sm font-medium text-gray-700 mb-1">Original Price (₹)</label>
                            <input type="number" id="itemOriginalPrice" name="original_price" step="0.01" min="0" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <p class="text-xs text-gray-500 mt-1">Leave empty if no discount</p>
                        </div>
                        
                        <div>
                            <label for="itemPrepTime" class="block text-sm font-medium text-gray-700 mb-1">Preparation Time (minutes)</label>
                            <input type="number" id="itemPrepTime" name="preparation_time" min="1" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        
                        <div class="space-y-2">
                            <label class="flex items-center space-x-2">
                                <input type="hidden" name="is_available" value="0">
                                <input type="checkbox" id="itemAvailable" name="is_available" value="1" checked 
                                       class="w-4 h-4 text-blue-600 rounded focus:ring-blue-500">
                                <span class="text-sm font-medium text-gray-700">Available for Order</span>
                            </label>
                        </div>
                    </div>
                </div>
                
                <!-- Image Upload -->
                <div class="mt-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Item Image</label>
                    <div class="flex items-center space-x-4">
                        <div class="flex-1">
                            <input type="file" id="itemImage" name="image" accept="image/*" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <p class="text-xs text-gray-500 mt-1">Recommended: 400x400px, Max size: 5MB</p>
                        </div>
                        <div id="imagePreview" class="w-20 h-20 bg-gray-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-image text-gray-400 text-2xl"></i>
                        </div>
                    </div>
                </div>
                
                <!-- Form Actions -->
                <div class="flex justify-end space-x-4 mt-8">
                    <button type="button" onclick="closeModal()" 
                            class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="px-6 py-2 bg-gradient-to-r from-blue-500 to-purple-600 text-white rounded-lg hover:from-blue-600 hover:to-purple-700 transition-all duration-200">
                        <i class="fas fa-save mr-2"></i>Save Item
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Global variables
        let currentEditingId = null;
        let currentDeleteId = null;
        let currentDeleteName = '';
        let bulkDeleteIds = [];
        
        // Initialize page
        $(document).ready(function() {
            initializeFilters();
            initializeForm();
            initializeBulkActions();
            
            // Check if action=add is passed to auto-open add modal
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('action') === 'add') {
                openAddModal();
                // Clean URL without reloading
                window.history.replaceState({}, document.title, window.location.pathname);
            }
        });
        
        // Initialize filters
        function initializeFilters() {
            $('#searchInput').on('input', debounce(function() {
                applyFilters();
            }, 300));
            
            $('#categoryFilter, #availabilityFilter').on('change', applyFilters);
        }
        
        // Apply filters
        function applyFilters() {
            const search = $('#searchInput').val();
            const category = $('#categoryFilter').val();
            const availability = $('#availabilityFilter').val();
            
            const params = new URLSearchParams();
            if (search) params.append('search', search);
            if (category) params.append('category', category);
            if (availability) params.append('availability', availability);
            
            const url = params.toString() ? 'menu_items.php?' + params.toString() : 'menu_items.php';
            window.location.href = url;
        }
        
        // Initialize form
        function initializeForm() {
            $('#menuItemForm').on('submit', function(e) {
                e.preventDefault();
                saveMenuItem();
            });
            
            $('#itemImage').on('change', function(e) {
                previewImage(e.target.files[0]);
            });
        }
        
        // Initialize bulk actions
        function initializeBulkActions() {
            $('#selectAll').on('change', function() {
                $('.item-checkbox').prop('checked', this.checked);
                updateSelectedCount();
            });
            
            $(document).on('change', '.item-checkbox', function() {
                updateSelectedCount();
            });
        }
        
        // Modal functions
        function openAddModal() {
            currentEditingId = null;
            $('#modalTitle').text('Add Menu Item');
            $('#menuItemForm')[0].reset();
            $('#itemId').val('');
            $('#imagePreview').html('<i class="fas fa-image text-gray-400 text-2xl"></i>');
            $('#menuItemModal').addClass('show');
        }
        
        function editItem(id) {
            currentEditingId = id;
            $('#modalTitle').text('Edit Menu Item');
            
            // Fetch item data
            $.ajax({
                url: 'menu_items.php?action=get_item&id=' + id,
                method: 'GET',
                success: function(response) {
                    if (response.success) {
                        const item = response.data;
                        $('#itemId').val(item.id);
                        $('#itemName').val(item.name);
                        $('#itemDescription').val(item.description);
                        $('#itemCategory').val(item.category_id);
                        $('#itemPrice').val(item.price);
                        $('#itemOriginalPrice').val(item.original_price || '');
                        $('#itemPrepTime').val(item.preparation_time || '');
                        $('#itemAvailable').prop('checked', item.is_available == 1);
                        
                        // Show image preview
                        if (item.image_url && item.image_url.trim() !== '') {
                            const imageUrl = item.image_url.startsWith('http') ? item.image_url : '<?php echo BASE_URL; ?>' + item.image_url;
                            $('#imagePreview').html(`<img src="${imageUrl}" class="w-20 h-20 object-cover rounded-lg">`);
                        }
                        
                        $('#menuItemModal').addClass('show');
                    } else {
                        showToast(response.error || 'Failed to load item data', 'error');
                    }
                },
                error: function() {
                    showToast('Error loading item data', 'error');
                }
            });
        }
        
        function closeModal() {
            $('#menuItemModal').removeClass('show');
            $('#menuItemForm')[0].reset();
            currentEditingId = null;
        }
        
        // Save menu item
        function saveMenuItem() {
            const formData = new FormData($('#menuItemForm')[0]);
            const action = currentEditingId ? 'update' : 'create';
            
            $.ajax({
                url: `menu_items.php?action=${action}`,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showToast(response.message || 'Menu item saved successfully', 'success');
                        closeModal();
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showToast(response.error || 'Error saving menu item', 'error');
                    }
                },
                error: function(xhr, status, error) {
                    let errorMsg = 'Error saving menu item';
                    try {
                        const response = JSON.parse(xhr.responseText);
                        errorMsg = response.error || errorMsg;
                    } catch(e) {
                        errorMsg = xhr.responseText || errorMsg;
                    }
                    showToast(errorMsg, 'error');
                }
            });
        }
        
        // Toggle availability
        function toggleAvailability(id, currentStatus) {
            $.ajax({
                url: 'menu_items.php?action=toggle_availability',
                method: 'POST',
                data: { id: id, is_available: currentStatus ? 0 : 1 },
                success: function(response) {
                    if (response.success) {
                        showToast(response.message || 'Status updated successfully', 'success');
                        setTimeout(() => location.reload(), 500);
                    } else {
                        showToast(response.error || 'Failed to update status', 'error');
                    }
                },
                error: function() {
                    showToast('Error updating status', 'error');
                }
            });
        }
        
        // Delete item
        function deleteItem(id, name) {
            currentDeleteId = id;
            currentDeleteName = name;
            $('#deleteItemName').text('"' + name + '"');
            $('#deleteModal').addClass('show');
        }
        
        function closeDeleteModal() {
            $('#deleteModal').removeClass('show');
            currentDeleteId = null;
            currentDeleteName = '';
        }
        
        function confirmDelete() {
            if (!currentDeleteId) {
                closeDeleteModal();
                return;
            }
            
            const id = currentDeleteId;
            closeDeleteModal();
            
            $.ajax({
                url: 'menu_items.php?action=delete',
                method: 'POST',
                data: { id: id, _method: 'DELETE' },
                success: function(response) {
                    if (response.success) {
                        showToast(response.message || 'Item deleted successfully', 'success');
                        setTimeout(() => location.reload(), 500);
                    } else {
                        showToast(response.error || 'Failed to delete item', 'error');
                    }
                },
                error: function() {
                    showToast('Error deleting item', 'error');
                }
            });
        }
        
        // Bulk actions
        function toggleBulkActions() {
            $('#bulkActionsPanel').toggleClass('hidden');
            $('.bulk-action-cell').toggleClass('hidden');
        }
        
        function updateSelectedCount() {
            const count = $('.item-checkbox:checked').length;
            $('#selectedCount').text(`${count} items selected`);
        }
        
        function bulkUpdateAvailability(status) {
            const selectedIds = $('.item-checkbox:checked').map(function() {
                return $(this).data('id');
            }).get();
            
            if (selectedIds.length === 0) {
                showToast('Please select items to update', 'warning');
                return;
            }
            
            $.ajax({
                url: 'menu_items.php?action=bulk_update',
                method: 'POST',
                data: { ids: selectedIds, action: 'availability', value: status },
                success: function(response) {
                    if (response.success) {
                        showToast(response.message || 'Items updated successfully', 'success');
                        setTimeout(() => location.reload(), 500);
                    } else {
                        showToast(response.error || 'Failed to update items', 'error');
                    }
                },
                error: function() {
                    showToast('Error updating items', 'error');
                }
            });
        }
        
        function bulkDelete() {
            const selectedIds = $('.item-checkbox:checked').map(function() {
                return $(this).data('id');
            }).get();
            
            if (selectedIds.length === 0) {
                showToast('Please select items to delete', 'warning');
                return;
            }
            
            bulkDeleteIds = selectedIds;
            $('#bulkDeleteCount').text(selectedIds.length + ' selected item' + (selectedIds.length > 1 ? 's' : ''));
            $('#bulkDeleteModal').addClass('show');
        }
        
        function closeBulkDeleteModal() {
            $('#bulkDeleteModal').removeClass('show');
            bulkDeleteIds = [];
        }
        
        function confirmBulkDelete() {
            const selectedIds = bulkDeleteIds;
            closeBulkDeleteModal();
            
            if (selectedIds.length === 0) {
                return;
            }
            
            $.ajax({
                url: 'menu_items.php?action=bulk_update',
                method: 'POST',
                data: { ids: selectedIds, action: 'delete' },
                success: function(response) {
                    if (response.success) {
                        showToast(response.message || 'Items deleted successfully', 'success');
                        setTimeout(() => location.reload(), 500);
                    } else {
                        showToast(response.error || 'Failed to delete items', 'error');
                    }
                },
                error: function() {
                    showToast('Error deleting items', 'error');
                }
            });
        }
        
        // Export functionality
        function exportMenuItems() {
            window.open('menu_items.php?action=export', '_blank');
        }
        
        // Image preview
        function previewImage(file) {
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#imagePreview').html(`<img src="${e.target.result}" class="w-20 h-20 object-cover rounded-lg">`);
                };
                reader.readAsDataURL(file);
            }
        }
        
        // Toast notification
        function showToast(message, type = 'success') {
            const colors = {
                success: 'bg-green-500',
                error: 'bg-red-500',
                warning: 'bg-yellow-500',
                info: 'bg-blue-500'
            };
            
            const toast = $(`
                <div class="toast ${colors[type]} text-white px-6 py-4 rounded-lg shadow-lg flex items-center space-x-3">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                    <span>${message}</span>
                </div>
            `);
            
            $('#toastContainer').append(toast);
            
            setTimeout(() => {
                toast.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 3000);
        }
        
        // Utility functions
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
        
        // Close modal on ESC key
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') {
                if ($('#menuItemModal').hasClass('show')) {
                    closeModal();
                }
                if ($('#deleteModal').hasClass('show')) {
                    closeDeleteModal();
                }
                if ($('#bulkDeleteModal').hasClass('show')) {
                    closeBulkDeleteModal();
                }
            }
        });
        
        // Close modal on outside click
        $('#menuItemModal').on('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
        
        $('#deleteModal').on('click', function(e) {
            if (e.target === this) {
                closeDeleteModal();
            }
        });
        
        $('#bulkDeleteModal').on('click', function(e) {
            if (e.target === this) {
                closeBulkDeleteModal();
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