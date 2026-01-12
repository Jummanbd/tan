<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Cart.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: pages/login.php');
    exit;
}

$user = $auth->getCurrentUser();
$cart = new Cart();
$cartSummary = $cart->getCartSummary($user['id']);

if (empty($cartSummary['items'])) {
    header('Location: pages/cart.php');
    exit;
}

$addresses = [];
$offers = [];
$selectedAddress = null;
$selectedOffer = null;
$successMessage = '';
$errorMessage = '';

// Get user addresses
try {
    $db = new Database();
    $sql = "SELECT * FROM user_addresses WHERE user_id = :user_id ORDER BY is_default DESC, created_at DESC";
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
    $addresses = $stmt->fetchAll();
    
    // Set default address
    foreach ($addresses as $address) {
        if ($address['is_default']) {
            $selectedAddress = $address;
            break;
        }
    }
    
    // Get available offers
    $offerSql = "SELECT * FROM offers WHERE is_active = 1 AND start_date <= NOW() AND end_date >= NOW()";
    $offerStmt = $db->prepare($offerSql);
    $offerStmt->execute();
    $offers = $offerStmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Checkout data error: " . $e->getMessage());
    $errorMessage = 'Failed to load checkout data';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!Security::verifyCSRFToken($csrf_token)) {
        $errorMessage = 'Invalid request';
    } else {
        $addressId = $_POST['address_id'] ?? 0;
        $paymentMethod = $_POST['payment_method'] ?? '';
        $offerId = $_POST['offer_id'] ?? null;
        $specialInstructions = Security::sanitizeInput($_POST['special_instructions'] ?? '');
        
        if (empty($addressId) || empty($paymentMethod)) {
            $errorMessage = 'Please select a delivery address and payment method';
        } else {
            try {
                $db = new Database();
                
                // Validate address
                $addressSql = "SELECT * FROM user_addresses WHERE id = :address_id AND user_id = :user_id";
                $addressStmt = $db->prepare($addressSql);
                $addressStmt->bindParam(':address_id', $addressId);
                $addressStmt->bindParam(':user_id', $user['id']);
                $addressStmt->execute();
                $selectedAddress = $addressStmt->fetch();
                
                if (!$selectedAddress) {
                    $errorMessage = 'Invalid delivery address selected';
                } else {
                    $db->beginTransaction();
                    
                    // Generate order number
                    $orderNumber = 'ORD' . date('Y') . strtoupper(substr(uniqid(), -6));
                    
                    // Calculate totals
                    $subtotal = $cartSummary['subtotal'];
                    $deliveryFee = 2.99;
                    $discountAmount = 0;
                    
                    // Apply offer if selected
                    if ($offerId) {
                        foreach ($offers as $offer) {
                            if ($offer['id'] == $offerId) {
                                if ($offer['discount_type'] === 'percentage') {
                                    $discountAmount = ($subtotal * $offer['discount_value']) / 100;
                                } else {
                                    $discountAmount = $offer['discount_value'];
                                }
                                
                                if ($offer['max_discount_amount'] && $discountAmount > $offer['max_discount_amount']) {
                                    $discountAmount = $offer['max_discount_amount'];
                                }
                                break;
                            }
                        }
                    }
                    
                    $taxAmount = ($subtotal - $discountAmount) * 0.08;
                    $totalAmount = ($subtotal - $discountAmount) + $deliveryFee + $taxAmount;
                    
                    // Create order
                    $orderSql = "INSERT INTO orders 
                                 (order_number, user_id, subtotal, discount_amount, delivery_fee, tax_amount, total_amount,
                                  order_status, payment_status, payment_method, delivery_address_id, special_instructions, created_at)
                                 VALUES 
                                 (:order_number, :user_id, :subtotal, :discount_amount, :delivery_fee, :tax_amount, :total_amount,
                                  'pending', 'pending', :payment_method, :delivery_address_id, :special_instructions, NOW())";
                    
                    $orderStmt = $db->prepare($orderSql);
                    $orderStmt->bindParam(':order_number', $orderNumber);
                    $orderStmt->bindParam(':user_id', $user['id']);
                    $orderStmt->bindParam(':subtotal', $subtotal);
                    $orderStmt->bindParam(':discount_amount', $discountAmount);
                    $orderStmt->bindParam(':delivery_fee', $deliveryFee);
                    $orderStmt->bindParam(':tax_amount', $taxAmount);
                    $orderStmt->bindParam(':total_amount', $totalAmount);
                    $orderStmt->bindParam(':payment_method', $paymentMethod);
                    $orderStmt->bindParam(':delivery_address_id', $addressId);
                    $orderStmt->bindParam(':special_instructions', $specialInstructions);
                    $orderStmt->execute();
                    
                    $orderId = $db->lastInsertId();
                    
                    // Add order items
                    foreach ($cartSummary['items'] as $cartItem) {
                        $orderItemSql = "INSERT INTO order_items 
                                        (order_id, item_id, quantity, unit_price, total_price, customizations)
                                        VALUES 
                                        (:order_id, :item_id, :quantity, :unit_price, :total_price, :customizations)";
                        
                        $orderItemStmt = $db->prepare($orderItemSql);
                        $orderItemStmt->bindParam(':order_id', $orderId);
                        $orderItemStmt->bindParam(':item_id', $cartItem['item_id']);
                        $orderItemStmt->bindParam(':quantity', $cartItem['quantity']);
                        $orderItemStmt->bindParam(':unit_price', $cartItem['price']);
                        $totalPrice = $cartItem['price'] * $cartItem['quantity'];
                        $orderItemStmt->bindParam(':total_price', $totalPrice);
                        $orderItemStmt->bindParam(':customizations', $cartItem['customizations']);
                        $orderItemStmt->execute();
                    }
                    
                    // Update offer usage count if applicable
                    if ($offerId) {
                        $updateOfferSql = "UPDATE offers SET usage_count = usage_count + 1 WHERE id = :offer_id";
                        $updateOfferStmt = $db->prepare($updateOfferSql);
                        $updateOfferStmt->bindParam(':offer_id', $offerId);
                        $updateOfferStmt->execute();
                    }
                    
                    // Add initial order tracking
                    $trackingSql = "INSERT INTO order_tracking (order_id, status, notes) VALUES (:order_id, 'pending', 'Order received')";
                    $trackingStmt = $db->prepare($trackingSql);
                    $trackingStmt->bindParam(':order_id', $orderId);
                    $trackingStmt->execute();
                    
                    // Clear cart
                    $cart->clearCart($user['id']);
                    
                    $db->commit();
                    
                    // Redirect to order success page
                    header('Location: order_success.php?order_id=' . $orderId);
                    exit;
                    
                }
                
            } catch (PDOException $e) {
                $db->rollback();
                error_log("Order placement error: " . $e->getMessage());
                $errorMessage = 'Failed to place order. Please try again.';
            }
        }
    }
}

