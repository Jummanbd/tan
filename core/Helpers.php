<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/constants.php';

class Session {
    
    public static function init() {
        if (session_status() === PHP_SESSION_NONE) {
            if (function_exists('session_status') && defined('SESSION_LIFETIME')) {
                ini_set('session.cookie_httponly', 1);
                ini_set('session.cookie_secure', defined('SESSION_SECURE') ? SESSION_SECURE : false);
                ini_set('session.use_strict_mode', 1);
                ini_set('session.cookie_samesite', defined('SESSION_SAMESITE') ? SESSION_SAMESITE : 'Lax');
                ini_set('session.gc_maxlifetime', defined('SESSION_LIFETIME') ? SESSION_LIFETIME : 7200);
                
                if (defined('SESSION_COOKIE_NAME')) {
                    session_name(SESSION_COOKIE_NAME);
                }
            }
            session_start();
            
            if (!self::has('session_initialized')) {
                self::set('session_initialized', time());
                self::set('ip_address', $_SERVER['REMOTE_ADDR'] ?? '');
                self::set('user_agent', $_SERVER['HTTP_USER_AGENT'] ?? '');
            }
        }
        return self::getInstance();
    }
    
    public static function getInstance() {
        return new self();
    }
    
    public static function set($key, $value) {
        self::init();
        $_SESSION[$key] = $value;
    }
    
    public static function get($key, $default = null) {
        self::init();
        return $_SESSION[$key] ?? $default;
    }
    
    public static function has($key) {
        self::init();
        return isset($_SESSION[$key]);
    }
    
    public static function forget($key) {
        self::init();
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }
    
    public static function flash($key, $value = null) {
        self::init();
        if ($value === null) {
            $value = self::get($key);
            self::forget($key);
            return $value;
        }
        self::set($key, $value);
    }
    
    public static function destroy() {
        self::init();
        session_destroy();
    }
    
    public static function regenerate() {
        self::init();
        session_regenerate_id(true);
    }
    
    public static function token() {
        self::init();
        if (!self::has('csrf_token')) {
            self::set('csrf_token', bin2hex(random_bytes(32)));
        }
        return self::get('csrf_token');
    }
    
    public static function validateToken($token) {
        self::init();
        return hash_equals(self::get('csrf_token', ''), $token);
    }
    
    public static function regenerateIfNeeded($lifetime = 300) {
        self::init();
        $initialized = self::get('session_initialized', 0);
        
        if (time() - $initialized > $lifetime) {
            self::regenerate();
            self::set('session_initialized', time());
        }
    }
    
    public static function isValidSession() {
        self::init();
        
        if (!self::has('session_initialized')) {
            return false;
        }
        
        $ipAddress = self::get('ip_address');
        $userAgent = self::get('user_agent');
        
        if ($ipAddress !== ($_SERVER['REMOTE_ADDR'] ?? '') || 
            $userAgent !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
            return false;
        }
        
        return true;
    }
}

class Helpers {
    public static function formatPrice($price) {
        return DEFAULT_CURRENCY . number_format($price, 2);
    }
    
    public static function formatDate($date, $format = 'Y-m-d H:i:s') {
        return date($format, strtotime($date));
    }
    
    public static function timeAgo($timestamp) {
        $time = time() - strtotime($timestamp);
        
        if ($time < 60) {
            return 'just now';
        } elseif ($time < 3600) {
            $minutes = floor($time / 60);
            return $minutes . ' minutes ago';
        } elseif ($time < 86400) {
            $hours = floor($time / 3600);
            $minutes = floor(($time % 3600) / 60);
            return $hours . ' hour' . ($minutes > 1 ? 's' : '') . ' ' . $minutes . ' minutes ago';
        } elseif ($time < 2592000) {
            $days = floor($time / 86400);
            return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
        } elseif ($time < 31536000) {
            $months = floor($time / 2592000);
            return $months . ' month' . ($months > 1 ? 's' : '') . ' ago';
        } else {
            $years = floor($time / 31536000);
            return $years . ' year' . ($years > 1 ? 's' : '') . ' ago';
        }
    }
    
