<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = $auth->getCurrentUser();
$userDetails = [];
$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!Security::verifyCSRFToken($csrf_token)) {
        $errorMessage = 'Invalid request';
    } else {
        try {
            $db = new Database();
            
            if (isset($_POST['update_profile'])) {
                $name = Security::sanitizeInput($_POST['name'] ?? '');
                $phone = Security::sanitizeInput($_POST['phone'] ?? '');
                
                if (empty($name) || empty($phone)) {
                    $errorMessage = 'Name and phone are required';
                } elseif (!Security::validatePhone($phone)) {
                    $errorMessage = 'Invalid phone number format';
                } else {
                    $sql = "UPDATE users SET name = :name, phone = :phone, updated_at = NOW() WHERE id = :id";
                    $stmt = $db->prepare($sql);
                    $stmt->bindParam(':name', $name);
                    $stmt->bindParam(':phone', $phone);
                    $stmt->bindParam(':id', $user['id']);
                    
                    if ($stmt->execute()) {
                        $_SESSION['user_name'] = $name;
                        $_SESSION['user_phone'] = $phone;
                        $successMessage = 'Profile updated successfully';
                        $user = $auth->getCurrentUser();
                    } else {
                        $errorMessage = 'Failed to update profile';
                    }
                }
            }
            
            if (isset($_POST['change_password'])) {
                $currentPassword = $_POST['current_password'] ?? '';
                $newPassword = $_POST['new_password'] ?? '';
                $confirmPassword = $_POST['confirm_password'] ?? '';
                
                if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
                    $errorMessage = 'All password fields are required';
                } elseif ($newPassword !== $confirmPassword) {
                    $errorMessage = 'New passwords do not match';
                } elseif (strlen($newPassword) < 8) {
                    $errorMessage = 'Password must be at least 8 characters';
                } else {
                    $sql = "SELECT password_hash FROM users WHERE id = :id";
                    $stmt = $db->prepare($sql);
                    $stmt->bindParam(':id', $user['id']);
                    $stmt->execute();
                    
                    $userData = $stmt->fetch();
                    
                    if ($userData && Security::verifyPassword($currentPassword, $userData['password_hash'])) {
                        $newPasswordHash = Security::hashPassword($newPassword);
                        
                        $updateSql = "UPDATE users SET password_hash = :password_hash, updated_at = NOW() WHERE id = :id";
                        $updateStmt = $db->prepare($updateSql);
                        $updateStmt->bindParam(':password_hash', $newPasswordHash);
                        $updateStmt->bindParam(':id', $user['id']);
                        
                        if ($updateStmt->execute()) {
                            $successMessage = 'Password changed successfully';
                        } else {
                            $errorMessage = 'Failed to change password';
                        }
                    } else {
                        $errorMessage = 'Current password is incorrect';
                    }
                }
            }
            
        } catch (PDOException $e) {
            error_log("Profile update error: " . $e->getMessage());
            $errorMessage = 'An error occurred. Please try again.';
        }
    }
}

