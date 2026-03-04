<?php
/**
 * User Orders Page
 * 
 * Professional orders listing page with TailwindCSS design
 * Displays user's order history with filtering and pagination
 * Integrates with existing order management system
 * 
 * @package RestaurantDelivery\views\user
 * @author RestaurantDelivery Team
 * @version 1.0.0
 */

// Include required files
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../config/Security.php';
require_once __DIR__ . '/../../models/Order.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../core/Helpers.php';

// Initialize auth
$auth = new Auth();

// Redirect if not logged in
if (!$auth->isLoggedIn()) {
    header('Location: ' . BASE_URL . '/login');
    exit;
}

// Get current user
$currentUser = $auth->getCurrentUser();
$userId = $currentUser['id'];

// Get pagination and filter parameters
$page = (int)($_GET['page'] ?? 1);
$limit = 10;
$statusFilter = Security::sanitizeInput($_GET['status'] ?? '');
$offset = ($page - 1) * $limit;

// Get user's orders
$orders = Order::findByUser($userId, $limit);

// Apply status filter if set
if (!empty($statusFilter)) {
    $orders = array_filter($orders, function($order) use ($statusFilter) {
        return $order->getOrderStatus() === $statusFilter;
    });
}

// Calculate pagination
$totalOrders = count($orders);
$totalPages = ceil($totalOrders / $limit);

