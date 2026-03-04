<?php
/**
 * Application Constants
 * 
 * Defines all application-wide constants
 */

// Table names
define('TABLE_USERS', 'users');
define('TABLE_LOGIN_ATTEMPTS', 'login_attempts');
define('TABLE_PASSWORD_RESET_TOKENS', 'password_reset_tokens');
define('TABLE_ORDERS', 'orders');
define('TABLE_CART_ITEMS', 'cart_items');
define('TABLE_CATEGORIES', 'menu_categories');
define('TABLE_MENU_ITEMS', 'menu_items');
define('TABLE_PRODUCTS', 'products');
define('TABLE_ORDER_ITEMS', 'order_items');
define('TABLE_ADDRESSES', 'user_addresses');
define('TABLE_DELIVERY_STAFF', 'delivery_staff');
define('TABLE_DELIVERY_ZONES', 'delivery_zones');
define('TABLE_DELIVERY_TRACKING', 'delivery_tracking');
define('TABLE_ORDER_STATUS_HISTORY', 'order_status_history');

// User roles
define('ROLE_CUSTOMER', 'customer');
define('ROLE_DELIVERY', 'delivery');
define('ROLE_ADMIN', 'admin');
define('ROLE_SUPER_ADMIN', 'super_admin');

// User status
define('STATUS_ACTIVE', 'active');
define('STATUS_INACTIVE', 'inactive');
define('STATUS_SUSPENDED', 'suspended');
define('STATUS_PENDING', 'pending');

// Order status
define('ORDER_PENDING', 'pending');
define('ORDER_CONFIRMED', 'confirmed');
define('ORDER_PREPARING', 'preparing');
define('ORDER_READY', 'ready');
define('ORDER_OUT_FOR_DELIVERY', 'out_for_delivery');
define('ORDER_DELIVERED', 'delivered');
define('ORDER_CANCELLED', 'cancelled');
define('ORDER_REFUNDED', 'refunded');

// Payment status
define('PAYMENT_PENDING', 'pending');
define('PAYMENT_PAID', 'paid');
define('PAYMENT_FAILED', 'failed');
define('PAYMENT_REFUNDED', 'refunded');
define('PAYMENT_PARTIAL', 'partial');

// Payment methods
define('PAYMENT_COD', 'cash_on_delivery');
define('PAYMENT_CARD', 'credit_card');
define('PAYMENT_UPI', 'upi');
define('PAYMENT_WALLET', 'wallet');


define('STOCK_AVAILABLE', 'available');
define('STOCK_LIMITED', 'limited');
define('STOCK_OUT_OF_STOCK', 'out_of_stock');

// Delivery status
define('DELIVERY_AVAILABLE', 'available');
define('DELIVERY_BUSY', 'busy');
define('DELIVERY_OFFLINE', 'offline');
define('DELIVERY_ON_DUTY', 'on_duty');

// Order types
define('ORDER_TYPE_DELIVERY', 'delivery');
define('ORDER_TYPE_PICKUP', 'pickup');
define('ORDER_TYPE_DINE_IN', 'dine_in');

// Coupon types
define('COUPON_PERCENTAGE', 'percentage');
define('COUPON_FIXED', 'fixed');
define('COUPON_FREE_DELIVERY', 'free_delivery');

// Notification types
define('NOTIFICATION_ORDER', 'order');
define('NOTIFICATION_PAYMENT', 'payment');
define('NOTIFICATION_DELIVERY', 'delivery');
define('NOTIFICATION_PROMOTION', 'promotion');
define('NOTIFICATION_SYSTEM', 'system');

// Log levels
define('LOG_EMERGENCY', 'emergency');
define('LOG_CRITICAL', 'critical');
define('LOG_ERROR', 'error');
define('APP_LOG_WARNING', 'warning');
define('APP_LOG_NOTICE', 'notice');
define('APP_LOG_INFO', 'info');
define('APP_LOG_DEBUG', 'debug');

// API response codes
define('API_SUCCESS', 200);
define('API_CREATED', 201);
define('API_NO_CONTENT', 204);
define('API_BAD_REQUEST', 400);
define('API_UNAUTHORIZED', 401);
define('API_FORBIDDEN', 403);
define('API_NOT_FOUND', 404);
define('API_METHOD_NOT_ALLOWED', 405);
define('API_CONFLICT', 409);
define('API_UNPROCESSABLE_ENTITY', 422);
define('API_TOO_MANY_REQUESTS', 429);
define('API_INTERNAL_SERVER_ERROR', 500);
define('API_SERVICE_UNAVAILABLE', 503);

// HTTP methods
define('HTTP_GET', 'GET');
define('HTTP_POST', 'POST');
define('HTTP_PUT', 'PUT');
define('HTTP_PATCH', 'PATCH');
define('HTTP_DELETE', 'DELETE');
define('HTTP_OPTIONS', 'OPTIONS');
define('HTTP_HEAD', 'HEAD');

// Content types
define('CONTENT_JSON', 'application/json');
define('CONTENT_FORM', 'application/x-www-form-urlencoded');
define('CONTENT_MULTIPART', 'multipart/form-data');
define('CONTENT_HTML', 'text/html');
define('CONTENT_PLAIN', 'text/plain');
define('CONTENT_XML', 'application/xml');

