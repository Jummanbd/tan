<?php
/**
 * Application Constants
 * 
 * Defines all application-wide constants
 */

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

// Food types
define('FOOD_VEG', 'veg');
define('FOOD_NON_VEG', 'non_veg');
define('FOOD_VEGAN', 'vegan');
define('FOOD_EGG', 'egg');

// Stock status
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
define('LOG_ALERT', 'alert');
define('LOG_CRITICAL', 'critical');
define('LOG_ERROR', 'error');
define('LOG_WARNING', 'warning');
define('LOG_NOTICE', 'notice');
define('LOG_INFO', 'info');
define('LOG_DEBUG', 'debug');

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

// Session keys
define('SESSION_USER_ID', 'user_id');
define('SESSION_USER_NAME', 'user_name');
define('SESSION_USER_EMAIL', 'user_email');
define('SESSION_USER_PHONE', 'user_phone');
define('SESSION_USER_ROLE', 'user_role');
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
define('MIN_ORDER_AMOUNT', 100);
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
define('OTP_LENGTH', 6);
define('OTP_EXPIRY', TIME_MINUTE * 10);

// Email templates
define('EMAIL_REGISTER_SUBJECT', 'Welcome to ' . APP_NAME);
define('EMAIL_ORDER_CONFIRMED_SUBJECT', 'Order Confirmed - #' . APP_NAME);
define('EMAIL_ORDER_DELIVERED_SUBJECT', 'Order Delivered - #' . APP_NAME);
define('EMAIL_PASSWORD_RESET_SUBJECT', 'Password Reset - ' . APP_NAME);

// SMS templates
define('SMS_OTP_TEMPLATE', 'Your OTP for ' . APP_NAME . ' is {OTP}. Valid for 10 minutes.');
define('SMS_ORDER_CONFIRMED', 'Your order #{ORDER_ID} has been confirmed. Estimated delivery: {TIME}');
define('SMS_ORDER_DELIVERED', 'Your order #{ORDER_ID} has been delivered successfully. Enjoy your meal!');

// API endpoints
define('API_BASE', APP_URL . API_PREFIX);
define('API_MENU', API_BASE . '/menu');
define('API_ORDERS', API_BASE . '/orders');
define('API_AUTH', API_BASE . '/auth');
define('API_CART', API_BASE . '/cart');
define('API_USERS', API_BASE . '/users');
define('API_DELIVERY', API_BASE . '/delivery');

// URLs
define('URL_HOME', APP_URL . '/');
define('URL_MENU', APP_URL . '/menu');
define('URL_CART', APP_URL . '/cart');
define('URL_LOGIN', APP_URL . '/login');
define('URL_REGISTER', APP_URL . '/register');
define('URL_PROFILE', APP_URL . '/profile');
define('URL_ADMIN', APP_URL . '/admin');
define('URL_DELIVERY', APP_URL . '/delivery');
define('URL_LOGOUT', APP_URL . '/logout');

// File paths
define('PATH_PUBLIC', APP_PATH . '/public');
define('PATH_UPLOADS', PATH_PUBLIC . '/uploads');
define('PATH_IMAGES', PATH_PUBLIC . '/images');
define('PATH_CSS', PATH_PUBLIC . '/css');
define('PATH_JS', PATH_PUBLIC . '/js');
define('PATH_LOGS', APP_PATH . '/storage/logs');
define('PATH_CACHE', APP_PATH . '/storage/cache');
define('PATH_SESSIONS', APP_PATH . '/storage/sessions');

// Database tables
define('TABLE_USERS', 'users');
define('TABLE_ADDRESSES', 'user_addresses');
define('TABLE_CATEGORIES', 'menu_categories');
define('TABLE_MENU_ITEMS', 'menu_items');
define('TABLE_ORDERS', 'orders');
define('TABLE_ORDER_ITEMS', 'order_items');
define('TABLE_CART_ITEMS', 'cart_items');
define('TABLE_DELIVERY_STAFF', 'delivery_staff');
define('TABLE_DELIVERY_ZONES', 'delivery_zones');
define('TABLE_REVIEWS', 'reviews');
define('TABLE_PAYMENTS', 'payments');
define('TABLE_AUDIT_LOG', 'audit_log');
define('TABLE_COUPONS', 'coupons');
define('TABLE_NOTIFICATIONS', 'notifications');

// Business hours
define('BUSINESS_OPEN_TIME', '10:00');
define('BUSINESS_CLOSE_TIME', '22:00');
define('BUSINESS_BREAK_START', '15:00');
define('BUSINESS_BREAK_END', '16:00');

// Delivery zones (approximate distances from center)
define('ZONE_CENTER', 0); // 0-3km
define('ZONE_NEAR', 3); // 3-6km
define('ZONE_FAR', 6); // 6-10km
define('ZONE_VERY_FAR', 10); // 10km+

// Commission rates (percentage)
define('COMMISSION_DELIVERY', 15);
define('COMMISSION_RESTAURANT', 5);
define('COMMISSION_PLATFORM', 10);

// Tax rates (percentage)
define('TAX_CGST', 2.5);
define('TAX_SGST', 2.5);
define('TAX_SERVICE', 5);
define('TAX_TOTAL', 10);