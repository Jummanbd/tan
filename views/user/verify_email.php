<?php
/**
 * Simple Email Verification Page
 * 
 * Professional verification page with TailwindCSS design
 * 
 * @package RestaurantDelivery\views\user
 * @author RestaurantDelivery Team
 * @version 1.0.0
 */

// Include required files
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/constants.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is already logged in
if (isset($_SESSION[SESSION_USER_ID]) && !empty($_SESSION[SESSION_USER_ID])) {
    header('Location: ' . BASE_URL . '/');
    exit;
}

// Get messages from URL
$error = $_GET['error'] ?? null;
$success = $_GET['success'] ?? null;

// Get verification data from session
$verification_data = $_SESSION['email_verification'] ?? null;
$verification_type = $verification_data['type'] ?? 'email';
$recipient = $verification_data['recipient'] ?? '';
$token = $verification_data['token'] ?? '';

// Generate CSRF token
if (!isset($_SESSION['csrf_token']) || empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Verify your email address to activate your account">
    <meta name="robots" content="noindex, nofollow">
    <title>Email Verification - Restaurant Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .verify-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .form-input:focus {
            border-color: #ea580c;
            box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.1);
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    
    <!-- Background Pattern -->
    <div class="absolute inset-0 z-0">
        <div class="absolute inset-0 bg-gradient-to-br from-orange-50 via-white to-purple-50 opacity-70"></div>
        <div class="absolute inset-0" style="background-image: url('data:image/svg+xml,%3Csvg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"%3E%3Cg fill="none" fill-rule="evenodd"%3E%3Cg fill="%23ea580c" fill-opacity="0.03"%3E%3Cpath d="M36 34v-4h-2v4h-4v2h4v-4h4v2h-4zm0-30V0h-2v4h-4v2h4v2h4V6h4V4h-4zm0-30V0h-2v4h-4v2h4v2H6zm6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');"></div>
    </div>
    
    <!-- Verification Container -->
    <div class="relative z-10 w-full max-w-md">
        
        <!-- Logo and Brand -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-orange-600 rounded-full mb-4 shadow-lg">
                <i class="fas fa-envelope-open-text text-white text-3xl"></i>
            </div>
            <h2 class="text-3xl font-bold text-gray-900 mb-2">Verify Your Email</h2>
            <p class="text-gray-600">We've sent a verification link to your email</p>
        </div>

        <!-- Verification Form Card -->
        <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
            
            <!-- Recipient Info -->
            <?php if (!empty($recipient)): ?>
            <div class="bg-blue-50 border-b border-blue-200 p-4">
                <div class="flex items-center">
                    <i class="fas fa-envelope text-blue-600 mr-3"></i>
                    <div>
                        <p class="text-sm text-blue-600 font-medium">Email Address</p>
                        <p class="text-sm text-blue-800">
                            <?= htmlspecialchars(substr($recipient, 0, 3) . '***' . substr($recipient, strpos($recipient, '@'))) ?>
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

            <?php if ($verification_data): ?>
            <!-- Verification Instructions -->
            <div class="p-8">
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-3">Next Steps:</h3>
                    <ol class="list-decimal list-inside space-y-2 text-sm text-gray-700">
                        <li>Check your email inbox for the verification message</li>
                        <li>If you don't see it, check your spam or junk folder</li>
                        <li>Click the verification link in the email</li>
                        <li>The link will expire in 24 hours</li>
                    </ol>
                </div>

                <!-- Resend Verification -->
                <form action="/auth/resend_verification" method="POST" class="mt-6">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                    <input type="hidden" name="email" value="<?= htmlspecialchars($recipient) ?>">
                    
                    <button 
                        type="submit" 
                        class="w-full bg-gray-100 text-gray-700 py-2 px-4 rounded-lg font-medium hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition duration-200"
                    >
                        <i class="fas fa-redo mr-2"></i>
                        Resend Verification Email
                    </button>
                </form>
            </div>
            <?php else: ?>
            <!-- No Verification Session -->
            <div class="p-8">
                <div class="text-center">
                    <i class="fas fa-info-circle text-yellow-500 text-4xl mb-4"></i>
                    <p class="text-gray-700 mb-4">No active verification session found.</p>
                    <p class="text-sm text-gray-600 mb-6">Please complete the registration process again or contact support if you continue to experience issues.</p>
                    
                    <div class="space-y-3">
                        <a href="<?= BASE_URL ?>/register" class="block w-full bg-orange-600 text-white py-2 px-4 rounded-lg font-medium hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition duration-200 text-center">
                            <i class="fas fa-user-plus mr-2"></i>
                            Register New Account
                        </a>
                        
                        <a href="<?= BASE_URL ?>/login" class="block w-full bg-gray-100 text-gray-700 py-2 px-4 rounded-lg font-medium hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition duration-200 text-center">
                            <i class="fas fa-sign-in-alt mr-2"></i>
                            Back to Login
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Help Section -->
        <div class="mt-6 text-center">
            <p class="text-sm text-gray-600">
                Need help? 
                <a href="#" class="text-orange-600 hover:text-orange-500 font-medium">Contact Support</a>
            </p>
        </div>
    </div>
</body>
</html>