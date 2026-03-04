<?php
/**
 * User Addresses Page
 * 
 * Professional address management page with TailwindCSS design
 * Displays user's delivery addresses with CRUD operations
 * Integrates with existing address management system
 * 
 * @package RestaurantDelivery\views\user
 * @author RestaurantDelivery Team
 * @version 1.0.0
 */

// Include required files
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../models/UserAddress.php';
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

// Get user's addresses
$addresses = UserAddress::findByUser($userId);
$defaultAddress = UserAddress::findDefault($userId);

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

// Process form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $addressId = (int)($_POST['address_id'] ?? 0);
    
    try {
        switch ($action) {
            case 'add':
                $address = new UserAddress([
                    'user_id' => $userId,
                    'address_type' => Security::sanitizeInput($_POST['address_type'] ?? 'home'),
                    'address_line1' => Security::sanitizeInput($_POST['address_line1'] ?? ''),
                    'address_line2' => Security::sanitizeInput($_POST['address_line2'] ?? ''),
                    'city' => Security::sanitizeInput($_POST['city'] ?? ''),
                    'state' => Security::sanitizeInput($_POST['state'] ?? ''),
                    'postal_code' => Security::sanitizeInput($_POST['postal_code'] ?? ''),
                    'delivery_instructions' => Security::sanitizeInput($_POST['delivery_instructions'] ?? ''),
                    'is_default' => isset($_POST['is_default']) ? 1 : 0
                ]);
                
                if ($address->insert()) {
                    Helpers::setSuccessMessage('Address added successfully');
                    header('Location: addresses.php');
                    exit;
                } else {
                    $error = 'Failed to add address';
                }
                break;
                
            case 'edit':
                $address = UserAddress::findById($addressId);
                
                if (!$address || $address->getUserId() !== $userId) {
                    $error = 'Address not found';
                    break;
                }
                
                $address->setAddressType(Security::sanitizeInput($_POST['address_type'] ?? 'home'));
                $address->setAddressLine1(Security::sanitizeInput($_POST['address_line1'] ?? ''));
                $address->setAddressLine2(Security::sanitizeInput($_POST['address_line2'] ?? ''));
                $address->setCity(Security::sanitizeInput($_POST['city'] ?? ''));
                $address->setState(Security::sanitizeInput($_POST['state'] ?? ''));
                $address->setPostalCode(Security::sanitizeInput($_POST['postal_code'] ?? ''));
                $address->setDeliveryInstructions(Security::sanitizeInput($_POST['delivery_instructions'] ?? ''));
                $address->setIsDefault(isset($_POST['is_default']) ? 1 : 0);
                
                if ($address->update()) {
                    Helpers::setSuccessMessage('Address updated successfully');
                    header('Location: addresses.php');
                    exit;
                } else {
                    $error = 'Failed to update address';
                }
                break;
                
            case 'delete':
                $address = UserAddress::findById($addressId);
                
                if (!$address || $address->getUserId() !== $userId) {
                    $error = 'Address not found';
                    break;
                }
                
                // Don't allow deletion of default address if it's the only one
                if ($address->getIsDefault() && count($addresses) <= 1) {
                    $error = 'Cannot delete default address';
                    break;
                }
                
                if ($address->delete()) {
                    // If deleted address was default, set another as default
                    if ($address->getIsDefault()) {
                        $remainingAddresses = UserAddress::findByUser($userId);
                        if (!empty($remainingAddresses)) {
                            $newDefault = $remainingAddresses[0];
                            $newDefault->setIsDefault(1);
                            $newDefault->update();
                        }
                    }
                    
                    Helpers::setSuccessMessage('Address deleted successfully');
                    header('Location: addresses.php');
                    exit;
                } else {
                    $error = 'Failed to delete address';
                }
                break;
                
            case 'set_default':
                $address = UserAddress::findById($addressId);
                
                if (!$address || $address->getUserId() !== $userId) {
                    $error = 'Address not found';
                    break;
                }
                
                // Unset all other default addresses
                $db = Database::getInstance();
                $db->beginTransaction();
                
                try {
                    $unsetSql = "UPDATE " . TABLE_ADDRESSES . " SET is_default = 0 WHERE user_id = :user_id";
                    $unsetStmt = $db->prepare($unsetSql);
                    $unsetStmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
                    $unsetStmt->execute();
                    
                    // Set this as default
                    $address->setIsDefault(1);
                    $address->update();
                    
                    $db->commit();
                    
                    Helpers::setSuccessMessage('Default address updated');
                    header('Location: addresses.php');
                    exit;
                } catch (Exception $e) {
                    $db->rollBack();
                    $error = 'Failed to update default address';
                }
                break;
        }
    } catch (Exception $e) {
        error_log("Address operation error: " . $e->getMessage());
        $error = 'An error occurred while processing your request';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Manage your delivery addresses">
    <meta name="robots" content="noindex, nofollow">
    <title>My Addresses - Restaurant Delivery</title>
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
        .addresses-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .address-card {
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        .address-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
            border-color: #386424;
        }
        .default-badge {
            background: linear-gradient(45deg, #f97316, #ea580c);
            color: white;
            font-size: 0.75rem;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        .slide-up {
            animation: slideUp 0.3s ease-out;
        }
        @keyframes slideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .modal-overlay {
            backdrop-filter: blur(4px);
            background-color: rgba(0, 0, 0, 0.5);
        }
        .map-container {
            background: linear-gradient(135deg, #e0f2fe 0%, #bbdefb 100%);
            height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        .location-pin {
            animation: bounce 2s infinite;
        }
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-10px); }
            60% { transform: translateY(-5px); }
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    
    <!-- Background Pattern -->
    <div class="fixed inset-0 bg-gradient-to-br from-orange-50 via-white to-purple-50 opacity-50 -z-10"></div>
    
    <!-- Navigation -->
    <?php require_once __DIR__ . '/../layout/header.php'; ?>
    
    <!-- Main Content -->
    <main class="relative z-10 py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Page Header -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-20 h-20 bg-custom-color-2 rounded-full mb-4 shadow-lg">
                    <i class="fas fa-map-marker-alt text-white text-3xl"></i>
                </div>
                <h1 class="text-3xl font-bold text-gray-900 mb-2">My Addresses</h1>
                <p class="text-gray-600">
                    Manage your delivery addresses for quick checkout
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

            <!-- Add New Address Button -->
            <div class="text-center mb-8">
                <button onclick="showAddAddressModal()" 
                        class="bg-custom-color-2 text-white px-8 py-3 rounded-lg font-semibold hover:bg-orange-700 transition-all duration-200 transform hover:scale-105 shadow-lg">
                    <i class="fas fa-plus mr-3"></i>
                    Add New Address
                </button>
            </div>

            <?php if (empty($addresses)): ?>
                <!-- Empty State -->
                <div class="text-center py-16">
                    <div class="inline-flex items-center justify-center w-32 h-32 bg-gray-200 rounded-full mb-6">
                        <i class="fas fa-map-marked-alt text-gray-400 text-5xl"></i>
                    </div>
                    <h2 class="text-2xl font-semibold text-gray-700 mb-3">No addresses yet</h2>
                    <p class="text-gray-500 mb-8 max-w-md mx-auto">
                        Add your first delivery address to make checkout faster and easier!
                    </p>
                    <button onclick="showAddAddressModal()" 
                            class="inline-flex items-center bg-custom-color-2 text-white px-8 py-3 rounded-lg font-semibold hover:bg-orange-700 transition-colors duration-200 transform hover:scale-105">
                        <i class="fas fa-plus mr-3"></i>
                        Add Your First Address
                    </button>
                </div>
            <?php else: ?>
                <!-- Addresses Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                    <?php foreach ($addresses as $address): ?>
                        <div class="address-card bg-white rounded-xl shadow-lg overflow-hidden <?= $address->getIsDefault() ? 'ring-2 ring-orange-400 ring-offset-2' : '' ?>">
                            <div class="bg-gradient-to-r <?= $address->getIsDefault() ? 'from-custom-color-2 to-red-600' : 'from-gray-600 to-gray-700' ?> px-6 py-4 text-white">
                                <div class="flex justify-between items-start">
                                    <div class="flex-1">
                                        <h3 class="text-lg font-semibold mb-1 capitalize"><?= htmlspecialchars($address->getAddressType()) ?></h3>
                                        <p class="text-sm opacity-90">
                                            <?php if ($address->getIsDefault()): ?>
                                                <i class="fas fa-star mr-1"></i> Default Address
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span class="default-badge" <?= $address->getIsDefault() ? '' : 'hidden' ?>>
                                            <i class="fas fa-home mr-1"></i>Default
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="p-6">
                                <!-- Address Details -->
                                <div class="space-y-3 mb-4">
                                    <div class="flex items-start">
                                        <i class="fas fa-map-pin text-orange-500 mt-1 mr-3 w-5 text-center"></i>
                                        <div class="flex-1">
                                            <p class="text-gray-900 font-medium"><?= htmlspecialchars($address->getAddressLine1()) ?></p>
                                            <?php if ($address->getAddressLine2()): ?>
                                                <p class="text-gray-900 font-medium"><?= htmlspecialchars($address->getAddressLine2()) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="flex items-start">
                                        <i class="fas fa-city text-orange-500 mt-1 mr-3 w-5 text-center"></i>
                                        <div class="flex-1">
                                            <p class="text-gray-900 font-medium"><?= htmlspecialchars($address->getCity()) ?>, <?= htmlspecialchars($address->getState()) ?> <?= htmlspecialchars($address->getPostalCode()) ?></p>
                                        </div>
                                    </div>
                                    
                                    <?php if ($address->getDeliveryInstructions()): ?>
                                        <div class="flex items-start">
                                            <i class="fas fa-info-circle text-orange-500 mt-1 mr-3 w-5 text-center"></i>
                                            <div class="flex-1">
                                                <p class="text-gray-600 text-sm italic">
                                                    <?= htmlspecialchars($address->getDeliveryInstructions()) ?>
                                                </p>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Map Placeholder -->
                                <div class="map-container rounded-lg mb-4">
                                    <div class="text-center">
                                        <i class="fas fa-map-marked-alt text-4xl text-orange-400 location-pin"></i>
                                        <p class="text-gray-500 mt-2 text-sm">Location preview</p>
                                    </div>
                                </div>
                                
                                <!-- Action Buttons -->
                                <div class="flex justify-between items-center pt-4 border-t">
                                    <div class="flex space-x-2">
                                        <button onclick="editAddress(<?= $address->getId() ?>)" 
                                                class="bg-blue-50 text-blue-600 px-3 py-2 rounded-lg text-sm font-medium hover:bg-blue-100 transition-colors duration-200">
                                            <i class="fas fa-edit mr-1"></i>
                                            Edit
                                        </button>
                                        
                                        <?php if (!$address->getIsDefault()): ?>
                                            <button onclick="setDefaultAddress(<?= $address->getId() ?>, '<?= htmlspecialchars($address->getAddressType()) ?>')" 
                                                    class="bg-green-50 text-green-600 px-3 py-2 rounded-lg text-sm font-medium hover:bg-green-100 transition-colors duration-200">
                                                <i class="fas fa-star mr-1"></i>
                                                Set Default
                                            </button>
                                        <?php endif; ?>
                                        
                                        <?php if (count($addresses) > 1): ?>
                                            <button onclick="deleteAddress(<?= $address->getId() ?>, '<?= htmlspecialchars($address->getAddressLine1()) ?>')" 
                                                    class="bg-red-50 text-red-600 px-3 py-2 rounded-lg text-sm font-medium hover:bg-red-100 transition-colors duration-200">
                                                <i class="fas fa-trash mr-1"></i>
                                                Delete
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="text-xs text-gray-500">
                                        Added <?= date('M j, Y', strtotime($address->getCreatedAt())) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Delivery Zone Info -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
                <h3 class="text-lg font-semibold text-blue-900 mb-4">
                    <i class="fas fa-truck mr-2"></i>
                    Delivery Information
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h4 class="font-medium text-blue-800 mb-3">Delivery Areas</h4>
                        <div class="space-y-2 text-sm text-blue-700">
                            <div class="flex items-center">
                                <i class="fas fa-map-marker-alt mr-2 text-green-500"></i>
                                <span>Zone Center (0-3km)</span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-map-marker-alt mr-2 text-blue-500"></i>
                                <span>Zone Near (3-6km)</span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-map-marker-alt mr-2 text-orange-500"></i>
                                <span>Zone Far (6-10km)</span>
                            </div>
                        </div>
                    </div>
                    <div>
                        <h4 class="font-medium text-blue-800 mb-3">Delivery Times</h4>
                        <div class="space-y-2 text-sm text-blue-700">
                            <div class="flex items-center">
                                <i class="fas fa-clock mr-2"></i>
                                <span><?= BUSINESS_OPEN_TIME ?> - <?= BUSINESS_CLOSE_TIME ?></span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-coffee mr-2"></i>
                                <span>Break: <?= BUSINESS_BREAK_START ?> - <?= BUSINESS_BREAK_END ?></span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-bolt mr-2 text-green-500"></i>
                                <span>Est. Delivery: 30-45 minutes</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Add/Edit Address Modal -->
    <div id="addressModal" class="fixed inset-0 z-50 hidden">
        <div class="modal-overlay absolute inset-0" onclick="closeAddressModal()"></div>
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto relative">
                <div class="sticky top-0 bg-white border-b p-4 flex justify-between items-center">
                    <h3 class="text-lg font-semibold text-gray-900" id="modalTitle">Add New Address</h3>
                    <button onclick="closeAddressModal()" 
                            class="text-gray-400 hover:text-gray-600 transition-colors duration-200">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                <div class="p-6">
                    <form id="addressForm" class="space-y-4">
                        <input type="hidden" name="address_id" id="editAddressId" value="">
                        <input type="hidden" name="action" id="formAction" value="add">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Address Type</label>
                                <select name="address_type" id="addressType" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                                    <option value="home">Home</option>
                                    <option value="office">Office</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Postal Code</label>
                                <input type="text" name="postal_code" id="postalCode" required maxlength="20"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                       placeholder="Enter postal code">
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Address Line 1 *</label>
                            <input type="text" name="address_line1" id="addressLine1" required maxlength="255"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                   placeholder="Street address, apartment number">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Address Line 2</label>
                            <input type="text" name="address_line2" id="addressLine2" maxlength="255"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                   placeholder="Landmark, building name">
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">City *</label>
                                <input type="text" name="city" id="city" required maxlength="100"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                       placeholder="City name">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">State *</label>
                                <input type="text" name="state" id="state" required maxlength="100"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                       placeholder="State name">
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Delivery Instructions</label>
                            <textarea name="delivery_instructions" id="deliveryInstructions" rows="3" maxlength="500"
                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent resize-none"
                                      placeholder="Any special delivery instructions..."></textarea>
                            <p class="text-xs text-gray-500 mt-1">
                                Let us know about nearby landmarks, gate codes, or special delivery requirements
                            </p>
                        </div>
                        
                        <div class="flex items-center">
                            <input type="checkbox" name="is_default" id="isDefault" value="1"
                                   class="mt-1 mr-3 h-4 w-4 text-custom-color-2 border-gray-300 rounded focus:ring-orange-500">
                            <label for="isDefault" class="text-sm text-gray-700">
                                Set as default delivery address
                            </label>
                        </div>
                        
                        <div class="flex space-x-3 pt-4">
                            <button type="submit" 
                                    class="flex-1 bg-custom-color-2 text-white py-2 px-4 rounded-lg font-medium hover:bg-orange-700 transition-colors duration-200">
                                <i class="fas fa-save mr-2"></i>
                                <span id="submitButtonText">Save Address</span>
                            </button>
                            <button type="button" onclick="closeAddressModal()" 
                                    class="flex-1 bg-gray-200 text-gray-700 py-2 px-4 rounded-lg font-medium hover:bg-gray-300 transition-colors duration-200">
                                <i class="fas fa-times mr-2"></i>
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
        <div class="bg-white rounded-lg p-6 flex flex-col items-center">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-custom-color-2 mb-4"></div>
            <p class="text-gray-700">Processing...</p>
        </div>
    </div>

    <!-- Load main.js for common functions -->
    <script src="<?= BASE_URL ?>/public/js/main.js"></script>
    <script id="addressData" type="application/json">
        <?php
        $addressData = [];
        foreach ($addresses as $addr) {
            $addressData[$addr->getId()] = [
                'address_type' => $addr->getAddressType(),
                'address_line1' => $addr->getAddressLine1(),
                'address_line2' => $addr->getAddressLine2(),
                'city' => $addr->getCity(),
                'state' => $addr->getState(),
                'postal_code' => $addr->getPostalCode(),
                'delivery_instructions' => $addr->getDeliveryInstructions(),
                'is_default' => $addr->getIsDefault()
            ];
        }
        echo json_encode($addressData);
        ?>
    </script>
</body>
</html>