    public static function truncateText($text, $length = 100) {
        if (strlen($text) <= $length) {
            return $text;
        }
        
        return substr($text, 0, $length - 3) . '...';
    }
    
    public static function slugify($text) {
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        $text = preg_replace('/-+/', '-', $text);
        return trim($text, '-');
    }
    
    public static function generateRandomString($length = 32) {
        return bin2hex(random_bytes($length));
    }
    
    public static function generateToken() {
        return bin2hex(random_bytes(16));
    }
    
    public static function isValidPhone($phone) {
        return preg_match('/^[0-9]{10,15}$/', $phone);
    }
    
    public static function cleanInput($input) {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    public static function sanitizeFileName($filename) {
        return preg_replace('/[^a-zA-Z0-9\-_.]/', '', $filename);
    }
    
    public static function getFileExtension($filename) {
        return pathinfo($filename, PATHINFO_EXTENSION);
    }
    
    public static function formatBytes($bytes) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $factor = floor((strlen($bytes) - 1) / 3);
        $factor = min($factor, count($units) - 1);
        
        return round($bytes / pow(1024, $factor), 2) . ' ' . $units[$factor];
    }
    
    public static function escapeHtml($text) {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
    
    public static function arrayToSelectOptions($array, $value, $placeholder = 'Select...') {
        $options = '';
        foreach ($array as $optionValue => $optionLabel) {
            $selected = ($optionValue == $value) ? ' selected' : '';
            $options .= '<option value="' . $optionValue . '"' . $selected . '>' . $optionLabel . '</option>';
        }
        
        return $options;
    }
    
    public static function validateDate($date, $format = 'Y-m-d') {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
    
    public function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
    
    public function validateImage($file) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        
        if (isset($file['type']) && in_array($file['type'], $allowedTypes)) {
            if ($file['error'] === UPLOAD_ERR_OK) {
                return true;
            }
        }
        
        return false;
    }
    
    public static function uploadFile($file, $destination = 'uploads', $allowedTypes = []) {
        $allowedTypes = empty($allowedTypes) ? ['image/jpeg', 'image/png', 'image/gif', 'image/webp'] : $allowedTypes;
        
        if (!is_uploaded_file($file['tmp_name'])) {
            return ['success' => false, 'error' => 'No file uploaded'];
        }
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'Upload failed with error code ' . $file['error']];
        }
        
        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($fileInfo, $file['tmp_name']);
        finfo_close($fileInfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            return ['success' => false, 'error' => 'File type not allowed'];
        }
        
        $filename = self::sanitizeFileName($file['name']);
        $extension = self::getFileExtension($filename);
        $uniqueFilename = uniqid() . '.' . $extension;
        
