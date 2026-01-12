<?php
// Delivery Profile Management
// Define __DIR__ constant if not defined
if (!defined('__DIR__')) {
    define('__DIR__', dirname(__FILE__));
}

require_once __DIR__ . '/config/Database.php';

// Temporarily bypass authentication - set mock delivery staff session
$_SESSION['delivery_staff_id'] = 1;
$delivery_staff_id = $_SESSION['delivery_staff_id'];
$error = '';
$success = '';

// Initialize database connection
$db = new Database();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $name = htmlspecialchars(trim($_POST['name'] ?? ''));
        $email = htmlspecialchars(trim($_POST['email'] ?? ''));
        
        try {
            // Update delivery staff basic info
            $stmt = $db->prepare("
                UPDATE delivery_staff 
                SET name = ?, email = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$name, $email, $delivery_staff_id]);
            
            $success = "Profile updated successfully!";
            
        } catch (Exception $e) {
            $error = "Failed to update profile: " . $e->getMessage();
        }
    }
    
    if ($action === 'update_profile_details') {
        $name = htmlspecialchars(trim($_POST['name'] ?? ''));
        $email = htmlspecialchars(trim($_POST['email'] ?? ''));
        $vehicle_type = htmlspecialchars(trim($_POST['vehicle_type'] ?? ''));
        $vehicle_number = htmlspecialchars(trim($_POST['vehicle_number'] ?? ''));
        $license_number = htmlspecialchars(trim($_POST['license_number'] ?? ''));
        $license_expiry = $_POST['license_expiry'] ?? '';
        
        try {
            // Check if delivery_profiles table exists and has data
            $check_stmt = $db->prepare("SHOW TABLES LIKE 'delivery_profiles'");
            $check_stmt->execute();
            $profiles_table_exists = $check_stmt->fetch() !== false;
            
            if ($profiles_table_exists) {
                // Try to update existing profile or insert new one
                $check_profile = $db->prepare("SELECT id FROM delivery_profiles WHERE delivery_staff_id = ?");
                $check_profile->execute([$delivery_staff_id]);
                $existing_profile = $check_profile->fetch();
                
                if ($existing_profile) {
                    // Update existing delivery profile
                    $stmt = $db->prepare("
                        UPDATE delivery_profiles 
                        SET vehicle_type = ?, vehicle_number = ?, license_number = ?, license_expiry = ?, updated_at = NOW() 
                        WHERE delivery_staff_id = ?
                    ");
                    $stmt->execute([$vehicle_type, $vehicle_number, $license_number, $license_expiry, $delivery_staff_id]);
                } else {
                    // Insert new delivery profile
                    $stmt = $db->prepare("
                        INSERT INTO delivery_profiles (delivery_staff_id, vehicle_type, vehicle_number, license_number, license_expiry) 
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$delivery_staff_id, $vehicle_type, $vehicle_number, $license_number, $license_expiry]);
                }
            }
            
            // Update basic delivery staff info
            $stmt = $db->prepare("
                UPDATE delivery_staff 
                SET name = ?, email = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$name, $email, $delivery_staff_id]);
            
            $success = "Profile updated successfully!";
            
        } catch (Exception $e) {
            $error = "Failed to update profile: " . $e->getMessage();
        }
    }
}

