<?php
// Security functions and utilities
class Security {
    // Generate CSRF token
    public static function generateCSRFToken() {
        // Ensure session is started and active
        if (session_status() !== PHP_SESSION_ACTIVE) {
            if (!headers_sent()) {
                session_start();
            }
        }
        
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }
        return $_SESSION['csrf_token'];
    }

    // Validate CSRF token
    public static function validateCSRFToken($token) {
        if (empty($_SESSION['csrf_token']) || empty($token)) {
            return false;
        }
        
        // Token expires after 1 hour (only if time is set)
        if (isset($_SESSION['csrf_token_time']) && (time() - $_SESSION['csrf_token_time'] > 3600)) {
            unset($_SESSION['csrf_token']);
            unset($_SESSION['csrf_token_time']);
            return false;
        }
        
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    // Hash password securely
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 1 << 17, // 128MB
            'time_cost' => 4,
            'threads' => 3
        ]);
    }

    // Verify password
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }

    // Sanitize input against XSS
    public static function sanitizeInput($input) {
        if (is_array($input)) {
            return array_map([self::class, 'sanitizeInput'], $input);
        }
        if ($input === null || $input === '') {
            return $input;
        }
        return htmlspecialchars(trim($input), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    // Safely get session value
    public static function getSession($key, $default = null) {
        return $_SESSION[$key] ?? $default;
    }
    
    // Check if session is active
    public static function isSessionActive() {
        return session_status() === PHP_SESSION_ACTIVE;
    }
    
    // Validate file upload
    public static function validateFileUpload($file, $allowedTypes = ['jpg', 'jpeg', 'png', 'webp'], $maxSize = 5242880) {
        $errors = [];

        // Check if file was uploaded
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            $errors[] = "Invalid file upload.";
            return $errors;
        }
        
        // Check all required file keys
        $requiredKeys = ['tmp_name', 'name', 'size', 'error'];
        foreach ($requiredKeys as $key) {
            if (!isset($file[$key])) {
                $errors[] = "Missing required file field: $key";
            }
        }
        
        if (!empty($errors)) {
            return $errors;
        }

        // Check file size
        if ($file['size'] > $maxSize) {
            $errors[] = "File size exceeds maximum limit (5MB).";
        }

        // Check file type
        $fileInfo = pathinfo($file['name']);
        $extension = strtolower($fileInfo['extension']);
        
        if (!in_array($extension, $allowedTypes)) {
            $errors[] = "Invalid file type. Allowed: " . implode(', ', $allowedTypes);
        }

        // Validate file content (prevent malicious uploads)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mimeType, $allowedMimes)) {
            $errors[] = "Invalid file content.";
        }

        return $errors;
    }

    // Generate secure filename
    public static function generateSecureFilename($originalName) {
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        return uniqid('menu_', true) . '.' . $extension;
    }

    // Get client IP securely
    public static function getClientIP() {
        $ipKeys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ips = explode(',', $_SERVER[$key]);
                $ip = trim($ips[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    // Rate limiting for login attempts
    public static function checkRateLimit($identifier, $maxAttempts = 5, $timeWindow = 300) {
        $cacheFile = sys_get_temp_dir() . '/rate_limit_' . md5($identifier);
        
        if (!file_exists($cacheFile)) {
            file_put_contents($cacheFile, json_encode(['attempts' => 1, 'first_attempt' => time()]));
            return true;
        }

        $data = json_decode(file_get_contents($cacheFile), true);
        $currentTime = time();

        // Reset if time window has passed
        if ($currentTime - $data['first_attempt'] > $timeWindow) {
            $data = ['attempts' => 1, 'first_attempt' => $currentTime];
        } else {
            $data['attempts']++;
        }

        file_put_contents($cacheFile, json_encode($data));

        return $data['attempts'] <= $maxAttempts;
    }

    // Validate required fields
    public static function validateRequired($data, $requiredFields) {
        $errors = [];
        
        foreach ($requiredFields as $field) {
            if (empty($data[$field]) && $data[$field] !== '0') {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . " is required.";
            }
        }
        
        return $errors;
    }

    // Validate numeric fields
    public static function validateNumeric($data, $numericFields) {
        $errors = [];
        
        foreach ($numericFields as $field) {
            if (isset($data[$field]) && !is_numeric($data[$field])) {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . " must be a number.";
            }
        }
        
        return $errors;
    }
}
?>