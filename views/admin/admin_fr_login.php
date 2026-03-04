<?php
/**
 * Admin Login Page
 * 
 * Professional admin authentication form with TailwindCSS design
 * 
 * @package RestaurantDelivery\views\admin
 * @version 1.0.0
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$request_uri = $_SERVER['REQUEST_URI'] ?? '';
$script_name = $_SERVER['SCRIPT_NAME'] ?? '';

if (strpos($request_uri, 'admin_fr_login.php') !== false || strpos($script_name, 'admin_fr_login.php') !== false) {
    $query_string = $_SERVER['QUERY_STRING'] ?? '';
    $redirect_url = BASE_URL . '/admin/admin_fr_login';
    
    if (!empty($query_string)) {
        $redirect_url .= '?' . $query_string;
    }
    
    header('Location: ' . $redirect_url);
    exit();
}

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../core/AuthAdmin.php';
require_once __DIR__ . '/../../config/Security.php';
require_once __DIR__ . '/../../core/Helpers.php';

$authAdmin = new AuthAdmin();

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['csrf_token_expires'] = time() + 3600;
}

if ($authAdmin->isLoggedIn()) {
    header('Location: ' . BASE_URL . '/admin/dashboard');
    exit;
}

$flash = Helpers::getFlashMessage();
$error = $flash && $flash['type'] === FLASH_ERROR ? $flash['message'] : '';
$success = $flash && $flash['type'] === FLASH_SUCCESS ? $flash['message'] : '';
$info = $_GET['info'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Restaurant Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    screens: {
                        'xs': '480px',
                        'sm': '576px',
                        '3xl': '1440px',
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            min-height: 100vh;
        }
        @media (max-width: 480px) {
            .login-container {
                padding: 1rem;
            }
            .login-card {
                padding: 1.5rem;
            }
            .login-icon {
                width: 4rem;
                height: 4rem;
            }
            .login-icon i {
                font-size: 1.75rem;
            }
        }
        @media (min-width: 576px) and (max-width: 768px) {
            .login-card {
                padding: 2rem;
            }
        }
        @media (min-width: 1440px) {
            .login-card {
                padding: 2.5rem;
            }
            .login-card h1 {
                font-size: 1.75rem;
            }
        }
    </style>
</head>
<body class="flex items-center justify-center p-4 xs:p-2 sm:p-4">
    <div class="w-full max-w-md login-container">
        <div class="bg-white rounded-2xl shadow-2xl p-6 xs:p-8 sm:p-8 3xl:p-10">
            <div class="text-center mb-6 xs:mb-8">
                <div class="w-16 h-16 xs:w-20 xs:h-20 bg-blue-600 rounded-full flex items-center justify-center mx-auto mb-4 login-icon">
                    <i class="fas fa-user-shield text-white text-2xl xs:text-3xl"></i>
                </div>
                <h1 class="text-xl xs:text-2xl font-bold text-gray-800">Admin Portal</h1>
                <p class="text-gray-500 mt-2 text-sm xs:text-base">Sign in to manage your restaurant</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6 flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center">
                    <i class="fas fa-check-circle mr-2"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($info)): ?>
                <div class="bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded-lg mb-6 flex items-center">
                    <i class="fas fa-info-circle mr-2"></i>
                    <?= htmlspecialchars($info) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>/admin/login" class="space-y-4 xs:space-y-6">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1 xs:mb-2">
                        <i class="fas fa-envelope mr-2 text-gray-400"></i>Email Address
                    </label>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           required
                           autocomplete="email"
                           class="w-full px-3 xs:px-4 py-2.5 xs:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200 text-sm xs:text-base"
                           placeholder="admin@restaurant.com">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1 xs:mb-2">
                        <i class="fas fa-lock mr-2 text-gray-400"></i>Password
                    </label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           required
                           autocomplete="current-password"
                           class="w-full px-3 xs:px-4 py-2.5 xs:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200 text-sm xs:text-base"
                           placeholder="••••••••">
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center">
                        <input type="checkbox" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="ml-2 text-sm text-gray-600">Remember me</span>
                    </label>
                    <a href="#" class="text-sm text-blue-600 hover:text-blue-800">Forgot password?</a>
                </div>

                <button type="submit" 
                        class="w-full bg-blue-600 text-white py-2.5 xs:py-3 px-4 rounded-lg font-semibold hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition duration-200 text-sm xs:text-base">
                    <i class="fas fa-sign-in-alt mr-2"></i>Sign In
                </button>
            </form>

            <div class="mt-4 xs:mt-6 text-center">
                <a href="<?= BASE_URL ?>/login" class="text-sm text-gray-500 hover:text-gray-700">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Customer Login
                </a>
            </div>
        </div>

        <div class="text-center mt-4 xs:mt-6">
            <p class="text-white text-xs xs:text-sm opacity-80">
                &copy; <?= date('Y') ?> Restaurant Delivery System
            </p>
        </div>


    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (!document.querySelector('input[name="csrf_token"]').value) {
                fetch('<?= BASE_URL ?>/api/csrf_token')
                    .then(response => response.json())
                    .then(data => {
                        if (data.csrf_token) {
                            document.querySelector('input[name="csrf_token"]').value = data.csrf_token;
                        }
                    })
                    .catch(console.error);
            }
        });
    </script>
</body>
</html>
