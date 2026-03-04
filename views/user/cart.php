<?php
/**
 * Shopping Cart Page
 * 
 * Professional cart page with TailwindCSS design
 * Displays user cart items with modal UI for quantity updates
 * Integrates with existing cart management system
 * 
 * @package RestaurantDelivery\views\user
 * @author RestaurantDelivery Team
 * @version 1.0.0
 */

// Include required files
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../models/Cart.php';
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

// Initialize cart
$cart = new Cart();
$cartSummary = $cart->getCartSummary($userId);
$cartItems = Cart::findByUser($userId);

// Get menu item details for each cart item
$menuItems = [];
foreach ($cartItems as $item) {
    $product = $item->getProduct();
    if ($product) {
        $menuItems[] = [
            'id' => $item->getId(),
            'item_id' => $item->getItemId(),
            'quantity' => $item->getQuantity(),
            'unit_price' => $product->getPrice(),
            'name' => $product->getName(),
            'image_url' => $product->getImageUrl(),
            'category_name' => $product->getCategory() ? $product->getCategory()->getName() : '',
            'customizations' => $item->getCustomizations()
        ];
    }
}

// Calculate totals
$subtotal = $cartSummary['subtotal'] ?? 0;
$itemCount = $cartSummary['item_count'] ?? 0;
$totalQuantity = $cartSummary['total_quantity'] ?? 0;

