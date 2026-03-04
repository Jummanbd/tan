<?php
/**
 * OTP Verification Page
 * 
 * Professional OTP verification form with TailwindCSS design
 * Verifies email or phone OTP for user authentication
 * 
 * @package RestaurantDelivery\views\user
 * @author RestaurantDelivery Team
 * @version 1.0.0
 */

// Include core files first for BASE_URL constant
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../core/Helpers.php';

// Initialize session using Session class
Session::init();

// Include remaining required files
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/Security.php';

// Check if OTP verification data exists in session
$coming_from_success = isset($_GET['success']) && !empty($_GET['success']);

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

// Handle success case - show success message and prepare for OTP input
if ($coming_from_success) {
    // Set success as error for display purposes (using success styling)
    $error = $success;
    $success = null;
}

// Set verification data based on session or create defaults for success case
if (isset($_SESSION['otp_verification'])) {
    $verification_data = $_SESSION['otp_verification'];
} else {
    // Default values for display when no session (success case)
    $verification_data = [
        'type' => 'email',
        'recipient' => '',
        'sent_at' => time()
    ];
}

$verification_type = $verification_data['type'] ?? 'email';
$recipient = $verification_data['recipient'] ?? '';
$sent_at = $verification_data['sent_at'] ?? time();

// Check if verification has expired (15 minutes to match registration timeout)
$expire_time = 900; // 15 minutes
if (time() - $sent_at > $expire_time) {
    unset($_SESSION['email_verification']);
    unset($_SESSION['otp_verification']);
    header('Location: ' . BASE_URL . '/register?error=' . urlencode('Verification link has expired. Please register again.'));
    exit;
}

$otp_length = 6;

// Initialize Auth for CSRF token generation
require_once __DIR__ . '/../../core/Auth.php';
$auth = new Auth();

// Generate CSRF token using Auth class
$csrf_token = $auth->generateCsrfToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Verify your account with OTP to continue">
    <meta name="robots" content="noindex, nofollow">
    <title>OTP Verification - Restaurant Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .otp-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .form-input:focus {
            border-color: #ea580c;
            box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.1);
        }
        .otp-input {
            width: 3rem;
            height: 3rem;
            text-align: center;
            font-size: 1.5rem;
            font-weight: bold;
        }
        .countdown-warning {
            animation: pulse 1s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        .resend-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    
    <!-- Background Pattern -->
    <div class="absolute inset-0 z-0">
        <div class="absolute inset-0 bg-gradient-to-br from-orange-50 via-white to-purple-50 opacity-70"></div>
        <div class="absolute inset-0" style="background-image: url('data:image/svg+xml,%3Csvg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"%3E%3Cg fill="none" fill-rule="evenodd"%3E%3Cg fill="%23ea580c" fill-opacity="0.03"%3E%3Cpath d="M36 34v-4h-2v4h-2h-4v4v2h-4v2h-4v4zm0-30V0h-2v4h-4v2h4v2H6z"/%3E%3C/g%3E%3C/svg%3E');"></div>
    </div>
    
    <!-- OTP Verification Container -->
    <div class="relative z-10 w-full max-w-md">
        
        <!-- Logo and Brand -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-orange-600 rounded-full mb-4 shadow-lg">
                <i class="fas fa-shield-alt text-white text-3xl"></i>
            </div>
            <h2 class="text-3xl font-bold text-gray-900 mb-2">Verify Your Account</h2>
            <p class="text-gray-600">
                <?php if (isset($_SESSION['otp_verification'])): ?>
                    Enter verification code sent to your <?= htmlspecialchars($verification_type) ?>
                <?php else: ?>
                    Please enter verification code from your email
                <?php endif; ?>
            </p>
        </div>
        
        <!-- OTP Form Card -->
        <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
            
            <!-- Recipient Info -->
            <?php if (!empty($recipient)): ?>
            <div class="bg-blue-50 border-b border-blue-200 p-4">
                <div class="flex items-center">
                    <i class="fas fa-<?= $verification_type === 'email' ? 'envelope' : 'phone' ?> text-blue-600 mr-3"></i>
                    <div>
                        <p class="text-sm text-blue-600 font-medium">
                            <?= $verification_type === 'email' ? 'Email' : 'Phone' ?> Address
                        </p>
                        <p class="text-sm text-blue-800">
                            <?= htmlspecialchars($verification_type === 'email' ? substr($recipient, 0, 3) . '***' . substr($recipient, strpos($recipient, '@')) : substr($recipient, 0, 3) . '******' . substr($recipient, -3)) ?>
                        </p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Alert Messages -->
            <?php if ($error): ?>
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-0">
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

            <?php if ($success): ?>
                <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-0">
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
            
            <!-- OTP Verification Form -->
            <form id="otpForm" method="POST" class="p-8">
                
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <input type="hidden" name="verification_type" value="<?= htmlspecialchars($verification_type) ?>">
                
                <!-- OTP Input Fields -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-4">
                        <i class="fas fa-key text-gray-400 mr-2"></i>Enter 6-digit OTP
                    </label>
                    <div class="flex justify-center space-x-2" id="otpInputs">
                        <?php for ($i = 0; $i < 6; $i++): ?>
                            <input 
                                type="text" 
                                name="otp_<?= $i ?>" 
                                id="otp_<?= $i ?>" 
                                maxlength="1" 
                                required
                                class="otp-input form-input border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition duration-200"
                                pattern="[0-9]"
                                inputmode="numeric"
                                autocomplete="one-time-code"
                            >
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="otp" id="otpCombined" required>
                    <span class="text-xs text-gray-500 mt-2 hidden" id="otp-error"></span>
                </div>
                
                <!-- Countdown Timer -->
                <div class="mb-6 text-center">
                    <div id="countdownContainer" class="text-sm text-gray-600">
                        <i class="fas fa-clock mr-2"></i>
                        <span id="countdown">05:00</span> remaining
                    </div>
                    <div id="expiredMessage" class="hidden text-sm text-red-600 countdown-warning">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        OTP has expired. Please request a new one.
                    </div>
                </div>
                
                <!-- Verify Button -->
                <button 
                    type="submit" 
                    id="verifyBtn"
                    class="w-full bg-orange-600 text-white py-3 px-4 rounded-lg font-semibold hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition duration-200 transform hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <i class="fas fa-check-circle mr-2"></i>
                    <span id="verifyText">Verify OTP</span>
                </button>
            </form>
            
            <!-- Divider -->
            <div class="border-t border-gray-200 px-8 py-4">
                <div class="text-center">
                    <p class="text-sm text-gray-600 mb-3">Didn't receive code?</p>
                    <button 
                        type="button" 
                        id="resendBtn"
                        class="resend-btn text-orange-600 hover:text-orange-500 font-medium text-sm transition duration-200 disabled:text-gray-400"
                        disabled
                    >
                        <i class="fas fa-redo mr-2"></i>
                        <span id="resendText">Resend OTP</span>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Back to Login -->
        <div class="mt-6 text-center">
            <a href="<?= BASE_URL ?>/login" class="text-sm text-gray-600 hover:text-orange-600 transition duration-200">
                <i class="fas fa-arrow-left mr-2"></i>Back to Login
            </a>
        </div>
    </div>
    </div>

    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
        <div class="bg-white rounded-lg p-6 flex flex-col items-center">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-orange-600 mb-4"></div>
            <p class="text-gray-700">Verifying OTP...</p>
        </div>
    </div>

    <!-- Load main.js for OTP functionality -->
    <script src="<?= BASE_URL ?>/public/js/main.js"></script>
</body>
</html>