// Get current delivery staff info
try {
    $stmt = $db->prepare("
        SELECT ds.* 
        FROM delivery_staff ds
        WHERE ds.id = ?
    ");
    $stmt->execute([$delivery_staff_id]);
    $delivery_staff = $stmt->fetch();
    
    // Try to get delivery profile info if table exists
    if ($delivery_staff) {
        $check_stmt = $db->prepare("SHOW TABLES LIKE 'delivery_profiles'");
        $check_stmt->execute();
        $profiles_table_exists = $check_stmt->fetch() !== false;
        
        if ($profiles_table_exists) {
            $profile_stmt = $db->prepare("
                SELECT * FROM delivery_profiles WHERE delivery_staff_id = ?
            ");
            $profile_stmt->execute([$delivery_staff_id]);
            $delivery_profile = $profile_stmt->fetch();
            
            if ($delivery_profile) {
                // Merge profile info into delivery_staff array
                $delivery_staff = array_merge($delivery_staff, $delivery_profile);
            }
        }
    }
    
} catch (Exception $e) {
    $delivery_staff = null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Restaurant Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <!-- Header -->
    <header class="bg-orange-600 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <i class="fas fa-user-circle text-2xl mr-3"></i>
                    <h1 class="text-xl font-bold text-white"><?php echo htmlspecialchars($delivery_staff['name'] ?? 'Delivery Staff'); ?></h1>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-orange-200">
                        <i class="fas fa-phone mr-2"></i><?php echo htmlspecialchars($delivery_staff['phone'] ?? ''); ?>
                    </span>
                    <form method="POST" action="delivery_login.php">
                        <input type="hidden" name="action" value="logout">
                        <button type="submit" class="text-orange-200 hover:text-white px-3 py-2 rounded text-sm">
                            <i class="fas fa-sign-out-alt mr-1"></i> Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <!-- Success/Error Messages -->
        <?php if (isset($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <i class="fas fa-check-circle mr-2"></i><?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <i class="fas fa-exclamation-circle mr-2"></i><?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Profile Actions -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <a href="delivery_dashboard.php" class="bg-white rounded-lg shadow p-6 hover:shadow-md transition-shadow text-center">
                <i class="fas fa-tachometer-alt text-orange-600 text-2xl mb-2"></i>
                <h3 class="font-semibold">Dashboard</h3>
                <p class="text-gray-600 text-sm">View today's orders</p>
            </a>
            
            <div class="bg-white rounded-lg shadow p-6 hover:shadow-md transition-shadow text-center">
                <i class="fas fa-user text-orange-600 text-2xl mb-2"></i>
                <h3 class="font-semibold">My Profile</h3>
                <p class="text-gray-600">Update your information</p>
            </div>
            
            <a href="#" class="bg-white rounded-lg shadow p-6 hover:shadow-md transition-shadow text-center">
                <i class="fas fa-history text-orange-600 text-2xl mb-2"></i>
                <h3 class="font-semibold">Delivery History</h3>
                <p class="text-gray-600">View past deliveries</p>
            </a>
            
            <a href="#" class="bg-white rounded-lg shadow p-6 hover:shadow-md transition-shadow text-center">
                <i class="fas fa-cog text-orange-600 text-2xl mb-2"></i>
                <h3 class="font-semibold">Settings</h3>
                <p class="text-gray-600">App preferences</p>
            </a>
        </div>

        <!-- Profile Information -->
        <div class="bg-white rounded-lg shadow mb-8">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-900">My Profile</h2>
            </div>
            
            <div class="px-6 py-4 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Basic Information -->
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Basic Information</h3>
                        
                        <div class="space-y-4">
                            <div>
                                <p class="text-sm text-gray-600">Full Name</p>
                                <p class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($delivery_staff['name'] ?? 'Not provided'); ?></p>
                            </div>
                            
                            <div>
                                <p class="text-sm text-gray-600">Phone Number</p>
                                <p class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($delivery_staff['phone'] ?? 'Not provided'); ?></p>
                            </div>
                            
                            <div>
                                <p class="text-sm text-gray-600">Email Address</p>
                                <p class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($delivery_staff['email'] ?? 'Not provided'); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Vehicle Information -->
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Vehicle Information</h3>
                        
                        <?php if (!empty($delivery_staff['vehicle_type'])): ?>
                            <div class="space-y-4">
                                <div>
                                    <p class="text-sm text-gray-600">Vehicle Type</p>
                                    <p class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($delivery_staff['vehicle_type'] ?? ''); ?></p>
                                </div>
                                
                                <div>
                                    <p class="text-sm text-gray-600">Vehicle Number</p>
                                    <p class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($delivery_staff['vehicle_number'] ?? 'Not provided'); ?></p>
                                </div>
                                
                                <div>
                                    <p class="text-sm text-gray-600">License Number</p>
                                    <p class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($delivery_staff['license_number'] ?? 'Not provided'); ?></p>
                                </div>
                                
                                <div>
                                    <p class="text-sm text-gray-600">License Expires</p>
                                    <p class="text-lg font-semibold text-gray-900"><?php echo $delivery_staff['license_expiry'] ? date('F j, Y', strtotime($delivery_staff['license_expiry'])) : 'Not provided'; ?></p>
                                </div>
                            </div>
                        <?php else: ?>
                            <p class="text-gray-500">No vehicle information provided</p>
                        <?php endif; ?>
                        <button onclick="openVehicleModal()" class="mt-4 text-sm text-blue-600 hover:text-blue-800">Edit Vehicle Info</button>
                    </div>
                </div>

                <!-- Additional Information -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Account Status</h3>
                        <p class="text-sm text-gray-600">Account: Active</p>
                        <button onclick="openProfileModal()" class="mt-2 text-sm text-blue-600 hover:text-blue-800">Edit Basic Info</button>
                    </div>

                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Delivery Zone</h3>
                        <p class="text-lg font-semibold text-gray-900">Not assigned</p>
                    </div>
                    
                    <div>
                        <p class="text-sm text-gray-600">Member Since</p>
                        <p class="text-lg font-semibold text-gray-900"><?php echo date('F j, Y', strtotime($delivery_staff['created_at'])); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Profile Modal -->
    <div id="profileModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Update Profile</h3>
                <form id="profileUpdateForm" method="POST" action="delivery_profile.php">
                    <input type="hidden" name="action" value="update_profile">
                    <input type="hidden" name="csrf_token" value="<?php echo md5(time()); ?>">
                    
                    <div class="mt-2 px-7 py-3">
                        <label for="name" class="block text-sm font-medium text-gray-700">Full Name</label>
                        <input 
                            type="text" 
                            id="name" 
                            name="name" 
                            value="<?php echo htmlspecialchars($delivery_staff['name']); ?>"
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-orange-500 focus:border-orange-500 sm:text-sm px-3 py-2 border"
                        />
                    </div>

                    <div class="mt-4 px-7 py-3">
                        <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            value="<?php echo htmlspecialchars($delivery_staff['email']); ?>"
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-orange-500 focus:border-orange-500 sm:text-sm px-3 py-2 border"
                        />
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="w-full bg-orange-600 text-white px-4 py-2 rounded-md hover:bg-orange-700">Update Basic Info</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Vehicle Profile Modal -->
    <div id="vehicleModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Update Vehicle Information</h3>
                <form id="vehicleForm" method="POST" action="delivery_profile.php">
                    <input type="hidden" name="action" value="update_profile_details">
                    <input type="hidden" name="csrf_token" value="<?php echo md5(time()); ?>">
                    
                    <div class="mt-2 px-7 py-3">
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label for="vehicle_type" class="block text-sm font-medium text-gray-700">Vehicle Type</label>
                                <select id="vehicle_type" name="vehicle_type" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-orange-500 focus:border-orange-500 sm:text-sm px-3 py-2 border">
                                    <option value="motorcycle">Motorcycle</option>
                                    <option value="scooter">Scooter</option>
                                    <option value="car">Car</option>
                                    <option value="van">Van</option>
                                </select>
                            </div>
                            
                            <div>
                                <label for="vehicle_number" class="block text-sm font-medium text-gray-700">Vehicle Number</label>
                                <input 
                                    type="text" 
                                    id="vehicle_number" 
                                    name="vehicle_number" 
                                    value="<?php echo htmlspecialchars($delivery_staff['vehicle_number'] ?? ''); ?>"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-orange-500 focus:border-orange-500 sm:text-sm px-3 py-2 border"
                                />
                            </div>
                            
                            <div>
                                <label for="license_number" class="block text-sm font-medium text-gray-700">License Number</label>
                                <input 
                                    type="text" 
                                    id="license_number" 
                                    name="license_number" 
                                    value="<?php echo htmlspecialchars($delivery_staff['license_number'] ?? ''); ?>"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-orange-500 focus:border-orange-500 sm:text-sm px-3 py-2 border"
                                />
                            </div>
                            
                            <div>
                                <label for="license_expiry" class="block text-sm font-medium text-gray-700">License Expiry</label>
                                <input 
                                    type="date" 
                                    id="license_expiry" 
                                    name="license_expiry" 
                                    value="<?php echo $delivery_staff['license_expiry'] ?? ''; ?>"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-orange-500 focus:border-orange-500 sm:text-sm px-3 py-2 border"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3 mt-6">
                        <button type="submit" class="px-4 py-2 bg-orange-600 text-white px-4 py-2 rounded-md hover:bg-orange-700">Update Vehicle</button>
                        <button type="button" onclick="closeModal('vehicleModal')" class="px-4 py-2 bg-gray-300 text-gray-800 rounded-md hover:bg-gray-400 mr-2">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Functions -->
    <script>
        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }
        
        function openModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
        }
        
        function openProfileModal() {
            openModal('profileModal');
        }
        
        function openVehicleModal() {
            openModal('vehicleModal');
        }
    </script>
</body>
</html>