        $uploadPath = $destination . '/' . $uniqueFilename;
        
        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            return [
                'success' => true,
                'filename' => $uniqueFilename,
                'path' => $uploadPath,
                'size' => $file['size']
            ];
        }
        
        return ['success' => false, 'error' => 'Failed to move uploaded file'];
    }
    
    public static function paginateItems($items, $page, $perPage) {
        $total = count($items);
        $totalPages = ceil($total / $perPage);
        $offset = ($page - 1) * $perPage;
        
        return [
            'items' => array_slice($items, $offset, $perPage),
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'total_items' => $total,
                'per_page' => $perPage,
                'has_next' => $page < $totalPages,
                'has_prev' => $page > 1
            ]
        ];
    }
    
    public static function calculateDistance($lat1, $lng1, $lat2, $lng2) {
        $earthRadius = 6371000;
        
        $lat1 = deg2rad($lat1);
        $lng1 = deg2rad($lng1);
        $lat2 = deg2rad($lat2);
        $lng2 = deg2rad($lng2);
        
        $dlat = $lat2 - $lat1;
        $dlng = $lng2 - $lng1;
        
        $a = sin($dlat / 2) * sin($dlng / 2);
        $c = cos($lat1) * cos($lat1) * cos($lng1);
        $b = cos($lat2) * cos($lat2) * cos($lng2);
        
        $angle = acos($a + $b);
        
        return $earthRadius * $angle;
    }
    
    public static function getDeliveryTimeEstimate($distance) {
        $baseTime = 30;
        $additionalTime = max(0, ($distance - 3) * 5);
        
        return $baseTime + $additionalTime;
    }
    
    public static function generateInvoiceNumber() {
        return 'INV' . date('Y') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }
    
    public static function calculateOrderTotal($subtotal, $deliveryFee = 0, $taxRate = 0.1) {
        $subtotal = (float)$subtotal;
        $tax = $subtotal * $taxRate;
        
        return $subtotal + $tax + $deliveryFee;
    }
    
    public static function formatPhoneNumber($phone) {
        return preg_replace('/[^0-9]/', '', $phone);
    }
    
    public static function isValidUrl($url) {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
    
    public static function createArrayFromString($string, $separator = ',') {
        return array_map('trim', explode($separator, $string));
    }
    
    public static function extractNumbers($string) {
        return preg_replace('/[^0-9]/', '', $string);
    }
    
    public static function generateOrderNumber() {
        return 'ORD' . date('Y') . str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
    }
    
    public static function isWeekend($date = null) {
        $date = $date ?: date('Y-m-d');
        $dayOfWeek = date('w', strtotime($date));
        
        return $dayOfWeek == 0 || $dayOfWeek == 6;
    }
    
    public static function getFirstAndLastDayOfMonth($year, $month) {
        $firstDay = date('Y-m-01', mktime(0, 0, 0, 0, $month, 1, $year));
        $lastDay = date('Y-m-t', mktime(0, 0, 0, 0, $month + 1, 0, $year));
        
        return ['first_day' => $firstDay, 'last_day' => $lastDay];
    }
    
    public static function getBusinessHours($day = null) {
        $day = $day ?? date('w');
        
        $businessHours = [
            '0' => ['open' => '11:00', 'close' => '20:00'], // Sunday
            '1' => ['open' => '10:00', 'close' => '22:00'], // Monday
            '2' => ['open' => '10:00', 'close' => '22:00'], // Tuesday
            '3' => ['open' => '10:00', 'close' => '22:00'], // Wednesday
            '4' => ['open' => '10:00', 'close' => '22:00'], // Thursday
            '5' => ['open' => '10:00', 'close' => '22:00'], // Friday
            '6' => ['open' => '10:00', 'close' => '22:00'], // Saturday
        ];
        
        return $businessHours[$day] ?? ['open' => '10:00', 'close' => '22:00'];
    }
    
    public static function isBusinessOpen($checkTime = null) {
        $checkTime = $checkTime ?: date('H:i');
        $dayOfWeek = date('w');
        $hours = self::getBusinessHours($dayOfWeek);
        
        return $checkTime >= $hours['open'] && $checkTime <= $hours['close'];
    }
    
    public static function getNextDeliveryTime($minutes = 45) {
        $currentTime = date('H:i');
        list($hours, $minutes) = explode(':', $currentTime);
        
        $totalMinutes = ($hours * 60) + $minutes;
        $nextMinutes = $totalMinutes + 45;
        
        $nextHours = floor($nextMinutes / 60) % 24;
        $nextMinutes = $nextMinutes % 60;
        
        return sprintf('%02d:%02d', $nextHours, $nextMinutes);
    }
    
    public static function formatDeliveryTime($time) {
        if (empty($time)) {
            return 'ASAP';
        }
        
        $formattedTime = date('h:i A', strtotime($time));
        
        if (date('Y-m-d', strtotime($time)) === date('Y-m-d')) {
            return $formattedTime;
        } else {
            return $formattedTime . ' (' . date('M j, Y', strtotime($time)) . ')';
        }
    }
    
    public static function isJson($string) {
        json_decode($string);
        return (json_last_error() === JSON_ERROR_NONE);
    }
    
    public static function sanitizeString($string) {
        return trim(strip_tags($string));
    }
    
    public static function extractImageInfo($imageUrl) {
        if (empty($imageUrl)) {
            return null;
        }
        
        $info = pathinfo($imageUrl, PATHINFO_ALL);
        
        return [
            'filename' => $info['filename'],
            'extension' => $info['extension'],
            'size' => $info['size'] ?? 0,
            'mime' => $info['mime'] ?? 'application/octet-stream',
            'last_modified' => date('Y-m-d H:i:s', filemtime($imageUrl))
        ];
    }
    
    public static function generateRandomCode($length = 6) {
        $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $code = '';
        
        for ($i = 0; $i < $length; $i++) {
            $code .= $chars[rand(0, strlen($chars) - 1)];
        }
        
        return $code;
    }
    
    /**
     * Set a flash message in session
     * 
     * @param string $message The message to display
     * @param string $type The type of message (success, error, warning, info)
     * @return void
     */
    public static function setFlashMessage($message, $type = FLASH_SUCCESS) {
        Session::set(SESSION_FLASH, [
            'message' => $message,
            'type' => $type
        ]);
    }
    
    /**
     * Get and clear flash message from session
     * 
     * @return array|null The flash message array or null if none exists
     */
    public static function getFlashMessage() {
        return Session::flash(SESSION_FLASH);
    }
    
    /**
     * Check if there's a flash message
     * 
     * @return bool True if flash message exists
     */
    public static function hasFlashMessage() {
        return Session::has(SESSION_FLASH);
    }
    
    /**
     * Set a success flash message
     * 
     * @param string $message The success message
     * @return void
     */
    public static function setSuccessMessage($message) {
        self::setFlashMessage($message, FLASH_SUCCESS);
    }
    
    /**
     * Set an error flash message
     * 
     * @param string $message The error message
     * @return void
     */
    public static function setErrorMessage($message) {
        self::setFlashMessage($message, FLASH_ERROR);
    }
    
    /**
     * Set a warning flash message
     * 
     * @param string $message The warning message
     * @return void
     */
    public static function setWarningMessage($message) {
        self::setFlashMessage($message, FLASH_WARNING);
    }
    
    /**
     * Set an info flash message
     * 
     * @param string $message The info message
     * @return void
     */
    public static function setInfoMessage($message) {
        self::setFlashMessage($message, FLASH_INFO);
    }
    
    /**
     * Get flash message type CSS class
     * 
     * @param string $type The flash message type
     * @return string CSS class for the message type
     */
    public static function getFlashTypeClass($type) {
        $classes = [
            FLASH_SUCCESS => 'bg-green-100 border-green-400 text-green-700',
            FLASH_ERROR => 'bg-red-100 border-red-400 text-red-700',
            FLASH_WARNING => 'bg-yellow-100 border-yellow-400 text-yellow-700',
            FLASH_INFO => 'bg-blue-100 border-blue-400 text-blue-700'
        ];
        
        return $classes[$type] ?? $classes[FLASH_INFO];
    }
    
    /**
     * Get flash message icon
     * 
     * @param string $type The flash message type
     * @return string Font Awesome icon for the message type
     */
    public static function getFlashIcon($type) {
        $icons = [
            FLASH_SUCCESS => 'fa-check-circle',
            FLASH_ERROR => 'fa-exclamation-circle',
            FLASH_WARNING => 'fa-exclamation-triangle',
            FLASH_INFO => 'fa-info-circle'
        ];
        
        return $icons[$type] ?? $icons[FLASH_INFO];
    }
    
    /**
     * Render flash message HTML
     * 
     * @param array|null $flash Flash message data
     * @return string HTML for the flash message
     */
    public static function renderFlashMessage($flash) {
        if (!$flash || !isset($flash['message'])) {
            return '';
        }
        
        $type = $flash['type'] ?? FLASH_INFO;
        $message = htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8');
        $class = self::getFlashTypeClass($type);
        $icon = self::getFlashIcon($type);
        
        return sprintf(
            '<div class="relative px-4 py-3 mb-4 border %s rounded" role="alert">
                <span class="block sm:inline"><i class="fas %s mr-2"></i>%s</span>
            </div>',
            $class,
            $icon,
            $message
        );
    }
}