<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: pages/login.php');
    exit;
}

$user = $auth->getCurrentUser();
$addresses = [];
$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!Security::verifyCSRFToken($csrf_token)) {
        $errorMessage = 'Invalid request';
    } else {
        try {
            $db = new Database();
            
            if (isset($_POST['add_address'])) {
                $addressType = Security::sanitizeInput($_POST['address_type'] ?? 'home');
                $addressLine1 = Security::sanitizeInput($_POST['address_line1'] ?? '');
                $addressLine2 = Security::sanitizeInput($_POST['address_line2'] ?? '');
                $city = Security::sanitizeInput($_POST['city'] ?? '');
                $state = Security::sanitizeInput($_POST['state'] ?? '');
                $postalCode = Security::sanitizeInput($_POST['postal_code'] ?? '');
                $deliveryInstructions = Security::sanitizeInput($_POST['delivery_instructions'] ?? '');
                $latitude = $_POST['latitude'] ?? null;
                $longitude = $_POST['longitude'] ?? null;
                
                if (empty($addressLine1) || empty($city) || empty($state) || empty($postalCode)) {
                    $errorMessage = 'Required fields are missing';
                } else {
                    $db->beginTransaction();
                    
                    if (isset($_POST['is_default']) && $_POST['is_default'] === '1') {
                        $updateSql = "UPDATE user_addresses SET is_default = FALSE WHERE user_id = :user_id";
                        $updateStmt = $db->prepare($updateSql);
                        $updateStmt->bindParam(':user_id', $user['id']);
                        $updateStmt->execute();
                    }
                    
                    $sql = "INSERT INTO user_addresses 
                            (user_id, address_type, address_line1, address_line2, city, state, postal_code, 
                             delivery_instructions, latitude, longitude, is_default) 
                            VALUES (:user_id, :address_type, :address_line1, :address_line2, :city, :state, 
                                   :postal_code, :delivery_instructions, :latitude, :longitude, :is_default)";
                    
                    $stmt = $db->prepare($sql);
                    $stmt->bindParam(':user_id', $user['id']);
                    $stmt->bindParam(':address_type', $addressType);
                    $stmt->bindParam(':address_line1', $addressLine1);
                    $stmt->bindParam(':address_line2', $addressLine2);
                    $stmt->bindParam(':city', $city);
                    $stmt->bindParam(':state', $state);
                    $stmt->bindParam(':postal_code', $postalCode);
                    $stmt->bindParam(':delivery_instructions', $deliveryInstructions);
                    $stmt->bindParam(':latitude', $latitude);
                    $stmt->bindParam(':longitude', $longitude);
                    $stmt->bindValue(':is_default', isset($_POST['is_default']) ? 1 : 0, PDO::PARAM_INT);
                    
                    if ($stmt->execute()) {
                        $db->commit();
                        $successMessage = 'Address added successfully';
                    } else {
                        $db->rollback();
                        $errorMessage = 'Failed to add address';
                    }
                }
            }
            
            if (isset($_POST['edit_address'])) {
                $addressId = $_POST['address_id'] ?? 0;
                $addressType = Security::sanitizeInput($_POST['address_type'] ?? 'home');
                $addressLine1 = Security::sanitizeInput($_POST['address_line1'] ?? '');
                $addressLine2 = Security::sanitizeInput($_POST['address_line2'] ?? '');
                $city = Security::sanitizeInput($_POST['city'] ?? '');
                $state = Security::sanitizeInput($_POST['state'] ?? '');
                $postalCode = Security::sanitizeInput($_POST['postal_code'] ?? '');
                $deliveryInstructions = Security::sanitizeInput($_POST['delivery_instructions'] ?? '');
                
                if (empty($addressLine1) || empty($city) || empty($state) || empty($postalCode)) {
                    $errorMessage = 'Required fields are missing';
                } else {
                    $db->beginTransaction();
                    
                    if (isset($_POST['is_default']) && $_POST['is_default'] === '1') {
                        $updateSql = "UPDATE user_addresses SET is_default = FALSE WHERE user_id = :user_id AND id != :address_id";
                        $updateStmt = $db->prepare($updateSql);
                        $updateStmt->bindParam(':user_id', $user['id']);
                        $updateStmt->bindParam(':address_id', $addressId);
                        $updateStmt->execute();
                    }
                    
                    $sql = "UPDATE user_addresses 
                            SET address_type = :address_type, address_line1 = :address_line1, address_line2 = :address_line2,
                                city = :city, state = :state, postal_code = :postal_code, delivery_instructions = :delivery_instructions,
                                is_default = :is_default, updated_at = NOW()
                            WHERE id = :address_id AND user_id = :user_id";
                    
                    $stmt = $db->prepare($sql);
                    $stmt->bindParam(':address_id', $addressId);
                    $stmt->bindParam(':user_id', $user['id']);
                    $stmt->bindParam(':address_type', $addressType);
                    $stmt->bindParam(':address_line1', $addressLine1);
                    $stmt->bindParam(':address_line2', $addressLine2);
                    $stmt->bindParam(':city', $city);
                    $stmt->bindParam(':state', $state);
                    $stmt->bindParam(':postal_code', $postalCode);
                    $stmt->bindParam(':delivery_instructions', $deliveryInstructions);
                    $stmt->bindValue(':is_default', isset($_POST['is_default']) ? 1 : 0, PDO::PARAM_INT);
                    
                    if ($stmt->execute()) {
                        $db->commit();
                        $successMessage = 'Address updated successfully';
                    } else {
                        $db->rollback();
                        $errorMessage = 'Failed to update address';
                    }
                }
            }
            
            if (isset($_POST['delete_address'])) {
                $addressId = $_POST['address_id'] ?? 0;
                
                $sql = "DELETE FROM user_addresses WHERE id = :address_id AND user_id = :user_id";
                $stmt = $db->prepare($sql);
                $stmt->bindParam(':address_id', $addressId);
                $stmt->bindParam(':user_id', $user['id']);
                
                if ($stmt->execute()) {
                    $successMessage = 'Address deleted successfully';
                } else {
                    $errorMessage = 'Failed to delete address';
                }
            }
            
            if (isset($_POST['set_default'])) {
                $addressId = $_POST['address_id'] ?? 0;
                
                $db->beginTransaction();
                
                $updateSql = "UPDATE user_addresses SET is_default = FALSE WHERE user_id = :user_id";
                $updateStmt = $db->prepare($updateSql);
                $updateStmt->bindParam(':user_id', $user['id']);
                $updateStmt->execute();
                
                $setSql = "UPDATE user_addresses SET is_default = TRUE WHERE id = :address_id AND user_id = :user_id";
                $setStmt = $db->prepare($setSql);
                $setStmt->bindParam(':address_id', $addressId);
                $setStmt->bindParam(':user_id', $user['id']);
                
                if ($setStmt->execute()) {
                    $db->commit();
                    $successMessage = 'Default address updated';
                } else {
                    $db->rollback();
                    $errorMessage = 'Failed to set default address';
                }
            }
            
        } catch (PDOException $e) {
            if (isset($db) && $db) {
                $db->rollback();
            }
            error_log("Address management error: " . $e->getMessage());
            $errorMessage = 'An error occurred. Please try again.';
        }
    }
}