try {
    $db = new Database();
    $sql = "SELECT id, name, email, phone, account_status, created_at, last_login FROM users WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':id', $user['id']);
    $stmt->execute();
    $userDetails = $stmt->fetch();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $errorMessage = 'Failed to load profile data';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Restaurant Delivery</title>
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
                    <a href="profile.php" class="text-orange-600 font-semibold">Profile</a>
                    <a href="addresses.php" class="text-gray-700 hover:text-orange-600">Addresses</a>
                    <a href="cart.php" class="bg-orange-600 text-white px-4 py-2 rounded-md hover:bg-orange-700">
                        <i class="fas fa-shopping-cart"></i> Cart
                    </a>
                    <a href="../auth/logout.php" class="text-gray-700 hover:text-orange-600">Logout</a>
                </div>
            </div>
        </div>
    </nav>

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

        <!-- Profile Header -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-2xl font-bold text-gray-900 mb-4">My Profile</h2>
            <div class="flex items-center space-x-4">
                <div class="bg-orange-100 rounded-full w-20 h-20 flex items-center justify-center">
                    <i class="fas fa-user text-orange-600 text-3xl"></i>
                </div>
                <div>
                    <h3 class="text-xl font-semibold"><?= htmlspecialchars($userDetails['name'] ?? '') ?></h3>
                    <p class="text-gray-600"><?= htmlspecialchars($userDetails['email'] ?? '') ?></p>
                    <span class="inline-block bg-green-100 text-green-800 text-xs px-2 py-1 rounded">
                        <?= htmlspecialchars(ucfirst($userDetails['account_status'] ?? '')) ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Update Profile Form -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h3 class="text-lg font-semibold mb-4">Update Profile Information</h3>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                        <input type="text" id="name" name="name" required
                               value="<?= htmlspecialchars($userDetails['name'] ?? '') ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-orange-500 focus:border-orange-500">
                    </div>
                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                        <input type="tel" id="phone" name="phone" required
                               value="<?= htmlspecialchars($userDetails['phone'] ?? '') ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-orange-500 focus:border-orange-500">
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" value="<?= htmlspecialchars($userDetails['email'] ?? '') ?>" disabled
                               class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-100">
                        <p class="text-xs text-gray-500 mt-1">Email cannot be changed</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Account Status</label>
                        <input type="text" value="<?= htmlspecialchars(ucfirst($userDetails['account_status'] ?? '')) ?>" disabled
                               class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-100">
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Member Since</label>
                        <input type="text" value="<?= date('M d, Y', strtotime($userDetails['created_at'] ?? '')) ?>" disabled
                               class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-100">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Last Login</label>
                        <input type="text" value="<?= $userDetails['last_login'] ? date('M d, Y H:i', strtotime($userDetails['last_login'])) : 'Never' ?>" disabled
                               class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-100">
                    </div>
                </div>
                
                <button type="submit" name="update_profile" 
                        class="bg-orange-600 text-white px-6 py-2 rounded-md hover:bg-orange-700 transition duration-300">
                    Update Profile
                </button>
            </form>
        </div>

        <!-- Change Password Form -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h3 class="text-lg font-semibold mb-4">Change Password</h3>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                
                <div>
                    <label for="current_password" class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
                    <input type="password" id="current_password" name="current_password" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-orange-500 focus:border-orange-500">
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="new_password" class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                        <input type="password" id="new_password" name="new_password" required minlength="8"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-orange-500 focus:border-orange-500">
                        <p class="text-xs text-gray-500 mt-1">Minimum 8 characters</p>
                    </div>
                    <div>
                        <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="8"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-orange-500 focus:border-orange-500">
                    </div>
                </div>
                
                <button type="submit" name="change_password" 
                        class="bg-red-600 text-white px-6 py-2 rounded-md hover:bg-red-700 transition duration-300">
                    Change Password
                </button>
            </form>
        </div>

        <!-- Quick Links -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h3 class="text-lg font-semibold mb-4">Quick Actions</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <a href="addresses.php" class="bg-blue-50 border border-blue-200 rounded-lg p-4 text-center hover:bg-blue-100 transition duration-300">
                    <i class="fas fa-map-marker-alt text-blue-600 text-2xl mb-2"></i>
                    <p class="font-semibold">Manage Addresses</p>
                </a>
                <a href="orders.php" class="bg-green-50 border border-green-200 rounded-lg p-4 text-center hover:bg-green-100 transition duration-300">
                    <i class="fas fa-receipt text-green-600 text-2xl mb-2"></i>
                    <p class="font-semibold">Order History</p>
                </a>
                <a href="cart.php" class="bg-orange-50 border border-orange-200 rounded-lg p-4 text-center hover:bg-orange-100 transition duration-300">
                    <i class="fas fa-shopping-cart text-orange-600 text-2xl mb-2"></i>
                    <p class="font-semibold">View Cart</p>
                </a>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8 mt-12">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p>&copy; 2024 Restaurant Delivery. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>