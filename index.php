<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

/**
 * Simple router for the tan directory
 */

// Get the request path
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$requestPath = parse_url($requestUri, PHP_URL_PATH);

// Remove query string from path
$questionMarkPos = strpos($requestPath, '?');
if ($questionMarkPos !== false) {
    $requestPath = substr($requestPath, 0, $questionMarkPos);
}

// Handle different URL structures
if (strpos($requestPath, '/tanone') === 0) {
    // Handle /tanone prefix
    $cleanPath = substr($requestPath, 7); // Remove '/tanone' (7 characters)
    if ($cleanPath === '') {
        $cleanPath = '/';
    } elseif (strpos($cleanPath, '/') !== 0) {
        // Ensure path starts with /
        $cleanPath = '/' . $cleanPath;
    }
    define('URL_BASE', '/tanone');
} elseif (strpos($requestPath, '/profile') === 0) {
    // Handle /profile URL (profile only)
    $cleanPath = '/profile'; // Always route to profile
    define('URL_BASE', '/profile');
} else {
    $cleanPath = $requestPath;
    define('URL_BASE', '');
}

// Get the path from query string or URL
$path = $_GET['path'] ?? $cleanPath;

// Load config files early to prevent header issues
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/core/Helpers.php';

// Initialize session using Session class
Session::init();

// Start output buffering to prevent header issues
ob_start();

