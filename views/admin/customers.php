<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/Security.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../core/AuthAdmin.php';
require_once __DIR__ . '/../../core/Helpers.php';

$currentUser = AuthAdmin::requireAuth();

$action = $_GET['action'] ?? '';
$isApiRequest = !empty($action);

function handleApiRequest($action) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    } elseif (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
        session_start();
    }
    
    $method = $_SERVER['REQUEST_METHOD'];
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    try {
        switch ($action) {
            case 'list':
                $search = Security::sanitizeInput($_GET['search'] ?? '');
                $status = Security::sanitizeInput($_GET['status'] ?? '');
                $page = (int)($_GET['page'] ?? 1);
                $limit = (int)($_GET['limit'] ?? 10);
                
                $customers = User::getAllCustomers($search, $status, $page, $limit);
                $totalCustomers = User::countCustomers($search, $status);
                
                $customersArray = array_map(function($customer) {
                    return $customer->toArray();
                }, $customers);
                
                echo json_encode([
                    'success' => true,
                    'data' => $customersArray,
                    'pagination' => [
                        'current_page' => $page,
                        'per_page' => $limit,
                        'total' => $totalCustomers,
                        'total_pages' => ceil($totalCustomers / $limit)
                    ]
                ]);
                exit;
                
            case 'get':
                $id = (int)($_GET['id'] ?? 0);
                if (!$id) {
                    echo json_encode(['success' => false, 'error' => 'Customer ID required']);
                    exit;
                }
                
                $customer = User::findById($id);
                if (!$customer) {
                    echo json_encode(['success' => false, 'error' => 'Customer not found']);
                    exit;
                }
                
                echo json_encode([
                    'success' => true,
                    'data' => $customer->toArray()
                ]);
                exit;
                
            case 'toggle_status':
                if ($method === 'POST') {
                    $rawInput = file_get_contents('php://input');
                    $input = json_decode($rawInput, true);
                    
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        error_log("JSON decode error: " . json_last_error_msg() . " | Input: " . $rawInput);
                        echo json_encode(['success' => false, 'error' => 'Invalid JSON input']);
                        exit;
                    }
                    
                    $id = (int)($input['id'] ?? 0);
                    
                    if (!$id) {
                        echo json_encode(['success' => false, 'error' => 'Customer ID required']);
                        exit;
                    }
                    
                    $customer = User::findById($id);
                    if (!$customer) {
                        echo json_encode(['success' => false, 'error' => 'Customer not found']);
                        exit;
                    }
                    
                    $currentStatus = $customer->getAccountStatus();
                    $newStatus = ($currentStatus === STATUS_ACTIVE || $currentStatus === 'active') ? STATUS_INACTIVE : STATUS_ACTIVE;
                    $customer->setAccountStatus($newStatus);
                    $result = $customer->save();
                    
                    if ($result) {
                        echo json_encode([
                            'success' => true,
                            'message' => $newStatus === STATUS_ACTIVE ? 'Customer activated' : 'Customer deactivated',
                            'data' => $customer->toArray()
                        ]);
                    } else {
                        error_log("Failed to save customer ID: $id");
                        echo json_encode(['success' => false, 'error' => 'Failed to update customer status']);
                    }
                } else {
                    http_response_code(405);
                    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                }
                exit;
                
            case 'export':
                $customers = User::getAllCustomers('', '', 1, 10000);
                
                header('Content-Type: text/csv');
                header('Content-Disposition: attachment; filename="customers.csv"');
                
                $output = fopen('php://output', 'w');
                fputcsv($output, ['ID', 'Name', 'Email', 'Phone', 'Status', 'Created At', 'Last Login']);
                
                foreach ($customers as $customer) {
                    fputcsv($output, [
                        $customer->getId(),
                        $customer->getName(),
                        $customer->getEmail(),
                        $customer->getPhone(),
                        $customer->getAccountStatus(),
                        $customer->getCreatedAt(),
                        $customer->getLastLogin()
                    ]);
                }
                
                fclose($output);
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

if ($isApiRequest && in_array($action, ['list', 'get', 'toggle_status', 'export'])) {
    handleApiRequest($action);
}

$customerStats = User::getCustomerStats();
$customers = User::getAllCustomers('', '', 1, 50);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Restaurant Management System - Customers Management">
    <meta name="robots" content="noindex, nofollow">
    <title>Customers - Restaurant Management System</title>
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
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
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
        
        .btn-hover {
            transition: all 0.2s ease;
        }
        
        .btn-hover:hover {
            transform: scale(1.05);
        }
        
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
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        @media (prefers-reduced-motion: reduce) {
            .card-hover, .btn-hover, .sidebar-link, .fade-in {
                animation: none;
                transition: none;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php
    if (Helpers::hasFlashMessage()) {
        $flash = Helpers::getFlashMessage();
        echo Helpers::renderFlashMessage($flash);
    }
    ?>

    <!-- Top Header -->
    <header class="gradient-bg shadow-lg sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <button id="sidebarToggle" class="lg:hidden text-white mr-4 p-2 hover:bg-white/10 rounded-lg transition-all duration-300" aria-label="Toggle sidebar">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                    <i class="fas fa-users text-white text-2xl mr-3"></i>
                    <div>
                        <h1 class="text-xl font-bold text-white">Restaurant Management</h1>
                        <p class="text-indigo-100 text-sm">Customers Management</p>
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
                
                <a href="<?= BASE_URL ?>/admin/dashboard" class="sidebar-link group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 text-gray-600 hover:bg-gray-100 hover:text-gray-900">
                    <span class="inline-flex items-center justify-center w-8 h-8 mr-3 rounded-lg bg-gray-100 text-gray-500 group-hover:bg-indigo-100 group-hover:text-indigo-600 transition-colors duration-200">
                        <i class="fas fa-tachometer-alt text-sm"></i>
                    </span>
                    Dashboard
                </a>

                <div class="px-3 mt-6 mb-3">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Menu Management</p>
                </div>

                <a href="<?= BASE_URL ?>/admin/categories" class="sidebar-link group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 <?= (strpos($_SERVER['REQUEST_URI'] ?? '', 'categories') !== false) ? 'bg-indigo-50 text-indigo-600' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'; ?>">
                    <span class="inline-flex items-center justify-center w-8 h-8 mr-3 rounded-lg <?= (strpos($_SERVER['REQUEST_URI'] ?? '', 'categories') !== false) ? 'bg-indigo-100 text-indigo-600' : 'bg-gray-100 text-gray-500 group-hover:bg-indigo-100 group-hover:text-indigo-600'; ?> transition-colors duration-200">
                        <i class="fas fa-tags text-sm"></i>
                    </span>
                    Categories
                </a>

                <a href="<?= BASE_URL ?>/admin/menu-items" class="sidebar-link group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-200 <?= (strpos($_SERVER['REQUEST_URI'] ?? '', 'menu-items') !== false) ? 'bg-indigo-50 text-indigo-600' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'; ?>">
                    <span class="inline-flex items-center justify-center w-8 h-8 mr-3 rounded-lg <?= (strpos($_SERVER['REQUEST_URI'] ?? '', 'menu-items') !== false) ? 'bg-indigo-100 text-indigo-600' : 'bg-gray-100 text-gray-500 group-hover:bg-indigo-100 group-hover:text-indigo-600'; ?> transition-colors duration-200">
                        <i class="fas fa-utensils text-sm"></i>
                    </span>
                    Menu Items
                </a>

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

        <!-- Main Content -->
        <main class="flex-1 lg:pl-64 p-4 xs:p-6 sm:p-6 lg:p-8 3xl:p-8 3xl:pl-64 m-9">
            <!-- Page Header -->
            <div class="mb-6 xs:mb-8">
                <?php
                if (Helpers::hasFlashMessage()) {
                    $flash = Helpers::getFlashMessage();
                    echo Helpers::renderFlashMessage($flash);
                }
                ?>
                
                <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center mb-4 xs:mb-6 space-y-4 lg:space-y-0">
                    <div>
                        <h1 class="text-2xl xs:text-3xl font-bold text-gray-900 mb-2">Customers</h1>
                        <p class="text-gray-600 text-sm xs:text-base">Manage all customers</p>
                    </div>
                    
                    <div class="flex flex-wrap gap-2">
                        <button onclick="exportCustomers()" class="bg-blue-600 text-white px-4 xs:px-6 py-2.5 xs:py-3 rounded-lg hover:bg-blue-700 transition-colors btn-hover flex items-center shadow-lg text-sm xs:text-base">
                            <i class="fas fa-download mr-2"></i>
                            <span class="hidden sm:inline">Export</span>
                        </button>
                    </div>
                </div>
                
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 xs:gap-4 sm:gap-6 mb-6 xs:mb-8">
                    <div class="stat-card bg-white rounded-xl shadow-md p-4 xs:p-6 card-hover">
                        <div class="flex items-center">
                            <div class="p-2 xs:p-3 bg-blue-100 rounded-lg">
                                <i class="fas fa-users text-blue-600 text-lg xs:text-xl"></i>
                            </div>
                            <div class="ml-3 xs:ml-4">
                                <p class="text-xs xs:text-sm text-gray-500">Total Customers</p>
                                <p class="text-xl xs:text-2xl font-bold text-gray-900"><?php echo (int)($customerStats['totalCustomers']['count'] ?? 0); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white rounded-xl shadow-md p-4 xs:p-6 card-hover">
                        <div class="flex items-center">
                            <div class="p-2 xs:p-3 bg-green-100 rounded-lg">
                                <i class="fas fa-user-plus text-green-600 text-lg xs:text-xl"></i>
                            </div>
                            <div class="ml-3 xs:ml-4">
                                <p class="text-xs xs:text-sm text-gray-500">New Today</p>
                                <p class="text-xl xs:text-2xl font-bold text-gray-900"><?php echo (int)($customerStats['newCustomers']['count'] ?? 0); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white rounded-xl shadow-md p-4 xs:p-6 card-hover">
                        <div class="flex items-center">
                            <div class="p-2 xs:p-3 bg-purple-100 rounded-lg">
                                <i class="fas fa-check-circle text-purple-600 text-lg xs:text-xl"></i>
                            </div>
                            <div class="ml-3 xs:ml-4">
                                <p class="text-xs xs:text-sm text-gray-500">Active</p>
                                <p class="text-xl xs:text-2xl font-bold text-gray-900"><?php echo (int)($customerStats['totalCustomers']['count'] ?? 0) - (int)($customerStats['inactiveCustomers']['count'] ?? 0); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white rounded-xl shadow-md p-4 xs:p-6 card-hover sm:col-span-2 lg:col-span-1">
                        <div class="flex items-center">
                            <div class="p-2 xs:p-3 bg-red-100 rounded-lg">
                                <i class="fas fa-user-times text-red-600 text-lg xs:text-xl"></i>
                            </div>
                            <div class="ml-3 xs:ml-4">
                                <p class="text-xs xs:text-sm text-gray-500">Inactive</p>
                                <p class="text-xl xs:text-2xl font-bold text-gray-900"><?php echo (int)($customerStats['inactiveCustomers']['count'] ?? 0); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="bg-white rounded-xl shadow-md p-4 xs:p-6 mb-6">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
                        <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-4">
                            <div class="relative">
                                <input type="text" id="searchInput" placeholder="Search customers..." 
                                       class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent w-full sm:w-64">
                                <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                            </div>
                            
                            <select id="statusFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                                <option value="">All Status</option>
                                <option value="<?php echo STATUS_ACTIVE; ?>">Active</option>
                                <option value="<?php echo STATUS_INACTIVE; ?>">Inactive</option>
                            </select>
                        </div>
                        
                        <div class="flex items-center space-x-2">
                            <span class="text-sm text-gray-500" id="customerCount"><?php echo count($customers); ?> customers</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Customers Table -->
            <div class="bg-white rounded-xl shadow-md overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-3 xs:px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                <th class="px-3 xs:px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                <th class="px-3 xs:px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">Phone</th>
                                <th class="px-3 xs:px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden lg:table-cell">Joined</th>
                                <th class="px-3 xs:px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-3 xs:px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200" id="customersTableBody">
                            <?php if (empty($customers)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                        <i class="fas fa-users text-5xl sm:text-6xl mb-4 text-gray-300"></i>
                                        <p class="text-lg font-medium mb-2">No customers found</p>
                                        <p class="text-sm text-gray-400">Customers will appear here once they register</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($customers as $customer): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-3 xs:px-4 py-3 xs:py-4 whitespace-nowrap text-xs xs:text-sm text-gray-500">
                                            #<?php echo $customer->getId(); ?>
                                        </td>
                                        <td class="px-3 xs:px-4 py-3 xs:py-4">
                                            <div class="flex items-center">
                                                <div class="flex-shrink-0 h-8 w-8 xs:h-10 xs:w-10">
                                                    <?php 
                                                    $initial = strtoupper(substr($customer->getName(), 0, 1));
                                                    $bgColors = ['bg-blue-500', 'bg-green-500', 'bg-purple-500', 'bg-indigo-500', 'bg-pink-500', 'bg-yellow-500'];
                                                    $bgColor = $bgColors[$customer->getId() % count($bgColors)];
                                                    ?>
                                                    <div class="h-8 w-8 xs:h-10 xs:w-10 rounded-full <?php echo $bgColor; ?> flex items-center justify-center text-white font-semibold text-xs xs:text-sm">
                                                        <?php echo $initial; ?>
                                                    </div>
                                                </div>
                                                <div class="ml-2 xs:ml-3 min-w-0">
                                                    <div class="text-sm font-medium text-gray-900 truncate">
                                                        <?php echo htmlspecialchars($customer->getName(), ENT_QUOTES, 'UTF-8'); ?>
                                                    </div>
                                                    <div class="text-xs text-gray-500 truncate hidden sm:block">
                                                        <?php echo htmlspecialchars($customer->getEmail(), ENT_QUOTES, 'UTF-8'); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-3 xs:px-4 py-3 xs:py-4 whitespace-nowrap text-xs xs:text-sm text-gray-500 hidden md:table-cell">
                                            <?php echo htmlspecialchars($customer->getPhone() ?: '-'); ?>
                                        </td>
                                        <td class="px-3 xs:px-4 py-3 xs:py-4 whitespace-nowrap text-xs xs:text-sm text-gray-500 hidden lg:table-cell">
                                            <?php 
                                            $created = strtotime($customer->getCreatedAt());
                                            echo $created ? date('M j, Y', $created) : '-';
                                            ?>
                                        </td>
                                        <td class="px-3 xs:px-4 py-3 xs:py-4 whitespace-nowrap">
                                            <?php if ($customer->getAccountStatus() === STATUS_ACTIVE): ?>
                                                <span class="inline-flex items-center px-2 xs:px-2.5 py-0.5 rounded-full text-[10px] xs:text-xs font-medium bg-green-100 text-green-800">
                                                    <i class="fas fa-check-circle mr-1"></i>Active
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2 xs:px-2.5 py-0.5 rounded-full text-[10px] xs:text-xs font-medium bg-red-100 text-red-800">
                                                    <i class="fas fa-times-circle mr-1"></i>Inactive
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-3 xs:px-4 py-3 xs:py-4 whitespace-nowrap text-xs xs:text-sm font-medium">
                                            <div class="flex items-center space-x-1 xs:space-x-2">
                                                <button onclick="viewCustomer(<?php echo $customer->getId(); ?>)" 
                                                        class="text-blue-600 hover:text-blue-800 p-1.5 xs:p-2 hover:bg-blue-50 rounded-lg transition-colors"
                                                        title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                
                                                <button onclick="toggleCustomerStatus(<?php echo $customer->getId(); ?>, '<?php echo $customer->getAccountStatus(); ?>')" 
                                                        class="<?php echo $customer->getAccountStatus() === STATUS_ACTIVE ? 'text-orange-600 hover:text-orange-800' : 'text-green-600 hover:text-green-800'; ?> p-1.5 xs:p-2 hover:bg-orange-50 rounded-lg transition-colors"
                                                        title="<?php echo $customer->getAccountStatus() === STATUS_ACTIVE ? 'Deactivate' : 'Activate'; ?>">
                                                    <i class="fas <?php echo $customer->getAccountStatus() === STATUS_ACTIVE ? 'fa-ban' : 'fa-check'; ?>"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <div class="px-4 xs:px-6 py-4 border-t border-gray-200 flex flex-col sm:flex-row justify-between items-center space-y-2 sm:space-y-0">
                    <div class="text-xs xs:text-sm text-gray-500">
                        Showing <span class="font-medium">1</span> to <span class="font-medium"><?php echo count($customers); ?></span> of <span class="font-medium"><?php echo (int)($customerStats['totalCustomers']['count'] ?? 0); ?></span> results
                    </div>
                    <div class="flex space-x-1">
                        <button class="px-3 xs:px-4 py-2 border border-gray-300 rounded-lg text-xs xs:text-sm text-gray-500 hover:bg-gray-50 disabled:opacity-50" disabled>
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button class="px-3 xs:px-4 py-2 border border-gray-300 rounded-lg text-xs xs:text-sm text-gray-500 hover:bg-gray-50 disabled:opacity-50" disabled>
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- View Customer Modal -->
    <div id="viewModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-xl shadow-xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
                <div class="flex justify-between items-center p-6 border-b">
                    <h3 class="text-xl font-semibold text-gray-900">Customer Details</h3>
                    <button onclick="hideViewModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <div class="p-6" id="customerDetails">
                    <div class="text-center py-8">
                        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-indigo-600 mx-auto"></div>
                        <p class="mt-4 text-gray-500">Loading customer details...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const STATUS_ACTIVE = '<?php echo STATUS_ACTIVE; ?>';
        const STATUS_INACTIVE = '<?php echo STATUS_INACTIVE; ?>';

        document.addEventListener('DOMContentLoaded', function() {
            initializeFilters();
        });

        function initializeFilters() {
            const searchInput = document.getElementById('searchInput');
            const statusFilter = document.getElementById('statusFilter');
            
            if (searchInput) {
                searchInput.addEventListener('input', debounce(function() {
                    loadCustomers();
                }, 300));
            }
            
            if (statusFilter) {
                statusFilter.addEventListener('change', function() {
                    loadCustomers();
                });
            }
        }

        function loadCustomers() {
            const search = document.getElementById('searchInput').value;
            const status = document.getElementById('statusFilter').value;
            
            const params = new URLSearchParams();
            params.append('action', 'list');
            if (search) params.append('search', search);
            if (status) params.append('status', status);
            
            fetch('<?= BASE_URL ?>/admin/customers?' + params.toString())
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        renderCustomers(data.data);
                        document.getElementById('customerCount').textContent = data.data.length + ' customers';
                    }
                })
                .catch(error => {
                    console.error('Error loading customers:', error);
                    showToast('Failed to load customers', 'error');
                });
        }

        function renderCustomers(customers) {
            const tbody = document.getElementById('customersTableBody');
            
            if (customers.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-users text-5xl sm:text-6xl mb-4 text-gray-300"></i>
                            <p class="text-lg font-medium mb-2">No customers found</p>
                            <p class="text-sm text-gray-400">Try adjusting your search filters</p>
                        </td>
                    </tr>
                `;
                return;
            }
            
            const statusActive = '<?php echo STATUS_ACTIVE; ?>';
            const bgColors = ['bg-blue-500', 'bg-green-500', 'bg-purple-500', 'bg-indigo-500', 'bg-pink-500', 'bg-yellow-500'];
            
            tbody.innerHTML = customers.map(customer => {
                const initial = customer.name ? customer.name.charAt(0).toUpperCase() : '?';
                const bgColor = bgColors[customer.id % bgColors.length];
                const createdDate = customer.created_at ? new Date(customer.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : '-';
                const isActive = customer.account_status === statusActive;
                
                return `
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-3 xs:px-4 py-3 xs:py-4 whitespace-nowrap text-xs xs:text-sm text-gray-500">
                            #${customer.id}
                        </td>
                        <td class="px-3 xs:px-4 py-3 xs:py-4">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 h-8 w-8 xs:h-10 xs:w-10">
                                    <div class="h-8 w-8 xs:h-10 xs:w-10 rounded-full ${bgColor} flex items-center justify-center text-white font-semibold text-xs xs:text-sm">
                                        ${initial}
                                    </div>
                                </div>
                                <div class="ml-2 xs:ml-3 min-w-0">
                                    <div class="text-sm font-medium text-gray-900 truncate">${escapeHtml(customer.name)}</div>
                                    <div class="text-xs text-gray-500 truncate hidden sm:block">${escapeHtml(customer.email)}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 xs:px-4 py-3 xs:py-4 whitespace-nowrap text-xs xs:text-sm text-gray-500 hidden md:table-cell">
                            ${customer.phone || '-'}
                        </td>
                        <td class="px-3 xs:px-4 py-3 xs:py-4 whitespace-nowrap text-xs xs:text-sm text-gray-500 hidden lg:table-cell">
                            ${createdDate}
                        </td>
                        <td class="px-3 xs:px-4 py-3 xs:py-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2 xs:px-2.5 py-0.5 rounded-full text-[10px] xs:text-xs font-medium ${isActive ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}">
                                <i class="fas ${isActive ? 'fa-check-circle' : 'fa-times-circle'} mr-1"></i>${isActive ? 'Active' : 'Inactive'}
                            </span>
                        </td>
                        <td class="px-3 xs:px-4 py-3 xs:py-4 whitespace-nowrap text-xs xs:text-sm font-medium">
                            <div class="flex items-center space-x-1 xs:space-x-2">
                                <button onclick="viewCustomer(${customer.id})" 
                                        class="text-blue-600 hover:text-blue-800 p-1.5 xs:p-2 hover:bg-blue-50 rounded-lg transition-colors"
                                        title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                                
                                <button onclick="toggleCustomerStatus(${customer.id}, '${customer.account_status}')" 
                                        class="${isActive ? 'text-orange-600 hover:text-orange-800' : 'text-green-600 hover:text-green-800'} p-1.5 xs:p-2 hover:bg-orange-50 rounded-lg transition-colors"
                                        title="${isActive ? 'Deactivate' : 'Activate'}">
                                    <i class="fas ${isActive ? 'fa-ban' : 'fa-check'}"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        function viewCustomer(id) {
            document.getElementById('viewModal').classList.remove('hidden');
            
            const params = new URLSearchParams();
            params.append('action', 'get');
            params.append('id', id);
            
            fetch('<?= BASE_URL ?>/admin/customers?' + params.toString())
                .then(response => response.json())
                .then(data => {
                    const details = document.getElementById('customerDetails');
                    
                    if (data.success) {
                        const c = data.data;
                        const isActive = c.account_status === STATUS_ACTIVE;
                        const createdDate = c.created_at ? new Date(c.created_at).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' }) : '-';
                        const lastLogin = c.last_login ? new Date(c.last_login).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : 'Never';
                        
                        details.innerHTML = `
                            <div class="space-y-4">
                                <div class="flex items-center justify-center">
                                    <div class="h-20 w-20 rounded-full bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white text-3xl font-bold">
                                        ${c.name ? c.name.charAt(0).toUpperCase() : '?'}
                                    </div>
                                </div>
                                
                                <div class="text-center">
                                    <h4 class="text-xl font-semibold text-gray-900">${escapeHtml(c.name)}</h4>
                                    <p class="text-gray-500">${escapeHtml(c.email)}</p>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium mt-2 ${isActive ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}">
                                        ${isActive ? 'Active' : 'Inactive'}
                                    </span>
                                </div>
                                
                                <div class="border-t border-gray-200 pt-4">
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <p class="text-xs text-gray-500 uppercase">Phone</p>
                                            <p class="text-sm font-medium text-gray-900">${c.phone || 'Not provided'}</p>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500 uppercase">Email Verified</p>
                                            <p class="text-sm font-medium text-gray-900">${c.verifiedEmail ? 'Yes' : 'No'}</p>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500 uppercase">Member Since</p>
                                            <p class="text-sm font-medium text-gray-900">${createdDate}</p>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500 uppercase">Last Login</p>
                                            <p class="text-sm font-medium text-gray-900">${lastLogin}</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="flex space-x-2 pt-4 border-t border-gray-200">
                                    <button onclick="toggleCustomerStatus(${c.id}, '${c.account_status}')" 
                                            class="flex-1 px-4 py-2 ${isActive ? 'bg-orange-500 hover:bg-orange-600' : 'bg-green-500 hover:bg-green-600'} text-white rounded-lg transition-colors">
                                        <i class="fas ${isActive ? 'fa-ban' : 'fa-check'} mr-2"></i>
                                        ${isActive ? 'Deactivate' : 'Activate'}
                                    </button>
                                    <button onclick="hideViewModal()" 
                                            class="flex-1 px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                                        Close
                                    </button>
                                </div>
                            </div>
                        `;
                    } else {
                        details.innerHTML = `
                            <div class="text-center py-8">
                                <i class="fas fa-exclamation-circle text-red-500 text-4xl mb-4"></i>
                                <p class="text-gray-600">${escapeHtml(data.error || 'Failed to load customer')}</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('customerDetails').innerHTML = `
                        <div class="text-center py-8">
                            <i class="fas fa-exclamation-circle text-red-500 text-4xl mb-4"></i>
                            <p class="text-gray-600">An error occurred</p>
                        </div>
                    `;
                });
        }

        function hideViewModal() {
            document.getElementById('viewModal').classList.add('hidden');
        }

        function toggleCustomerStatus(customerId, currentStatus) {
            const btn = event.target;
            const originalContent = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';
            
            fetch('<?= BASE_URL ?>/admin/customers?action=toggle_status', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ id: customerId })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    showToast(data.message || 'Status updated successfully', 'success');
                    hideViewModal();
                    loadCustomers();
                } else {
                    showToast(data.error || 'Failed to update status', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Failed to update customer status: ' + error.message, 'error');
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = originalContent;
            });
        }

        function exportCustomers() {
            window.location.href = '<?= BASE_URL ?>/admin/customers?action=export';
        }

        function showToast(message, type) {
            const toast = document.createElement('div');
            toast.className = 'fixed top-4 right-4 z-50 animate-slide-in';
            
            const bgColor = type === 'success' ? 'bg-green-500' : (type === 'error' ? 'bg-red-500' : 'bg-blue-500');
            const icon = type === 'success' ? 'fa-check-circle' : (type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle');
            
            toast.innerHTML = `
                <div class="${bgColor} text-white px-4 py-3 rounded-lg shadow-lg flex items-center">
                    <i class="fas ${icon} mr-3"></i>
                    <span class="flex-1">${message}</span>
                    <button onclick="this.parentElement.parentElement.remove()" class="ml-3 hover:opacity-80">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            document.body.appendChild(toast);
            
            setTimeout(function() {
                if (toast.parentElement) {
                    toast.remove();
                }
            }, 5000);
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

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.remove('-translate-x-full');
            document.getElementById('sidebarOverlay').classList.remove('hidden');
            setTimeout(function() {
                document.getElementById('sidebarOverlay').classList.remove('opacity-0');
            }, 10);
        });

        function closeMobileSidebar() {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebarOverlay').classList.add('opacity-0');
            setTimeout(function() {
                document.getElementById('sidebarOverlay').classList.add('hidden');
            }, 300);
        }
    </script>
</body>
</html>
