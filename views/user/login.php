
<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

/**
 * User Login Page
 * 
 * Professional login form with TailwindCSS design
 * Authenticates users for restaurantsix_menu.users table
 * 
 * @package RestaurantDelivery\views\user
 * @author RestaurantDelivery Team
 * @version 1.0.0
 */

// Start session first before any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Professional redirect for direct .php access to maintain clean URLs
// If someone accesses login.php directly, redirect to clean URL
$request_uri = $_SERVER['REQUEST_URI'] ?? '';
$script_name = $_SERVER['SCRIPT_NAME'] ?? '';

// Check if this is direct access to login.php
if (strpos($request_uri, 'login.php') !== false || strpos($script_name, 'login.php') !== false) {
    // Get query parameters to preserve them
    $query_string = $_SERVER['QUERY_STRING'] ?? '';
    $redirect_url = BASE_URL . '/login';
    
    if (!empty($query_string)) {
        $redirect_url .= '?' . $query_string;
    }
    
    header('Location: ' . $redirect_url);
    exit();
}

// Include required files
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../core/Auth.php';

// Initialize auth
$auth = new Auth();

// Clear OTP sessions if requested
if (isset($_GET['clear_session']) && $_GET['clear_session'] === 'true') {
    unset($_SESSION['otp_verification']);
    unset($_SESSION['otp_verified']);
    unset($_SESSION['otp_verified_user_id']);
    unset($_SESSION['otp_verified_email']);
    header('Location: ' . BASE_URL . '/login?session_cleared=true');
    exit;
}

// Simplified OTP handling - only redirect to OTP verification for active, non-expired sessions
if (isset($_SESSION['otp_verification']) && !isset($_SESSION['otp_verified'])) {
    $otp_data = $_SESSION['otp_verification'];
    $sent_at = $otp_data['sent_at'] ?? 0;
    
    // Check if OTP session is still valid (15 minutes to match registration timeout)
    if (time() - $sent_at < 900 && !empty($otp_data['recipient'])) {
        header('Location: ' . BASE_URL . '/verify_otp');
        exit;
    } else {
        // Clear expired OTP session
        unset($_SESSION['otp_verification']);
    }
}

// Redirect if already logged in
if ($auth->isLoggedIn()) {
    $user = $auth->user();
    
    // Redirect based on user role
    switch ($user['user_role'] ?? ROLE_CUSTOMER) {
        case ROLE_ADMIN:
        case ROLE_SUPER_ADMIN:
            header('Location: ' . BASE_URL . '/admin/dashboard');
            break;
        case ROLE_DELIVERY:
            header('Location: ' . BASE_URL . '/delivery/dashboard');
            break;
        case ROLE_CUSTOMER:
        default:
            // Redirect to profile page
            header('Location: ' . BASE_URL . '/profile');
            break;
    }
    exit;
}

// Get messages from session flash first
$flash = Helpers::getFlashMessage();
if ($flash) {
    $error = $flash['type'] === FLASH_ERROR ? $flash['message'] : null;
    $success = $flash['type'] === FLASH_SUCCESS ? $flash['message'] : null;
} else {
    // Get messages from URL as fallback
    $error = $_GET['error'] ?? null;
    $success = $_GET['success'] ?? null;
    
    // Clear OTP-related errors to prevent confusion
    if ($error && (strpos($error, 'OTP') !== false || strpos($error, 'verification') !== false)) {
        $error = null;
    }
}

// Professional error message handling - clear inappropriate errors
if ($error === 'Please login to access your profile') {
    // This error shouldn't show when user voluntarily visits login page
    // Clear it if user is coming directly to login (not redirected from profile)
    $referrer = $_SERVER['HTTP_REFERER'] ?? '';
    $current_host = $_SERVER['HTTP_HOST'] ?? '';
    
    $referrer_host = parse_url($referrer, PHP_URL_HOST) ?? '';
    
    // If no referrer or external referrer, clear the profile access error
    if (empty($referrer) || $referrer_host !== $current_host || strpos($referrer, '/profile') === false) {
        $error = null;
    }
}

// Handle 'next' parameter from redirect URL (e.g., /login?next=/menu)
if (isset($_GET['next']) && !empty($_GET['next'])) {
    $nextUrl = $_GET['next'];
    
    // Validate the next URL - must be a relative path on the same domain
    $nextUrl = filter_var($nextUrl, FILTER_SANITIZE_URL);
    $nextUrl = parse_url($nextUrl, PHP_URL_PATH);
    
    // Remove /tanone prefix if present
    if (strpos($nextUrl, '/tanone') === 0) {
        $nextUrl = substr($nextUrl, 8);
    }
    
    if (!empty($nextUrl) && strpos($nextUrl, '/') === 0) {
        $_SESSION['login_redirect_url'] = $nextUrl;
    }
}

