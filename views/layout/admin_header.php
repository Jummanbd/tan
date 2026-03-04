<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../core/AuthAdmin.php';

$currentUser = AuthAdmin::requireAuth();
$pageTitle = $pageTitle ?? 'Admin';
$currentPage = $currentPage ?? '';

$pendingCount = 0;
if (class_exists('AdminController')) {
    try {
        $adminController = new AdminController();
        $orderStats = $adminController->getOrderStats();
        $pendingCount = isset($orderStats['pendingOrders']['count']) ? (int)$orderStats['pendingOrders']['count'] : 0;
    } catch (Exception $e) {
        error_log("Error loading pending count: " . $e->getMessage());
    }
}

function isActivePage($path) {
    return strpos($_SERVER['REQUEST_URI'] ?? '', $path) !== false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Restaurant Management System - <?php echo htmlspecialchars($pageTitle); ?>">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo htmlspecialchars($pageTitle); ?> - Restaurant Management System</title>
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
    </style>
    <?php if (isset($extraStyles)) echo $extraStyles; ?>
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

    <div id="toastContainer"></div>

    <!-- Top Header -->
    <header class="gradient-bg shadow-lg sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-2 sm:px-4 lg:px-8">
            <div class="flex justify-between items-center py-2 sm:py-4">
                <div class="flex items-center flex-1">
                    <button id="sidebarToggle" class="lg:hidden text-white mr-2 sm:mr-4 p-1.5 sm:p-2 hover:bg-white/10 rounded-lg transition-all duration-300" aria-label="Toggle sidebar">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                    <i class="fas fa-utensils text-white text-lg sm:text-2xl mr-2 sm:mr-3"></i>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-lg md:text-xl font-bold text-white truncate"><?php echo htmlspecialchars($pageTitle); ?></h1>
                        <p class="text-indigo-100 text-xs sm:text-sm hidden sm:block">Admin Panel</p>
                    </div>
                </div>
                
                <div class="flex items-center space-x-2 sm:space-x-4">
                    <button class="text-white hover:text-indigo-200 p-1.5 sm:p-2 relative">
                        <i class="fas fa-bell text-lg sm:text-xl"></i>
                        <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-4 w-4 sm:h-5 sm:w-5 flex items-center justify-center"><?php echo $pendingCount; ?></span>
                    </button>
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

    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-40 lg:hidden hidden transition-opacity duration-300 opacity-0" onclick="closeMobileSidebar()"></div>

    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <aside id="sidebar" class="w-64 bg-gradient-to-b from-white to-gray-50 shadow-xl h-screen fixed left-0 top-0 z-50 border-r border-gray-200 transform transition-transform duration-300 ease-in-out -translate-x-full lg:translate-x-0">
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
                <button onclick="closeMobileSidebar()" class="lg:hidden text-white hover:text-gray-200 p-1.5 rounded-lg hover:bg-white/10 transition-all duration-300">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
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

            <nav class="px-3 py-4 space-y-1 overflow-y-auto h-[calc(100vh-180px)]">
                <div class="px-3 mb-3">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Main</p>
                </div>
                
                <a href="<?= BASE_URL ?>/admin/dashboard" class="sidebar-link group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 <?php echo isActivePage('dashboard') ? 'bg-indigo-50 text-indigo-600' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'; ?>">
                    <span class="inline-flex items-center justify-center w-8 h-8 mr-3 rounded-lg <?php echo isActivePage('dashboard') ? 'bg-indigo-100 text-indigo-600' : 'bg-gray-100 text-gray-500 group-hover:bg-indigo-100 group-hover:text-indigo-600'; ?> transition-colors duration-200">
                        <i class="fas fa-tachometer-alt text-sm"></i>
                    </span>
                    Dashboard
                </a>

                <div class="px-3 mt-6 mb-3">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Menu Management</p>
                </div>

                <a href="<?= BASE_URL ?>/admin/categories" class="sidebar-link group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 <?php echo isActivePage('categories') ? 'bg-indigo-50 text-indigo-600' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'; ?>">
                    <span class="inline-flex items-center justify-center w-8 h-8 mr-3 rounded-lg <?php echo isActivePage('categories') ? 'bg-indigo-100 text-indigo-600' : 'bg-gray-100 text-gray-500 group-hover:bg-indigo-100 group-hover:text-indigo-600'; ?> transition-colors duration-200">
                        <i class="fas fa-tags text-sm"></i>
                    </span>
                    Categories
                </a>

                <a href="<?= BASE_URL ?>/admin/menu-items" class="sidebar-link group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 <?php echo isActivePage('menu-items') ? 'bg-indigo-50 text-indigo-600' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'; ?>">
                    <span class="inline-flex items-center justify-center w-8 h-8 mr-3 rounded-lg <?php echo isActivePage('menu-items') ? 'bg-indigo-100 text-indigo-600' : 'bg-gray-100 text-gray-500 group-hover:bg-indigo-100 group-hover:text-indigo-600'; ?> transition-colors duration-200">
                        <i class="fas fa-utensils text-sm"></i>
                    </span>
                    Menu Items
                </a>

                <div class="px-3 mt-6 mb-3">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Orders</p>
                </div>

                <a href="<?= BASE_URL ?>/admin/orders" class="sidebar-link group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 <?php echo isActivePage('orders') ? 'bg-indigo-50 text-indigo-600' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'; ?>">
                    <span class="inline-flex items-center justify-center w-8 h-8 mr-3 rounded-lg <?php echo isActivePage('orders') ? 'bg-indigo-100 text-indigo-600' : 'bg-gray-100 text-gray-500 group-hover:bg-indigo-100 group-hover:text-indigo-600'; ?> transition-colors duration-200">
                        <i class="fas fa-shopping-bag text-sm"></i>
                    </span>
                    Orders
                    <?php if ($pendingCount > 0): ?>
                        <span class="ml-auto bg-red-100 text-red-600 py-0.5 px-2 rounded-full text-xs font-semibold"><?php echo $pendingCount; ?></span>
                    <?php endif; ?>
                </a>

                <a href="<?= BASE_URL ?>/admin/customers" class="sidebar-link group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 <?php echo isActivePage('customers') ? 'bg-indigo-50 text-indigo-600' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'; ?>">
                    <span class="inline-flex items-center justify-center w-8 h-8 mr-3 rounded-lg <?php echo isActivePage('customers') ? 'bg-indigo-100 text-indigo-600' : 'bg-gray-100 text-gray-500 group-hover:bg-indigo-100 group-hover:text-indigo-600'; ?> transition-colors duration-200">
                        <i class="fas fa-users text-sm"></i>
                    </span>
                    Customers
                </a>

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

            <div class="absolute bottom-0 left-0 right-0 p-4 border-t border-gray-100 bg-white">
                <a href="<?= BASE_URL ?>/admin/logout" class="flex items-center justify-center w-full px-4 py-2.5 text-sm font-medium text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition-colors duration-200">
                    <i class="fas fa-sign-out-alt mr-2"></i>
                    Logout
                </a>
            </div>
        </aside>

        <main class="flex-1 lg:pl-64 p-3 sm:p-4 xs:p-6 lg:p-8 3xl:p-10">