// Simple routing
switch ($path) {
    case '/':
    case '':
    case '/home':
    case 'home':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load home page
        require_once __DIR__ . '/views/user/home.php';
        break;
        
    case '/login':
    case 'login':
        // Check if this is a POST request
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Load login process
            require_once __DIR__ . '/auth/login_process.php';
        } else {
            // Load login page
            require_once __DIR__ . '/views/user/login.php';
        }
        break;
        
    case '/register':
    case 'register':
        // Check if this is a POST request
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Load register process
            require_once __DIR__ . '/auth/register_process.php';
        } else {
            // Load register page
            require_once __DIR__ . '/views/user/register.php';
        }
        break;
        
    case '/verify_otp':
    case 'verify_otp':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        
        // Check if this is a POST request
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Load OTP verification process
            require_once __DIR__ . '/auth/verify_otp_process.php';
        } else {
            // Load OTP verification page directly
            require_once __DIR__ . '/views/user/verify_otp.php';
        }
        break;
        
    case '/verify_email':
    case 'verify_email':
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        require_once __DIR__ . '/views/user/verify_email.php';
        break;
        
    case '/profile':
    case 'profile':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        
        // Set appropriate BASE_URL based on URL structure
        if (defined('URL_BASE') && URL_BASE === '/profile') {
            // Override BASE_URL for profile structure
            define('CURRENT_BASE_URL', 'http://localhost/profile');
        } else {
            define('CURRENT_BASE_URL', BASE_URL);
        }
        
        // Load profile page
        require_once __DIR__ . '/views/user/profile.php';
        break;
        
    case '/about':
    case 'about':
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        require_once __DIR__ . '/views/user/about.php';
        break;
        
    case '/contact':
    case 'contact':
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        require_once __DIR__ . '/views/user/contact.php';
        break;
        
    case '/gallery':
    case 'gallery':
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        require_once __DIR__ . '/views/user/gallery.php';
        break;
        
    case '/menu':
    case 'menu':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load menu page
        require_once __DIR__ . '/views/user/menu.php';
        break;
        
    case '/new_menu':
    case 'new_menu':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load new menu page
        require_once __DIR__ . '/views/user/new_menu.php';
        break;
        
    case '/menu_details':
    case 'menu_details':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load menu details page
        require_once __DIR__ . '/views/user/menu_details.php';
        break;
        
    case '/checkout':
    case 'checkout':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load checkout page
        require_once __DIR__ . '/views/user/checkout.php';
        break;
        
    case '/order_success':
    case 'order_success':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load order success page
        require_once __DIR__ . '/views/user/order_success.php';
        break;
        
    case '/process_checkout':
    case 'process_checkout':
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        require_once __DIR__ . '/views/user/process_checkout.php';
        break;
        
    case '/api/get-google-auth-url':
    case 'api/get-google-auth-url':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load Google OAuth endpoint
        require_once __DIR__ . '/auth/google_callback.php';
        break;
        
    case '/api/add_to_cart':
    case 'api/add_to_cart':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load add to cart API
        require_once __DIR__ . '/api/add_to_cart.php';
        break;
        
    case '/api/update_cart':
    case 'api/update_cart':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load update cart API
        require_once __DIR__ . '/api/update_cart.php';
        break;
        
    case '/api/remove_from_cart':
    case 'api/remove_from_cart':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load remove from cart API
        require_once __DIR__ . '/api/remove_from_cart.php';
        break;
        
    case '/api/clear_cart':
    case 'api/clear_cart':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load clear cart API
        require_once __DIR__ . '/api/clear_cart.php';
        break;
        
    case '/api/get_cart_count':
    case 'api/get_cart_count':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load get cart count API
        require_once __DIR__ . '/api/get_cart_count.php';
        break;
        
    case '/api/set_flash_message':
    case 'api/set_flash_message':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load set flash message API
        require_once __DIR__ . '/api/set_flash_message.php';
        break;
        
    case '/api/add_address':
    case 'api/add_address':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load add address API
        require_once __DIR__ . '/api/add_address.php';
        break;
        
    case '/auth/google_callback':
    case 'auth/google_callback':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load Google OAuth callback
        require_once __DIR__ . '/auth/google_callback.php';
        break;
        
    case '/auth/logout':
    case 'auth/logout':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load logout process
        require_once __DIR__ . '/auth/logout.php';
        break;
        
    case '/auth/resend_otp':
    case 'auth/resend_otp':
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        require_once __DIR__ . '/auth/resend_otp.php';
        break;
        
    case '/auth/resend_verification':
    case 'auth/resend_verification':
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        require_once __DIR__ . '/auth/resend_verification.php';
        break;
        
    case '/orders':
    case 'orders':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load orders page
        require_once __DIR__ . '/views/user/orders.php';
        break;
        
    case '/cart':
    case 'cart':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load cart page
        require_once __DIR__ . '/views/user/cart.php';
        break;
        
    case '/addresses':
    case 'addresses':
        // Load configuration
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        // Load addresses page
        require_once __DIR__ . '/views/user/addresses.php';
        break;
        
    case '/admin/login':
    case 'admin/login':
    case '/admin/admin_fr_login':
    case 'admin/admin_fr_login':
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once __DIR__ . '/auth/admin_login_process.php';
        } else {
            require_once __DIR__ . '/views/admin/admin_fr_login.php';
        }
        break;
        
    case '/admin/logout':
    case 'admin/logout':
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        require_once __DIR__ . '/auth/admin_logout.php';
        break;
        
    case '/admin/dashboard':
    case 'admin/dashboard':
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        require_once __DIR__ . '/views/admin/dashboard.php';
        break;
        
    case '/admin/menu-items':
    case 'admin/menu-items':
    case 'admin/menu_items.php':
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        require_once __DIR__ . '/views/admin/menu_items.php';
        break;
        
    case '/admin/categories':
    case 'admin/categories':
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        require_once __DIR__ . '/views/admin/categories.php';
        break;
        
    case '/admin/categories/main':
    case 'admin/categories/main':
        $_GET['view'] = 'main';
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        require_once __DIR__ . '/views/admin/categories.php';
        break;
        
    case '/admin/orders':
    case 'admin/orders':
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        require_once __DIR__ . '/views/admin/orders.php';
        break;
        
    case '/admin/printer-settings':
    case 'admin/printer-settings':
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        require_once __DIR__ . '/views/admin/printer_settings.php';
        break;
        
    case '/admin/customers':
    case 'admin/customers':
        require_once __DIR__ . '/config/app.php';
        require_once __DIR__ . '/config/constants.php';
        require_once __DIR__ . '/views/admin/customers.php';
        break;
        
    case '/auth/verify_otp_process':
        // Handle OTP verification process
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Load OTP verification process
            require_once __DIR__ . '/auth/verify_otp_process.php';
        } else {
            // Redirect to OTP verification page for GET requests
            header('Location: ' . BASE_URL . '/verify_otp');
            exit;
        }
        break;
        
    default:
        // Check if it's a slug URL under /menu (could be category or product)
        if (!empty($path) && strpos($path, '/menu/') === 0) {
            // Extract the slug from the URL
            $slug = str_replace('/menu/', '', $path);
            $slug = trim($slug, '/');
            
            if (!empty($slug)) {
                // Load configuration
                require_once __DIR__ . '/config/app.php';
                require_once __DIR__ . '/config/constants.php';
                require_once __DIR__ . '/models/Product.php';
                require_once __DIR__ . '/models/Category.php';
                
                // First, check if it's a category
                $category = Category::findBySlug($slug);
                if ($category) {
                    // It's a category - load menu with category filter
                    $_GET['category'] = $category->getId();
                    require_once __DIR__ . '/views/user/menu.php';
                    break;
                }
                
                // Also try category by name
                $categoryByName = Category::findByName($slug);
                if ($categoryByName) {
                    $_GET['category'] = $categoryByName->getId();
                    require_once __DIR__ . '/views/user/menu.php';
                    break;
                }
                
                // Then check if it's a product
                $product = Product::findBySlug($slug);
                if ($product && $product->isAvailable()) {
                    $_GET['id'] = $slug;
                    require_once __DIR__ . '/views/user/menu_details.php';
                    break;
                }
                
                // Also try product by name
                $productByName = Product::findByName($slug);
                if ($productByName && $productByName->isAvailable()) {
                    $productSlug = $productByName->getSlug() ?: rawurlencode($productByName->getName());
                    $_GET['id'] = $productSlug;
                    require_once __DIR__ . '/views/user/menu_details.php';
                    break;
                }
                
                // If nothing found, show menu
                require_once __DIR__ . '/views/user/menu.php';
                break;
            }
        }
        
        // Check if it's an API-like route and return JSON
        if (strpos($path, 'api/') === 0 || strpos($path, 'process_checkout') !== false) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'error' => 'Route not found',
                'path' => $path,
                'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET'
            ]);
        } else {
            // 404 page
            http_response_code(404);
            echo '<h1>404 - Page Not Found</h1><p>The page you requested could not be found.</p>';
            echo '<p>Path: ' . htmlspecialchars($path) . '</p>';
        }
        break;
}
?>