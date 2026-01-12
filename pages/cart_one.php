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

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - Restaurant Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-2xl font-bold text-orange-600">🍽️ Restaurant</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="../index.php" class="text-gray-700 hover:text-orange-600">Home</a>
                    <a href="new_menu.php" class="text-gray-700 hover:text-orange-600">Menu</a>
                    <a href="profile.php" class="text-gray-700 hover:text-orange-600">Profile</a>
                    <a href="addresses.php" class="text-gray-700 hover:text-orange-600">Addresses</a>
                    <a href="cart.php" class="bg-orange-600 text-white px-4 py-2 rounded-md hover:bg-orange-700">
                        <i class="fas fa-shopping-cart"></i> Cart (<?= $cartSummary['item_count'] ?>)
                    </a>
                    <a href="../auth/logout.php" class="text-gray-700 hover:text-orange-600">Logout</a>
                </div>
            </div>
        </div>
    </nav>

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
                    
                    <!-- Existing Addresses -->
                    <?php if (!empty($addresses)): ?>
                        <div class="space-y-3 mb-6">
                            <?php foreach ($addresses as $address): ?>
                                <label class="flex items-start p-4 border rounded-lg cursor-pointer hover:bg-gray-50 transition-colors">
                                    <input type="radio" name="selected_address" value="<?= $address['id'] ?>" 
                                           class="mt-1 mr-3"
                                           <?= ($address['is_default'] || ($selectedAddressId === $address['id'])) ? 'checked' : '' ?>>
                                    <div class="flex-1">
                                        <div class="flex items-center space-x-2 mb-1">
                                            <span class="font-medium text-gray-900">
                                                <?= htmlspecialchars($address['address_type']) ?>
                                            </span>
                                            <?php if ($address['is_default']): ?>
                                                <span class="bg-green-100 text-green-800 text-xs px-2 py-1 rounded-full">Default</span>
                                            <?php endif; ?>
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
        
        // Handle address selection
        document.addEventListener('DOMContentLoaded', function() {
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
    </script>
</body>
</html>