// Total is just subtotal (no delivery fee or tax)
$totalAmount = $subtotal;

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
    <meta name="description" content="Review and manage your shopping cart items">
    <meta name="robots" content="noindex, nofollow">
    <title>Shopping Cart - Restaurant Delivery</title>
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
        .cart-bg {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        }
        .food-type-badge {
            font-size: 0.75rem;
            padding: 0.125rem 0.5rem;
            border-radius: 9999px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .veg { background-color: #10b981; color: white; }
        .non-veg { background-color: #ef4444; color: white; }
        .vegan { background-color: #8b5cf6; color: white; }
        .egg { background-color: #f59e0b; color: white; }
        .modal-overlay {
            backdrop-filter: blur(4px);
            background-color: rgba(0, 0, 0, 0.5);
        }
        .slide-up {
            animation: slideUp 0.3s ease-out;
        }
        @keyframes slideUp {
            from { transform: translateY(100%); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .quantity-input::-webkit-inner-spin-button,
        .quantity-input::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        .cart-item-image {
            transition: transform 0.3s ease;
        }
        .cart-item-image:hover {
            transform: scale(1.05);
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
                    <i class="fas fa-shopping-cart text-white text-3xl"></i>
                </div>
                <h1 class="text-3xl font-bold text-gray-900 mb-2">Your Shopping Cart</h1>
                <p class="text-gray-600">
                    <?php if ($itemCount > 0): ?>
                        You have <?= $itemCount ?> item<?= $itemCount != 1 ? 's' : '' ?> in your cart
                    <?php else: ?>
                        Your cart is empty
                    <?php endif; ?>
                </p>
            </div>

            <!-- Alert Messages -->
            <?php if ($success): ?>
                <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-lg slide-up">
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
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-lg slide-up">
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

            <?php if (empty($menuItems)): ?>
                <!-- Empty Cart State -->
                <div class="text-center py-16">
                    <div class="inline-flex items-center justify-center w-32 h-32 bg-gray-200 rounded-full mb-6">
                        <i class="fas fa-shopping-basket text-gray-400 text-5xl"></i>
                    </div>
                    <h2 class="text-2xl font-semibold text-gray-700 mb-3">Your cart is empty</h2>
                    <p class="text-gray-500 mb-8 max-w-md mx-auto">
                        Looks like you haven't added any items to your cart yet. Let's change that!
                    </p>
                    <a href="<?= BASE_URL ?>/menu" class="inline-flex items-center bg-custom-color-2 text-white px-8 py-3 rounded-lg font-semibold hover:bg-orange-700 transition-colors duration-200 transform hover:scale-105">
                        <i class="fas fa-utensils mr-3"></i>
                        Browse Menu
                    </a>
                </div>
            <?php else: ?>
                <!-- Cart Items -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    
                    <!-- Cart Items List -->
                    <div class="lg:col-span-2">
                        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                            <div class="bg-gray-50 px-6 py-4 border-b">
                                <h2 class="text-lg font-semibold text-gray-900">Cart Items</h2>
                            </div>
                            
                            <div class="divide-y divide-gray-200">
                                <?php foreach ($menuItems as $index => $item): ?>
                                    <div class="p-6 hover:bg-gray-50 transition-colors duration-200" data-cart-item-id="<?= $item['id'] ?>">
                                        <div class="flex flex-col sm:flex-row gap-4">
                                            
                                            <!-- Item Image -->
                                            <div class="flex-shrink-0">
                                                <?php if (!empty($item['image_url'])): ?>
                                                    <img src="<?= htmlspecialchars($item['image_url']) ?>" 
                                                         alt="<?= htmlspecialchars($item['name']) ?>"
                                                         class="w-24 h-24 object-cover rounded-lg cart-item-image shadow-md">
                                                <?php else: ?>
                                                    <div class="w-24 h-24 bg-gray-200 rounded-lg flex items-center justify-center">
                                                        <i class="fas fa-utensils text-gray-400 text-2xl"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <!-- Item Details -->
                                            <div class="flex-grow">
                                                <div class="flex justify-between items-start mb-2">
                                                    <div class="flex-1">
                                                        <h3 class="text-lg font-semibold text-gray-900 mb-1">
                                                            <?= htmlspecialchars($item['name']) ?>
                                                        </h3>
                                                        <div class="flex items-center gap-2 mb-2">
                                                            <span class="text-sm text-gray-500">
                                                                <?= htmlspecialchars($item['category_name']) ?>
                                                            </span>
                                                        </div>
                                                        
                                                        <!-- Customizations -->
                                                        <?php if (!empty($item['customizations'])): ?>
                                                            <div class="text-sm text-gray-600 mb-2">
                                                                <i class="fas fa-cog mr-1"></i>
                                                                <?php
                                                                $customizations = json_decode($item['customizations'], true);
                                                                if (is_array($customizations) && !empty($customizations)) {
                                                                    $customNames = array_column($customizations, 'name');
                                                                    echo htmlspecialchars(implode(', ', $customNames));
                                                                }
                                                                ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        
                                                        <!-- Price -->
                                                        <div class="text-lg font-bold text-custom-color-2">
                                                            ₹<?= number_format($item['unit_price'] ?? $item['price'] ?? 0, 2) ?>
                                                        </div>
                                                    </div>
                                                    
                                                    <!-- Quantity Controls -->
                                                    <div class="flex flex-col items-end gap-2">
                                                        <div class="flex items-center bg-gray-100 rounded-lg">
                                                            <button onclick="window.openQuantityModal(<?= $item['id'] ?>)" 
                                                                    class="px-3 py-2 text-gray-600 hover:text-custom-color-2 hover:bg-custom-color-4 rounded-l-lg transition-colors duration-200"
                                                                    title="Click to update quantity">
                                                                <span class="text-sm font-medium"><?= $item['quantity'] ?? 1 ?></span>
                                                                <i class="fas fa-caret-down ml-1"></i>
                                                            </button>
                                                        </div>
                                                        
                                                        <!-- Item Total -->
                                                        <div class="text-lg font-bold text-gray-900">
                                                            ₹<?= number_format(($item['unit_price'] ?? $item['price'] ?? 0) * ($item['quantity'] ?? 1), 2) ?>
                                                        </div>
                                                        
                                                        <!-- Remove Button -->
                                                        <button onclick="window.removeItem(<?= $item['id'] ?>, '<?= htmlspecialchars($item['name'], ENT_QUOTES) ?>')" 
                                                                class="text-red-500 hover:text-red-700 text-sm font-medium transition-colors duration-200 mt-1">
                                                            <i class="fas fa-trash mr-1"></i>
                                                            Remove
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Cart Actions -->
                        <div class="mt-6 flex flex-col sm:flex-row gap-4">
                            <button onclick="window.clearCart()" 
                                    class="flex items-center justify-center bg-red-50 text-red-600 px-6 py-3 rounded-lg font-medium hover:bg-red-100 transition-colors duration-200">
                                <i class="fas fa-trash-alt mr-2"></i>
                                Clear Cart
                            </button>
                            <a href="menu.php" 
                               class="flex items-center justify-center bg-custom-color-4 text-custom-color-2 px-6 py-3 rounded-lg font-medium hover:bg-orange-100 transition-colors duration-200">
                                <i class="fas fa-plus-circle mr-2"></i>
                                Add More Items
                            </a>
                        </div>
                    </div>
                    
                    <!-- Order Summary -->
                    <div class="lg:col-span-1">
                        <div class="bg-white rounded-xl shadow-lg overflow-hidden sticky top-8">
                            <div class="bg-gray-50 px-6 py-4 border-b">
                                <h2 class="text-lg font-semibold text-gray-900">Order Summary</h2>
                            </div>
                            
                            <div class="p-6 space-y-4">
                                <!-- Subtotal -->
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-600">Subtotal (<?= $totalQuantity ?> items)</span>
                                    <span class="text-lg font-semibold">₹<?= number_format($subtotal, 2) ?></span>
                                </div>
                                
                                <!-- Delivery Fee -->
                                <!-- Divider -->
                                <div class="border-t pt-4">
                                    <div class="flex justify-between items-center">
                                        <span class="text-xl font-bold text-gray-900">Total</span>
                                        <span class="text-xl font-bold text-custom-color-2">₹<?= number_format($totalAmount, 2) ?></span>
                                    </div>
                                </div>
                                
                                <!-- Min Order Notice -->
                                <?php if ($subtotal < MIN_ORDER_AMOUNT): ?>
                                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3">
                                        <div class="flex items-start">
                                            <i class="fas fa-exclamation-triangle text-yellow-600 mt-0.5 mr-2"></i>
                                            <div>
                                                <p class="text-sm text-yellow-800 font-medium">
                                                    Minimum order amount is ₹<?= MIN_ORDER_AMOUNT ?>
                                                </p>
                                                <p class="text-xs text-yellow-700 mt-1">
                                                    Add ₹<?= number_format(MIN_ORDER_AMOUNT - $subtotal, 2) ?> more to proceed
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Checkout Button -->
                                <button onclick="proceedToCheckout()" 
                                        class="w-full bg-custom-color-2 text-white py-3 px-6 rounded-lg font-semibold hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-custom-color-40 focus:ring-offset-2 transition-all duration-200 transform hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed"
                                        <?php if ($subtotal < MIN_ORDER_AMOUNT): ?>disabled<?php endif; ?>>
                                    <i class="fas fa-credit-card mr-2"></i>
                                    <?= $subtotal >= MIN_ORDER_AMOUNT ? 'Proceed to Checkout' : 'Add More Items' ?>
                                </button>
                                
                                <!-- Security Badge -->
                                <div class="mt-4 text-center">
                                    <div class="flex items-center justify-center space-x-4 text-xs text-gray-500">
                                        <div class="flex items-center">
                                            <i class="fas fa-lock mr-1"></i>
                                            Secure Payment
                                        </div>
                                        <div class="flex items-center">
                                            <i class="fas fa-shield-alt mr-1"></i>
                                            SSL Protected
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center modal-overlay">
        <div class="bg-white rounded-lg p-6 flex flex-col items-center">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-custom-color-2 mb-4"></div>
            <p class="text-gray-700">Processing...</p>
        </div>
    </div>

    <!-- Quantity Update Modal -->
    <div id="quantityModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="quantityModalTitle">
        <div class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity" onclick="window.closeQuantityModal()"></div>
        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md transform transition-all scale-100">
                    <div class="bg-gradient-to-r from-custom-color-1 to-custom-color-2 rounded-t-2xl px-6 py-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-white" id="quantityModalTitle">
                                <i class="fas fa-balance-scale mr-2"></i>Update Quantity
                            </h3>
                            <button onclick="window.closeQuantityModal()" class="text-white/80 hover:text-white transition-colors">
                                <i class="fas fa-times text-xl"></i>
                            </button>
                        </div>
                    </div>
                    <div class="p-6">
                        <div class="text-center mb-6">
                            <p class="text-gray-600 text-sm">Adjust the quantity for:</p>
                            <p class="text-lg font-semibold text-gray-900 mt-1" id="modalItemName"></p>
                        </div>
                        <div class="flex items-center justify-center space-x-6 mb-6">
                            <button onclick="window.decreaseModalQuantity()" 
                                    class="w-14 h-14 rounded-full bg-gray-100 hover:bg-gray-200 flex items-center justify-center transition-all duration-200 shadow-md">
                                <i class="fas fa-minus text-gray-700"></i>
                            </button>
                            <input type="number" 
                                   id="modalQuantity" 
                                   min="1" 
                                   max="<?= MAX_ORDER_QUANTITY ?>"
                                   class="w-24 text-center text-3xl font-bold border-2 border-gray-200 rounded-xl focus:border-custom-color-2 focus:outline-none focus:ring-2 focus:ring-custom-color-2/20 py-2">
                            <button onclick="window.increaseModalQuantity()" 
                                    class="w-14 h-14 rounded-full bg-gray-100 hover:bg-gray-200 flex items-center justify-center transition-all duration-200 shadow-md">
                                <i class="fas fa-plus text-gray-700"></i>
                            </button>
                        </div>
                        <div class="bg-gray-50 rounded-xl p-4 mb-6">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Unit Price:</span>
                                <span class="font-semibold text-gray-900" id="modalUnitPrice"></span>
                            </div>
                            <div class="flex justify-between items-center mt-2 pt-2 border-t">
                                <span class="text-gray-900 font-semibold">New Total:</span>
                                <span class="text-xl font-bold text-custom-color-2" id="modalNewTotal"></span>
                            </div>
                        </div>
                        <div class="flex space-x-3">
                            <button onclick="window.closeQuantityModal()" 
                                    class="flex-1 bg-gray-100 text-gray-700 py-3 px-4 rounded-xl font-semibold hover:bg-gray-200 transition-colors duration-200">
                                <i class="fas fa-times mr-2"></i>Cancel
                            </button>
                            <button onclick="saveQuantity()" 
                                    class="flex-1 bg-custom-color-2 text-white py-3 px-4 rounded-xl font-semibold hover:bg-orange-700 transition-colors duration-200 shadow-lg shadow-custom-color-2/30">
                                <i class="fas fa-check mr-2"></i>Update
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Remove Item Confirmation Modal -->
    <div id="removeModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="removeModalTitle">
        <div class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity" onclick="window.closeRemoveModal()"></div>
        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md transform transition-all scale-100">
                    <div class="bg-gradient-to-r from-red-500 to-red-600 rounded-t-2xl px-6 py-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-white" id="removeModalTitle">
                                <i class="fas fa-trash-alt mr-2"></i>Remove Item
                            </h3>
                            <button onclick="window.closeRemoveModal()" class="text-white/80 hover:text-white transition-colors">
                                <i class="fas fa-times text-xl"></i>
                            </button>
                        </div>
                    </div>
                    <div class="p-6">
                        <div class="text-center mb-6">
                            <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-exclamation-triangle text-red-500 text-2xl"></i>
                            </div>
                            <p class="text-gray-600">Are you sure you want to remove</p>
                            <p class="text-lg font-semibold text-gray-900 mt-1" id="removeItemName"></p>
                            <p class="text-gray-500 text-sm mt-2">from your cart?</p>
                        </div>
                        <div class="flex space-x-3">
                            <button onclick="window.closeRemoveModal()" 
                                    class="flex-1 bg-gray-100 text-gray-700 py-3 px-4 rounded-xl font-semibold hover:bg-gray-200 transition-colors duration-200">
                                <i class="fas fa-times mr-2"></i>Cancel
                            </button>
                            <button onclick="window.confirmRemoveItem()" 
                                    class="flex-1 bg-red-500 text-white py-3 px-4 rounded-xl font-semibold hover:bg-red-600 transition-colors duration-200 shadow-lg shadow-red-500/30">
                                <i class="fas fa-trash-alt mr-2"></i>Remove
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Clear Cart Confirmation Modal -->
    <div id="clearCartModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="clearCartModalTitle">
        <div class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity" onclick="window.closeClearCartModal()"></div>
        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md transform transition-all scale-100">
                    <div class="bg-gradient-to-r from-red-600 to-red-700 rounded-t-2xl px-6 py-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-white" id="clearCartModalTitle">
                                <i class="fas fa-shopping-cart mr-2"></i>Clear Cart
                            </h3>
                            <button onclick="window.closeClearCartModal()" class="text-white/80 hover:text-white transition-colors">
                                <i class="fas fa-times text-xl"></i>
                            </button>
                        </div>
                    </div>
                    <div class="p-6">
                        <div class="text-center mb-6">
                            <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-exclamation-circle text-red-500 text-2xl"></i>
                            </div>
                            <p class="text-gray-600">Are you sure you want to clear your entire cart?</p>
                            <p class="text-red-500 text-sm mt-3 font-medium">
                                <i class="fas fa-info-circle mr-1"></i>This action cannot be undone
                            </p>
                        </div>
                        <div class="bg-gray-50 rounded-xl p-4 mb-6">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Items in cart:</span>
                                <span class="font-semibold text-gray-900"><?= $itemCount ?></span>
                            </div>
                            <div class="flex justify-between items-center mt-2 pt-2 border-t">
                                <span class="text-gray-900 font-semibold">Cart Total:</span>
                                <span class="text-xl font-bold text-red-600">₹<?= number_format($totalAmount, 2) ?></span>
                            </div>
                        </div>
                        <div class="flex space-x-3">
                            <button onclick="closeClearCartModal()" 
                                    class="flex-1 bg-gray-100 text-gray-700 py-3 px-4 rounded-xl font-semibold hover:bg-gray-200 transition-colors duration-200">
                                <i class="fas fa-times mr-2"></i>Cancel
                            </button>
                            <button onclick="window.confirmClearCart()" 
                                    class="flex-1 bg-red-600 text-white py-3 px-4 rounded-xl font-semibold hover:bg-red-700 transition-colors duration-200 shadow-lg shadow-red-600/30">
                                <i class="fas fa-trash-alt mr-2"></i>Clear All
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Load main.js for common functions -->
    <script src="<?= BASE_URL ?>/public/js/main.js?v=<?= time() ?>"></script>
    <script>
        window.BASE_URL = '<?= BASE_URL ?>';
        window.MAX_ORDER_QUANTITY = <?= MAX_ORDER_QUANTITY ?>;
        
        window.cartItemData = {};
        
        <?php foreach ($menuItems as $item): ?>
        window.cartItemData[<?= $item['id'] ?>] = {
            name: <?= json_encode($item['name']) ?>,
            unitPrice: <?= $item['unit_price'] ?? $item['price'] ?? 0 ?>,
            quantity: <?= $item['quantity'] ?? 1 ?>
        };
        <?php endforeach; ?>
    </script>
</body>
</html>