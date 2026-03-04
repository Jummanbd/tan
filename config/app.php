<?php
/**
 * Main Configuration
 * 
 * Central configuration for the application
 */

// Environment detection
$env = getenv('APP_ENV') ?: 'local';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

// Define if we're in development
define('IS_DEVELOPMENT', $env === 'local' || strpos($host, 'localhost') !== false);

// Application constants
define('APP_NAME', 'Restaurant Delivery System');
define('APP_VERSION', '2.0.0');
define('APP_ENV', $env);
define('APP_DEBUG', IS_DEVELOPMENT);
define('APP_URL', IS_DEVELOPMENT ? 'http://' . $host : 'https://' . $host);
define('APP_PATH', dirname(__DIR__));
define('BASE_PATH', APP_PATH);
// BASE_URL is defined in constants.php - removed duplicate

// Database configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'restaurantsix_menu');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', 'utf8mb4_unicode_ci');

// Security settings
define('ENCRYPTION_KEY', getenv('ENCRYPTION_KEY') ?: 'your_32_character_encryption_key_here');
define('JWT_SECRET', getenv('JWT_SECRET') ?: 'your_jwt_secret_key_here');
define('HASH_ALGO', 'sha256');
define('ENCRYPTION_METHOD', 'AES-256-CBC');

// Session configuration
define('SESSION_LIFETIME', 7200); // 2 hours
define('SESSION_COOKIE_NAME', 'restaurant_session');
define('SESSION_PATH', '/');
define('SESSION_DOMAIN', IS_DEVELOPMENT ? '' : $host);
define('SESSION_SECURE', !IS_DEVELOPMENT);
define('SESSION_HTTPONLY', true);
define('SESSION_SAMESITE', IS_DEVELOPMENT ? 'Lax' : 'Strict');

// File upload settings
define('UPLOAD_PATH', APP_PATH . '/public/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', serialize(['image/jpeg', 'image/png', 'image/webp']));
define('ALLOWED_DOCUMENT_TYPES', serialize(['application/pdf', 'image/jpeg', 'image/png']));

// Email configuration
define('MAIL_FROM_NAME', APP_NAME);
define('MAIL_FROM_EMAIL', 'noreply@' . $host);
define('MAIL_HOST', getenv('MAIL_HOST') ?: 'localhost');
define('MAIL_PORT', getenv('MAIL_PORT') ?: 587);
define('MAIL_USERNAME', getenv('MAIL_USERNAME') ?: '');
define('MAIL_PASSWORD', getenv('MAIL_PASSWORD') ?: '');
define('MAIL_ENCRYPTION', getenv('MAIL_ENCRYPTION') ?: 'tls');

// Rate limiting
define('RATE_LIMIT_LOGIN', 5);
define('RATE_LIMIT_LOGIN_TIME', 900); // 15 minutes
define('RATE_LIMIT_API', 100);
define('RATE_LIMIT_API_TIME', 60); // 1 minute
define('RATE_LIMIT_UPLOAD', 10);
define('RATE_LIMIT_UPLOAD_TIME', 60); // 1 minute

// Cache configuration
define('CACHE_ENABLED', !IS_DEVELOPMENT);
define('CACHE_DRIVER', 'file'); // file, redis, memcached
define('CACHE_PREFIX', 'restaurant_');
define('CACHE_TTL', 3600); // 1 hour

// Logging configuration
define('LOG_ENABLED', true);
define('LOG_LEVEL', IS_DEVELOPMENT ? 'debug' : 'error');
define('LOG_PATH', APP_PATH . '/storage/logs/');
define('LOG_MAX_FILES', 30);

// API configuration
define('API_VERSION', 'v1');
define('API_PREFIX', '/api/' . API_VERSION);
define('API_RATE_LIMIT', RATE_LIMIT_API);
define('API_RATE_LIMIT_TIME', RATE_LIMIT_API_TIME);

