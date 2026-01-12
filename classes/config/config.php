<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'test_restaurantsix_menu');
define('DB_USER', 'root');
define('DB_PASS', '');

// Security Configuration
define('LOGIN_ATTEMPTS_LIMIT', 5);
define('LOGIN_ATTEMPTS_TIME', 900); // 15 minutes in seconds

// Session Configuration
define('SESSION_LIFETIME', 3600); // 1 hour

// Application Configuration
define('APP_NAME', 'RestSix Restaurant');
define('APP_URL', 'http://localhost/restsix');
define('UPLOAD_PATH', __DIR__ . '/../../uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB

// Email Configuration (for password reset)
define('SMTP_HOST', 'localhost');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('FROM_EMAIL', 'noreply@restsix.com');
define('FROM_NAME', 'RestSix Restaurant');

// JWT Configuration (if needed for API)
define('JWT_SECRET', 'your-secret-key-here');
define('JWT_EXPIRY', 3600);

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('UTC');

// Security Headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
?>