// Calculate totals for display
$subtotal = $cartSummary['subtotal'];
$deliveryFee = 2.99;
$discountAmount = 0;
$taxAmount = ($subtotal - $discountAmount) * 0.08;
$totalAmount = ($subtotal - $discountAmount) + $deliveryFee + $taxAmount;
?>

<!-- header -->
<?php include('layout/header.php');?>

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Success/Error Messages -->
        <?php if ($successMessage): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <?= htmlspecialchars($successMessage) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($errorMessage): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <?= htmlspecialchars($errorMessage) ?>
            </div>
        <?php endif; ?>

        <h2 class="text-2xl font-bold text-gray-900 mb-6">Checkout</h2>

        <form method="POST" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
            
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left Column - Forms -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Delivery Address -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h3 class="text-lg font-semibold mb-4">Delivery Address</h3>
                        
                        <?php if (empty($addresses)): ?>
                            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">
                                <p class="text-yellow-800 mb-2">You don't have any saved addresses.</p>
                                <a href="addresses.php" class="text-orange-600 hover:text-orange-700 font-semibold">
                                    Add Address
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="space-y-3">
                                <?php foreach ($addresses as $address): ?>
                                    <label class="block border rounded-lg p-4 cursor-pointer hover:bg-gray-50 transition duration-200">
                                        <input type="radio" name="address_id" value="<?= $address['id'] ?>" 
                                               <?= ($selectedAddress && $selectedAddress['id'] == $address['id']) ? 'checked' : '' ?>
                                               class="mr-3">
                                        <div class="inline-block">
                                            <div class="font-semibold">
                                                <?= htmlspecialchars(ucfirst($address['address_type'])) ?>
                                                <?php if ($address['is_default']): ?>
                                                    <span class="bg-green-100 text-green-800 text-xs px-2 py-1 rounded ml-2">Default</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-sm text-gray-600 mt-1">
                                                <?= htmlspecialchars($address['address_line1']) ?>
                                                <?php if ($address['address_line2']): ?>
                                                    , <?= htmlspecialchars($address['address_line2']) ?>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-sm text-gray-600">
                                                <?= htmlspecialchars($address['city']) ?>, <?= htmlspecialchars($address['state']) ?> <?= htmlspecialchars($address['postal_code']) ?>
                                            </div>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Order Items Summary -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h3 class="text-lg font-semibold mb-4">Order Items (<?= count($cartSummary['items']) ?> items)</h3>
                        <div class="space-y-3">
                            <?php foreach ($cartSummary['items'] as $item): ?>
                                <div class="flex justify-between items-center">
                                    <div class="flex-1">
                                        <div class="font-medium"><?= htmlspecialchars($item['name']) ?></div>
                                        <div class="text-sm text-gray-600">
                                            Qty: <?= $item['quantity'] ?> × $<?= number_format($item['price'], 2) ?>
                                        </div>
                                    </div>
                                    <div class="font-semibold text-orange-600">
                                        $<?= number_format($item['price'] * $item['quantity'], 2) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Special Instructions -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h3 class="text-lg font-semibold mb-4">Special Instructions (Optional)</h3>
                        <textarea name="special_instructions" rows="3" 
                                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-orange-500 focus:border-orange-500"
                                  placeholder="Add any special requests or delivery instructions..."></textarea>
                    </div>

                    <!-- Payment Method -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h3 class="text-lg font-semibold mb-4">Payment Method</h3>
                        <div class="space-y-3">
                            <label class="block border rounded-lg p-4 cursor-pointer hover:bg-gray-50 transition duration-200">
                                <input type="radio" name="payment_method" value="cod" checked class="mr-3">
                                <div class="inline-block">
                                    <div class="font-semibold">Machine card</div>
                                    <div class="text-sm text-gray-600">Pay when you receive your order</div>
                                </div>
                            </label>
                            <label class="block border rounded-lg p-4 cursor-pointer hover:bg-gray-50 transition duration-200">
                                <input type="radio" name="payment_method" value="card_on_delivery" class="mr-3">
                                <div class="inline-block">
                                    <div class="font-semibold">Card on Delivery</div>
                                    <div class="text-sm text-gray-600">Pay with card when delivered</div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Right Column - Order Summary -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-lg shadow-md p-6 sticky top-24">
                        <h3 class="text-lg font-semibold mb-4">Order Summary</h3>
                        
                        <div class="space-y-3 mb-4">
                            <div class="flex justify-between text-sm">
                                <span>Subtotal (<?= $cartSummary['total_items'] ?> items)</span>
                                <span>$<?= number_format($subtotal, 2) ?></span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span>Delivery Fee</span>
                                <span>$<?= number_format($deliveryFee, 2) ?></span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span>Tax (8%)</span>
                                <span>$<?= number_format($taxAmount, 2) ?></span>
                            </div>
                            <?php if ($discountAmount > 0): ?>
                                <div class="flex justify-between text-sm text-green-600">
                                    <span>Discount</span>
                                    <span>-$<?= number_format($discountAmount, 2) ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="border-t pt-3">
                                <div class="flex justify-between font-semibold text-lg">
                                    <span>Total</span>
                                    <span class="text-orange-600">$<?= number_format($totalAmount, 2) ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (empty($addresses)): ?>
                            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3 mb-4">
                                <p class="text-yellow-800 text-sm">Please add a delivery address first</p>
                            </div>
                            <button type="button" disabled
                                    class="w-full bg-gray-400 text-white py-3 rounded-md cursor-not-allowed">
                                Place Order
                            </button>
                        <?php else: ?>
                            <button type="submit" 
                                    class="w-full bg-orange-600 text-white py-3 rounded-md hover:bg-orange-700 transition duration-300">
                                Place Order
                            </button>
                        <?php endif; ?>
                        
                        <div class="mt-4 text-xs text-gray-500 text-center">
                            By placing this order, you agree to our Terms and Conditions
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8 mt-12">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p>&copy; 2024 Restaurant Delivery. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>