// Store original requested URL for better UX after login
if (!isset($_SESSION['login_redirect_url']) && isset($_SERVER['HTTP_REFERER'])) {
    $referer = $_SERVER['HTTP_REFERER'];
    $referer_host = parse_url($referer, PHP_URL_HOST) ?? '';
    $current_host = $_SERVER['HTTP_HOST'] ?? '';
    
    // Only store redirect URL if it's from the same host and not already login page
    if ($referer_host === $current_host && strpos($referer, '/login') === false) {
        $referer_path = parse_url($referer, PHP_URL_PATH);
        
        // Remove /tanone prefix if present to get clean path
        if (strpos($referer_path, '/tanone') === 0) {
            $clean_path = substr($referer_path, 8); // Remove '/tanone'
            if ($clean_path === '') {
                $clean_path = '/';
            }
            $referer_path = $clean_path;
        }
        
        $_SESSION['login_redirect_url'] = $referer_path;
    }
}

// Generate CSRF token
$csrf_token = $auth->generateCsrfToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sign in to your account and continue ordering delicious food">
    <meta name="robots" content="noindex, nofollow">
    <title>Login - Restaurant Delivery</title>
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
        .login-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .form-input:focus {
            border-color: #386424;
            box-shadow: 0 0 0 3px rgba(56, 100, 36, 0.1);
        }
        .social-btn {
            transition: all 0.3s ease;
        }
        .social-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .password-requirements {
            font-size: 0.75rem;
            line-height: 1rem;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    
    <!-- Background Pattern -->
    <div class="absolute inset-0 z-0">
        <div class="absolute inset-0 bg-gradient-to-br from-custom-color-4 via-white to-purple-50 opacity-70"></div>
        <div class="absolute inset-0" style="background-image: url('data:image/svg+xml,%3Csvg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"%3E%3Cg fill="none" fill-rule="evenodd"%3E%3Cg fill="%23ea580c" fill-opacity="0.03"%3E%3Cpath d="M36 34v-4h-2v4h-4v2h4v-4h4v2h-4zm0-30V0h-2v4h-4v2h4v2h4V6h4V4h-4zm0-30V0h-2v4h-4v2h4v2H6zm6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');"></div>
    </div>
    
    <!-- Login Container -->
    <div class="relative z-10 w-full max-w-md">
        
        <!-- Logo and Brand -->
        <div class="text-center mb-8">
            <?php if ($auth->isLoggedIn()): ?>
                <div class="inline-flex items-center justify-center w-20 h-20 bg-green-600 rounded-full mb-4 shadow-lg">
                    <i class="fas fa-user-check text-white text-3xl"></i>
                </div>
                <h2 class="text-3xl font-bold text-gray-900 mb-2">Welcome Back, <?= htmlspecialchars($auth->user()['name']) ?>!</h2>
                <p class="text-gray-600">You are successfully logged in to your account</p>
            <?php else: ?>
                <div class="inline-flex items-center justify-center w-20 h-20 bg-custom-color-2 rounded-full mb-4 shadow-lg">
                    <i class="fas fa-sign-in-alt text-white text-3xl"></i>
                </div>
                <h2 class="text-3xl font-bold text-gray-900 mb-2">Welcome Back</h2>
                <p class="text-gray-600">Sign in to continue ordering delicious food</p>
            <?php endif; ?>
        </div>

        <!-- Login Form Card -->
        <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
            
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

            <!-- Login Form -->
            <form id="loginForm" action="<?= BASE_URL ?>/login" method="POST" class="p-8">
                
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                
                <!-- Email/Phone Field -->
                <div class="mb-6">
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user text-gray-400 mr-2"></i>Email Address
                    </label>
                    <input 
                        type="text" 
                        id="email" 
                        name="email" 
                        required
                        class="form-input w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-custom-color-1 focus:border-transparent transition duration-200"
                        placeholder="Enter your email or phone number"
                        autocomplete="username"
                    >
                    <span class="text-xs text-gray-500 mt-1 hidden" id="email-error"></span>
                </div>

                <!-- Password Field -->
                <div class="mb-6">
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-lock text-gray-400 mr-2"></i>Password
                    </label>
                    <div class="relative">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            required
                            class="form-input w-full px-4 py-3 pr-12 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-custom-color-1 focus:border-transparent transition duration-200"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                        >
                        <button 
                            type="button" 
                            id="togglePassword"
                            class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600 focus:outline-none"
                        >
                            <i class="fas fa-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                    <span class="text-xs text-gray-500 mt-1 hidden" id="password-error"></span>
                </div>

                <!-- Remember Me & Forgot Password -->
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center">
                        <input 
                            type="checkbox" 
                            id="remember" 
                            name="remember" 
                            class="h-4 w-4 text-custom-color-2 focus:ring-custom-color-1 border-gray-300 rounded"
                        >
                        <label for="remember" class="ml-2 block text-sm text-gray-700">
                            Remember me
                        </label>
                    </div>
                    <a href="#" class="text-sm text-custom-color-2 hover:text-custom-color-1 transition duration-200">
                        Forgot password?
                    </a>
                </div>

                <!-- Submit Button -->
                <button 
                    type="submit" 
                    id="submitBtn"
                    class="w-full bg-custom-color-2 text-white py-3 px-4 rounded-lg font-semibold hover:bg-custom-color-3 focus:outline-none focus:ring-2 focus:ring-custom-color-1 focus:ring-offset-2 transition duration-200 transform hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    <span id="submitText">Sign In</span>
                </button>
            </form>

            <!-- Divider -->
            <div class="border-t border-gray-200">
                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-200"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-2 bg-white text-gray-500">Or sign in with</span>
                    </div>
                </div>
            </div>

            <!-- Social Login Options -->
            <div class="p-6 pt-0">
                <div class="space-y-3">
                    <button 
                        type="button" 
                        id="googleLoginBtn"
                        class="google-login-btn w-full inline-flex items-center justify-center py-3 px-4 border border-gray-300 rounded-lg shadow-sm bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-custom-color-1 transition-all duration-200"
                    >
                        <svg class="w-5 h-5 mr-2" viewBox="0 0 24 24">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                        </svg>
                        <span id="googleBtnText">Continue with Google</span>
                        <div id="googleLoading" class="hidden">
                            <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                    </button>

                </div>
                
            </div>
        </div>

        <!-- Register Link -->
        <div class="mt-6 text-center">
            <p class="text-sm text-gray-600">
                Don't have an account? 
                <a href="<?= BASE_URL ?>/register" class="font-medium text-custom-color-2 hover:text-custom-color-1 transition duration-200">
                    Sign up here
                </a>
            </p>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
        <div class="bg-white rounded-lg p-6 flex flex-col items-center">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-custom-color-2 mb-4"></div>
            <p class="text-gray-700">Signing you in...</p>
        </div>
    </div>

    <!-- Load main.js for common functions -->
    <script src="<?= BASE_URL ?>/public/js/main.js"></script>
    <script>
        // Google OAuth Login - Professional Implementation
        document.addEventListener('DOMContentLoaded', function() {
            var googleLoginBtn = document.getElementById('googleLoginBtn');
            var googleBtnText = document.getElementById('googleBtnText');
            var googleLoading = document.getElementById('googleLoading');

            if (googleLoginBtn) {
                googleLoginBtn.addEventListener('click', async function() {
                    try {
                        googleLoginBtn.disabled = true;
                        googleBtnText.classList.add('hidden');
                        googleLoading.classList.remove('hidden');

                        var response = await fetch('<?= BASE_URL ?>/api/get-google-auth-url?action=get_auth_url', {
                            method: 'GET',
                            credentials: 'same-origin',
                            headers: {'Accept': 'application/json'}
                        });

                        if (!response.ok) throw new Error('Failed to get authorization URL');
                        
                        var result = await response.json();
                        
                        if (!result.success) {
                            throw new Error(result.message || 'OAuth init failed');
                        }

                        sessionStorage.setItem('oauth_state', result.data.state);
                        window.location.href = result.data.auth_url;

                    } catch (error) {
                        console.error('Google OAuth Error:', error);
                        googleLoginBtn.disabled = false;
                        googleBtnText.classList.remove('hidden');
                        googleLoading.classList.add('hidden');
                        window.showNotification('Google login failed. Please try again.', 'error');
                    }
                });
            }

            // Check for OAuth errors on page load
            var urlParams = new URLSearchParams(window.location.search);
            var oauthError = urlParams.get('error');
            
            if (oauthError) {
                window.showNotification(decodeURIComponent(oauthError), 'error');
                var cleanUrl = window.location.pathname;
                window.history.replaceState({}, document.title, cleanUrl);
            }
        });
    </script>
</body>
</html>