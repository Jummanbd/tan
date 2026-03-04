<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/Security.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../models/Category.php';
require_once __DIR__ . '/../../controllers/AdminController.php';
require_once __DIR__ . '/../../core/AuthAdmin.php';
require_once __DIR__ . '/../../core/Helpers.php';

// Handle API requests BEFORE authentication redirect
$action = $_GET['action'] ?? 'view';

function handleApiRequest($action) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $method = $_SERVER['REQUEST_METHOD'];
    header('Content-Type: application/json');
    
    $adminController = new AdminController();
    
    try {
        switch ($action) {
            case 'create':
                if ($method === 'POST') {
                    $adminController->createCategory();
                } else {
                    http_response_code(405);
                    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                }
                exit;
                
            case 'update':
                if ($method === 'POST') {
                    $adminController->updateCategory();
                } else {
                    http_response_code(405);
                    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                }
                exit;
                
            case 'delete':
                $isDelete = $method === 'DELETE' || ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'DELETE');
                if ($isDelete) {
                    $adminController->deleteCategory();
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
        error_log("API Error - Action: $action - " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Internal server error']);
        exit;
    }
}

// Process API requests
if (in_array($action, ['create', 'update', 'delete'])) {
    handleApiRequest($action);
}

// Require authentication for page load
$currentUser = AuthAdmin::requireAuth();

// Initialize AdminController
$adminController = new AdminController();

// Load categories data - Only Parent Categories
$parentCategories = [];
$categoryStats = [
    'totalCategories' => 0,
    'activeCategories' => 0,
    'parentCategories' => 0
];

try {
    // Load ALL categories from database - no filters
    $parentCategories = Category::findAll(true);
    
    // Get category stats
    $categoryStats = Category::getCategoryStats();
    
} catch (Exception $e) {
    error_log("Error loading categories: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    $parentCategories = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Restaurant Management System - Parent Categories Management">
    <meta name="robots" content="noindex, nofollow">
    <title>Parent Categories - Restaurant Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    screens: {
                        'xs': '480px',
                        'sm': '576px',
                        '3xl': '1440px',
                    },
                    colors: {
                        'custom-color-1': '#235402',
                        'custom-color-2': '#386424',
                        'custom-color-3': '#77966b',
                        'custom-color-4': '#b9c9b3',
                        'custom-color-5': '#8da783',
                        'custom-color-6': '#EF4444',
                        'custom-color-7': '#DC2626'
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* === Base Styles === */
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        /* === Layout Components === */
        .card-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);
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
        
        /* === Navigation === */
        .sidebar-link {
            transition: all 0.2s ease;
            position: relative;
        }
        
        .sidebar-link:hover {
            background-color: rgba(99, 102, 241, 0.1);
            border-left: 3px solid #6366f1;
        }
        
        .sidebar-link.active {
            background-color: rgba(99, 102, 241, 0.1);
            border-left: 3px solid #6366f1;
        }
        
        /* === Interactive Elements === */
        .btn-hover {
            transition: all 0.2s ease;
        }
        
        .btn-hover:hover {
            transform: scale(1.05);
        }
        
        /* === Animations === */
        .fade-in {
            animation: fadeIn 0.3s ease-in-out;
        }
        
        @keyframes fadeIn {
            from { 
                opacity: 0; 
                transform: translateY(10px); 
            }
            to { 
                opacity: 1; 
                transform: translateY(0); 
            }
        }
        
        .spinner {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            from { 
                transform: rotate(0deg); 
            }
            to { 
                transform: rotate(360deg); 
            }
        }
        
        /* === Accessibility === */
        @media (prefers-reduced-motion: reduce) {
            .card-hover, .btn-hover, .sidebar-link, .fade-in {
                animation: none;
                transition: none;
            }
        }
        
        /* === Focus States === */
        .btn-hover:focus,
        .sidebar-link:focus {
            outline: 2px solid #6366f1;
            outline-offset: 2px;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Top Header -->
    <header class="gradient-bg shadow-lg sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <!-- Mobile Hamburger Button -->
                    <button id="sidebarToggle" class="lg:hidden text-white mr-4 p-2 hover:bg-white/10 rounded-lg transition-all duration-300" aria-label="Toggle sidebar">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                    <i class="fas fa-utensils text-white text-2xl mr-3"></i>
                    <div>
                        <h1 class="text-xl font-bold text-white">Restaurant Management</h1>
                        <p class="text-indigo-100 text-sm">Parent Categories Management</p>
                    </div>
                </div>
                
                <div class="flex items-center space-x-4">
                    <div class="text-white text-right hidden sm:block">
                        <p class="text-sm text-indigo-100">Welcome back</p>
                        <p class="font-semibold"><?php echo htmlspecialchars($currentUser['name'] ?? $currentUser['username'] ?? 'Admin', ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    
                    <div class="relative">
                        <button class="text-white hover:text-indigo-200 relative p-2 hover:bg-white/10 rounded-lg transition-all duration-300" aria-label="Notifications">
                            <i class="fas fa-bell text-xl"></i>
                            <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center" aria-label="3 notifications">3</span>
                        </button>
                    </div>
                    
                    <div class="relative">
                        <button class="text-white hover:text-indigo-200 p-2 hover:bg-white/10 rounded-lg transition-all duration-300" aria-label="User menu">
                            <i class="fas fa-user-circle text-xl"></i>
                        </button>
                    </div>
                    
                    <a href="<?= BASE_URL ?>/admin/logout" class="text-white hover:text-indigo-200 p-2 hover:bg-white/10 rounded-lg transition-all duration-300" title="Logout" aria-label="Logout">
                        <i class="fas fa-sign-out-alt"></i>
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

    <!-- Main Content -->
    <main class="flex-1 lg:pl-64 p-4 xs:p-6 sm:p-6 lg:p-8 3xl:p-8 3xl:pl-64 xs:m-0 xl:m-9 m-0 ">
        <?php
        if (Helpers::hasFlashMessage()) {
            $flash = Helpers::getFlashMessage();
            echo Helpers::renderFlashMessage($flash);
        }
        ?>
         
        <!-- Page Header -->
        <div class="mb-6 xs:mb-8">
            <?php
            if (Helpers::hasFlashMessage()) {
                $flash = Helpers::getFlashMessage();
                echo Helpers::renderFlashMessage($flash);
            }
            ?>
              
            <!-- Page Header -->
            <div class="mb-6 xs:mb-8">
                <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center mb-4 xs:mb-6 space-y-4 lg:space-y-0">
                    <div>
                        <h1 class="text-2xl xs:text-3xl font-bold text-gray-900 mb-2">Categories</h1>
                        <p class="text-gray-600 text-sm xs:text-base">Manage all categories</p>
                    </div>
                    
                    <div class="flex flex-col sm:flex-row items-start sm:items-center space-y-2 sm:space-y-0 sm:space-x-3 w-full sm:w-auto">
                        <button onclick="showAddCategoryModal()" 
                                class="bg-green-600 text-white px-4 xs:px-6 py-2.5 xs:py-3 rounded-lg hover:bg-green-700 transition-colors btn-hover flex items-center shadow-lg w-full sm:w-auto justify-center text-sm xs:text-base">
                            <i class="fas fa-plus mr-2"></i>
                            Add Category
                        </button>
                        
                        <button onclick="refreshCategories()" 
                                class="bg-blue-600 text-white px-4 xs:px-6 py-2.5 xs:py-3 rounded-lg hover:bg-blue-700 transition-colors btn-hover flex items-center shadow-lg w-full sm:w-auto justify-center text-sm xs:text-base">
                            <i class="fas fa-sync-alt mr-2"></i>
                            Refresh
                        </button>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 xs:gap-6 mb-6 xs:mb-8">
                    <div class="stat-card bg-white rounded-xl shadow-md p-4 xs:p-6 card-hover">
                        <div class="flex items-center">
                            <div class="p-2 xs:p-3 bg-blue-100 rounded-lg">
                                <i class="fas fa-layer-group text-blue-600 text-lg xs:text-xl"></i>
                            </div>
                            <div class="ml-3 xs:ml-4">
                                <p class="text-xs xs:text-sm text-gray-500">Total Categories</p>
                                <p class="text-xl xs:text-2xl font-bold text-gray-900"><?php echo (int)($categoryStats['totalCategories'] ?? 0); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white rounded-xl shadow-md p-4 xs:p-6 card-hover">
                        <div class="flex items-center">
                            <div class="p-2 xs:p-3 bg-green-100 rounded-lg">
                                <i class="fas fa-check-circle text-green-600 text-lg xs:text-xl"></i>
                            </div>
                            <div class="ml-3 xs:ml-4">
                                <p class="text-xs xs:text-sm text-gray-500">Active</p>
                                <p class="text-xl xs:text-2xl font-bold text-gray-900"><?php echo (int)($categoryStats['activeCategories'] ?? 0); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white rounded-xl shadow-md p-4 xs:p-6 card-hover sm:col-span-2 lg:col-span-1">
                        <div class="flex items-center">
                            <div class="p-2 xs:p-3 bg-purple-100 rounded-lg">
                                <i class="fas fa-folder text-purple-600 text-lg xs:text-xl"></i>
                            </div>
                            <div class="ml-3 xs:ml-4">
                                <p class="text-xs xs:text-sm text-gray-500">Categories</p>
                                <p class="text-xl xs:text-2xl font-bold text-gray-900"><?php echo (int)($categoryStats['parentCategories'] ?? 0); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Categories Grid - Professionally Responsive -->
            <div id="categoriesContainer" class="grid grid-cols-1 xs:grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 xl:grid-cols-3 3xl:grid-cols-3 gap-3 xs:gap-4 sm:gap-6">
                <?php if (!empty($parentCategories)): ?>
                    <?php foreach ($parentCategories as $category): ?>
                        <?php
                        $productCount = $category->getProductCount();
                        ?>
                        
                        <div class="category-card bg-white rounded-xl shadow-lg card-hover border border-gray-200 <?php echo $category->isActive() ? 'border-l-4 border-l-gray-400' : 'border-l-4 border-l-red-400 opacity-75'; ?>"
                             data-category-id="<?php echo $category->getId(); ?>"
                             data-category-name="<?php echo htmlspecialchars($category->getName(), ENT_QUOTES, 'UTF-8'); ?>"
                             data-category-slug="<?php echo htmlspecialchars($category->getSlug() ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                             data-product-count="<?php echo $productCount; ?>"
                             data-active="<?php echo $category->isActive() ? '1' : '0'; ?>">
                           
                            <!-- Card Header -->
                            <div class="p-3 xs:p-4 sm:p-5 border-b border-gray-100">
                                <div class="flex items-start justify-between">
                                    <div class="flex items-center flex-1 min-w-0">
                                        <div class="w-8 h-8 xs:w-10 xs:h-10 <?php echo $category->isActive() ? 'bg-gradient-to-br from-blue-400 to-indigo-500' : 'bg-gradient-to-br from-gray-400 to-gray-500'; ?> rounded-lg flex items-center justify-center mr-2 xs:mr-3 flex-shrink-0">
                                            <i class="fas fa-folder text-white text-xs xs:text-sm"></i>
                                        </div>
                                        
                                        <div class="flex-1 min-w-0">
                                            <h3 class="text-sm xs:text-base font-semibold truncate <?php echo $category->isActive() ? 'text-gray-900' : 'text-gray-500'; ?>">
                                                <?php echo htmlspecialchars($category->getName(), ENT_QUOTES, 'UTF-8'); ?>
                                            </h3>
                                            <?php if (!$category->isActive()): ?>
                                                <span class="inline-flex items-center px-1.5 xs:px-2 py-0.5 rounded text-[10px] xs:text-xs font-medium bg-red-100 text-red-800 mt-0.5 xs:mt-1">
                                                    <i class="fas fa-eye-slash mr-1"></i>Inactive
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                           
                            <!-- Card Body -->
                            <div class="p-3 xs:p-4 sm:p-5">
                                <!-- Stats Row -->
                                <div class="flex flex-wrap gap-2 xs:gap-3 mb-3 xs:mb-4">
                                    <span class="inline-flex items-center px-2 xs:px-2.5 py-1 rounded-full text-lg xs:text-base font-medium bg-gray-100 text-gray-700">
                                        <i class="fas fa-box mr-1"></i>
                                        <?php echo $productCount; ?> products
                                    </span>
                                    
                                    <span class="inline-flex items-center px-2 xs:px-2.5 py-1 rounded-full text-lg xs:text-base font-medium <?php echo $category->isActive() ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                                        <i class="fas <?php echo $category->isActive() ? 'fa-check' : 'fa-times'; ?> mr-1"></i>
                                        <?php echo $category->isActive() ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </div>
                                
                                <!-- Action Buttons - Stack on mobile, inline on larger screens -->
                                <div class="flex flex-col xs:flex-row gap-2 xs:gap-2">
                                    <button onclick="toggleCategoryStatus(<?php echo $category->getId(); ?>)" 
                                            class="flex-1 px-2 xs:px-3 py-1.5 xs:py-2 text-lg  xs:text-base font-medium <?php echo $category->isActive() ? 'text-orange-600 hover:bg-orange-50' : 'text-green-600 hover:bg-green-50'; ?> rounded-lg transition-colors border border-gray-200 hover:border-gray-300 text-center">
                                        <i class="fas <?php echo $category->isActive() ? 'fa-eye-slash' : 'fa-eye'; ?> mr-1"></i>
                                        <span class="xs:hidden"><?php echo $category->isActive() ? 'Off' : 'On'; ?></span>
                                        <span class="hidden xs:inline"><?php echo $category->isActive() ? 'Deactivate' : 'Activate'; ?></span>
                                    </button>

                                    <button onclick="editCategory(<?php echo $category->getId(); ?>)" 
                                            class="flex-1 px-2 xs:px-3 py-1.5 xs:py-2 text-lg  xs:text-base font-medium text-blue-600 hover:bg-blue-50 rounded-lg transition-colors border border-gray-200 hover:border-blue-300 text-center">
                                        <i class="fas fa-edit mr-1"></i>
                                        <span class="xs:hidden">Edit</span>
                                        <span class="hidden xs:inline">Edit</span>
                                    </button>
                                    
                                    <button onclick="<?php echo $productCount > 0 ? '' : 'deleteCategory(' . $category->getId() . ')'; ?>" 
                                            class="flex-1 px-2 xs:px-3 py-1.5 xs:py-2 text-lg  xs:text-base font-medium rounded-lg transition-colors border text-center <?php echo $productCount > 0 ? 'text-gray-400 border-gray-200 cursor-not-allowed' : 'text-red-600 hover:bg-red-50 border-gray-200 hover:border-red-300'; ?>"
                                            <?php echo $productCount > 0 ? 'title="Cannot delete: category has ' . $productCount . ' products"' : ''; ?>
                                            <?php echo $productCount > 0 ? 'disabled' : ''; ?>>
                                        <i class="fas fa-trash mr-1"></i>
                                        <span class="xs:hidden">Del</span>
                                        <span class="hidden xs:inline">Delete</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-span-1 xs:col-span-1 sm:col-span-2 lg:col-span-3 xl:col-span-4 3xl:col-span-5 text-center py-8 xs:py-10 sm:py-12">
                        <i class="fas fa-folder-open text-4xl xs:text-5xl sm:text-6xl mb-3 xs:mb-4 text-gray-300"></i>
                        <p class="text-gray-500 text-sm xs:text-base mb-3 xs:mb-4">No categories found</p>
                        <button onclick="showAddCategoryModal()" 
                                class="bg-green-600 text-white px-4 xs:px-5 sm:px-6 py-2 xs:py-2.5 sm:py-3 rounded-lg hover:bg-green-700 transition-colors btn-hover text-sm xs:text-base">
                            <i class="fas fa-plus mr-2"></i>
                            Add First Category
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Add/Edit Category Modal -->
    <div id="categoryModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-xl shadow-xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
                <div class="flex justify-between items-center p-6 border-b">
                    <h3 class="text-xl font-semibold text-gray-900" id="modalTitle">Add Category</h3>
                    <button onclick="hideCategoryModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <form id="categoryForm" class="p-6" method="POST" onsubmit="handleCategoryFormSubmit(event)">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="id" id="formCategoryId" value="">
                    <input type="hidden" name="parent_id" id="formParentId" value="">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Category Name *</label>
                            <input type="text" id="categoryName" name="name" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">URL Slug</label>
                            <input type="text" id="categorySlug" name="slug"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                   placeholder="auto-generated-if-empty">
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Sort Order</label>
                        <input type="number" id="sortOrder" name="sort_order" value="0" min="0"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                    </div>
                    
                    <div class="flex items-center mb-6">
                        <input type="checkbox" id="isActive" name="is_active" checked
                               class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                        <label for="isActive" class="ml-2 text-sm text-gray-700">Active</label>
                    </div>
                    
                    <div class="flex justify-between items-center pt-4 border-t">
                        <button type="button" onclick="cancelForm()" 
                                class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                            <i class="fas fa-times mr-2"></i>
                            Cancel
                        </button>
                        <div class="flex space-x-2">
                            <button type="button" onclick="resetForm()" 
                                    class="px-4 py-2 border border-orange-300 rounded-lg text-orange-700 hover:bg-orange-50 transition-colors">
                                <i class="fas fa-undo mr-2"></i>
                                Reset
                            </button>
                            <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors">
                                <i class="fas fa-save mr-2"></i>
                                Save Category
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Category Confirmation Modal -->
    <div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle" aria-describedby="deleteModalDescription">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-xl shadow-xl max-w-md w-full transform transition-all fade-in" tabindex="-1">
                <!-- Modal Header -->
                <div class="flex items-center p-6 border-b border-gray-200">
                    <div class="flex-shrink-0 w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mr-4">
                        <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900" id="deleteModalTitle">Delete Category</h3>
                        <p class="text-sm text-gray-500">This action cannot be undone</p>
                    </div>
                    <button onclick="hideDeleteModal()" class="ml-auto text-gray-400 hover:text-gray-600 transition-colors" aria-label="Close">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <!-- Modal Body -->
                <div class="p-6" id="deleteModalDescription">
                    <div class="space-y-4">
                        <div>
                            <p class="text-gray-700 mb-2">Are you sure you want to delete this category?</p>
                            <div class="bg-gray-50 rounded-lg p-3 border border-gray-200">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center mr-3">
                                        <i class="fas fa-folder text-red-600"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-medium text-gray-900" id="deleteCategoryName">Category Name</p>
                                        <p class="text-sm text-gray-500" id="deleteCategoryType">Parent Category</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div id="deleteImpactInfo" class="hidden">
                            <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                                <h4 class="font-medium text-red-900 mb-2">
                                    <i class="fas fa-info-circle mr-2"></i>
                                    This will also delete:
                                </h4>
                                <ul class="space-y-1 text-sm text-red-800" id="deleteImpactList">
                                    <!-- Impact items will be inserted here -->
                                </ul>
                            </div>
                        </div>
                        
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                            <p class="text-sm text-yellow-800">
                                <i class="fas fa-exclamation-circle mr-2"></i>
                                <strong>Warning:</strong> This action is permanent and cannot be undone. All associated data will be permanently removed.
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Modal Footer -->
                <div class="flex justify-between items-center p-6 bg-gray-50 border-t border-gray-200 rounded-b-xl">
                    <button onclick="hideDeleteModal()" 
                            class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors flex items-center focus:ring-2 focus:ring-gray-500 focus:ring-offset-2"
                            aria-label="Cancel deletion and close dialog">
                        <i class="fas fa-times mr-2"></i>
                        Cancel
                    </button>
                    <button id="confirmDeleteBtn" onclick="confirmDelete()" 
                            class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors flex items-center focus:ring-2 focus:ring-red-500 focus:ring-offset-2"
                            aria-label="Confirm category deletion">
                        <i class="fas fa-trash mr-2"></i>
                        <span id="deleteBtnText">Delete Category</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Notification Toast -->
    <div id="notificationToast" class="fixed top-4 right-4 z-50 hidden">
        <div class="bg-white rounded-lg shadow-lg p-4 flex items-center space-x-3 min-w-[300px] border-l-4">
            <div class="flex-shrink-0">
                <i class="fas text-xl"></i>
            </div>
            <div class="flex-1">
                <p class="text-sm font-medium text-gray-900"></p>
            </div>
            <button onclick="hideNotification()" class="flex-shrink-0 text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>

    <script>
        // Modal Functions
        function showAddCategoryModal() {
            // Reset form to clean state
            const form = document.getElementById('categoryForm');
            if (!form) return;
            form.reset();
            
            // Set default values safely with null checks
            const modalTitle = document.getElementById('modalTitle');
            const formAction = document.getElementById('formAction');
            const formCategoryId = document.getElementById('formCategoryId');
            const formParentId = document.getElementById('formParentId');
            const categorySlug = document.getElementById('categorySlug');
            const isActive = document.getElementById('isActive');
            const sortOrder = document.getElementById('sortOrder');
            const categoryName = document.getElementById('categoryName');
            
            if (modalTitle) modalTitle.textContent = 'Add New Parent Category';
            if (formAction) formAction.value = 'create';
            if (formCategoryId) formCategoryId.value = '';
            if (formParentId) formParentId.value = '';
            if (categorySlug) categorySlug.value = '';
            if (isActive) isActive.checked = true;
            if (sortOrder) sortOrder.value = '0';
            
            // Show modal
            const categoryModal = document.getElementById('categoryModal');
            if (categoryModal) {
                categoryModal.classList.remove('hidden');
            }
            
            // Focus on first input
            if (categoryName) {
                setTimeout(() => {
                    categoryName.focus();
                }, 100);
            }
        }

        function hideCategoryModal() {
            // Reset parent ID hidden input
            const formParentId = document.getElementById('formParentId');
            if (formParentId) formParentId.value = '';
            
            // Hide modal
            const categoryModal = document.getElementById('categoryModal');
            if (categoryModal) categoryModal.classList.add('hidden');
        }

        function resetForm() {
            const form = document.getElementById('categoryForm');
            if (!form) return;
            form.reset();
            
            // Explicitly reset all form fields to default state with null checks
            const formAction = document.getElementById('formAction');
            const formCategoryId = document.getElementById('formCategoryId');
            const formParentId = document.getElementById('formParentId');
            const categorySlug = document.getElementById('categorySlug');
            const isActive = document.getElementById('isActive');
            const sortOrder = document.getElementById('sortOrder');
            const modalTitle = document.getElementById('modalTitle');
            
            if (formAction) formAction.value = 'create';
            if (formCategoryId) formCategoryId.value = '';
            if (formParentId) formParentId.value = '';
            if (categorySlug) categorySlug.value = '';
            if (isActive) isActive.checked = true;
            if (sortOrder) sortOrder.value = '0';
            if (modalTitle) modalTitle.textContent = 'Add New Parent Category';
            
            showNotification('Form has been reset', 'info');
        }

        function resetFormAndClose() {
            // Reset full form and close
            resetForm();
            hideCategoryModal();
        }

        // Function to specifically handle Cancel button click
        function cancelForm() {
            // Close modal without showing notification
            hideCategoryModal();
        }

        function editCategory(categoryId) {
            const card = document.querySelector(`[data-category-id="${categoryId}"]`);
            if (!card) {
                showNotification('Category not found', 'error');
                return;
            }
            
            // Get form elements with null checks
            const modalTitle = document.getElementById('modalTitle');
            const formAction = document.getElementById('formAction');
            const formCategoryId = document.getElementById('formCategoryId');
            const categoryName = document.getElementById('categoryName');
            const categorySlug = document.getElementById('categorySlug');
            const isActive = document.getElementById('isActive');
            const categoryModal = document.getElementById('categoryModal');
            
            if (modalTitle) modalTitle.textContent = 'Edit Category';
            if (formAction) formAction.value = 'update';
            if (formCategoryId) formCategoryId.value = categoryId;
            if (categoryName) categoryName.value = card.dataset.categoryName || '';
            if (categorySlug) categorySlug.value = card.dataset.categorySlug || '';
            if (isActive) isActive.checked = card.dataset.active === '1';
            
            // Show modal
            if (categoryModal) {
                categoryModal.classList.remove('hidden');
            }
            
            // Focus on first input
            if (categoryName) {
                setTimeout(() => {
                    categoryName.focus();
                }, 100);
            }
        }

        function deleteCategory(categoryId) {
            showDeleteModal(categoryId);
        }

        function toggleCategoryStatus(categoryId) {
            fetch(`?action=update&id=${categoryId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    toggle_status: true
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message || 'Category status updated successfully!', 'success');
                    refreshCategories();
                } else {
                    showNotification(data.error || 'Failed to update category status', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred while updating category status', 'error');
            });
        }

        function handleCategoryFormSubmit(event) {
            event.preventDefault();
            const formData = new FormData(event.target);
            const action = formData.get('action');
            
            // Get the submit button and show loading state
            const submitBtn = event.target.querySelector('button[type="submit"]');
            const originalBtnContent = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner spinner mr-2"></i> Saving...';
            
            fetch(`?action=${action}`, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Server error: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                // Restore button state
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnContent;
                
                if (data.success) {
                    let message = '';
                    if (action === 'create') {
                        message = 'Category created successfully!';
                    } else {
                        message = 'Category updated successfully!';
                    }
                    
                    showNotification(message, 'success');
                    hideCategoryModal();
                    refreshCategories();
                } else {
                    showNotification(data.error || 'Failed to save category', 'error');
                }
            })
            .catch(error => {
                // Restore button state
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnContent;
                
                console.error('Error:', error);
                showNotification('An error occurred while saving category: ' + error.message, 'error');
            });
        }

        function refreshCategories() {
            location.reload();
        }

        // Delete Modal Functions
        let deleteCategoryId = null;
        let deleteCategoryData = null;

        function showDeleteModal(categoryId) {
            const card = document.querySelector(`[data-category-id="${categoryId}"]`);
            if (!card) {
                showNotification('Category not found', 'error');
                return;
            }

            // Extract category data from card data attributes
            deleteCategoryData = {
                id: categoryId,
                name: card.dataset.categoryName,
                description: card.dataset.description,
                productCount: parseInt(card.dataset.productCount) || 0,
                parentId: card.dataset.parentId || null,
                isActive: card.dataset.active === '1'
            };

            // Determine if it's a parent category
            const isParent = !deleteCategoryData.parentId;
            const categoryName = deleteCategoryData.name;
            const productCount = deleteCategoryData.productCount;

            // Update modal content
            document.getElementById('deleteCategoryName').textContent = categoryName;
            document.getElementById('deleteCategoryType').textContent = isParent ? 'Parent Category' : 'Category';
            document.getElementById('deleteBtnText').textContent = isParent ? 'Delete Parent Category' : 'Delete Category';
            document.getElementById('deleteModalTitle').textContent = isParent ? 'Delete Parent Category' : 'Delete Category';

            // Update impact information
            const impactInfo = document.getElementById('deleteImpactInfo');
            const impactList = document.getElementById('deleteImpactList');
            
            // Clear existing impact items
            impactList.innerHTML = '';

            if (productCount > 0) {
                const li = document.createElement('li');
                li.innerHTML = `<i class="fas fa-box mr-1"></i> ${productCount} associated product(s)`;
                impactList.appendChild(li);
                        }
                        
                        if (productCount > 0) {
                            impactInfo.classList.remove('hidden');
                        } else {
                            impactInfo.classList.add('hidden');
                        }

            // Show modal
            deleteCategoryId = categoryId;
            document.getElementById('deleteModal').classList.remove('hidden');
            
            // Focus on cancel button for accessibility
            setTimeout(() => {
                document.querySelector('#deleteModal button[onclick="hideDeleteModal()"]').focus();
            }, 100);
        }

        function hideDeleteModal() {
            deleteCategoryId = null;
            deleteCategoryData = null;
            document.getElementById('deleteModal').classList.add('hidden');
        }

        function confirmDelete() {
            if (!deleteCategoryId) return;

            // Show loading state
            const deleteBtn = document.getElementById('confirmDeleteBtn');
            const originalContent = deleteBtn.innerHTML;
            deleteBtn.disabled = true;
            deleteBtn.innerHTML = '<i class="fas fa-spinner spinner mr-2"></i> Deleting...';

            fetch(`?action=delete&id=${deleteCategoryId}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Category deleted successfully!', 'success');
                    hideDeleteModal();
                    refreshCategories();
                } else {
                    showNotification(data.error || 'Failed to delete category', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred while deleting category', 'error');
            })
            .finally(() => {
                // Restore button state
                deleteBtn.disabled = false;
                deleteBtn.innerHTML = originalContent;
            });
        }

        // Handle ESC key to close modal
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && !document.getElementById('deleteModal').classList.contains('hidden')) {
                hideDeleteModal();
            }
        });

        // Handle click outside modal to close
        document.getElementById('deleteModal').addEventListener('click', function(event) {
            if (event.target === this) {
                hideDeleteModal();
            }
        });

        // Trap focus within modal when it's open
        document.addEventListener('keydown', function(event) {
            const modal = document.getElementById('deleteModal');
            if (modal.classList.contains('hidden')) return;

            // Trap Tab key within modal
            if (event.key === 'Tab') {
                const focusableElements = modal.querySelectorAll(
                    'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
                );
                const firstElement = focusableElements[0];
                const lastElement = focusableElements[focusableElements.length - 1];

                if (event.shiftKey) {
                    if (document.activeElement === firstElement) {
                        event.preventDefault();
                        lastElement.focus();
                    }
                } else {
                    if (document.activeElement === lastElement) {
                        event.preventDefault();
                        firstElement.focus();
                    }
                }
            }
        });

        // Notification Functions
        function showNotification(message, type = 'success') {
            const toast = document.getElementById('notificationToast');
            const icon = toast.querySelector('i');
            const text = toast.querySelector('p');
            
            // Set icon and colors based on type
            if (type === 'success') {
                icon.className = 'fas fa-check-circle text-green-600 text-xl';
                toast.classList.add('border-green-500');
                toast.classList.remove('border-red-500', 'border-blue-500');
            } else if (type === 'error') {
                icon.className = 'fas fa-exclamation-circle text-red-600 text-xl';
                toast.classList.add('border-red-500');
                toast.classList.remove('border-green-500', 'border-blue-500');
            } else {
                icon.className = 'fas fa-info-circle text-blue-600 text-xl';
                toast.classList.add('border-blue-500');
                toast.classList.remove('border-green-500', 'border-red-500');
            }
            
            text.textContent = message;
            toast.classList.remove('hidden');
            
            // Auto hide after 5 seconds
            setTimeout(() => {
                hideNotification();
            }, 5000);
        }

        function hideNotification() {
            document.getElementById('notificationToast').classList.add('hidden');
        }

        // Initialize tooltips and other interactive elements
        document.addEventListener('DOMContentLoaded', function() {
            // Add fade-in animation to cards
            const cards = document.querySelectorAll('.category-card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.classList.add('fade-in');
                }, index * 100);
            });

            // Add escape key handler to close modal and reset form
            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    const modal = document.getElementById('categoryModal');
                    if (!modal.classList.contains('hidden')) {
                        hideCategoryModal();
                    }
                }
            });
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