<?php
// Include required files for complete functionality
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../core/Helpers.php';

// Professional session initialization using Session class
Session::init();

// Professional authentication check - most reliable method
$is_logged_in = false;

// Check for user ID in session (primary authentication method)
$user_id = $_SESSION[SESSION_USER_ID] ?? null;
if (!empty($user_id)) {
    $is_logged_in = true;
}

// Get user name if logged in
$user_name = $is_logged_in ? ($_SESSION[SESSION_USER_NAME] ?? 'User') : null;

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token']) || empty($_SESSION['csrf_token']) || ($_SESSION['csrf_token_expires'] ?? 0) < time()) {
    require_once __DIR__ . '/../../core/Auth.php';
    $auth = new Auth();
    $auth->generateCsrfToken();
}
?>
<?php
// Security headers
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: "1; mode=block"');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Content-Security-Policy: default-src \'self\'; script-src \'self\' https://cdn.tailwindcss.com https://cdnjs.cloudflare.com \'unsafe-inline\'; style-src \'self\' https://cdn.tailwindcss.com https://cdnjs.cloudflare.com \'unsafe-inline\'; img-src \'self\' data: https:; font-src \'self\' https://cdnjs.cloudflare.com; connect-src \'self\';');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Order delicious food online from our restaurant menu. Wide variety of dishes available for delivery.">
    <meta name="robots" content="index, follow">
    <title>Restaurant Delivery - Order Delicious Food Online</title>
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
                        'custom-color-7': '#DC2626',
                        'custom-color-8': '#d0dbcc'

                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .hero-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .veg { color: #10b981; }
        .non-veg { color: #ef4444; }
        .vegan { color: #8b5cf6; }
        .egg { color: #f59e0b; }
        .cart-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: #ef4444;
            color: white;
            border-radius: 50%;
            width: 20px; 
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
        }
    </style>
</head>
<body class="bg-gray-50">

    <!-- Mobile Overlay - Hidden on desktop -->
    <div id="sidebar-overlay" class="fixed inset-0 bg-black/50 z-40 lg:hidden hidden transition-opacity duration-300 opacity-0" onclick="closeSidebar()"></div>

    <!-- Mobile Sidebar - Hidden on desktop (lg:), slides in on mobile -->
    <aside id="mobile-sidebar" class="fixed top-0 left-0 z-50 h-full w-72 bg-white shadow-2xl transform transition-transform duration-300 ease-in-out -translate-x-full lg:hidden">
        <!-- Sidebar Header -->
        <div class="flex items-center justify-between h-16 px-6 border-b border-gray-100 bg-white">
            <a href="<?= BASE_URL ?>/" class="flex items-center">
                <span class="text-2xl font-bold text-custom-color-2">🍽️</span>
                <span class="ml-2 text-lg font-bold text-custom-color-2">Restaurant</span>
            </a>
            <!-- Close Button -->
            <button onclick="closeSidebar()" class="p-2 rounded-lg text-gray-500 hover:text-gray-700 hover:bg-gray-100 transition-all duration-300">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>

        <!-- Sidebar Navigation -->
        <nav class="px-4 py-6 space-y-2 overflow-y-auto h-[calc(100%-4rem)]">
            <!-- Main Navigation -->
            <div class="mb-6">
                <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Menu</p>
                <a href="<?= BASE_URL ?>/" class="mobile-sidebar-link flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-gray-50 hover:text-custom-color-2 transition-all duration-300">
                    <i class="fas fa-home w-6 text-center"></i>
                    <span class="ml-3">Home</span>
                </a>
                <a href="<?= BASE_URL ?>/about" class="mobile-sidebar-link flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-gray-50 hover:text-custom-color-2 transition-all duration-300">
                    <i class="fas fa-info-circle w-6 text-center"></i>
                    <span class="ml-3">About</span>
                </a>
                <a href="<?= BASE_URL ?>/menu" class="mobile-sidebar-link flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-gray-50 hover:text-custom-color-2 transition-all duration-300">
                    <i class="fas fa-utensils w-6 text-center"></i>
                    <span class="ml-3">Menu</span>
                </a>
                <a href="<?= BASE_URL ?>/offers" class="mobile-sidebar-link flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-gray-50 hover:text-custom-color-2 transition-all duration-300">
                    <i class="fas fa-tag w-6 text-center"></i>
                    <span class="ml-3">Offers</span>
                </a>
                <a href="<?= BASE_URL ?>/gallery" class="mobile-sidebar-link flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-gray-50 hover:text-custom-color-2 transition-all duration-300">
                    <i class="fas fa-images w-6 text-center"></i>
                    <span class="ml-3">Gallery</span>
                </a>
                <a href="<?= BASE_URL ?>/contact" class="mobile-sidebar-link flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-gray-50 hover:text-custom-color-2 transition-all duration-300">
                    <i class="fas fa-envelope w-6 text-center"></i>
                    <span class="ml-3">Contact</span>
                </a>
            </div>

            <!-- Divider -->
            <div class="border-t border-gray-100 my-4"></div>

            <!-- User Section -->
            <?php if ($is_logged_in): ?>
                <div class="mb-6">
                    <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">My Account</p>
                    <a href="<?= BASE_URL ?>/profile" class="mobile-sidebar-link flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-gray-50 hover:text-custom-color-2 transition-all duration-300">
                        <i class="fas fa-user-circle w-6 text-center"></i>
                        <span class="ml-3">My Account</span>
                    </a>
                    <a href="<?= BASE_URL ?>/orders" class="mobile-sidebar-link flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-gray-50 hover:text-custom-color-2 transition-all duration-300">
                        <i class="fas fa-shopping-bag w-6 text-center"></i>
                        <span class="ml-3">My Orders</span>
                    </a>
                    <a href="<?= BASE_URL ?>/addresses" class="mobile-sidebar-link flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-gray-50 hover:text-custom-color-2 transition-all duration-300">
                        <i class="fas fa-map-marker-alt w-6 text-center"></i>
                        <span class="ml-3">Addresses</span>
                    </a>
                </div>

                <!-- Divider -->
                <div class="border-t border-gray-100 my-4"></div>

                <!-- Logout -->
                <div class="px-4">
                    <form action="<?= BASE_URL ?>/auth/logout" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                        <button type="submit" class="flex items-center w-full px-4 py-3 text-red-600 rounded-lg hover:bg-red-50 transition-all duration-300">
                            <i class="fas fa-sign-out-alt w-6 text-center"></i>
                            <span class="ml-3">Logout</span>
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div class="space-y-3 px-4">
                    <a href="<?= BASE_URL ?>/login" class="mobile-sidebar-link flex items-center justify-center px-4 py-3 text-custom-color-2 border-2 border-custom-color-2 rounded-lg hover:bg-custom-color-2 hover:text-white transition-all duration-300">
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        <span>Login</span>
                    </a>
                    <a href="<?= BASE_URL ?>/register" class="mobile-sidebar-link flex items-center justify-center px-4 py-3 bg-custom-color-2 text-white rounded-lg hover:bg-custom-color-3 transition-all duration-300">
                        <i class="fas fa-user-plus mr-2"></i>
                        <span>Register</span>
                    </a>
                </div>
            <?php endif; ?>
        </nav>
    </aside>

    <!-- Main Content -->
    <div class="min-h-screen flex flex-col">
        
        <!-- Desktop Navigation - Full menu on desktop -->
        <nav class="bg-white shadow-lg sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16">
                    <!-- Logo -->
                    <div class="flex items-center">
                        <a href="<?= BASE_URL ?>/" class="flex items-center">
                            <span class="text-2xl font-bold text-custom-color-2">🍽️</span>
                            <span class="ml-2 text-xl font-bold text-custom-color-2 hidden sm:inline">Restaurant</span>
                        </a>
                    </div>

                    <!-- Desktop Navigation - Visible on lg+ -->
                    <div class="hidden lg:flex items-center space-x-1 xl:space-x-2">
                        <a href="<?= BASE_URL ?>/" class="text-gray-700 hover:text-custom-color-2 font-semibold px-3 py-2 rounded-lg hover:bg-gray-50 transition-all duration-300">Home</a>
                        <a href="<?= BASE_URL ?>/about" class="text-gray-700 hover:text-custom-color-2 px-3 py-2 rounded-lg hover:bg-gray-50 transition-all duration-300">About</a>
                        <a href="<?= BASE_URL ?>/menu" class="text-gray-700 hover:text-custom-color-2 px-3 py-2 rounded-lg hover:bg-gray-50 transition-all duration-300">Menu</a>
                        <a href="<?= BASE_URL ?>/offers" class="text-gray-700 hover:text-custom-color-2 px-3 py-2 rounded-lg hover:bg-gray-50 transition-all duration-300">Offers</a>
                        <a href="<?= BASE_URL ?>/gallery" class="text-gray-700 hover:text-custom-color-2 px-3 py-2 rounded-lg hover:bg-gray-50 transition-all duration-300">Gallery</a>
                        <a href="<?= BASE_URL ?>/contact" class="text-gray-700 hover:text-custom-color-2 px-3 py-2 rounded-lg hover:bg-gray-50 transition-all duration-300">Contact</a>
                    </div>

                    <!-- Right Side - Cart & User -->
                    <div class="flex items-center space-x-2 xl:space-x-4">
                        <!-- Cart Icon -->
                        <a href="<?= BASE_URL ?>/cart" id="cart-icon" class="relative p-2 rounded-lg text-gray-700 hover:text-custom-color-2 hover:bg-gray-50 transition-all duration-300">
                            <i class="fas fa-shopping-cart text-xl"></i>
                            <span id="cart-count" class="cart-badge">0</span>
                        </a>

                        <!-- User Section -->
                        <?php if ($is_logged_in): ?>
                            <!-- Account Dropdown - Desktop -->
                            <div class="relative hidden lg:block group">
                                <button class="flex items-center text-gray-700 hover:text-custom-color-2 px-3 py-2 rounded-lg hover:bg-gray-50 transition-all duration-300">
                                    <i class="fa-solid fa-user text-lg"></i>
                                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </button>
                                
                                <!-- Dropdown Menu -->
                                <div class="absolute right-0 mt-2 w-56 bg-white rounded-lg shadow-xl border border-gray-100
                                        opacity-0 invisible group-hover:opacity-100 group-hover:visible
                                        transition-all duration-300 ease-out transform group-hover:translate-y-0 translate-y-2 z-50">
                                    
                                    <!-- User Info Header -->
                                    <div class="px-4 py-3 border-b border-gray-100">
                                        <p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($user_name ?? 'User'); ?></p>
                                    </div>
                                    
                                    <!-- Menu Items -->
                                    <ul class="py-2 text-sm text-gray-700">
                                        <li>
                                            <a href="<?= BASE_URL ?>/profile" class="flex items-center px-4 py-2 hover:bg-gray-50 transition-colors duration-150">
                                                <i class="fas fa-user-circle mr-3 text-gray-400 w-4"></i>
                                                My Account
                                            </a>
                                        </li>
                                        <li>
                                            <a href="<?= BASE_URL ?>/orders" class="flex items-center px-4 py-2 hover:bg-gray-50 transition-colors duration-150">
                                                <i class="fas fa-shopping-bag mr-3 text-gray-400 w-4"></i>
                                                My Orders
                                            </a>
                                        </li>
                                        <li>
                                            <a href="<?= BASE_URL ?>/addresses" class="flex items-center px-4 py-2 hover:bg-gray-50 transition-colors duration-150">
                                                <i class="fas fa-map-marker-alt mr-3 text-gray-400 w-4"></i>
                                                Addresses
                                            </a>
                                        </li>
                                    </ul>

                                    <!-- Logout Section -->
                                    <div class="border-t border-gray-100 px-4 py-2">
                                        <form action="<?= BASE_URL ?>/auth/logout" method="POST">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                                            <button type="submit" class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:text-red-600 hover:bg-red-50 transition-colors duration-150">
                                                <i class="fas fa-sign-out-alt mr-3 text-gray-400 w-4"></i>
                                                Logout
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <!-- Login/Register - Desktop -->
                            <div class="hidden lg:flex items-center space-x-2">
                                <a href="<?= BASE_URL ?>/login" class="text-custom-color-2 font-semibold px-3 py-2 rounded-lg hover:bg-gray-50 transition-all duration-300">Login</a>
                                <a href="<?= BASE_URL ?>/register" class="bg-custom-color-2 text-white px-4 py-2 rounded-lg hover:bg-custom-color-3 transition-all duration-300">Register</a>
                            </div>
                        <?php endif; ?>

                        <!-- Mobile Hamburger Button - Visible only on mobile -->
                        <button id="hamburger-btn" class="lg:hidden p-2 rounded-lg text-gray-700 hover:text-custom-color-2 hover:bg-gray-50 transition-all duration-300" aria-label="Toggle menu">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Main Content Area -->
        <main class="flex-1">

    <!-- Flash Messages Container -->
    <?php
    $flash = Helpers::getFlashMessage();
    if ($flash):
        $typeClass = Helpers::getFlashTypeClass($flash['type']);
        $icon = Helpers::getFlashIcon($flash['type']);
    ?>
    <div id="flash-message" class="fixed top-16 sm:top-20 right-4 z-50 px-6 py-4 rounded-lg shadow-xl flex items-center gap-3 transform transition-all duration-300 <?= $typeClass ?>" role="alert">
        <i class="fas <?= $icon ?> text-lg"></i>
        <span class="font-medium"><?= htmlspecialchars($flash['message']) ?></span>
        <button onclick="closeFlashMessage()" class="ml-2 hover:opacity-75">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <?php endif; ?>

    <!-- Load main.js for common functions -->
    <script src="<?= BASE_URL ?>/public/js/main.js"></script>
