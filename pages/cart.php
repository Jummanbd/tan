<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Cart.php';

// Generate CSRF token once at the top
$csrf_token = Security::generateCSRFToken();

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = $auth->getCurrentUser();
$cartItems = [];
$cartSummary = ['item_count' => 0, 'subtotal' => 0, 'total_items' => 0, 'items' => []];
$successMessage = '';
$errorMessage = '';
$databaseError = false;

try {
    $cart = new Cart();
    $cartSummary = $cart->getCartSummary($user['id']);
    $cartItems = $cartSummary['items'];
} catch (Exception $e) {
    $databaseError = true;
    error_log("Cart page database error: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!Security::verifyCSRFToken($csrf_token)) {
        $errorMessage = 'Invalid request';
    } else {
        if (isset($_POST['update_cart'])) {
            $cartItemId = $_POST['cart_item_id'] ?? 0;
            $quantity = $_POST['quantity'] ?? 1;
            
            $result = $cart->updateCartItem($user['id'], $cartItemId, $quantity);
            if ($result['success']) {
                $successMessage = 'Cart updated successfully';
            } else {
                $errorMessage = $result['message'];
            }
        }
        
        if (isset($_POST['remove_item'])) {
            $cartItemId = $_POST['cart_item_id'] ?? 0;
            
            $result = $cart->removeFromCart($user['id'], $cartItemId);
            if ($result['success']) {
                $successMessage = 'Item removed from cart';
            } else {
                $errorMessage = $result['message'];
            }
        }
        
        if (isset($_POST['clear_cart'])) {
            $result = $cart->clearCart($user['id']);
            if ($result['success']) {
                $successMessage = 'Cart cleared successfully';
            } else {
                $errorMessage = $result['message'];
            }
        }
        
        // Handle address addition
        if (isset($_POST['add_address'])) {
            $db = new Database();
            
            $addressType = Security::sanitizeInput($_POST['address_type'] ?? 'home');
            $addressLine1 = Security::sanitizeInput($_POST['address_line1'] ?? '');
            $addressLine2 = Security::sanitizeInput($_POST['address_line2'] ?? '');
            $city = Security::sanitizeInput($_POST['city'] ?? '');
            $state = Security::sanitizeInput($_POST['state'] ?? '');
            $postalCode = Security::sanitizeInput($_POST['postal_code'] ?? '');
            $deliveryInstructions = Security::sanitizeInput($_POST['delivery_instructions'] ?? '');
            $isDefault = isset($_POST['is_default']) && $_POST['is_default'] === '1';
            
            if (empty($addressLine1) || empty($city) || empty($state) || empty($postalCode)) {
                $errorMessage = 'Required address fields are missing';
            } else {
                $db->beginTransaction();
                
                if ($isDefault) {
                    $updateSql = "UPDATE user_addresses SET is_default = FALSE WHERE user_id = :user_id";
                    $updateStmt = $db->prepare($updateSql);
                    $updateStmt->bindParam(':user_id', $user['id']);
                    $updateStmt->execute();
                }
                
                $sql = "INSERT INTO user_addresses 
                        (user_id, address_type, address_line1, address_line2, city, state, postal_code, 
                         delivery_instructions, is_default) 
                        VALUES (:user_id, :address_type, :address_line1, :address_line2, :city, :state, :postal_code,
                                :delivery_instructions, :is_default)";
                
                $stmt = $db->prepare($sql);
                $stmt->bindParam(':user_id', $user['id']);
                $stmt->bindParam(':address_type', $addressType);
                $stmt->bindParam(':address_line1', $addressLine1);
                $stmt->bindParam(':address_line2', $addressLine2);
                $stmt->bindParam(':city', $city);
                $stmt->bindParam(':state', $state);
                $stmt->bindParam(':postal_code', $postalCode);
                $stmt->bindParam(':delivery_instructions', $deliveryInstructions);
                $stmt->bindValue(':is_default', $isDefault, PDO::PARAM_BOOL);
                
                if ($stmt->execute()) {
                    $db->commit();
                    $successMessage = 'Address added successfully';
                    // Redirect to hide address form
                    header('Location: cart.php');
                    exit;
                } else {
                    $db->rollBack();
                    $errorMessage = 'Failed to add address';
                }
            }
        }
        
        // Handle address selection
        if (isset($_POST['selected_address']) && $_POST['selected_address'] !== 'new') {
            $_SESSION['selected_address'] = $_POST['selected_address'];
            $successMessage = 'Delivery address updated';
        }
    }
}

// Get user addresses
$addresses = [];
try {
    $db = new Database();
    $stmt = $db->prepare("SELECT * FROM user_addresses WHERE user_id = :user_id ORDER BY is_default DESC, created_at DESC");
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
    $addresses = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Error fetching addresses: " . $e->getMessage());
}

// Calculate delivery fee and tax
$deliveryFee = 2.99;
$taxRate = 0.08; // 8% tax
$subtotal = $cartSummary['subtotal'];
$taxAmount = $subtotal * $taxRate;
$totalAmount = $subtotal + $deliveryFee + $taxAmount;

