<?php
/**
 * User Profile Page
 * 
 * Professional profile management with TailwindCSS design
 * Handles profile updates and password changes
 * Integrates with existing Auth system
 * 
 * @package RestaurantDelivery\views\user
 * @version 1.0.0
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Helpers.php';

Session::init();

$request_uri = $_SERVER['REQUEST_URI'] ?? '';
$script_name = $_SERVER['SCRIPT_NAME'] ?? '';
$profile_base_url = defined('CURRENT_BASE_URL') ? CURRENT_BASE_URL : BASE_URL;

if (strpos($request_uri, 'profile.php') !== false || strpos($script_name, 'profile.php') !== false) {
    $query_string = $_SERVER['QUERY_STRING'] ?? '';
    $redirect_url = $profile_base_url;
    
    if (!empty($query_string)) {
        $redirect_url .= '?' . $query_string;
    }
    
    header('Location: ' . $redirect_url);
    exit();
}

require_once __DIR__ . '/../../config/Security.php';

$auth = new Auth();

if (!$auth->isLoggedIn()) {
    $profile_base_url = defined('CURRENT_BASE_URL') ? CURRENT_BASE_URL : BASE_URL;
    $_SESSION['login_redirect_url'] = $profile_base_url;
    
    header('Location: ' . BASE_URL . '/login?error=' . urlencode('Please login to access your profile'));
    exit;
}

$currentUser = $auth->getCurrentUser();
$csrf_token = $auth->generateCsrfToken();

$flash = Helpers::getFlashMessage();
$error = ($flash && $flash['type'] === FLASH_ERROR) ? $flash['message'] : null;
$success = ($flash && $flash['type'] === FLASH_SUCCESS) ? $flash['message'] : null;

if (!$error) {
    $error = $_GET['error'] ?? null;
}
if (!$success) {
    $success = $_GET['success'] ?? null;
}

include(__DIR__ . '/../layout/header.php');
?>

<style>
    .form-input {
        @apply w-full px-4 py-3.5 border-2 border-gray-200 rounded-xl focus:outline-none focus:border-custom-color-2 focus:ring-4 focus:ring-custom-color-2/10 transition-all duration-300 bg-gray-50;
    }
    .form-input:focus {
        @apply bg-white;
    }
    .form-input[readonly] {
        @apply bg-gray-100 cursor-not-allowed;
    }
    .input-group {
        @apply relative;
    }
    .input-icon {
        @apply absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400 transition-colors duration-300;
    }
    .form-input-with-icon {
        @apply pl-12;
    }
    .input-group:focus-within .input-icon {
        @apply text-custom-color-2;
    }
    .btn-primary {
        @apply bg-custom-color-2 text-white py-3 px-8 rounded-xl font-semibold hover:bg-custom-color-3 transition-all duration-300 flex items-center justify-center shadow-lg hover:shadow-xl transform hover:-translate-y-0.5;
    }
    .btn-secondary {
        @apply bg-gray-100 text-gray-700 py-3 px-6 rounded-xl font-semibold hover:bg-gray-200 transition-all duration-300 border-2 border-gray-200 hover:border-gray-300;
    }
    .profile-card {
        @apply bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-100;
    }
    .section-title {
        @apply text-xl font-bold text-gray-900 mb-6 flex items-center pb-3 border-b border-gray-100;
    }
    .label-required {
        @apply text-red-500 ml-1;
    }
    .input-helper {
        @apply text-xs text-gray-400 mt-1.5 flex items-center;
    }
    .input-helper i {
        @apply mr-1;
    }
    .password-toggle {
        @apply absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-custom-color-2 transition-all duration-300 p-1 cursor-pointer;
    }
    .password-toggle:hover {
        @apply scale-110;
    }
</style>

<!-- Profile Content -->
<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="text-center mb-10">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-custom-color-2 rounded-2xl mb-4 shadow-lg">
                <i class="fas fa-user text-white text-3xl"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-900 mb-2">My Profile</h1>
            <p class="text-gray-500">Manage your account information and preferences</p>
        </div>

        <!-- Flash Messages -->
        <?php if ($error): ?>
            <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-lg shadow-md">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
                    <p class="text-red-700 font-medium"><?= htmlspecialchars($error) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="mb-6 bg-green-50 border-l-4 border-green-500 p-4 rounded-lg shadow-md">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-green-500 mr-3"></i>
                    <p class="text-green-700 font-medium"><?= htmlspecialchars($success) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Left Sidebar -->
            <div class="lg:col-span-4">
                <!-- Profile Picture Card -->
                <div class="profile-card p-6 mb-6">
                    <div class="text-center">
                        <div class="mb-5">
                            <div class="w-36 h-36 mx-auto bg-gradient-to-br from-custom-color-2 to-custom-color-3 rounded-2xl flex items-center justify-center shadow-xl transform hover:scale-105 transition-transform duration-300">
                                <span class="text-4xl font-bold text-white">
                                    <?= strtoupper(substr($currentUser['name'] ?? 'U', 0, 2)) ?>
                                </span>
                            </div>
                        </div>
                        
                        <h2 class="text-xl font-bold text-gray-900 mb-1"><?= htmlspecialchars($currentUser['name'] ?? 'User') ?></h2>
                        <p class="text-gray-500 mb-4"><?= htmlspecialchars($currentUser['email'] ?? '') ?></p>
                        
                        <div class="flex items-center justify-center mb-6">
                            <span class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-medium bg-green-100 text-green-700">
                                <i class="fas fa-check-circle mr-2"></i>
                                Account Active
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Account Overview -->
                <div class="profile-card p-6">
                    <h3 class="section-title">
                        <i class="fas fa-chart-line mr-2 text-custom-color-2"></i>
                        Account Overview
                    </h3>
                    
                    <div class="space-y-4">
                        <div class="bg-gray-50 rounded-xl p-4">
                            <div class="flex justify-between items-center py-2">
                                <div class="flex items-center text-gray-600">
                                    <i class="fas fa-calendar-alt text-gray-400 mr-3"></i>
                                    <span class="text-sm">Member Since</span>
                                </div>
                                <span class="font-semibold text-gray-900 text-sm">
                                    <?= date('M Y', strtotime($currentUser['created_at'] ?? 'now')) ?>
                                </span>
                            </div>
                            <div class="flex justify-between items-center py-2">
                                <div class="flex items-center text-gray-600">
                                    <i class="fas fa-sign-in-alt text-gray-400 mr-3"></i>
                                    <span class="text-sm">Last Login</span>
                                </div>
                                <span class="font-semibold text-gray-900 text-sm">
                                    <?= $currentUser['last_login'] ? date('M j, Y', strtotime($currentUser['last_login'])) : 'N/A' ?>
                                </span>
                            </div>
                        </div>
                        
                        <!-- Email Verification -->
                        <div class="border border-gray-100 rounded-xl p-4">
                            <div class="flex items-center justify-between mb-3">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center mr-3">
                                        <i class="fas fa-envelope text-green-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-900">Email</p>
                                        <p class="text-xs text-gray-500"><?= htmlspecialchars($currentUser['email'] ?? '') ?></p>
                                    </div>
                                </div>
                                <?php if ($currentUser['email_verified'] ?? 0): ?>
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        Verified
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-700">
                                        <i class="fas fa-exclamation-circle mr-1"></i>
                                        Pending
                                    </span>
                                <?php endif; ?>
                            </div>
                            <?php if (!($currentUser['email_verified'] ?? 0)): ?>
                                <button onclick="resendEmailVerification()" 
                                        class="w-full bg-white text-custom-color-2 px-3 py-2.5 rounded-xl text-sm font-semibold hover:bg-custom-color-4 transition-colors duration-200 text-center border border-custom-color-2">
                                    <i class="fas fa-redo mr-2"></i>
                                    Resend Verification
                                </button>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Phone Verification -->
                        <div class="border border-gray-100 rounded-xl p-4">
                            <div class="flex items-center justify-between mb-3">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center mr-3">
                                        <i class="fas fa-phone text-blue-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-900">Phone</p>
                                        <p class="text-xs text-gray-500"><?= htmlspecialchars($currentUser['phone'] ?? 'Not set') ?></p>
                                    </div>
                                </div>
                                <?php if ($currentUser['phone_verified'] ?? 0): ?>
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        Verified
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-700">
                                        <i class="fas fa-exclamation-circle mr-1"></i>
                                        Pending
                                    </span>
                                <?php endif; ?>
                            </div>
                            <?php if (!($currentUser['phone_verified'] ?? 0)): ?>
                                <button onclick="verifyPhone()" 
                                        class="w-full bg-white text-custom-color-2 px-3 py-2.5 rounded-xl text-sm font-semibold hover:bg-custom-color-4 transition-colors duration-200 text-center border border-custom-color-2">
                                    <i class="fas fa-shield-alt mr-2"></i>
                                    Verify Phone
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Content -->
            <div class="lg:col-span-8">
                <!-- Basic Information -->
                <div class="profile-card p-6 mb-6">
                    <h3 class="section-title">
                        <i class="fas fa-user mr-3 text-custom-color-2"></i>
                        Basic Information
                    </h3>
                    
                    <form id="profileForm" method="POST" action="../api/v1/auth/profile" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                        <input type="hidden" name="_method" value="PUT">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="input-group">
                                <label for="name" class="block text-sm font-bold text-gray-700 mb-2">
                                    Full Name <span class="label-required">*</span>
                                </label>
                                <div class="relative">
                                    <span class="input-icon">
                                        <i class="fas fa-user"></i>
                                    </span>
                                    <input type="text" 
                                           id="name" 
                                           name="name" 
                                           value="<?= htmlspecialchars($currentUser['name'] ?? '') ?>"
                                           class="form-input form-input-with-icon"
                                           maxlength="<?= NAME_MAX_LENGTH ?>"
                                           placeholder="Enter your full name"
                                           required>
                                </div>
                                <p class="input-helper"><i class="fas fa-info-circle"></i> Maximum <?= NAME_MAX_LENGTH ?> characters</p>
                            </div>
                            
                            <div class="input-group">
                                <label for="email" class="block text-sm font-bold text-gray-700 mb-2">
                                    Email Address <span class="label-required">*</span>
                                </label>
                                <div class="relative">
                                    <span class="input-icon">
                                        <i class="fas fa-envelope"></i>
                                    </span>
                                    <input type="email" 
                                           id="email" 
                                           name="email" 
                                           value="<?= htmlspecialchars($currentUser['email'] ?? '') ?>"
                                           class="form-input form-input-with-icon bg-gray-100"
                                           placeholder="your@email.com"
                                           required
                                           readonly>
                                </div>
                                <p class="input-helper"><i class="fas fa-lock"></i> Contact support to change email</p>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label for="phone" class="block text-sm font-bold text-gray-700 mb-2">
                                Phone Number <span class="label-required">*</span>
                            </label>
                            <div class="relative">
                                <span class="input-icon">
                                    <i class="fas fa-phone-alt"></i>
                                </span>
                                <input type="tel" 
                                       id="phone" 
                                       name="phone" 
                                       value="<?= htmlspecialchars($currentUser['phone'] ?? '') ?>"
                                       class="form-input form-input-with-icon"
                                       pattern="[0-9]{10,15}"
                                       placeholder="Enter phone number"
                                       required>
                            </div>
                            <p class="input-helper"><i class="fas fa-info-circle"></i> 10-15 digits, numbers only</p>
                        </div>
                        
                        <div class="flex justify-end pt-2">
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-save mr-2"></i>
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Password Change -->
                <div class="profile-card p-6 mb-6">
                    <h3 class="section-title">
                        <i class="fas fa-lock mr-3 text-custom-color-2"></i>
                        Change Password
                    </h3>
                    
                    <form id="passwordForm" method="POST" action="../api/v1/auth/password" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                        
                        <div class="input-group">
                            <label for="current_password" class="block text-sm font-bold text-gray-700 mb-2">
                                Current Password <span class="label-required">*</span>
                            </label>
                            <div class="relative">
                                <span class="input-icon">
                                    <i class="fas fa-lock"></i>
                                </span>
                                <input type="password" 
                                       id="current_password" 
                                       name="current_password" 
                                       class="form-input form-input-with-icon pr-12"
                                       placeholder="Enter current password"
                                       required>
                                <button type="button" 
                                        onclick="togglePassword('current_password')"
                                        class="password-toggle">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="input-group">
                                <label for="new_password" class="block text-sm font-bold text-gray-700 mb-2">
                                    New Password <span class="label-required">*</span>
                                </label>
                                <div class="relative">
                                    <span class="input-icon">
                                        <i class="fas fa-key"></i>
                                    </span>
                                    <input type="password" 
                                           id="new_password" 
                                           name="new_password" 
                                           class="form-input form-input-with-icon pr-12"
                                           placeholder="Enter new password"
                                           minlength="<?= PASSWORD_MIN_LENGTH ?>"
                                           maxlength="<?= PASSWORD_MAX_LENGTH ?>">
                                    <button type="button" 
                                            onclick="togglePassword('new_password')"
                                            class="password-toggle">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <p class="input-helper"><i class="fas fa-info-circle"></i> Minimum <?= PASSWORD_MIN_LENGTH ?> characters</p>
                            </div>
                            
                            <div class="input-group">
                                <label for="confirm_password" class="block text-sm font-bold text-gray-700 mb-2">
                                    Confirm Password <span class="label-required">*</span>
                                </label>
                                <div class="relative">
                                    <span class="input-icon">
                                        <i class="fas fa-check-circle"></i>
                                    </span>
                                    <input type="password" 
                                           id="confirm_password" 
                                           name="confirm_password" 
                                           class="form-input form-input-with-icon pr-12"
                                           placeholder="Confirm new password"
                                           minlength="<?= PASSWORD_MIN_LENGTH ?>"
                                           maxlength="<?= PASSWORD_MAX_LENGTH ?>">
                                    <button type="button" 
                                            onclick="togglePassword('confirm_password')"
                                            class="password-toggle">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex justify-end pt-2">
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-key mr-2"></i>
                                Update Password
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Danger Zone -->
                <div class="profile-card p-6 border-l-4 border-red-500">
                    <h3 class="section-title text-red-600">
                        <i class="fas fa-exclamation-triangle mr-3"></i>
                        Danger Zone
                    </h3>
                    <div class="bg-red-50 rounded-xl p-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-semibold text-gray-900">Delete Account</p>
                                <p class="text-sm text-gray-500">Once you delete your account, there is no going back.</p>
                            </div>
                            <button onclick="showDeleteAccountModal()" 
                                    class="bg-red-600 text-white px-4 py-2.5 rounded-xl font-semibold hover:bg-red-700 transition-colors duration-200">
                                <i class="fas fa-trash-alt mr-2"></i>
                                Delete Account
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
function togglePassword(fieldId) {
    var field = document.getElementById(fieldId);
    if (!field) return;
    var button = field.closest('.relative').querySelector('.password-toggle');
    if (!button) return;
    var icon = button.querySelector('i');
    
    if (field.type === 'password') {
        field.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

document.getElementById('profileForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());
    
    if (!data.name.trim()) {
        showNotification('Name is required', 'error');
        return;
    }
    
    if (!/^[0-9]{10,15}$/.test(data.phone.replace(/\D/g, ''))) {
        showNotification('Phone number must be 10-15 digits', 'error');
        return;
    }
    
    fetch(this.action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Profile updated successfully!', 'success');
        } else {
            showNotification(data.message || 'Failed to update profile', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Network error. Please try again.', 'error');
    });
});

document.getElementById('passwordForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());
    
    if (!data.current_password) {
        showNotification('Current password is required', 'error');
        return;
    }
    
    if (!data.new_password) {
        showNotification('New password is required', 'error');
        return;
    }
    
    if (data.new_password.length < <?= PASSWORD_MIN_LENGTH ?>) {
        showNotification('Password must be at least <?= PASSWORD_MIN_LENGTH ?> characters', 'error');
        return;
    }
    
    if (data.new_password !== data.confirm_password) {
        showNotification('Passwords do not match', 'error');
        return;
    }
    
    fetch(this.action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Password updated successfully!', 'success');
            this.reset();
        } else {
            showNotification(data.message || 'Failed to update password', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Network error. Please try again.', 'error');
    });
});

function resendEmailVerification() {
    const button = event.target;
    const originalText = button.innerHTML;
    
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Sending...';
    
    const formData = new FormData();
    formData.append('csrf_token', '<?= htmlspecialchars($csrf_token) ?>');
    
    fetch('../../api/resend_email_verification.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        button.disabled = false;
        button.innerHTML = originalText;
        showNotification(data.success ? data.message : 'Failed to resend verification email', data.success ? 'success' : 'error');
    })
    .catch(error => {
        console.error('Error:', error);
        button.disabled = false;
        button.innerHTML = originalText;
        showNotification('Network error. Please try again.', 'error');
    });
}

function verifyPhone() {
    const phoneNumber = '<?= htmlspecialchars($currentUser['phone'] ?? '') ?>';
    
    if (!phoneNumber) {
        showNotification('Please add a phone number first', 'error');
        document.getElementById('phone').focus();
        return;
    }
    
    showPhoneVerificationModal(phoneNumber);
}

function showPhoneVerificationModal(phoneNumber) {
    const existing = document.querySelector('.phone-modal-overlay');
    if (existing) existing.remove();
    
    const modal = document.createElement('div');
    modal.className = 'phone-modal-overlay fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4';
    modal.innerHTML = `
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl transform transition-all">
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-green-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-mobile-alt text-2xl text-green-600"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900">Verify Phone Number</h3>
                <p class="text-gray-500 mt-1">Enter the 6-digit code sent to</p>
                <p class="font-semibold text-gray-900">${phoneNumber}</p>
            </div>
            
            <form id="phoneVerificationForm" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                
                <div>
                    <input type="text" 
                           id="verification_code" 
                           name="verification_code"
                           maxlength="6"
                           pattern="[0-9]{6}"
                           placeholder="Enter 6-digit code"
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-custom-color-2 focus:border-transparent text-center text-xl font-mono tracking-wider"
                           required>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" 
                            onclick="this.closest('.phone-modal-overlay').remove()"
                            class="-gray-100 textflex-1 bg-gray-700 py-3 rounded-xl font-semibold hover:bg-gray-200 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="flex-1 bg-custom-color-2 text-white py-3 rounded-xl font-semibold hover:bg-custom-color-3 transition-colors">
                        Verify
                    </button>
                </div>
                
                <div class="text-center">
                    <button type="button" 
                            onclick="resendPhoneCode(this)"
                            class="text-sm text-custom-color-2 font-semibold hover:underline">
                        Didn't receive the code? Resend
                    </button>
                </div>
            </form>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    modal.addEventListener('click', function(e) {
        if (e.target === modal) modal.remove();
    });
    
    document.getElementById('phoneVerificationForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const submitButton = this.querySelector('button[type="submit"]');
        const originalText = submitButton.innerHTML;
        
        submitButton.disabled = true;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Verifying...';
        
        fetch('../../api/verify_phone.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification(data.message, 'success');
                modal.remove();
                setTimeout(() => location.reload(), 1500);
            } else {
                showNotification(data.message || 'Failed to verify phone', 'error');
                submitButton.disabled = false;
                submitButton.innerHTML = originalText;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Network error. Please try again.', 'error');
            submitButton.disabled = false;
            submitButton.innerHTML = originalText;
        });
    });
    
    sendPhoneVerificationCode();
}

function sendPhoneVerificationCode() {
    const formData = new FormData();
    formData.append('csrf_token', '<?= htmlspecialchars($csrf_token) ?>');
    
    fetch('../../api/send_phone_verification.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        showNotification(data.success ? 'Verification code sent' : 'Failed to send code', data.success ? 'success' : 'error');
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Network error. Please try again.', 'error');
    });
}

function resendPhoneCode(button) {
    const originalText = button.innerHTML;
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Sending...';
    
    sendPhoneVerificationCode();
    
    setTimeout(() => {
        button.disabled = false;
        button.innerHTML = originalText;
    }, 3000);
}

function showDeleteAccountModal() {
    const existing = document.querySelector('.delete-modal-overlay');
    if (existing) existing.remove();
    
    const modal = document.createElement('div');
    modal.className = 'delete-modal-overlay fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4';
    modal.innerHTML = `
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-red-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-exclamation-triangle text-2xl text-red-600"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900">Delete Account</h3>
                <p class="text-gray-500 mt-2">Are you sure you want to delete your account? This action cannot be undone.</p>
            </div>
            
            <form id="deleteAccountForm" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                
                <div>
                    <label for="delete_password" class="block text-sm font-semibold text-gray-700 mb-2">
                        Enter your password to confirm
                    </label>
                    <input type="password" 
                           id="delete_password" 
                           name="password"
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-red-500 focus:border-transparent"
                           required>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" 
                            onclick="this.closest('.delete-modal-overlay').remove()"
                            class="flex-1 bg-gray-100 text-gray-700 py-3 rounded-xl font-semibold hover:bg-gray-200 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="flex-1 bg-red-600 text-white py-3 rounded-xl font-semibold hover:bg-red-700 transition-colors">
                        Delete Account
                    </button>
                </div>
            </form>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    modal.addEventListener('click', function(e) {
        if (e.target === modal) modal.remove();
    });
    
    document.getElementById('deleteAccountForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const submitButton = this.querySelector('button[type="submit"]');
        const originalText = submitButton.innerHTML;
        
        submitButton.disabled = true;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Deleting...';
        
        fetch('../../api/delete_account.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Account deleted successfully', 'success');
                setTimeout(() => window.location.href = '<?= BASE_URL ?>', 1500);
            } else {
                showNotification(data.message || 'Failed to delete account', 'error');
                submitButton.disabled = false;
                submitButton.innerHTML = originalText;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Network error. Please try again.', 'error');
            submitButton.disabled = false;
            submitButton.innerHTML = originalText;
        });
    });
}
</script>

<?php include(__DIR__ . '/../layout/footer.php'); ?>