try {
    $db = new Database();
    $sql = "SELECT * FROM user_addresses WHERE user_id = :user_id ORDER BY is_default DESC, created_at DESC";
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
    $addresses = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $errorMessage = 'Failed to load addresses';
}
?>

<!-- header -->
<?php include('layout/header.php');?>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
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

        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-900">My Addresses</h2>
            <button onclick="showAddAddressForm()" class="bg-orange-600 text-white px-4 py-2 rounded-md hover:bg-orange-700 transition duration-300">
                <i class="fas fa-plus"></i> Add New Address
            </button>
        </div>

        <!-- Existing Addresses -->
        <div class="space-y-4 mb-8">
            <?php if (empty($addresses)): ?>
                <div class="bg-white rounded-lg shadow-md p-8 text-center">
                    <i class="fas fa-map-marker-alt text-gray-400 text-4xl mb-4"></i>
                    <p class="text-gray-600 mb-4">No addresses found. Add your first delivery address.</p>
                    <button onclick="showAddAddressForm()" class="bg-orange-600 text-white px-6 py-2 rounded-md hover:bg-orange-700 transition duration-300">
                        Add Address
                    </button>
                </div>
            <?php else: ?>
                <?php foreach ($addresses as $address): ?>
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <div class="flex justify-between items-start">
                            <div class="flex-1">
                                <div class="flex items-center space-x-2 mb-2">
                                    <h3 class="text-lg font-semibold">
                                        <?= htmlspecialchars(ucfirst($address['address_type'])) ?>
                                    </h3>
                                    <?php if ($address['is_default']): ?>
                                        <span class="bg-green-100 text-green-800 text-xs px-2 py-1 rounded">Default</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-gray-700 mb-1"><?= htmlspecialchars($address['address_line1']) ?></p>
                                <?php if ($address['address_line2']): ?>
                                    <p class="text-gray-700 mb-1"><?= htmlspecialchars($address['address_line2']) ?></p>
                                <?php endif; ?>
                                <p class="text-gray-700 mb-1">
                                    <?= htmlspecialchars($address['city']) ?>, <?= htmlspecialchars($address['state']) ?> <?= htmlspecialchars($address['postal_code']) ?>
                                </p>
                                <?php if ($address['delivery_instructions']): ?>
                                    <p class="text-sm text-gray-600 mt-2">
                                        <i class="fas fa-info-circle"></i> <?= htmlspecialchars($address['delivery_instructions']) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                            <div class="flex space-x-2">
                                <?php if (!$address['is_default']): ?>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                                        <input type="hidden" name="address_id" value="<?= $address['id'] ?>">
                                        <button type="submit" name="set_default" 
                                                class="text-blue-600 hover:text-blue-800 text-sm">
                                            Set Default
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <button onclick="editAddress(<?= htmlspecialchars(json_encode($address)) ?>)" 
                                        class="text-orange-600 hover:text-orange-800 text-sm">
                                    Edit
                                </button>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                                    <input type="hidden" name="address_id" value="<?= $address['id'] ?>">
                                    <button type="submit" name="delete_address" 
                                            onclick="return confirm('Are you sure you want to delete this address?')"
                                            class="text-red-600 hover:text-red-800 text-sm">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Add/Edit Address Modal -->
        <div id="addressModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-lg max-w-md w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold" id="modalTitle">Add New Address</h3>
                        <button onclick="closeAddressModal()" class="text-gray-500 hover:text-gray-700">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    
                    <form method="POST" id="addressForm">
                        <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                        <input type="hidden" name="address_id" id="addressId" value="">
                        
                        <div class="space-y-4">
                            <div>
                                <label for="address_type" class="block text-sm font-medium text-gray-700 mb-1">Address Type</label>
                                <select id="address_type" name="address_type" required
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-orange-500 focus:border-orange-500">
                                    <option value="home">Home</option>
                                    <option value="office">Office</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            
                            <div>
                                <label for="address_line1" class="block text-sm font-medium text-gray-700 mb-1">Address Line 1 *</label>
                                <input type="text" id="address_line1" name="address_line1" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-orange-500 focus:border-orange-500">
                            </div>
                            
                            <div>
                                <label for="address_line2" class="block text-sm font-medium text-gray-700 mb-1">Address Line 2</label>
                                <input type="text" id="address_line2" name="address_line2"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-orange-500 focus:border-orange-500">
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label for="city" class="block text-sm font-medium text-gray-700 mb-1">City *</label>
                                    <input type="text" id="city" name="city" required
                                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-orange-500 focus:border-orange-500">
                                </div>
                                <div>
                                    <label for="state" class="block text-sm font-medium text-gray-700 mb-1">State *</label>
                                    <input type="text" id="state" name="state" required
                                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-orange-500 focus:border-orange-500">
                                </div>
                            </div>
                            
                            <div>
                                <label for="postal_code" class="block text-sm font-medium text-gray-700 mb-1">Postal Code *</label>
                                <input type="text" id="postal_code" name="postal_code" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-orange-500 focus:border-orange-500">
                            </div>
                            
                            <div>
                                <label for="delivery_instructions" class="block text-sm font-medium text-gray-700 mb-1">Delivery Instructions</label>
                                <textarea id="delivery_instructions" name="delivery_instructions" rows="3"
                                          class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-orange-500 focus:border-orange-500"></textarea>
                            </div>
                            
                            <div class="flex items-center">
                                <input type="checkbox" id="is_default" name="is_default" value="1"
                                       class="h-4 w-4 text-orange-600 focus:ring-orange-500 border-gray-300 rounded">
                                <label for="is_default" class="ml-2 block text-sm text-gray-900">
                                    Set as default address
                                </label>
                            </div>
                            
                            <div class="flex space-x-4">
                                <button type="submit" name="add_address" id="submitBtn"
                                        class="flex-1 bg-orange-600 text-white py-2 rounded-md hover:bg-orange-700 transition duration-300">
                                    Add Address
                                </button>
                                <button type="button" onclick="closeAddressModal()"
                                        class="flex-1 bg-gray-300 text-gray-700 py-2 rounded-md hover:bg-gray-400 transition duration-300">
                                    Cancel
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8 mt-12">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p>&copy; 2024 Restaurant Delivery. All rights reserved.</p>
        </div>
    </footer>

    <script>
        function showAddAddressForm() {
            document.getElementById('modalTitle').textContent = 'Add New Address';
            document.getElementById('submitBtn').textContent = 'Add Address';
            document.getElementById('submitBtn').name = 'add_address';
            document.getElementById('addressForm').reset();
            document.getElementById('addressId').value = '';
            document.getElementById('addressModal').classList.remove('hidden');
        }

        function editAddress(address) {
            document.getElementById('modalTitle').textContent = 'Edit Address';
            document.getElementById('submitBtn').textContent = 'Update Address';
            document.getElementById('submitBtn').name = 'edit_address';
            
            document.getElementById('addressId').value = address.id;
            document.getElementById('address_type').value = address.address_type;
            document.getElementById('address_line1').value = address.address_line1;
            document.getElementById('address_line2').value = address.address_line2 || '';
            document.getElementById('city').value = address.city;
            document.getElementById('state').value = address.state;
            document.getElementById('postal_code').value = address.postal_code;
            document.getElementById('delivery_instructions').value = address.delivery_instructions || '';
            document.getElementById('is_default').checked = address.is_default === 1;
            
            document.getElementById('addressModal').classList.remove('hidden');
        }

        function closeAddressModal() {
            document.getElementById('addressModal').classList.add('hidden');
        }

        // Close modal when clicking outside
        document.getElementById('addressModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeAddressModal();
            }
        });
    </script>
</body>
</html>