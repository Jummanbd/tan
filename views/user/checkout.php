<?php
/**
 * New Checkout Page
 * 
 * Professional checkout page with enhanced UX/UI
 * Multi-step checkout with order type, address, payment selection
 * 
 * @package RestaurantDelivery\views\user
 * @version 1.0.0
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../config/Security.php';
require_once __DIR__ . '/../../models/Cart.php';
require_once __DIR__ . '/../../models/Order.php';
require_once __DIR__ . '/../../models/UserAddress.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../core/Helpers.php';

Session::init();

$auth = new Auth();

if (!$auth->isLoggedIn()) {
    header('Location: ' . BASE_URL . '/login');
    exit;
}

$currentUser = $auth->getCurrentUser();
$userId = $currentUser['id'];
$csrfToken = $auth->generateCsrfToken();

$cartSummary = Cart::getCartSummary($userId);
$cartItems = Cart::findByUser($userId);

if (empty($cartItems)) {
    header('Location: ' . BASE_URL . '/cart?error=Your cart is empty');
    exit;
}

$menuItems = [];
foreach ($cartItems as $item) {
    $product = $item->getProduct();
    if ($product) {
        $menuItems[] = [
            'id' => $item->getId(),
            'item_id' => $item->getItemId(),
            'quantity' => $item->getQuantity(),
            'price' => $product->getPrice(),
            'name' => $product->getName(),
            'image_url' => $product->getImageUrl()
        ];
    }
}

if (empty($menuItems)) {
    header('Location: ' . BASE_URL . '/cart?error=Your cart is empty');
    exit;
}

$subtotal = $cartSummary['subtotal'] ?? 0;
$itemCount = $cartSummary['item_count'] ?? 0;
$totalQuantity = $cartSummary['total_quantity'] ?? 0;

// Total is just subtotal (no delivery fee or tax)
$totalAmount = $subtotal;

$addresses = UserAddress::findByUser($userId);
$defaultAddress = UserAddress::findDefault($userId);

$flash = Helpers::getFlashMessage();
$error = ($flash && $flash['type'] === FLASH_ERROR) ? $flash['message'] : ($_GET['error'] ?? null);
$success = ($flash && $flash['type'] === FLASH_SUCCESS) ? $flash['message'] : ($_GET['success'] ?? null);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Complete your order with secure checkout">
    <title>Checkout - Restaurant Delivery</title>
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
        .checkout-gradient { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .fade-in { animation: fadeIn 0.4s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
        .slide-up { animation: slideUp 0.4s ease-out; }
        @keyframes slideUp { from { transform: translateY(30px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .pulse-btn { animation: pulseBorder 2s infinite; }
        @keyframes pulseBorder { 0% { box-shadow: 0 0 0 0 rgba(56, 100, 36, 0.5); } 70% { box-shadow: 0 0 0 12px rgba(56, 100, 36, 0); } 100% { box-shadow: 0 0 0 0 rgba(56, 100, 36, 0); } }
        .step-circle { transition: all 0.3s ease; }
        .step-circle.active { background: linear-gradient(135deg, #386424, #235402); transform: scale(1.15); }
        .step-circle.completed { background: linear-gradient(135deg, #10b981, #059669); }
        .order-type-card { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .order-type-card:hover { transform: translateY(-4px) scale(1.02); box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.15); }
        .order-type-card.selected { border-color: #f97316; background: linear-gradient(135deg, #fff7ed, #ffedd5); box-shadow: 0 10px 30px -5px rgba(249, 115, 22, 0.3); }
        .order-type-card.selected::after { content: '✓'; position: absolute; top: 8px; right: 8px; width: 20px; height: 20px; background: #f97316; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: bold; animation: scaleIn 0.3s ease; }
        @keyframes scaleIn { from { transform: scale(0); } to { transform: scale(1); } }
        .address-card { transition: all 0.3s ease; }
        .address-card:hover { transform: translateY(-3px); box-shadow: 0 15px 35px -10px rgba(0, 0, 0, 0.12); }
        .address-card.selected { border-color: #f97316; background: linear-gradient(135deg, #fff7ed, #ffedd5); box-shadow: 0 10px 25px -5px rgba(249, 115, 22, 0.25); }
        .payment-card { transition: all 0.3s ease; }
        .payment-card:hover { transform: translateY(-3px); box-shadow: 0 15px 35px -10px rgba(0, 0, 0, 0.12); }
        .payment-card.selected { border-color: #f97316; background: linear-gradient(135deg, #fff7ed, #ffedd5); box-shadow: 0 10px 25px -5px rgba(249, 115, 22, 0.25); }
        .radio-indicator { transition: all 0.2s ease; }
        .radio-indicator.selected { background-color: #f97316; border-color: #f97316; }
        .radio-indicator.selected::after { content: '✓'; color: white; font-size: 10px; display: flex; align-items: center; justify-content: center; }
        .glass-effect { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); }
        .item-card { transition: all 0.3s ease; }
        .item-card:hover { background: #f9fafb; }
        .price-shimmer { background: linear-gradient(90deg, #f97316, #fb923c, #f97316); background-size: 200% 100%; animation: shimmer 2s infinite; }
        @keyframes shimmer { 0% { background-position: -200% 0; } 100% { background-position: 200% 0; } }
        @media (max-width: 768px) {
            .grid-cols-1.md\:grid-cols-3 { grid-template-columns: 1fr; }
            .p-6 { padding: 1rem; }
            .step-indicator { display: none; }
            .checkout-mobile-fix { flex-direction: column; }
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="fixed inset-0 bg-gradient-to-br from-custom-color-4 via-white to-purple-50 opacity-60 -z-10"></div>
    <div class="fixed top-0 left-0 w-full h-2 bg-gradient-to-r from-custom-color-1 via-purple-500 to-blue-500"></div>
    
    <?php require_once __DIR__ . '/../layout/header.php'; ?>
    
    <main class="relative z-10 py-8 pb-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-10">
                <div class="inline-flex items-center justify-center w-24 h-24 bg-gradient-to-br from-custom-color-1 to-red-600 rounded-2xl mb-5 shadow-2xl transform hover:scale-110 transition-transform duration-300">
                    <i class="fas fa-credit-card text-white text-4xl"></i>
                </div>
                <h1 class="text-4xl font-extrabold text-gray-900 mb-3 tracking-tight">Checkout</h1>
                <p class="text-lg text-gray-600 max-w-xl mx-auto">Complete your order in just a few simple steps</p>
            </div>

            <div class="step-indicator flex items-center justify-center mb-10">
                <div class="flex items-center">
                    <div class="step-circle w-10 h-10 rounded-full bg-gradient-to-br from-custom-color-1 to-red-600 text-white flex items-center justify-center font-bold shadow-lg" id="step1">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="w-16 h-1 bg-gradient-to-r from-custom-color-1 to-purple-500 mx-2"></div>
                    <div class="step-circle w-10 h-10 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center font-bold" id="step2">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div class="w-16 h-1 bg-gray-300 mx-2"></div>
                    <div class="step-circle w-10 h-10 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center font-bold" id="step3">
                        <i class="fas fa-credit-card"></i>
                    </div>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="bg-green-50 border-l-4 border-green-500 p-5 mb-6 rounded-r-xl slide-up shadow-lg">
                    <div class="flex items-center">
                        <div class="flex-shrink-0"><i class="fas fa-check-circle text-green-500 text-xl"></i></div>
                        <div class="ml-4"><p class="text-green-800 font-medium"><?= htmlspecialchars($success) ?></p></div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-50 border-l-4 border-red-500 p-5 mb-6 rounded-r-xl slide-up shadow-lg">
                    <div class="flex items-center">
                        <div class="flex-shrink-0"><i class="fas fa-exclamation-circle text-red-500 text-xl"></i></div>
                        <div class="ml-4"><p class="text-red-800 font-medium"><?= htmlspecialchars($error) ?></p></div>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" id="checkoutForm" action="<?= BASE_URL ?>/process_checkout">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <div class="lg:col-span-2 space-y-6">
                        <div class="bg-white rounded-2xl shadow-xl overflow-hidden border border-gray-100">
                            <div class="bg-gradient-to-r from-violet-600 via-purple-600 to-indigo-600 px-7 py-5 text-white">
                                <h2 class="text-xl font-bold flex items-center">
                                    <i class="fas fa-shopping-bag mr-3"></i>
                                    Choose Your Order Type
                                </h2>
                                <p class="text-purple-100 text-sm mt-1">Select how you'd like to receive your order</p>
                            </div>
                            <div class="p-6">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                                    <div class="order-type-card relative bg-gray-50 border-2 border-gray-200 rounded-2xl p-5 cursor-pointer"
                                         onclick="selectOrderType('delivery')" id="deliveryOption">
                                        <div class="text-center">
                                            <div class="w-16 h-16 bg-gradient-to-br from-custom-color-5 to-orange-200 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-inner">
                                                <i class="fas fa-truck text-2xl text-custom-color-2"></i>
                                            </div>
                                            <h4 class="font-bold text-gray-900 text-lg mb-2">Delivery</h4>
                                            <p class="text-sm text-gray-600 mb-3">Delivered to your doorstep</p>
                                            <div class="inline-flex items-center px-3 py-1 bg-custom-color-5 text-custom-color-3 rounded-full text-xs font-medium">
                                                <i class="fas fa-clock mr-1"></i> 30-45 mins
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="order-type-card relative bg-gray-50 border-2 border-gray-200 rounded-2xl p-5 cursor-pointer"
                                         onclick="selectOrderType('pickup')" id="pickupOption">
                                        <div class="text-center">
                                            <div class="w-16 h-16 bg-gradient-to-br from-green-100 to-green-200 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-inner">
                                                <i class="fas fa-store text-2xl text-green-600"></i>
                                            </div>
                                            <h4 class="font-bold text-gray-900 text-lg mb-2">Pickup</h4>
                                            <p class="text-sm text-gray-600 mb-3">Ready when you arrive</p>
                                            <div class="inline-flex items-center px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs font-medium">
                                                <i class="fas fa-clock mr-1"></i> 15-20 mins
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="order-type-card relative bg-gray-50 border-2 border-gray-200 rounded-2xl p-5 cursor-pointer"
                                         onclick="selectOrderType('dine_in')" id="dineInOption">
                                        <div class="text-center">
                                            <div class="w-16 h-16 bg-gradient-to-br from-blue-100 to-blue-200 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-inner">
                                                <i class="fas fa-utensils text-2xl text-blue-600"></i>
                                            </div>
                                            <h4 class="font-bold text-gray-900 text-lg mb-2">Dine In</h4>
                                            <p class="text-sm text-gray-600 mb-3">Enjoy at our restaurant</p>
                                            <div class="inline-flex items-center px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-xs font-medium">
                                                <i class="fas fa-clock mr-1"></i> Immediate
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" name="order_type" id="selectedOrderType" value="delivery" required>
                            </div>
                        </div>
                        
                        <div id="pickupDetailsSection" class="bg-white rounded-2xl shadow-xl overflow-hidden border border-gray-100 hidden fade-in">
                            <div class="bg-gradient-to-r from-green-600 to-teal-600 px-7 py-5 text-white">
                                <h2 class="text-xl font-bold flex items-center">
                                    <i class="fas fa-store mr-3"></i>
                                    Pickup Information
                                </h2>
                                <p class="text-green-100 text-sm mt-1">Your order will be ready for pickup</p>
                            </div>
                            <div class="p-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
                                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-200">
                                        <h4 class="font-bold text-gray-900 mb-3 flex items-center">
                                            <i class="fas fa-map-marker-alt text-green-600 mr-2"></i>
                                            Restaurant Location
                                        </h4>
                                        <div class="space-y-1">
                                            <p class="font-semibold text-gray-800">Restaurant Name</p>
                                            <p class="text-sm text-gray-600">123 Main Street, Downtown</p>
                                            <p class="text-sm text-gray-600">City, State 12345</p>
                                        </div>
                                    </div>
                                    <div class="bg-gradient-to-br from-green-50 to-emerald-50 rounded-xl p-4 border-2 border-green-200">
                                        <h4 class="font-bold text-gray-900 mb-3 flex items-center">
                                            <i class="fas fa-clock text-green-600 mr-2"></i>
                                            Estimated Pickup Time
                                        </h4>
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <p class="font-bold text-green-700 text-lg">Ready in 15-20 mins</p>
                                                <p class="text-sm text-gray-600">We'll notify you when ready</p>
                                            </div>
                                            <div class="text-3xl font-bold text-green-600" id="pickupTime"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="bg-blue-50 rounded-xl p-4 mb-5">
                                    <h4 class="font-bold text-gray-900 mb-3 flex items-center">
                                        <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                                        Pickup Instructions
                                    </h4>
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-sm text-gray-700">
                                        <div class="flex items-center"><span class="w-6 h-6 bg-blue-600 text-white rounded-full flex items-center justify-center text-xs font-bold mr-2">1</span> SMS notification</div>
                                        <div class="flex items-center"><span class="w-6 h-6 bg-blue-600 text-white rounded-full flex items-center justify-center text-xs font-bold mr-2">2</span> Show order ID</div>
                                        <div class="flex items-center"><span class="w-6 h-6 bg-blue-600 text-white rounded-full flex items-center justify-center text-xs font-bold mr-2">3</span> Collect order</div>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label for="pickup_contact_name" class="block text-sm font-semibold text-gray-700 mb-2">
                                            Contact Name <span class="text-red-500">*</span>
                                        </label>
                                        <input type="text" name="pickup_contact_name" id="pickup_contact_name"
                                               value="<?= htmlspecialchars($currentUser['name'] ?? '') ?>"
                                               class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all"
                                               placeholder="Your full name">
                                    </div>
                                    <div>
                                        <label for="pickup_contact_phone" class="block text-sm font-semibold text-gray-700 mb-2">
                                            Contact Phone <span class="text-red-500">*</span>
                                        </label>
                                        <input type="tel" name="pickup_contact_phone" id="pickup_contact_phone"
                                               value="<?= htmlspecialchars($currentUser['phone'] ?? '') ?>"
                                               class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all"
                                               placeholder="Your phone number">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div id="deliveryAddressSection" class="bg-white rounded-2xl shadow-xl overflow-hidden border border-gray-100">
                            <div class="bg-gradient-to-r from-custom-color-1 via-red-500 to-pink-500 px-7 py-5 text-white">
                                <h2 class="text-xl font-bold flex items-center">
                                    <i class="fas fa-map-marker-alt mr-3"></i>
                                    Delivery Address
                                </h2>
                            </div>
                            <div class="p-6">
                                <!-- Minimum Delivery Notice -->
                                <div id="deliveryMinNotice" class="hidden bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-5">
                                    <div class="flex items-start">
                                        <i class="fas fa-exclamation-triangle text-yellow-600 mt-0.5 mr-3 text-lg"></i>
                                        <div>
                                            <p class="text-sm text-yellow-800 font-semibold">
                                                Minimum order amount for delivery is ₹50
                                            </p>
                                            <p class="text-xs text-yellow-700 mt-1">
                                                Your order total is ₹<?= number_format($subtotal, 2) ?>. Please add more items or switch to pickup.
                                            </p>
                                            <button type="button" onclick="selectOrderType('pickup')" 
                                                    class="mt-2 text-xs bg-yellow-200 hover:bg-yellow-300 text-yellow-800 px-3 py-1.5 rounded-lg font-medium transition-colors">
                                                <i class="fas fa-store mr-1"></i> Switch to Pickup
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php if (!empty($addresses)): ?>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
                                        <?php foreach ($addresses as $address): ?>
                                            <div class="address-card relative bg-gray-50 rounded-xl p-4 cursor-pointer border-2 border-gray-200 <?= $address->getIsDefault() ? 'selected' : '' ?>"
                                                 onclick="selectAddress(<?= $address->getId() ?>)">
                                                <div class="flex items-start">
                                                    <div class="radio-indicator w-5 h-5 rounded-full border-2 border-gray-300 mr-3 flex items-center justify-center <?= $address->getIsDefault() ? 'selected' : '' ?>">
                                                    </div>
                                                    <div class="flex-1">
                                                        <div class="flex items-center mb-2">
                                                            <h4 class="font-bold text-gray-900 capitalize"><?= htmlspecialchars($address->getAddressType()) ?></h4>
                                                            <?php if ($address->getIsDefault()): ?>
                                                                <span class="ml-2 text-xs bg-custom-color-5 text-custom-color-3 px-2 py-1 rounded-full font-medium">Default</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="text-sm text-gray-600 space-y-1">
                                                            <p><?= htmlspecialchars($address->getAddressLine1()) ?></p>
                                                            <?php if ($address->getAddressLine2()): ?>
                                                                <p><?= htmlspecialchars($address->getAddressLine2()) ?></p>
                                                            <?php endif; ?>
                                                            <p><?= htmlspecialchars($address->getCity()) ?>, <?= htmlspecialchars($address->getState()) ?> <?= htmlspecialchars($address->getPostalCode()) ?></p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <button type="button" onclick="showCheckoutAddressModal()" 
                                            class="bg-gradient-to-r from-custom-color-1 to-red-500 text-white px-5 py-3 rounded-xl font-semibold hover:from-custom-color-2 hover:to-red-600 transition-all shadow-lg hover:shadow-xl">
                                        <i class="fas fa-plus mr-2"></i>
                                        Add New Address
                                    </button>
                                <?php else: ?>
                                    <div class="text-center py-10">
                                        <div class="inline-flex items-center justify-center w-20 h-20 bg-gray-100 rounded-full mb-4">
                                            <i class="fas fa-map-marker-alt text-gray-400 text-3xl"></i>
                                        </div>
                                        <h3 class="text-xl font-bold text-gray-700 mb-2">No address found</h3>
                                        <p class="text-gray-500 mb-5">Add a delivery address to proceed</p>
                                        <button type="button" onclick="showCheckoutAddressModal()" 
                                                class="bg-gradient-to-r from-custom-color-1 to-red-500 text-white px-6 py-3 rounded-xl font-semibold hover:from-custom-color-2 hover:to-red-600 transition-all shadow-lg">
                                            <i class="fas fa-plus mr-2"></i>
                                            Add Address
                                        </button>
                                    </div>
                                <?php endif; ?>
                                <input type="hidden" name="delivery_address_id" id="selectedAddressId" value="<?= $defaultAddress ? $defaultAddress->getId() : '' ?>" required>
                            </div>
                        </div>
                        
                        <div class="bg-white rounded-2xl shadow-xl overflow-hidden border border-gray-100">
                            <div class="bg-gradient-to-r from-emerald-600 to-teal-600 px-7 py-5 text-white">
                                <h2 class="text-xl font-bold flex items-center">
                                    <i class="fas fa-credit-card mr-3"></i>
                                    Payment Method
                                </h2>
                            </div>
                            <div class="p-6">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="payment-card relative bg-gray-50 rounded-xl p-5 cursor-pointer border-2 border-gray-200 selected"
                                         onclick="selectPayment('<?= PAYMENT_COD ?>')" id="codPayment">
                                        <div class="text-center">
                                            <div class="w-14 h-14 bg-gradient-to-br from-green-100 to-green-200 rounded-xl flex items-center justify-center mx-auto mb-3">
                                                <i class="fas fa-money-bill-wave text-2xl text-green-600"></i>
                                            </div>
                                            <h4 class="font-bold text-gray-900">Cash on Delivery</h4>
                                            <p class="text-xs text-gray-500 mt-1">Pay when delivered</p>
                                        </div>
                                    </div>
                                    
                                    <div class="payment-card relative bg-gray-50 rounded-xl p-5 cursor-pointer border-2 border-gray-200 opacity-40"
                                         onclick="showComingSoon('Card Payment')">
                                        <div class="text-center">
                                            <div class="w-14 h-14 bg-gradient-to-br from-blue-100 to-blue-200 rounded-xl flex items-center justify-center mx-auto mb-3">
                                                <i class="fas fa-credit-card text-2xl text-blue-600"></i>
                                            </div>
                                            <h4 class="font-bold text-gray-900">Credit/Debit Card</h4>
                                            <span class="inline-block mt-2 text-xs bg-yellow-100 text-yellow-800 px-3 py-1 rounded-full font-medium">Coming Soon</span>
                                        </div>
                                    </div>
                                    
                                    <div class="payment-card relative bg-gray-50 rounded-xl p-5 cursor-pointer border-2 border-gray-200 opacity-40"
                                         onclick="showComingSoon('UPI Payment')">
                                        <div class="text-center">
                                            <div class="w-14 h-14 bg-gradient-to-br from-purple-100 to-purple-200 rounded-xl flex items-center justify-center mx-auto mb-3">
                                                <i class="fas fa-mobile-alt text-2xl text-purple-600"></i>
                                            </div>
                                            <h4 class="font-bold text-gray-900">UPI</h4>
                                            <span class="inline-block mt-2 text-xs bg-yellow-100 text-yellow-800 px-3 py-1 rounded-full font-medium">Coming Soon</span>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" name="payment_method" id="selectedPaymentMethod" value="<?= PAYMENT_COD ?>" required>
                                
                                <div class="mt-6">
                                    <label for="special_instructions" class="block text-sm font-semibold text-gray-700 mb-2">
                                        Special Instructions <span class="text-gray-400 font-normal">(Optional)</span>
                                    </label>
                                    <textarea name="special_instructions" id="special_instructions" rows="3" 
                                              placeholder="Any special requests for delivery or food preparation..."
                                              class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-custom-color-1 focus:border-transparent transition-all resize-none"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="lg:col-span-1">
                        <div class="bg-white rounded-2xl shadow-2xl overflow-hidden sticky top-24 border border-gray-100">
                            <div class="bg-gradient-to-r from-blue-600 via-purple-600 to-violet-600 px-6 py-5 text-white">
                                <h2 class="text-lg font-bold flex items-center">
                                    <i class="fas fa-receipt mr-3"></i>
                                    Order Summary
                                </h2>
                                <p class="text-blue-100 text-sm mt-1"><?= $itemCount ?> items in your cart</p>
                            </div>
                            <div class="p-6">
                                <div class="max-h-72 overflow-y-auto mb-5 -mx-2 px-2">
                                    <?php foreach ($menuItems as $item): ?>
                                        <div class="item-card flex items-center justify-between py-3 border-b border-gray-100 last:border-0 rounded-lg px-2 -mx-2">
                                            <div class="flex items-center flex-1">
                                                <div class="w-14 h-14 bg-gray-100 rounded-xl mr-3 flex items-center justify-center overflow-hidden shadow-sm">
                                                    <?php if (!empty($item['image_url'])): ?>
                                                        <img src="<?= htmlspecialchars(BASE_URL . '/public/' . ltrim($item['image_url'], '/')) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="w-full h-full object-cover">
                                                    <?php else: ?>
                                                        <i class="fas fa-utensils text-gray-400 text-lg"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <p class="font-semibold text-gray-900"><?= htmlspecialchars($item['name']) ?></p>
                                                    <p class="text-sm text-gray-500">Qty: <?= $item['quantity'] ?> × ₹<?= number_format($item['price'], 2) ?></p>
                                                </div>
                                            </div>
                                            <span class="font-bold text-gray-900">₹<?= number_format(($item['price'] ?? 0) * ($item['quantity'] ?? 1), 2) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <div class="border-t-2 border-dashed border-gray-200 pt-4 space-y-3">
                                    <div class="flex justify-between items-center">
                                        <span class="text-gray-600">Subtotal</span>
                                        <span class="font-semibold">₹<?= number_format($subtotal, 2) ?></span>
                                    </div>
                                    <div class="border-t pt-3 flex justify-between items-center">
                                        <span class="text-xl font-bold text-gray-900">Total</span>
                                        <span class="text-2xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-custom-color-1 to-red-500" id="displayTotal">₹<?= number_format($totalAmount, 2) ?></span>
                                    </div>
                                </div>
                                
                                <div class="mt-5">
                                    <label class="flex items-start cursor-pointer">
                                        <input type="checkbox" name="terms_accepted" value="1" required
                                               class="mt-1 mr-3 h-5 w-5 text-custom-color-2 border-gray-300 rounded focus:ring-custom-color-1">
                                        <span class="text-sm text-gray-600">
                                            I agree to the <a href="#" class="text-custom-color-2 hover:text-custom-color-3 font-medium">Terms & Conditions</a> 
                                            and understand that my order will be placed
                                        </span>
                                    </label>
                                </div>
                                
                                <button type="submit" 
                                        class="w-full bg-gradient-to-r from-custom-color-1 via-custom-color-2 to-red-600 text-white py-4 px-6 rounded-xl font-bold hover:from-custom-color-2 hover:via-custom-color-3 hover:to-red-700 focus:outline-none focus:ring-2 focus:ring-custom-color-1 focus:ring-offset-2 transition-all pulse-btn mt-5 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5"
                                        id="placeOrderButton">
                                    <i class="fas fa-lock mr-2"></i>
                                    <span id="buttonText">Place Order - ₹<?= number_format($totalAmount, 2) ?></span>
                                </button>
                                
                                <div class="mt-4 flex items-center justify-center space-x-4 text-xs text-gray-500">
                                    <div class="flex items-center">
                                        <i class="fas fa-shield-alt mr-1 text-green-500"></i>
                                        Secure Checkout
                                    </div>
                                    <div class="flex items-center">
                                        <i class="fas fa-lock mr-1 text-blue-500"></i>
                                        SSL Protected
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <div id="addAddressModal" class="fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black bg-opacity-60 backdrop-blur-sm" onclick="hideCheckoutAddressModal()"></div>
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto relative transform transition-all">
                <div class="sticky top-0 bg-white border-b border-gray-100 p-5 flex justify-between items-center rounded-t-2xl">
                    <h3 class="text-xl font-bold text-gray-900">Add New Address</h3>
                    <button onclick="hideCheckoutAddressModal()" class="text-gray-400 hover:text-gray-600 transition-colors p-2">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                <div class="p-5">
                    <form id="addAddressForm" class="space-y-4">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Address Type</label>
                                <select name="address_type" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-custom-color-1 focus:border-transparent">
                                    <option value="home">🏠 Home</option>
                                    <option value="work">🏢 Work</option>
                                    <option value="other">📍 Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Postal Code</label>
                                <input type="text" name="postal_code" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-custom-color-1 focus:border-transparent">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Address Line 1 <span class="text-red-500">*</span></label>
                            <input type="text" name="address_line1" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-custom-color-1 focus:border-transparent" placeholder="Street address, apartment number">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Address Line 2</label>
                            <input type="text" name="address_line2" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-custom-color-1 focus:border-transparent" placeholder="Landmark, building name">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">City <span class="text-red-500">*</span></label>
                                <input type="text" name="city" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-custom-color-1 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">State <span class="text-red-500">*</span></label>
                                <input type="text" name="state" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-custom-color-1 focus:border-transparent">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Delivery Instructions</label>
                            <textarea name="delivery_instructions" rows="2" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-custom-color-1 focus:border-transparent resize-none" placeholder="Any special delivery instructions..."></textarea>
                        </div>
                        <div class="flex items-center p-3 bg-gray-50 rounded-xl">
                            <input type="checkbox" name="is_default" value="1" id="isDefaultAddress" class="mt-1 mr-3 h-5 w-5 text-custom-color-2 border-gray-300 rounded focus:ring-custom-color-1">
                            <label for="isDefaultAddress" class="text-sm text-gray-700">Set as default delivery address</label>
                        </div>
                        <div class="flex space-x-3 pt-2">
                            <button type="submit" class="flex-1 bg-gradient-to-r from-custom-color-1 to-red-500 text-white py-3 px-4 rounded-xl font-semibold hover:from-custom-color-2 hover:to-red-600 transition-all shadow-lg">
                                <i class="fas fa-save mr-2"></i>Save Address
                            </button>
                            <button type="button" onclick="hideCheckoutAddressModal()" class="flex-1 bg-gray-100 text-gray-700 py-3 px-4 rounded-xl font-semibold hover:bg-gray-200 transition-all">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.selectedAddressId = <?= $defaultAddress ? $defaultAddress->getId() : 'null' ?>;
        window.selectedPaymentMethod = '<?= PAYMENT_COD ?>';
        window.selectedOrderType = 'delivery';
        window.orderSubtotal = <?= $subtotal ?>;
    </script>
    <!-- Load main.js for common functions -->
    <script src="<?= BASE_URL ?>/public/js/main.js"></script>
</body>
</html>