// Get messages from session flash first
$flash = Helpers::getFlashMessage();
if ($flash) {
    $error = $flash['type'] === FLASH_ERROR ? $flash['message'] : null;
    $success = $flash['type'] === FLASH_SUCCESS ? $flash['message'] : null;
} else {
    // Get messages from URL as fallback
    $error = $_GET['error'] ?? null;
    $success = $_GET['success'] ?? null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="View your order history and track current orders">
    <meta name="robots" content="noindex, nofollow">
    <title>My Orders - Restaurant Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .orders-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .status-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }
        .status-pending { background-color: #f59e0b; color: white; }
        .status-confirmed { background-color: #3b82f6; color: white; }
        .status-preparing { background-color: #8b5cf6; color: white; }
        .status-ready { background-color: #06b6d4; color: white; }
        .status-delivered { background-color: #10b981; color: white; }
        .status-cancelled { background-color: #ef4444; color: white; }
        .status-refunded { background-color: #6b7280; color: white; }
        .order-card {
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        .order-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
            border-color: #f97316;
        }
        .filter-btn {
            transition: all 0.2s ease;
        }
        .filter-btn:hover {
            transform: translateY(-1px);
        }
        .filter-btn.active {
            background-color: #f97316;
            color: white;
            border-color: #f97316;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    
    <!-- Background Pattern -->
    <div class="fixed inset-0 bg-gradient-to-br from-custom-color-4 via-white to-purple-50 opacity-50 -z-10"></div>
    
    <!-- Navigation -->
    <?php require_once __DIR__ . '/../layout/header.php'; ?>
    
    <!-- Main Content -->
    <main class="relative z-10 py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Page Header -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-20 h-20 bg-custom-color-2 rounded-full mb-4 shadow-lg">
                    <i class="fas fa-receipt text-white text-3xl"></i>
                </div>
                <h1 class="text-3xl font-bold text-gray-900 mb-2">My Orders</h1>
                <p class="text-gray-600">
                    Track and manage your food orders
                </p>
            </div>

            <!-- Alert Messages -->
            <?php if ($success): ?>
                <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-lg">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-circle text-green-500"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-green-700">
                                <?= htmlspecialchars($success) ?>
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-lg">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-circle text-red-500"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-red-700">
                                <?= htmlspecialchars($error) ?>
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Status Filter -->
            <div class="bg-white rounded-lg shadow-md p-4 mb-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Filter Orders</h3>
                <div class="flex flex-wrap gap-2">
                    <button onclick="filterOrders('')" 
                            class="filter-btn px-4 py-2 rounded-full border-2 border-gray-300 text-sm font-medium hover:border-orange-400 <?= empty($statusFilter) ? 'active' : '' ?>">
                        All Orders
                    </button>
                    <?php
                    $orderStatuses = [
                        ORDER_PENDING => 'Pending',
                        ORDER_CONFIRMED => 'Confirmed', 
                        ORDER_PREPARING => 'Preparing',
                        ORDER_READY => 'Ready',
                        ORDER_DELIVERED => 'Delivered',
                        ORDER_CANCELLED => 'Cancelled',
                        ORDER_REFUNDED => 'Refunded'
                    ];
                    foreach ($orderStatuses as $status => $label):
                    ?>
                        <button onclick="filterOrders('<?= $status ?>')" 
                                class="filter-btn px-4 py-2 rounded-full border-2 border-gray-300 text-sm font-medium hover:border-orange-400 <?= $statusFilter === $status ? 'active' : '' ?>">
                            <?= $label ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if (empty($orders)): ?>
                <!-- Empty Orders State -->
                <div class="text-center py-16">
                    <div class="inline-flex items-center justify-center w-32 h-32 bg-gray-200 rounded-full mb-6">
                        <i class="fas fa-receipt text-gray-400 text-5xl"></i>
                    </div>
                    <h2 class="text-2xl font-semibold text-gray-700 mb-3">No orders yet</h2>
                    <p class="text-gray-500 mb-8 max-w-md mx-auto">
                        <?php if (empty($statusFilter)): ?>
                            Looks like you haven't placed any orders yet. Let's change that!
                        <?php else: ?>
                            No orders found with the selected filter.
                        <?php endif; ?>
                    </p>
                    <a href="<?= BASE_URL ?>/menu" class="inline-flex items-center bg-custom-color-2 text-white px-8 py-3 rounded-lg font-semibold hover:bg-orange-700 transition-colors duration-200 transform hover:scale-105">
                        <i class="fas fa-utensils mr-3"></i>
                        Browse Menu
                    </a>
                    <?php if (!empty($statusFilter)): ?>
                        <button onclick="filterOrders('')" 
                                class="ml-4 inline-flex items-center bg-gray-200 text-gray-700 px-8 py-3 rounded-lg font-medium hover:bg-gray-300 transition-colors duration-200">
                            <i class="fas fa-times mr-3"></i>
                            Clear Filter
                        </button>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <!-- Orders List -->
                <div class="space-y-6">
                    <?php foreach ($orders as $order): ?>
                        <div class="order-card bg-white rounded-xl shadow-lg overflow-hidden">
                            <div class="bg-gray-50 px-6 py-4 border-b">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h3 class="text-lg font-semibold text-gray-900">
                                            Order #<?= htmlspecialchars($order->getOrderNumber()) ?>
                                        </h3>
                                        <p class="text-sm text-gray-600 mt-1">
                                            <?= date('F j, Y - g:i A', strtotime($order->getCreatedAt())) ?>
                                        </p>
                                    </div>
                                    <div class="text-right">
                                        <span class="status-badge status-<?= $order->getOrderStatus() ?>">
                                            <?php
                                            $statusLabels = [
                                                ORDER_PENDING => 'Pending',
                                                ORDER_CONFIRMED => 'Confirmed',
                                                ORDER_PREPARING => 'Preparing', 
                                                ORDER_READY => 'Ready',
                                                ORDER_DELIVERED => 'Delivered',
                                                ORDER_CANCELLED => 'Cancelled',
                                                ORDER_REFUNDED => 'Refunded'
                                            ];
                                            echo $statusLabels[$order->getOrderStatus()] ?? $order->getOrderStatus();
                                            ?>
                                        </span>
                                        <div class="text-2xl font-bold text-gray-900 mt-2">
                                            ₹<?= number_format($order->getTotalAmount(), 2) ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="p-6">
                                <!-- Order Items Preview -->
                                <div class="mb-4">
                                    <h4 class="font-semibold text-gray-900 mb-3">Order Items</h4>
                                    <div class="space-y-2">
                                        <?php
                                        $items = $order->getItems();
                                        $displayItems = array_slice($items, 0, 3); // Show first 3 items
                                        foreach ($displayItems as $item):
                                        ?>
                                            <div class="flex items-center justify-between bg-gray-50 p-3 rounded-lg">
                                                <div class="flex items-center flex-1">
                                                    <div class="w-12 h-12 bg-gray-200 rounded-lg mr-3 flex items-center justify-center">
                                                        <?php if (!empty($item->getProductImage())): ?>
                                                            <img src="<?= htmlspecialchars($item->getProductImage()) ?>" 
                                                                 alt="<?= htmlspecialchars($item->getProductName()) ?>"
                                                                 class="w-full h-full object-cover rounded-lg">
                                                        <?php else: ?>
                                                            <i class="fas fa-utensils text-gray-400 text-xl"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div>
                                                        <p class="font-medium text-gray-900"><?= htmlspecialchars($item->getProductName()) ?></p>
                                                        <p class="text-sm text-gray-600">
                                                            Qty: <?= $item->getQuantity() ?> × ₹<?= number_format($item->getUnitPrice(), 2) ?>
                                                        </p>
                                                    </div>
                                                </div>
                                                <div class="text-lg font-semibold text-gray-900">
                                                    ₹<?= number_format($item->getTotalPrice(), 2) ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                        
                                        <?php if (count($items) > 3): ?>
                                            <div class="text-center text-sm text-gray-600 mt-2">
                                                ... and <?= count($items) - 3 ?> more items
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Order Actions -->
                                <div class="flex justify-between items-center pt-4 border-t">
                                    <div class="flex gap-3">
                                        <button onclick="viewOrderDetails(<?= $order->getId() ?>)" 
                                                class="bg-blue-50 text-blue-600 px-4 py-2 rounded-lg font-medium hover:bg-blue-100 transition-colors duration-200">
                                            <i class="fas fa-eye mr-2"></i>
                                            View Details
                                        </button>
                                        
                                        <?php if ($order->getOrderStatus() === ORDER_DELIVERED): ?>
                                            <button onclick="reorderItems(<?= $order->getId() ?>)" 
                                                    class="bg-green-50 text-green-600 px-4 py-2 rounded-lg font-medium hover:bg-green-100 transition-colors duration-200">
                                                <i class="fas fa-redo mr-2"></i>
                                                Reorder
                                            </button>
                                        <?php endif; ?>
                                        
                                        <?php if (in_array($order->getOrderStatus(), [ORDER_PENDING, ORDER_CONFIRMED])): ?>
                                            <button onclick="cancelOrder(<?= $order->getId() ?>, '<?= htmlspecialchars($order->getOrderNumber()) ?>')" 
                                                    class="bg-red-50 text-red-600 px-4 py-2 rounded-lg font-medium hover:bg-red-100 transition-colors duration-200">
                                                <i class="fas fa-times-circle mr-2"></i>
                                                Cancel Order
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="text-right">
                                        <span class="text-sm text-gray-600">Payment: <?= $order->getPaymentMethod() ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="flex justify-center items-center space-x-2 mt-8">
                        <?php if ($page > 1): ?>
                            <button onclick="loadPage(<?= $page - 1 ?>)" 
                                    class="px-4 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors duration-200">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                        <?php endif; ?>
                        
                        <div class="flex space-x-1">
                            <?php
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            for ($i = $startPage; $i <= $endPage; $i++):
                            ?>
                                <button onclick="loadPage(<?= $i ?>)" 
                                        class="px-4 py-2 rounded-lg transition-colors duration-200 <?= $i === $page ? 'bg-custom-color-2 text-white' : 'bg-white border border-gray-300 hover:bg-gray-50' ?>">
                                    <?= $i ?>
                                </button>
                            <?php endfor; ?>
                        </div>
                        
                        <?php if ($page < $totalPages): ?>
                            <button onclick="loadPage(<?= $page + 1 ?>)" 
                                    class="px-4 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors duration-200">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>

    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
        <div class="bg-white rounded-lg p-6 flex flex-col items-center">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-custom-color-2 mb-4"></div>
            <p class="text-gray-700">Processing...</p>
        </div>
    </div>

    <!-- Order Details Modal -->
    <div id="orderDetailsModal" class="fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black bg-opacity-50" onclick="closeOrderDetails()"></div>
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto relative">
                <div class="sticky top-0 bg-white border-b p-4 flex justify-between items-center">
                    <h3 class="text-lg font-semibold text-gray-900">Order Details</h3>
                    <button onclick="closeOrderDetails()" 
                            class="text-gray-400 hover:text-gray-600 transition-colors duration-200">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                <div id="orderDetailsContent" class="p-6">
                    <!-- Order details will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Load main.js for common functions -->
    <script src="<?= BASE_URL ?>/public/js/main.js"></script>
</body>
</html>