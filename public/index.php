<?php
/**
 * Application Entry Point
 * 
 * This is the main entry point for the Restaurant Delivery System.
 * It handles all incoming requests and routes them to appropriate controllers.
 */

// Load autoloader
require_once __DIR__ . '/../src/autoload.php';

// Load configuration
require_once __DIR__ . '/../config/app.php';

// Initialize error handling
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Parse request
$requestUri = $_SERVER['REQUEST_URI'];
$requestMethod = $_SERVER['REQUEST_METHOD'];
$requestHost = $_SERVER['HTTP_HOST'];

// Remove query string from URI
$uri = parse_url($requestUri, PHP_URL_PATH);
$uri = rtrim($uri, '/');

// Router - Simple implementation
$routes = [
    // Home and Menu
    '/' => 'HomeController@index',
    '/home' => 'HomeController@index',
    '/menu' => 'MenuController@index',
    
    // Authentication
    '/login' => 'AuthController@login',
    '/register' => 'AuthController@register',
    '/logout' => 'AuthController@logout',
    '/forgot-password' => 'AuthController@forgotPassword',
    '/reset-password' => 'AuthController@resetPassword',
    
    // User actions
    '/profile' => 'UserController@profile',
    '/orders' => 'OrderController@index',
    '/order/{id}' => 'OrderController@details',
    
    // Cart
    '/cart' => 'CartController@index',
    '/cart/add' => 'CartController@add',
    '/cart/update' => 'CartController@update',
    '/cart/remove' => 'CartController@remove',
    '/checkout' => 'CheckoutController@index',
    
    // API Routes
    '/api/v1/menu' => 'APIController@menu',
    '/api/v1/cart/add' => 'APIController@addToCart',
    '/api/v1/cart/remove' => 'APIController@removeFromCart',
    '/api/v1/cart/update' => 'APIController@updateCart',
    '/api/v1/cart/count' => 'APIController@getCartCount',
    '/api/v1/orders' => 'APIController@orders',
    '/api/v1/auth/login' => 'APIController@login',
    '/api/v1/auth/register' => 'APIController@register',
    
    // Admin routes
    '/admin' => 'AdminController@dashboard',
    '/admin/login' => 'AdminController@login',
    '/admin/menu' => 'AdminController@menu',
    '/admin/orders' => 'AdminController@orders',
    '/admin/users' => 'AdminController@users',
    '/admin/delivery' => 'AdminController@delivery',
    
    // Delivery routes
    '/delivery' => 'DeliveryController@dashboard',
    '/delivery/login' => 'DeliveryController@login',
    '/delivery/orders' => 'DeliveryController@orders',
    '/delivery/profile' => 'DeliveryController@profile',
    
    // Static pages
    '/about' => 'PageController@about',
    '/contact' => 'PageController@contact',
    '/terms' => 'PageController@terms',
    '/privacy' => 'PageController@privacy',
];

// Handle static assets
if (preg_match('/\.(css|js|jpg|jpeg|png|gif|ico|svg|woff|woff2|ttf|eot)$/', $uri)) {
    // Serve static files directly
    $filePath = __DIR__ . $uri;
    if (file_exists($filePath)) {
        // Set appropriate content type
        $extension = pathinfo($filePath, PATHINFO_EXTENSION);
        $contentTypes = [
            'css' => 'text/css',
            'js' => 'application/javascript',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'ico' => 'image/x-icon',
            'svg' => 'image/svg+xml',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'eot' => 'application/vnd.ms-fontobject'
        ];
        
        if (isset($contentTypes[$extension])) {
            header('Content-Type: ' . $contentTypes[$extension]);
        }
        
        // Cache static files
        header('Cache-Control: public, max-age=31536000');
        header('Expires: ' . gmdate('D, d M Y H:i:s \G\M\T', time() + 31536000));
        
        readfile($filePath);
        exit;
    }
}

// Route matching and dispatching
$matchedRoute = null;
$params = [];

foreach ($routes as $route => $handler) {
    // Convert route to regex
    $pattern = preg_replace('/\{[^}]+\}/', '([^/]+)', $route);
    $pattern = '#^' . $pattern . '$#';
    
    if (preg_match($pattern, $uri, $matches)) {
        $matchedRoute = $handler;
        // Extract parameters (skip first match as it's the full string)
        $params = array_slice($matches, 1);
        break;
    }
}

// Handle 404
if ($matchedRoute === null) {
    http_response_code(404);
    
    if (strpos($uri, '/api/') === 0) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => 'Endpoint not found',
            'code' => 404
        ]);
    } else {
        // Try to serve as a static file
        $filePath = __DIR__ . '/views/pages' . $uri . '.php';
        if (file_exists($filePath)) {
            include $filePath;
        } else {
            // Show 404 page
            include __DIR__ . '/views/errors/404.php';
        }
    }
    exit;
}

// Execute the matched route
try {
    list($controllerName, $methodName) = explode('@', $matchedRoute);
    
    // Build controller class name
    $controllerClass = ucfirst($controllerName) . 'Controller';
    
    // Check if controller exists
    $controllerFile = __DIR__ . '/../src/Controllers/' . $controllerClass . '.php';
    if (!file_exists($controllerFile)) {
        throw new Exception("Controller not found: $controllerClass");
    }
    
    // Include controller file
    require_once $controllerFile;
    
    // Check if class exists
    if (!class_exists($controllerClass)) {
        throw new Exception("Class not found: $controllerClass");
    }
    
    // Instantiate controller
    $controller = new $controllerClass();
    
    // Check if method exists
    if (!method_exists($controller, $methodName)) {
        throw new Exception("Method not found: $methodName in $controllerClass");
    }
    
    // Call method with parameters
    call_user_func_array([$controller, $methodName], $params);
    
} catch (Exception $e) {
    // Handle errors
    if (APP_DEBUG) {
        // Show detailed error in development
        http_response_code(500);
        echo '<h1>Application Error</h1>';
        echo '<p><strong>Message:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
        echo '<p><strong>File:</strong> ' . htmlspecialchars($e->getFile()) . '</p>';
        echo '<p><strong>Line:</strong> ' . $e->getLine() . '</p>';
        echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
    } else {
        // Show generic error in production
        http_response_code(500);
        
        if (strpos($uri, '/api/') === 0) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'error' => 'Internal server error',
                'code' => 500
            ]);
        } else {
            include __DIR__ . '/views/errors/500.php';
        }
    }
    
    // Log error
    if (function_exists('error_log')) {
        error_log('Application Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    }
}