// Cache keys
define('CACHE_KEY_MENU', 'menu_items');
define('CACHE_KEY_CATEGORIES', 'categories');
define('CACHE_KEY_FEATURED', 'featured_items');
define('CACHE_KEY_USER_PREFIX', 'user_');
define('CACHE_KEY_ORDER_PREFIX', 'order_');

// Session keys - User (Customer)
define('SESSION_USER_ID', 'user_id');
define('SESSION_USER_NAME', 'user_name');
define('SESSION_USER_EMAIL', 'user_email');
define('SESSION_USER_PHONE', 'user_phone');
define('SESSION_USER_ROLE', 'user_role');

// Session keys - Admin (Completely separate from user sessions)
define('SESSION_ADMIN_ID', 'admin_id');
define('SESSION_ADMIN_NAME', 'admin_name');
define('SESSION_ADMIN_EMAIL', 'admin_email');
define('SESSION_ADMIN_ROLE', 'admin_role');
define('SESSION_ADMIN_LOGGED_IN', 'admin_logged_in');
define('SESSION_ADMIN_LOGIN_TIME', 'admin_login_time');

define('SESSION_CART_ID', 'cart_id');
define('SESSION_FLASH', 'flash');

// Flash message types
define('FLASH_SUCCESS', 'success');
define('FLASH_ERROR', 'error');
define('FLASH_WARNING', 'warning');
define('FLASH_INFO', 'info');

// Validation messages
define('VALIDATION_REQUIRED', 'This field is required');
define('VALIDATION_EMAIL', 'Please enter a valid email address');
define('VALIDATION_PHONE', 'Please enter a valid phone number');
define('VALIDATION_PASSWORD_MIN', 'Password must be at least 8 characters');
define('VALIDATION_PASSWORD_MATCH', 'Passwords do not match');
define('VALIDATION_NUMERIC', 'Please enter a valid number');
define('VALIDATION_INTEGER', 'Please enter a whole number');
define('VALIDATION_POSITIVE', 'Please enter a positive number');

// Pagination
define('PAGINATION_DEFAULT', 20);
define('PAGINATION_MAX', 100);

// File sizes (in bytes)
define('SIZE_1MB', 1048576);
define('SIZE_5MB', 5242880);
define('SIZE_10MB', 10485760);
define('SIZE_50MB', 52428800);

// Time intervals (in seconds)
define('TIME_MINUTE', 60);
define('TIME_HOUR', 3600);
define('TIME_DAY', 86400);
define('TIME_WEEK', 604800);
define('TIME_MONTH', 2592000);
define('TIME_YEAR', 31536000);

// Default values
define('DEFAULT_LATITUDE', 28.6139); // Delhi
define('DEFAULT_LONGITUDE', 77.2090); // Delhi
define('DEFAULT_CURRENCY', '₹');
define('DEFAULT_LANGUAGE', 'en');
define('DEFAULT_TIMEZONE', 'Asia/Kolkata');

// Business rules
// Note: MIN_ORDER_AMOUNT is defined below with proper value (200)
// define('MIN_ORDER_AMOUNT', 100);
define('MAX_ORDER_QUANTITY', 50);
define('MAX_CART_ITEMS', 100);
define('DELIVERY_MIN_AMOUNT', 200);
define('FREE_DELIVERY_AMOUNT', 500);

// Security
define('PASSWORD_MIN_LENGTH', 8);
define('PASSWORD_MAX_LENGTH', 128);
define('USERNAME_MIN_LENGTH', 3);
define('USERNAME_MAX_LENGTH', 50);
define('NAME_MAX_LENGTH', 100);
define('ADDRESS_MAX_LENGTH', 500);
define('DESCRIPTION_MAX_LENGTH', 1000);

// Application URLs
define('BASE_URL', 'http://localhost/tanone');
define('ASSETS_URL', BASE_URL . '/assets');
define('UPLOADS_URL', BASE_URL . '/uploads');
define('PATH_UPLOADS', dirname(__DIR__) . '/public/uploads');

// Profile URL - New structure without /tanone prefix
define('PROFILE_URL', 'http://localhost/tanone/profile');

// Google OAuth configuration
define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: '680924803313-k52el6hrser3p9vjfp84dsehrcb1nlii.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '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');
define('GOOGLE_REDIRECT_URI', getenv('GOOGLE_REDIRECT_URI') ?: (BASE_URL . '/auth/google_callback'));

// Tax configuration
define('TAX_TOTAL', 5); // 5% tax rate
define('MIN_ORDER_AMOUNT', 200); // Minimum order amount

// Business hours
define('BUSINESS_OPEN_TIME', '11:00 AM'); // Restaurant opening time
define('BUSINESS_CLOSE_TIME', '11:00 PM'); // Restaurant closing time
define('BUSINESS_BREAK_START', '02:00 PM'); // Break start time
define('BUSINESS_BREAK_END', '02:30 PM'); // Break end time

// Restaurant Information
define('RESTAURANT_NAME', 'Tando On'); // Restaurant name
define('RESTAURANT_PHONE', '+91 98765 43210'); // Restaurant phone
define('RESTAURANT_EMAIL', 'info@tandoon.com'); // Restaurant email
define('RESTAURANT_ADDRESS', '123 Food Street, City, State - 123456'); // Restaurant address