// Payment configuration
define('PAYMENT_GATEWAY', getenv('PAYMENT_GATEWAY') ?: 'stripe');
define('STRIPE_PUBLISHABLE_KEY', getenv('STRIPE_PUBLISHABLE_KEY') ?: '');
define('STRIPE_SECRET_KEY', getenv('STRIPE_SECRET_KEY') ?: '');
define('PAYMENT_WEBHOOK_SECRET', getenv('PAYMENT_WEBHOOK_SECRET') ?: '');



// Delivery configuration
define('DELIVERY_RADIUS', 15); // km
define('DELIVERY_FEE_BASE', 40); // base fee in rupees
define('DELIVERY_FEE_PER_KM', 5); // per km fee
define('DELIVERY_FREE_THRESHOLD', 500); // free delivery above this amount

// Order configuration
define('ORDER_TIMEOUT', 30); // minutes
define('ORDER_PREPARATION_TIME', 20); // average minutes
define('ORDER_DELIVERY_TIME', 40); // average minutes
define('ORDER_CANCELLATION_TIME', 5); // minutes after order

// Notification settings
define('NOTIFICATION_EMAIL', true);
define('NOTIFICATION_SMS', false);
define('NOTIFICATION_PUSH', false);

// Social media links
define('SOCIAL_FACEBOOK', '');
define('SOCIAL_TWITTER', '');
define('SOCIAL_INSTAGRAM', '');
define('SOCIAL_WHATSAPP', '');

// Contact information
define('CONTACT_PHONE', '+91-9876543210');
define('CONTACT_EMAIL', 'info@' . $host);
define('CONTACT_ADDRESS', '123 Restaurant Street, City, State 123456');

// Business hours
define('BUSINESS_HOURS_MON_FRI', '10:00 - 22:00');
define('BUSINESS_HOURS_SAT', '10:00 - 23:00');
define('BUSINESS_HOURS_SUN', '10:00 - 22:00');

// Security headers and session settings
if (!headers_sent()) {
    // Security headers
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    
    if (!IS_DEVELOPMENT) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\'; style-src \'self\' \'unsafe-inline\'; img-src \'self\' data: https:; font-src \'self\'; connect-src \'self\'');
    }
    
    // Remove PHP version header
    header_remove('X-Powered-By');
}

// Session configuration
if (!headers_sent() && session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', SESSION_HTTPONLY);
    ini_set('session.cookie_secure', SESSION_SECURE);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', SESSION_SAMESITE);
    ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
    ini_set('session.cookie_lifetime', SESSION_LIFETIME);
}

// Error reporting
if (IS_DEVELOPMENT) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
} else {
    error_reporting(E_ERROR | E_WARNING | E_PARSE);
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
}

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Memory and execution limits
ini_set('memory_limit', '256M');
ini_set('max_execution_time', 300);
ini_set('max_input_time', 300);
ini_set('upload_max_filesize', '10M');
ini_set('post_max_size', '20M');

// Load environment-specific configurations
$envConfigFile = __DIR__ . "/env/{$env}.php";
if (file_exists($envConfigFile)) {
    include_once $envConfigFile;
}

// Constants file
if (file_exists(__DIR__ . '/constants.php')) {
    include_once __DIR__ . '/constants.php';
}

return [
    'app' => [
        'name' => APP_NAME,
        'version' => APP_VERSION,
        'env' => APP_ENV,
        'debug' => APP_DEBUG,
        'url' => APP_URL,
        'path' => APP_PATH
    ],
    'database' => [
        'host' => DB_HOST,
        'name' => DB_NAME,
        'user' => DB_USER,
        'pass' => DB_PASS,
        'charset' => DB_CHARSET,
        'collate' => DB_COLLATE
    ],
    'security' => [
        'encryption_key' => ENCRYPTION_KEY,
        'jwt_secret' => JWT_SECRET,
        'session_lifetime' => SESSION_LIFETIME
    ],
    'paths' => [
        'upload' => UPLOAD_PATH,
        'logs' => LOG_PATH,
        'cache' => APP_PATH . '/storage/cache/'
    ]
];