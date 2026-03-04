<?php
/**
 * Order Success Page
 * 
 * Professional order confirmation page with TailwindCSS design
 * Displays order details after successful checkout
 * Integrates with existing order system
 * 
 * @package RestaurantDelivery\views\user
 * @author RestaurantDelivery Team
 * @version 1.0.0
 */

// Include required files
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Helpers.php';
require_once __DIR__ . '/../../models/Order.php';
require_once __DIR__ . '/../../config/constants.php';

// Get flash message
$flash = Helpers::getFlashMessage();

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

// Get order details from URL parameter
$orderId = Security::sanitizeInput($_GET['order_id'] ?? null);
$orderNumber = Security::sanitizeInput($_GET['order_number'] ?? null);
$paymentId = Security::sanitizeInput($_GET['payment_id'] ?? null);

// Find order
$order = null;
if ($orderId) {
    $order = Order::findById($orderId);
} elseif ($orderNumber) {
    $order = Order::findByOrderNumber($orderNumber);
}

// Validate order belongs to current user
if (!$order || $order->getUserId() !== $userId) {
    header('Location: orders.php?error=Order not found');
    exit;
}

// Get order items
$orderItems = $order->getItems();

// Get success/error messages
$success = $_GET['success'] ?? null;
$error = $_GET['error'] ?? null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Order confirmation and details">
    <meta name="robots" content="noindex, nofollow">
    <title>Order Success - Restaurant Delivery</title>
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
        .success-bg {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        .success-animation {
            animation: success 0.6s ease-out;
        }
        @keyframes success {
            0% { transform: scale(0) rotate(0deg); opacity: 0; }
            50% { transform: scale(1.2) rotate(180deg); opacity: 1; }
            100% { transform: scale(1) rotate(360deg); opacity: 1; }
        }
        .pulse-animation {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        .confetti {
            position: absolute;
            width: 10px;
            height: 10px;
            background: linear-gradient(45deg, #ff6b6b, #4ecdc4, #45b7d1, #96ceb4);
            animation: confetti-fall 3s linear;
        }
        @keyframes confetti-fall {
            0% { transform: translateY(-100vh) rotate(0deg); opacity: 1; }
            100% { transform: translateY(100vh) rotate(720deg); opacity: 0; }
        }
        .order-timeline {
            position: relative;
        }
        .order-timeline::before {
            content: '';
            position: absolute;
            left: 20px;
            top: 0;
            bottom: 0;
            width: 2px;
            background-color: #e5e7eb;
        }
        .timeline-item {
            position: relative;
            padding-left: 50px;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background-color: #fff;
            border: 2px solid #10b981;
        }
        .timeline-item.completed::before {
            background-color: #10b981;
        }
        .timeline-item.current::before {
            background-color: #f59e0b;
            border-color: #f59e0b;
            animation: pulse 2s infinite;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    
    <!-- Background Pattern -->
    <div class="fixed inset-0 bg-gradient-to-br from-green-50 via-white to-blue-50 opacity-50 -z-10">
        <!-- Confetti Animation -->
        <div class="confetti" style="left: 10%; animation-delay: 0s;"></div>
        <div class="confetti" style="left: 30%; animation-delay: 0.3s;"></div>
        <div class="confetti" style="left: 50%; animation-delay: 0.6s;"></div>
        <div class="confetti" style="left: 70%; animation-delay: 0.9s;"></div>
        <div class="confetti" style="left: 90%; animation-delay: 1.2s;"></div>
    </div>
    
    <!-- Navigation -->
    <?php require_once __DIR__ . '/../layout/header.php'; ?>
    
    <!-- Main Content -->
    <main class="relative z-10 py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Success Header -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-24 h-24 bg-green-600 rounded-full mb-6 shadow-lg success-animation">
                    <i class="fas fa-check text-white text-4xl"></i>
                </div>
                <h1 class="text-4xl font-bold text-gray-900 mb-2">Order Placed Successfully!</h1>
                <p class="text-lg text-gray-600 mb-4">
                    Thank you for your order. We're preparing your delicious food!
                </p>
                <div class="inline-flex items-center bg-white rounded-lg shadow-lg px-6 py-3">
                    <span class="text-sm text-gray-600 mr-2">Order Number:</span>
                    <span class="text-lg font-bold text-gray-900">#<?= htmlspecialchars($order->getOrderNumber()) ?></span>
                </div>
            </div>

            <!-- Alert Messages -->
            <?php if ($flash && Helpers::hasFlashMessage()): ?>
                <?php $flashTypeClass = Helpers::getFlashTypeClass($flash['type']); ?>
                <?php $flashIcon = Helpers::getFlashIcon($flash['type']); ?>
                <div class="fixed top-20 right-4 z-50 animate-fade-in-down">
                    <div class="<?= $flashTypeClass ?> px-6 py-4 rounded-lg shadow-lg flex items-center max-w-md">
                        <i class="<?= $flashIcon ?> mr-3"></i>
                        <span><?= htmlspecialchars($flash['message']) ?></span>
                        <button onclick="this.parentElement.parentElement.remove()" class="ml-4 text-current opacity-70 hover:opacity-100">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            <?php endif; ?>
            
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

            <!-- Order Details Card -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden mb-8">
                <div class="bg-gradient-to-r from-green-600 to-blue-600 px-6 py-4 text-white">
                    <h2 class="text-xl font-semibold">Order Details</h2>
                </div>
                
                <div class="p-6">
                    <!-- Order Summary -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <h3 class="font-semibold text-gray-900 mb-3">Order Information</h3>
                            <div class="space-y-2">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Order Number</span>
                                    <span class="font-medium">#<?= htmlspecialchars($order->getOrderNumber()) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Order Date</span>
                                    <span class="font-medium"><?= date('F j, Y - g:i A', strtotime($order->getCreatedAt())) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Payment Method</span>
                                    <span class="font-medium"><?= htmlspecialchars($order->getPaymentMethod()) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Order Status</span>
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold uppercase
                                        <?php
                                        $statusColors = [
                                            ORDER_PENDING => 'bg-yellow-100 text-yellow-800',
                                            ORDER_CONFIRMED => 'bg-blue-100 text-blue-800',
                                            ORDER_PREPARING => 'bg-purple-100 text-purple-800',
                                            ORDER_READY => 'bg-green-100 text-green-800',
                                            ORDER_DELIVERED => 'bg-green-100 text-green-800',
                                            ORDER_CANCELLED => 'bg-red-100 text-red-800'
                                        ];
                                        $colorClass = $statusColors[$order->getOrderStatus()] ?? 'bg-gray-100 text-gray-800';
                                        echo $colorClass;
                                        ?>">
                                        <?= htmlspecialchars($order->getOrderStatus()) ?>
                                    </span>
                                </div>
                                <?php if ($order->getEstimatedDeliveryTime()): ?>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Est. Delivery</span>
                                        <span class="font-medium"><?= date('g:i A', strtotime($order->getEstimatedDeliveryTime())) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div>
                            <h3 class="font-semibold text-gray-900 mb-3">Payment Summary</h3>
                            <div class="space-y-2">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Subtotal</span>
                                    <span class="font-medium">₹<?= number_format($order->getSubtotal(), 2) ?></span>
                                </div>
                                <?php if ($order->getDeliveryFee() > 0): ?>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Delivery Fee</span>
                                        <span class="font-medium">₹<?= number_format($order->getDeliveryFee(), 2) ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if ($order->getTaxAmount() > 0): ?>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Tax</span>
                                        <span class="font-medium">₹<?= number_format($order->getTaxAmount(), 2) ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if ($order->getDiscountAmount() > 0): ?>
                                    <div class="flex justify-between text-green-600">
                                        <span>Discount</span>
                                        <span class="font-medium">-₹<?= number_format($order->getDiscountAmount(), 2) ?></span>
                                    </div>
                                <?php endif; ?>
                                <div class="border-t pt-2 flex justify-between">
                                    <span class="text-lg font-bold text-gray-900">Total</span>
                                    <span class="text-lg font-bold text-green-600">₹<?= number_format($order->getTotalAmount(), 2) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Items -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden mb-8">
                <div class="bg-gray-50 px-6 py-4 border-b">
                    <h2 class="text-xl font-semibold text-gray-900">Order Items</h2>
                </div>
                
                <div class="p-6">
                    <div class="space-y-4">
                        <?php foreach ($orderItems as $item): ?>
                            <div class="flex items-center justify-between bg-gray-50 p-4 rounded-lg">
                                <div class="flex items-center flex-1">
                                    <div class="w-16 h-16 bg-gray-200 rounded-lg mr-4 flex items-center justify-center">
                                        <?php 
                                        $itemImage = $item->getProductImage();
                                        if (!empty($itemImage)): ?>
                                            <img src="<?= htmlspecialchars(BASE_URL . '/public/' . ltrim($itemImage, '/')) ?>" 
                                                 alt="<?= htmlspecialchars($item->getProductName()) ?>"
                                                 class="w-full h-full object-cover rounded-lg">
                                        <?php else: ?>
                                            <i class="fas fa-utensils text-gray-400 text-xl"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-1">
                                        <h4 class="font-semibold text-gray-900"><?= htmlspecialchars($item->getProductName()) ?></h4>
                                        <p class="text-sm text-gray-600">
                                            Qty: <?= $item->getQuantity() ?> × ₹<?= number_format($item->getUnitPrice(), 2) ?>
                                        </p>
                                        <?php if (!empty($item->getCustomizations())): ?>
                                            <div class="text-xs text-gray-500 mt-1">
                                                <i class="fas fa-cog mr-1"></i>
                                                <?php
                                                $customizations = $item->getCustomizations();
                                                if (is_array($customizations)) {
                                                    $customNames = array_column($customizations, 'name');
                                                    echo htmlspecialchars(implode(', ', $customNames));
                                                }
                                                ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="text-lg font-semibold text-gray-900">
                                    ₹<?= number_format($item->calculateTotalPrice(), 2) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Order Status Timeline -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden mb-8">
                <div class="bg-gray-50 px-6 py-4 border-b">
                    <h2 class="text-xl font-semibold text-gray-900">Order Timeline</h2>
                </div>
                
                <div class="p-6">
                    <div class="order-timeline">
                        <?php
                        $timeline = [
                            ['status' => ORDER_PENDING, 'label' => 'Order Placed', 'time' => $order->getCreatedAt(), 'completed' => true],
                        ];
                        
                        if ($order->getOrderStatus() !== ORDER_PENDING) {
                            $timeline[] = ['status' => ORDER_CONFIRMED, 'label' => 'Order Confirmed', 'time' => '', 'completed' => true];
                        }
                        
                        if (in_array($order->getOrderStatus(), [ORDER_PREPARING, ORDER_READY, ORDER_DELIVERED])) {
                            $timeline[] = ['status' => ORDER_PREPARING, 'label' => 'Preparing Food', 'time' => '', 'completed' => in_array($order->getOrderStatus(), [ORDER_PREPARING, ORDER_READY, ORDER_DELIVERED])];
                        }
                        
                        if (in_array($order->getOrderStatus(), [ORDER_READY, ORDER_DELIVERED])) {
                            $timeline[] = ['status' => ORDER_READY, 'label' => 'Ready for Delivery', 'time' => '', 'completed' => $order->getOrderStatus() === ORDER_DELIVERED];
                        }
                        
                        if ($order->getOrderStatus() === ORDER_DELIVERED) {
                            $timeline[] = ['status' => ORDER_DELIVERED, 'label' => 'Delivered', 'time' => $order->getActualDeliveryTime(), 'completed' => true];
                        }
                        
                        foreach ($timeline as $index => $step):
                        ?>
                            <div class="timeline-item <?= $step['completed'] ? 'completed' : '' ?> <?= $step['status'] === $order->getOrderStatus() ? 'current' : '' ?>">
                                <div class="flex items-center">
                                    <div>
                                        <h4 class="font-semibold text-gray-900"><?= $step['label'] ?></h4>
                                        <?php if (!empty($step['time'])): ?>
                                            <p class="text-sm text-gray-600"><?= date('F j, Y - g:i A', strtotime($step['time'])) ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row gap-4 justify-center mb-8">
                <button onclick="trackOrder()" 
                        class="flex items-center justify-center bg-blue-600 text-white px-8 py-3 rounded-lg font-semibold hover:bg-blue-700 transition-colors duration-200 transform hover:scale-105">
                    <i class="fas fa-map-marker-alt mr-3"></i>
                    Track Order
                </button>
                
                <a href="menu" 
                   class="flex items-center justify-center bg-custom-color-2 text-white px-8 py-3 rounded-lg font-semibold hover:bg-orange-700 transition-colors duration-200 transform hover:scale-105">
                    <i class="fas fa-plus-circle mr-3"></i>
                    Order More Food
                </a>
            </div>

            <!-- Contact Support -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 text-center">
                <h3 class="text-lg font-semibold text-blue-900 mb-2">Need Help?</h3>
                <p class="text-blue-700 mb-4">
                    Our customer support team is here to help you with any questions about your order.
                </p>
                <div class="flex justify-center gap-4">
                    <button onclick="callSupport()" 
                            class="flex items-center bg-blue-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors duration-200">
                        <i class="fas fa-phone mr-2"></i>
                        Call Support
                    </button>
                    <button onclick="emailSupport()" 
                            class="flex items-center bg-blue-100 text-blue-700 px-6 py-2 rounded-lg font-medium hover:bg-blue-200 transition-colors duration-200">
                        <i class="fas fa-envelope mr-2"></i>
                        Email Support
                    </button>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Track order
        function trackOrder() {
            // Open tracking in a new tab or modal
            alert('Order tracking feature coming soon! You can call our support team for real-time tracking.');
        }

        // Download invoice
        function downloadInvoice() {
            window.open(`api/invoice.php?order_id=<?= $order->getId() ?>`, '_blank');
        }

        // Call support
        function callSupport() {
            window.location.href = 'tel:+919876543210';
        }

        // Email support
        function emailSupport() {
            window.location.href = 'mailto:support@restaurantdelivery.com?subject=Order%20<?= urlencode($order->getOrderNumber()) ?>%20Help';
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Stop confetti animation after 3 seconds
            setTimeout(() => {
                document.querySelectorAll('.confetti').forEach(el => el.remove());
            }, 3000);
            
            // Add keyboard shortcuts
            document.addEventListener('keydown', function(e) {
                if (e.key === 't' && e.ctrlKey) {
                    e.preventDefault();
                    trackOrder();
                } else if (e.key === 'd' && e.ctrlKey) {
                    e.preventDefault();
                    downloadInvoice();
                }
            });
        });
    </script>
</body>
</html>