// Handle address selection
$selectedAddressId = isset($_POST['selected_address']) ? $_POST['selected_address'] : null;
$showAddressForm = isset($_GET['add_address']) || ($selectedAddressId === 'new');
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

        <?php if ($databaseError): ?>
            <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-yellow-500 text-xl"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-yellow-800">Database Connection Issue</h3>
                        <div class="mt-2 text-sm text-yellow-700">
                            <p>We're having trouble connecting to our database. Please start MySQL service in XAMPP and refresh this page.</p>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <h2 class="text-2xl font-bold text-gray-900 mb-6">Shopping Cart</h2>

        <?php if (empty($cartItems)): ?>
            <div class="bg-white rounded-lg shadow-md p-8 text-center">
                <i class="fas fa-shopping-cart text-gray-400 text-6xl mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-700 mb-2">Your cart is empty</h3>
                <p class="text-gray-600 mb-6">Looks like you haven't added any items to your cart yet.</p>
                <a href="new_menu.php" class="bg-orange-600 text-white px-6 py-3 rounded-md hover:bg-orange-700 transition duration-300">
                    Browse Menu
                </a>
            </div>
        <?php else: ?>
            <!-- Delivery Address Section -->
            <?php if (!empty($cartItems)): ?>
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">Delivery Address</h3>
                        <button type="button" onclick="toggleAddressForm()" 
                                class="text-orange-600 hover:text-orange-700 text-sm font-medium">
                            <i class="fas fa-plus"></i> Add New Address
                        </button>
                    </div>
                    
                    <!-- Address Map -->
                    <div class="mb-6">
                        <div class="bg-gradient-to-br from-orange-50 to-red-50 rounded-xl p-6 shadow-sm border border-orange-200">
                            <div class="flex items-center justify-between mb-4">
                                <div class="flex items-center space-x-2">
                                    <i class="fas fa-truck text-orange-600 text-xl"></i>
                                    <h4 class="font-semibold text-gray-900">Your Delivery Address</h4>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <span class="bg-orange-100 text-orange-800 text-xs px-3 py-1 rounded-full animate-pulse">
                                        <i class="fas fa-home"></i> Selected for Delivery
                                    </span>
                                    <span class="text-xs text-gray-600">
                                        <i class="fas fa-clock"></i> 30-45 min
                                    </span>
                                </div>
                            </div>
                            
                            <!-- Google Maps Container -->
                            <div class="relative">
                                <div id="delivery-map" class="w-full h-64 rounded-lg shadow-inner bg-gray-100 mb-4 overflow-hidden border-2 border-orange-200 google-map-container">
                                    <!-- Loading state -->
                                    <div id="map-loading" class="absolute inset-0 flex items-center justify-center bg-gray-100 rounded-lg z-10">
                                        <div class="text-center">
                                            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-orange-600 mx-auto mb-2"></div>
                                            <p class="text-sm text-gray-600">Loading Google Maps...</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex items-center justify-between text-sm">
                                <div class="text-orange-700 font-medium">
                                    <i class="fas fa-map-pin text-orange-600 mr-1"></i>
                                    <span id="map-location-text">Loading delivery address...</span>
                                </div>
                                <button type="button" onclick="toggleFullscreenMap()" 
                                        class="text-orange-600 hover:text-orange-700 font-medium">
                                    <i class="fas fa-expand"></i> Full Map
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Existing Addresses -->
                    <?php if (!empty($addresses)): ?>
                        <div class="space-y-3 mb-6">
                            <?php foreach ($addresses as $index => $address): ?>
                                <label class="flex items-start p-4 border rounded-lg cursor-pointer hover:bg-blue-50 hover:border-blue-300 transition-all duration-200 group">
                                    <input type="radio" name="selected_address" value="<?= $address['id'] ?>" 
                                           class="mt-1 mr-3 text-blue-600 focus:ring-blue-500"
                                           data-address="<?= htmlspecialchars($address['address_line1'] . ', ' . $address['city'] . ', ' . $address['state'] . ' ' . $address['postal_code']) ?>"
                                           data-index="<?= $index ?>"
                                           onchange="updateMapForAddress(this)"
                                           <?= ($address['is_default'] || ($selectedAddressId === $address['id'])) ? 'checked' : '' ?>>
                                    <div class="flex-1">
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center space-x-2 mb-1">
                                                <span class="font-medium text-gray-900 flex items-center">
                                                    <i class="fas fa-map-pin text-blue-500 mr-2 group-hover:animate-pulse"></i>
                                                    <?= htmlspecialchars($address['address_type']) ?>
                                                </span>
                                                <?php if ($address['is_default']): ?>
                                                    <span class="bg-green-100 text-green-800 text-xs px-2 py-1 rounded-full">
                                                        <i class="fas fa-star"></i> Default
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="opacity-0 group-hover:opacity-100 transition-opacity">
                                                <span class="text-xs text-blue-600 font-medium">
                                                    <i class="fas fa-map"></i> View on Map
                                                </span>
                                            </div>
                                        </div>
                                        <p class="text-gray-700">
                                            <?= htmlspecialchars($address['address_line1']) ?>
                                            <?php if ($address['address_line2']): ?>
                                                <?= ', ' . htmlspecialchars($address['address_line2']) ?>
                                            <?php endif; ?>
                                        </p>
                                        <p class="text-gray-600 text-sm">
                                            <?= htmlspecialchars($address['city'] . ', ' . $address['state'] . ' ' . $address['postal_code']) ?>
                                        </p>
                                        <?php if ($address['delivery_instructions']): ?>
                                            <p class="text-orange-600 text-sm mt-1">
                                                <i class="fas fa-sticky-note"></i> 
                                                <?= htmlspecialchars($address['delivery_instructions']) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Add Address Form -->
                    <div id="address-form" class="<?= $showAddressForm ? '' : 'hidden' ?>">
                        <form method="POST" class="space-y-4">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            <input type="hidden" name="add_address" value="1">
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Address Type</label>
                                    <select name="address_type" class="w-full border border-gray-300 rounded-md px-3 py-2">
                                        <option value="home">Home</option>
                                        <option value="office">Office</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        <input type="checkbox" name="is_default" value="1" class="mr-2">
                                        Set as Default Address
                                    </label>
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Address Line 1 *</label>
                                <input type="text" name="address_line1" required
                                       class="w-full border border-gray-300 rounded-md px-3 py-2"
                                       placeholder="Street address, P.O. box, company name">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Address Line 2</label>
                                <input type="text" name="address_line2"
                                       class="w-full border border-gray-300 rounded-md px-3 py-2"
                                       placeholder="Apartment, suite, unit, building, floor, etc.">
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">City *</label>
                                    <input type="text" name="city" required
                                           class="w-full border border-gray-300 rounded-md px-3 py-2">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">State *</label>
                                    <input type="text" name="state" required
                                           class="w-full border border-gray-300 rounded-md px-3 py-2">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Postal Code *</label>
                                    <input type="text" name="postal_code" required
                                           class="w-full border border-gray-300 rounded-md px-3 py-2">
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Delivery Instructions</label>
                                <textarea name="delivery_instructions" rows="2"
                                          class="w-full border border-gray-300 rounded-md px-3 py-2"
                                          placeholder="Special instructions for delivery (e.g., 'Ring doorbell', 'Leave at doorstep')"></textarea>
                            </div>
                            
                            <div class="flex justify-end space-x-3">
                                <button type="button" onclick="toggleAddressForm()"
                                        class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                                    Cancel
                                </button>
                                <button type="submit"
                                        class="px-4 py-2 bg-orange-600 text-white rounded-md hover:bg-orange-700">
                                    Save Address
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Cart Items -->
                <div class="lg:col-span-2 space-y-4">
                    <?php foreach ($cartItems as $item): ?>
                        <div class="bg-white rounded-lg shadow-md p-6">
                            <div class="flex items-center space-x-4">
                                <div class="flex-shrink-0">
                                    <?php if ($item['image_url']): ?>
                                        <img src="<?= htmlspecialchars($item['image_url']) ?>" 
                                             alt="<?= htmlspecialchars($item['name']) ?>" 
                                             class="w-20 h-20 rounded-lg object-cover">
                                    <?php else: ?>
                                        <div class="w-20 h-20 bg-gray-200 rounded-lg flex items-center justify-center">
                                            <i class="fas fa-utensils text-gray-400 text-2xl"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="flex-1">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <h3 class="font-semibold text-lg"><?= htmlspecialchars($item['name']) ?></h3>
                                            <p class="text-sm text-gray-600"><?= htmlspecialchars($item['category_name']) ?></p>
                                            <div class="flex items-center space-x-2 mt-1">
                                                <?php if ($item['food_type'] === 'veg'): ?>
                                                    <span class="text-green-600 text-sm"><i class="fas fa-leaf"></i> Veg</span>
                                                <?php elseif ($item['food_type'] === 'non-veg'): ?>
                                                    <span class="text-red-600 text-sm"><i class="fas fa-drumstick-bite"></i> Non-Veg</span>
                                                <?php else: ?>
                                                    <span class="text-purple-600 text-sm"><i class="fas fa-seedling"></i> Vegan</span>
                                                <?php endif; ?>
                                                <span class="text-orange-600 font-semibold">$<?= number_format($item['price'], 2) ?></span>
                                            </div>
                                            <?php if ($item['customizations'] && !empty(json_decode($item['customizations']))): ?>
                                                <div class="text-xs text-gray-500 mt-1">
                                                    Custom: <?= htmlspecialchars(implode(', ', json_decode($item['customizations']))) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <form method="POST" class="text-right" id="cart-form-<?= $item['id'] ?>">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                            <input type="hidden" name="cart_item_id" value="<?= $item['id'] ?>">
                                            
                                            <div class="flex items-center space-x-2 mb-2">
                                                <button type="button" onclick="updateCartItem(<?= $item['id'] ?>, <?= max(1, $item['quantity'] - 1) ?>)"
                                                        class="w-8 h-8 rounded-full bg-gray-200 hover:bg-gray-300 flex items-center justify-center">
                                                    <i class="fas fa-minus text-xs"></i>
                                                </button>
                                                <input type="number" id="quantity-<?= $item['id'] ?>" name="quantity" value="<?= $item['quantity'] ?>" min="1" max="99"
                                                       class="w-16 text-center border border-gray-300 rounded px-2 py-1"
                                                       onchange="updateCartItem(<?= $item['id'] ?>, this.value)">
                                                <button type="button" onclick="updateCartItem(<?= $item['id'] ?>, <?= min(99, $item['quantity'] + 1) ?>)"
                                                        class="w-8 h-8 rounded-full bg-gray-200 hover:bg-gray-300 flex items-center justify-center">
                                                    <i class="fas fa-plus text-xs"></i>
                                                </button>
                                            </div>
                                            
                                            <div class="text-sm font-semibold text-orange-600">
                                                $<?= number_format($item['price'] * $item['quantity'], 2) ?>
                                            </div>
                                        </form>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <button type="button" onclick="removeCartItem(<?= $item['id'] ?>)"
                                                class="text-red-600 hover:text-red-800 text-sm">
                                            <i class="fas fa-trash"></i> Remove
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <!-- Clear Cart -->
                    <div class="bg-white rounded-lg shadow-md p-4">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-700">
                                <i class="fas fa-trash"></i> Clear all items from cart
                            </span>
                            <button type="button" onclick="clearCart()"
                                    class="bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700 transition duration-300 text-sm">
                                Clear Cart
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Order Summary -->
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
                            <div class="border-t pt-3">
                                <div class="flex justify-between font-semibold text-lg">
                                    <span>Total</span>
                                    <span class="text-orange-600">$<?= number_format($totalAmount, 2) ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="space-y-3">
                            <a href="checkout.php" 
                               class="w-full bg-orange-600 text-white py-3 rounded-md hover:bg-orange-700 transition duration-300 text-center block">
                                Proceed to Checkout
                            </a>
                            <a href="new_menu.php" 
                               class="w-full bg-gray-200 text-gray-700 py-3 rounded-md hover:bg-gray-300 transition duration-300 text-center block">
                                Continue Shopping
                            </a>
                        </div>
                        
                        <div class="mt-4 p-3 bg-blue-50 rounded-lg">
                            <p class="text-xs text-blue-800">
                                <i class="fas fa-info-circle"></i> 
                                Estimated delivery time: 30-45 minutes
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8 mt-12">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p>&copy; 2024 Restaurant Delivery. All rights reserved.</p>
        </div>
    </footer>

    <script>
        function toggleAddressForm() {
            const form = document.getElementById('address-form');
            if (form.classList.contains('hidden')) {
                form.classList.remove('hidden');
                // Scroll to form
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } else {
                form.classList.add('hidden');
            }
        }
        
        function updateCartItem(itemId, quantity) {
            if (quantity < 1 || quantity > 99) {
                return;
            }
            
            const form = document.getElementById('cart-form-' + itemId);
            const formData = new FormData(form);
            formData.set('quantity', quantity);
            formData.set('update_cart', '1');
            
            fetch('cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(html => {
                // Reload page to show updated cart
                window.location.reload();
            })
            .catch(error => {
                console.error('Error updating cart:', error);
                // Fallback to form submission
                form.submit();
            });
        }
        
        function removeCartItem(itemId) {
            if (!confirm('Remove this item from cart?')) {
                return;
            }
            
            const form = document.getElementById('cart-form-' + itemId);
            const formData = new FormData(form);
            formData.set('remove_item', '1');
            
            fetch('cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(html => {
                window.location.reload();
            })
            .catch(error => {
                console.error('Error removing item:', error);
                // Create and submit a hidden form
                const hiddenForm = document.createElement('form');
                hiddenForm.method = 'POST';
                hiddenForm.action = 'cart.php';
                
                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = 'csrf_token';
                csrfInput.value = form.querySelector('[name="csrf_token"]').value;
                hiddenForm.appendChild(csrfInput);
                
                const itemIdInput = document.createElement('input');
                itemIdInput.type = 'hidden';
                itemIdInput.name = 'cart_item_id';
                itemIdInput.value = itemId;
                hiddenForm.appendChild(itemIdInput);
                
                const removeInput = document.createElement('input');
                removeInput.type = 'hidden';
                removeInput.name = 'remove_item';
                removeInput.value = '1';
                hiddenForm.appendChild(removeInput);
                
                document.body.appendChild(hiddenForm);
                hiddenForm.submit();
            });
        }
        
        function clearCart() {
            if (!confirm('Are you sure you want to clear your entire cart?')) {
                return;
            }
            
            const formData = new FormData();
            formData.set('csrf_token', '<?= $csrf_token ?>');
            formData.set('clear_cart', '1');
            
            fetch('cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(html => {
                window.location.reload();
            })
            .catch(error => {
                console.error('Error clearing cart:', error);
                // Fallback to form submission
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'cart.php';
                
                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = 'csrf_token';
                csrfInput.value = '<?= $csrf_token ?>';
                form.appendChild(csrfInput);
                
                const clearInput = document.createElement('input');
                clearInput.type = 'hidden';
                clearInput.name = 'clear_cart';
                clearInput.value = '1';
                form.appendChild(clearInput);
                
                document.body.appendChild(form);
                form.submit();
            });
        }
        
        // Google Maps functionality
        let map;
        let currentMarker;
        let secondaryMarkers = [];
        let addresses = [];
        let geocoder;
        let infoWindow;

        // Initialize Google Maps
        function initGoogleMaps() {
            // Check if map container exists
            const mapContainer = document.getElementById('delivery-map');
            if (!mapContainer) {
                console.error('Map container not found');
                hideLoadingState();
                return;
            }
            
            try {
                // Initialize geocoder and info window
                geocoder = new google.maps.Geocoder();
                infoWindow = new google.maps.InfoWindow();
                
                // Create map centered on default location
                const mapOptions = {
                    zoom: 13,
                    center: { lat: 40.7128, lng: -74.0060 }, // New York
                    mapTypeId: google.maps.MapTypeId.ROADMAP,
                    styles: [
                        {
                            "featureType": "administrative",
                            "elementType": "geometry",
                            "stylers": [{"visibility": "off"}]
                        },
                        {
                            "featureType": "poi",
                            "elementType": "labels",
                            "stylers": [{"visibility": "off"}]
                        },
                        {
                            "featureType": "road",
                            "elementType": "labels.icon",
                            "stylers": [{"visibility": "off"}]
                        },
                        {
                            "featureType": "transit",
                            "stylers": [{"visibility": "off"}]
                        }
                    ]
                };
                
                map = new google.maps.Map(document.getElementById('delivery-map'), mapOptions);
                
                // Map successfully initialized, hide loading state
                hideLoadingState();
                
            } catch (error) {
                console.error('Google Maps initialization error:', error);
                hideLoadingStateWithError();
            }
        }
        
        // Hide loading state
        function hideLoadingState() {
            const loadingElement = document.getElementById('map-loading');
            if (loadingElement) {
                loadingElement.style.transition = 'opacity 0.5s ease-out';
                loadingElement.style.opacity = '0';
                setTimeout(() => {
                    loadingElement.style.display = 'none';
                }, 500);
            }
        }
        
        // Hide loading state with error
        function hideLoadingStateWithError() {
            const loadingElement = document.getElementById('map-loading');
            if (loadingElement) {
                loadingElement.innerHTML = `
                    <div class="text-center">
                        <i class="fas fa-exclamation-triangle text-orange-500 text-2xl mb-2"></i>
                        <p class="text-sm text-gray-600">Google Maps loading failed</p>
                        <p class="text-xs text-gray-500 mt-1">Please check your API key and refresh</p>
                    </div>
                `;
            }
        }
            

            
            // Set up addresses data
            addresses = [];
            <?php if (!empty($addresses)): ?>
                <?php foreach ($addresses as $index => $address): ?>
                    addresses.push({
                        id: <?= $address['id'] ?>,
                        address: <?= json_encode($address['address_line1'] . ', ' . $address['city'] . ', ' . $address['state'] . ' ' . $address['postal_code']) ?>,
                        type: <?= json_encode($address['address_type']) ?>,
                        isDefault: <?= $address['is_default'] ? 'true' : 'false' ?>,
                        index: <?= $index ?>
                    });
                <?php endforeach; ?>
            <?php endif; ?>
            
        // Auto-load the delivery address on page load with Google Maps
        function loadDefaultAddressOnStartup() {
            const checkedRadio = document.querySelector('input[name="selected_address"]:checked');
            if (checkedRadio) {
                // If there's a checked address, load it as delivery address
                updateMapForAddress(checkedRadio);
            } else {
                // If no address is checked, check and load the first one as delivery
                const firstRadio = document.querySelector('input[name="selected_address"]');
                if (firstRadio) {
                    firstRadio.checked = true;
                    updateMapForAddress(firstRadio);
                } else {
                    // If no addresses exist, show a helpful message
                    const locationText = document.getElementById('map-location-text');
                    if (locationText) {
                        locationText.textContent = '🏠 Add a delivery address to get started';
                    }
                    
                    // Show a centered location with a helpful message
                    const defaultLocation = { lat: 40.7128, lng: -74.0060 }; // New York
                    if (currentMarker) {
                        currentMarker.setMap(null);
                    }
                    
                    currentMarker = new google.maps.Marker({
                        position: defaultLocation,
                        map: map,
                        title: 'No Addresses'
                    });
                    
                    const infoContent = `
                        <div class="p-3 text-center" style="max-width: 280px;">
                            <div class="font-semibold text-orange-600 mb-2">🏠 No Delivery Addresses</div>
                            <div class="text-sm text-gray-600 mb-3">Add your first delivery address to see it on Google Maps</div>
                            <button onclick="toggleAddressForm()" class="bg-orange-600 text-white px-4 py-2 rounded text-sm hover:bg-orange-700">
                                <i class="fas fa-plus"></i> Add Address
                            </button>
                        </div>
                    `;
                    
                    infoWindow.setContent(infoContent);
                    infoWindow.open(map, currentMarker);
                    
                    map.setCenter(defaultLocation);
                    map.setZoom(12);
                }
            }
        }

        // Update map for selected address
        function updateMapForAddress(radioElement) {
            const addressString = radioElement.getAttribute('data-address');
            const index = parseInt(radioElement.getAttribute('data-index'));
            
            if (!addressString) return;
            
            // Update location text with loading indicator
            document.getElementById('map-location-text').textContent = `🔍 Locating: ${addressString}`;
            
            // Enhanced geocoding with multiple attempts
            geocodeAddressWithRetry(addressString, radioElement, index, 0);
        }
        
        // Enhanced Google Maps geocoding with retry logic
        function geocodeAddressWithRetry(addressString, radioElement, index, attempt) {
            const maxAttempts = 3;
            
            // Different search strategies for each attempt
            let searchQuery = addressString;
            if (attempt === 1) {
                // Second attempt: remove apartment/unit numbers
                searchQuery = addressString.replace(/\b(apt|suite|unit|fl|apartment)\s*[#-]?\s*\w+/gi, '');
            } else if (attempt === 2) {
                // Third attempt: use only street, city, state (remove ZIP)
                const parts = addressString.split(',');
                if (parts.length >= 3) {
                    searchQuery = parts.slice(0, -1).join(',');
                }
            }
            
            geocoder.geocode(
                { 'address': searchQuery.trim() },
                function(results, status) {
                    if (status === google.maps.GeocoderStatus.OK) {
                        if (results[0]) {
                            const location = results[0].geometry.location;
                            const displayName = results[0].formatted_address || addressString;
                            
                            // Successfully found location
                            placeMarkerOnMap(location.lat(), location.lng(), radioElement, index, displayName, addressString);
                        } else if (attempt < maxAttempts - 1) {
                            // Try next search strategy
                            console.log(`Google Geocoding attempt ${attempt + 1} failed, trying alternative search...`);
                            geocodeAddressWithRetry(addressString, radioElement, index, attempt + 1);
                        } else {
                            // All attempts failed, use fallback
                            showDefaultLocation(addressString);
                        }
                    } else if (attempt < maxAttempts - 1) {
                        // Try next search strategy on error
                        console.log(`Google Geocoding attempt ${attempt + 1} status: ${status}, trying alternative search...`);
                        geocodeAddressWithRetry(addressString, radioElement, index, attempt + 1);
                    } else {
                        // All attempts failed
                        console.error('Google Geocoding failed due to: ' + status);
                        showDefaultLocation(addressString);
                    }
                }
            );
        }
        
        // Place marker on Google Maps with all the visual elements
        function placeMarkerOnMap(lat, lon, radioElement, index, displayName, originalAddress) {
            // Remove existing marker
            if (currentMarker) {
                currentMarker.setMap(null);
            }
            
            // Remove all secondary markers
            secondaryMarkers.forEach(marker => marker.setMap(null));
            secondaryMarkers = [];
            
            // Add new marker with custom icon for delivery address
            const markerPosition = { lat: lat, lng: lon };
            
            // Create custom delivery truck marker
            const deliveryIcon = {
                url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                    <svg width="48" height="48" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="24" cy="24" r="20" fill="#ea580c" stroke="#fb923c" stroke-width="3"/>
                        <text x="24" y="30" text-anchor="middle" fill="white" font-size="20" font-family="Arial">🚚</text>
                        <circle cx="36" cy="36" r="6" fill="#10b981" stroke="white" stroke-width="2"/>
                    </svg>
                `),
                scaledSize: new google.maps.Size(48, 48),
                anchor: new google.maps.Point(24, 24)
            };
            
            currentMarker = new google.maps.Marker({
                position: markerPosition,
                map: map,
                title: 'Your Delivery Address',
                animation: google.maps.Animation.DROP,
                icon: deliveryIcon
            });
            
            const infoWindowContent = `
                <div class="p-3 border-l-4 border-orange-600 custom-map-popup" style="max-width: 300px;">
                    <div class="font-bold text-orange-600 mb-2">🚚 Your Delivery Address</div>
                    <div class="font-semibold text-gray-800 mb-1">${radioElement.closest('label').querySelector('.font-medium').textContent.trim()}</div>
                    <div class="text-sm text-gray-600 mb-2">${originalAddress}</div>
                    ${displayName !== originalAddress ? `<div class="text-xs text-blue-600 mb-2">📍 Located as: ${displayName}</div>` : ''}
                    <div class="text-xs bg-orange-100 text-orange-700 px-2 py-1 rounded inline-block">
                        <i class="fas fa-check-circle"></i> Selected for delivery
                    </div>
                </div>
            `;
            
            infoWindow.setContent(infoWindowContent);
            infoWindow.open(map, currentMarker);
            
            // Add all other addresses as secondary markers
            showOtherAddresses(index);
            
            // Center map on the selected location with smooth animation
            map.panTo(markerPosition);
            map.setZoom(16);
            
            // Add delivery area circle with animation
            const deliveryCircle = new google.maps.Circle({
                strokeColor: '#ea580c',
                strokeOpacity: 0.8,
                strokeWeight: 3,
                fillColor: '#fed7aa',
                fillOpacity: 0.15,
                map: map,
                center: markerPosition,
                radius: 1000,
                clickable: false,
                animation: google.maps.Animation.BOUNCE
            });
            
            // Remove animation after initial display
            setTimeout(() => {
                deliveryCircle.setOptions({ animation: null });
            }, 2000);
            
            // Add second concentric circle
            const outerCircle = new google.maps.Circle({
                strokeColor: '#fb923c',
                strokeOpacity: 0.5,
                strokeWeight: 1,
                fillColor: '#ffedd5',
                fillOpacity: 0.1,
                map: map,
                center: markerPosition,
                radius: 1500,
                clickable: false
            });
            
            // Update location text
            document.getElementById('map-location-text').textContent = displayName;
        }
        

        
        // Show other addresses as secondary markers on Google Maps
        function showOtherAddresses(selectedIndex) {
            const otherRadios = document.querySelectorAll('input[name="selected_address"]');
            
            otherRadios.forEach((radio, index) => {
                if (index !== selectedIndex && radio.checked === false) {
                    const addressString = radio.getAttribute('data-address');
                    if (addressString) {
                        geocoder.geocode(
                            { 'address': addressString },
                            function(results, status) {
                                if (status === google.maps.GeocoderStatus.OK && results[0]) {
                                    const location = results[0].geometry.location;
                                    
                                    // Create secondary marker icon
                                    const secondaryIcon = {
                                        url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                                            <svg width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                                                <circle cx="10" cy="10" r="8" fill="#9ca3af" opacity="0.7"/>
                                                <text x="10" y="14" text-anchor="middle" fill="white" font-size="10" font-family="Arial">🏠</text>
                                            </svg>
                                        `),
                                        scaledSize: new google.maps.Size(20, 20),
                                        anchor: new google.maps.Point(10, 10)
                                    };
                                    
                                    const marker = new google.maps.Marker({
                                        position: location,
                                        map: map,
                                        title: 'Alternative Address',
                                        icon: secondaryIcon,
                                        opacity: 0.7
                                    });
                                    
                                    const infoContent = `
                                        <div class="p-2 opacity-90" style="max-width: 250px;">
                                            <div class="text-xs text-gray-500 mb-1">Alternative address</div>
                                            <div class="font-medium text-gray-700">${radio.closest('label').querySelector('.font-medium').textContent.trim()}</div>
                                            <div class="text-xs text-gray-500">${addressString}</div>
                                            <div class="text-xs text-orange-600 mt-2">🚚 Click to deliver here</div>
                                        </div>
                                    `;
                                    
                                    const infoWindow = new google.maps.InfoWindow({
                                        content: infoContent
                                    });
                                    
                                    marker.addListener('click', function() {
                                        infoWindow.open(map, marker);
                                        
                                        // Auto-select this address after a short delay
                                        setTimeout(() => {
                                            radio.checked = true;
                                            updateMapForAddress(radio);
                                            
                                            // Trigger the form submission for address selection
                                            const formData = new FormData();
                                            formData.set('csrf_token', '<?= $csrf_token ?>');
                                            formData.set('selected_address', radio.value);
                                            
                                            fetch('cart.php', {
                                                method: 'POST',
                                                body: formData
                                            })
                                            .then(response => response.text())
                                            .then(html => {
                                                window.location.reload();
                                            })
                                            .catch(error => {
                                                console.error('Error selecting address:', error);
                                            });
                                        }, 1500);
                                    });
                                    
                                    secondaryMarkers.push(marker);
                                }
                            }
                        );
                    }
                }
            });
        }

        // Show default location if Google Maps geocoding fails
        function showDefaultLocation(addressString = null) {
            const defaultLocation = { lat: 40.7128, lng: -74.0060 }; // New York
            
            if (currentMarker) {
                currentMarker.setMap(null);
            }
            
            let popupContent = `
                <div class="p-2" style="max-width: 250px;">
                    <div class="font-semibold text-gray-600 mb-1">📍 Default Location</div>
                    <div class="text-sm text-gray-500">Unable to locate the address on Google Maps</div>
                    <div class="text-xs text-orange-600 mt-1">Please verify the address details</div>
                </div>
            `;
            
            let locationText = 'Address location not found';
            
            if (addressString) {
                // Try alternative geocoding with different address format
                tryAlternativeGeocoding(addressString);
                locationText = `${addressString} (Locating...)`;
                popupContent = `
                    <div class="p-2" style="max-width: 250px;">
                        <div class="font-semibold text-orange-600 mb-1">🔍 Locating Address...</div>
                        <div class="text-sm text-gray-600">${addressString}</div>
                        <div class="text-xs text-blue-600 mt-1">Trying alternative search...</div>
                    </div>
                `;
            }
            
            currentMarker = new google.maps.Marker({
                position: defaultLocation,
                map: map,
                title: 'Default Location',
                icon: {
                    path: google.maps.SymbolPath.CIRCLE,
                    scale: 8,
                    fillColor: '#9ca3af',
                    fillOpacity: 0.8,
                    strokeColor: '#6b7280',
                    strokeWeight: 2
                }
            });
            
            infoWindow.setContent(popupContent);
            infoWindow.open(map, currentMarker);
            
            map.setCenter(defaultLocation);
            map.setZoom(12);
            document.getElementById('map-location-text').textContent = locationText;
        }
        
        // Try alternative Google Maps geocoding methods
        function tryAlternativeGeocoding(addressString) {
            // Clean and format the address
            const cleanedAddress = addressString.trim()
                .replace(/\s+/g, ' ')
                .replace(/,\s*,/g, ',');
            
            // Try with just city and state for broader search
            const addressParts = cleanedAddress.split(',');
            if (addressParts.length >= 2) {
                const cityStateZip = addressParts.slice(-2).join(',').trim();
                geocodeWithFallback(cityStateZip, 'City/State search');
            }
            
            // Try with just the ZIP code if available
            const zipMatch = cleanedAddress.match(/\b\d{5}\b/);
            if (zipMatch) {
                geocodeWithFallback(zipMatch[0], 'ZIP code search');
            }
            
            // Try with just the city name
            if (addressParts.length >= 3) {
                const cityName = addressParts[addressParts.length - 2].trim();
                if (cityName) {
                    geocodeWithFallback(cityName, 'City search');
                }
            }
        }
        
        // Fallback Google Maps geocoding with different search terms
        function geocodeWithFallback(searchTerm, searchType) {
            geocoder.geocode(
                { 'address': searchTerm },
                function(results, status) {
                    if (status === google.maps.GeocoderStatus.OK && results[0]) {
                        const location = results[0].geometry.location;
                        const displayName = results[0].formatted_address || searchTerm;
                        
                        // Update the marker with found location
                        if (currentMarker) {
                            currentMarker.setMap(null);
                        }
                        
                        currentMarker = new google.maps.Marker({
                            position: location,
                            map: map,
                            title: 'Located Address',
                            icon: {
                                path: google.maps.SymbolPath.CIRCLE,
                                scale: 10,
                                fillColor: '#10b981',
                                fillOpacity: 0.8,
                                strokeColor: '#059669',
                                strokeWeight: 2
                            }
                        });
                        
                        const popupContent = `
                            <div class="p-2" style="max-width: 250px;">
                                <div class="font-semibold text-green-600 mb-1">✅ Location Found</div>
                                <div class="text-sm text-gray-600">${displayName}</div>
                                <div class="text-xs text-blue-600 mt-1">Found via ${searchType}</div>
                            </div>
                        `;
                        
                        infoWindow.setContent(popupContent);
                        infoWindow.open(map, currentMarker);
                        
                        map.setCenter(location);
                        map.setZoom(13);
                        document.getElementById('map-location-text').textContent = displayName;
                    } else {
                        console.log(`${searchType} also failed:`, status);
                    }
                }
            );
        }
        


        // Toggle fullscreen Google Maps
        function toggleFullscreenMap() {
            const mapContainer = document.getElementById('delivery-map');
            
            if (mapContainer) {
                if (mapContainer.style.position !== 'fixed') {
                    // Make fullscreen
                    mapContainer.style.position = 'fixed';
                    mapContainer.style.top = '0';
                    mapContainer.style.left = '0';
                    mapContainer.style.width = '100vw';
                    mapContainer.style.height = '100vh';
                    mapContainer.style.zIndex = '9999';
                    mapContainer.style.backgroundColor = 'white';
                    mapContainer.style.borderRadius = '0';
                    
                    // Refresh Google Maps
                    setTimeout(() => {
                        google.maps.event.trigger(map, 'resize');
                    }, 100);
                } else {
                    // Exit fullscreen
                    mapContainer.style.position = '';
                    mapContainer.style.top = '';
                    mapContainer.style.left = '';
                    mapContainer.style.width = '';
                    mapContainer.style.height = '';
                    mapContainer.style.zIndex = '';
                    mapContainer.style.backgroundColor = '';
                    mapContainer.style.borderRadius = '';
                    
                    // Refresh Google Maps
                    setTimeout(() => {
                        google.maps.event.trigger(map, 'resize');
                    }, 100);
                }
            }
        }
        
        // Handle address selection with Google Maps
        document.addEventListener('DOMContentLoaded', function() {
            // Google Maps will be initialized automatically via callback
            // Wait a bit for Google Maps to load, then load delivery address
            setTimeout(() => {
                if (typeof google !== 'undefined' && google.maps) {
                    loadDefaultAddressOnStartup();
                } else {
                    // If Google Maps is not loaded, show a message
                    console.error('Google Maps API not loaded');
                    hideLoadingStateWithError();
                }
            }, 1000);
            
            const addressRadios = document.querySelectorAll('input[name="selected_address"]');
            addressRadios.forEach(radio => {
                radio.addEventListener('change', function() {
                    const formData = new FormData();
                    formData.set('csrf_token', '<?= $csrf_token ?>');
                    formData.set('selected_address', this.value);
                    
                    fetch('cart.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.text())
                    .then(html => {
                        window.location.reload();
                    })
                    .catch(error => {
                        console.error('Error selecting address:', error);
                    });
                });
            });
        });
    </script>



    <script>
        // Load cart count on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateCartCount();
        });

        function updateCartCount() {
            fetch('../api/get_cart_count.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const cartCountElement = document.getElementById('cart-count');
                        if (cartCountElement) {
                            cartCountElement.textContent = data.count;
                            cartCountElement.style.display = data.count > 0 ? 'flex' : 'none';
                        }
                    }
                })
                .catch(error => {
                    console.error('Error updating cart count:', error);
                });
        }

        function addToCart(itemId) {
            <?php if (!$auth->isLoggedIn()): ?>
                window.location.href = 'login.php';
                return;
            <?php endif; ?>
            
            const button = event.target.closest('button');
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
            button.disabled = true;
            
            fetch('../api/add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    item_id: itemId,
                    quantity: 1
                })
            })
            .then(response => {
                console.log('Response status:', response.status);
                console.log('Response headers:', response.headers);
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('Response data:', data);
                
                if (data.success) {
                    // Show success message with cart icon
                    showNotification('Item added to cart! Taking you to cart...', 'success', 2500);
                    // Update cart count immediately
                    updateCartCount();
                    
                    // Brief delay then redirect to cart page
                    setTimeout(() => {
                        window.location.href = 'cart.php';
                    }, 2000);
                } else {
                    // Show specific error message from server
                    const errorMsg = data.message || 'Failed to add item to cart';
                    showNotification(errorMsg, 'error', 5000); // Longer display for errors
                    console.error('Server error:', errorMsg);
                }
            })
            .catch(error => {
                console.error('Network/JS Error:', error);
                let errorMsg = 'Network error. Please check your connection.';
                
                // More specific error messages
                if (error.message.includes('Failed to fetch')) {
                    errorMsg = 'Network error. Please check your internet connection.';
                } else if (error.message.includes('JSON')) {
                    errorMsg = 'Server response error. Please try again.';
                } else {
                    errorMsg = `Error: ${error.message}`;
                }
                
                showNotification(errorMsg, 'error', 5000);
            })
            .finally(() => {
                // Restore button
                button.innerHTML = originalText;
                button.disabled = false;
            });
        }

        function showNotification(message, type, duration = 4000) {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `fixed top-20 right-4 px-6 py-3 rounded-lg shadow-lg z-50 transform transition-all duration-300 ${
                type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
            }`;
            notification.innerHTML = `
                <div class="flex items-center">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} mr-2"></i>
                    <span>${message}</span>
                    ${message.includes('Redirecting') ? '<i class="fas fa-shopping-cart ml-2"></i>' : ''}
                </div>
            `;
            
            document.body.appendChild(notification);
            
            // Animate in
            setTimeout(() => {
                notification.style.transform = 'translateX(0)';
            }, 10);
            
            // Remove after specified duration (shorter for redirects)
            setTimeout(() => {
                notification.style.transform = 'translateX(400px)';
                setTimeout(() => {
                    if (notification.parentNode) {
                        document.body.removeChild(notification);
                    }
                }, 300);
            }, duration);
        }
    </script>
</body>
</html>