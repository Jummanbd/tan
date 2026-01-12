<?php
// Check if __DIR__ constant is defined
if (!defined('__DIR__')) {
    // Fallback for older PHP versions
    $dir = dirname(__FILE__) . '/includes';
} else {
    $dir = __DIR__ . '/includes';
}

require_once $dir . '/Auth.php';
require_once $dir . '/Security.php';
$db = Database::getInstance();

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header('Location: delivery_login.php');
    exit();
}

$error = '';
$success = '';

// Handle login/OTP
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Invalid request. Please try again.";
    } else {
        switch ($action) {
            case 'send_otp':
                $phone = Security::sanitizeInput($_POST['phone'] ?? '');
                
                // Check if phone is one of the demo numbers
                $demo_phones = ['9876543210', '9876543211', '9876543212', '9876543213'];
                
                if (in_array($phone, $demo_phones)) {
                    // Use fixed OTP for demo numbers
                    $otp = '123456';
                    $success = "Demo OTP sent to $phone. Use OTP: 123456";
                } else {
                    // Generate random OTP for other numbers
                    $otp = rand(100000, 999999);
                    $success = "OTP sent to your mobile number: $phone";
                }
                
                $device_token = bin2hex(random_bytes(32));
                
                try {
                    // First get delivery staff ID
                    $stmt = $db->prepare("SELECT id FROM delivery_staff WHERE phone = ? AND is_active = 1 LIMIT 1");
                    $stmt->execute([$phone]);
                    $staff = $stmt->fetch();
                    
                    if (!$staff) {
                        $error = "Mobile number not registered in delivery staff.";
                        break;
                    }
                    
                    // Try to store OTP in delivery_auth table
                    try {
                        // Deactivate any existing OTP records for this phone
                        $stmt = $db->prepare("UPDATE delivery_auth SET is_active = 0 WHERE phone = ?");
                        $stmt->execute([$phone]);
                        
                        // Store OTP
                        $stmt = $db->prepare("
                            INSERT INTO delivery_auth (delivery_staff_id, phone, password_hash, device_token, device_type, is_active) 
                            VALUES (?, ?, ?, ?, 'mobile', 1)
                        ");
                        $stmt->execute([$staff['id'], $phone, $otp, $device_token]);
                    } catch (Exception $tableEx) {
                        // If delivery_auth table doesn't exist, just store in session
                        $_SESSION['temp_otp'] = $otp;
                        $_SESSION['temp_phone'] = $phone;
                        $_SESSION['temp_staff_id'] = $staff['id'];
                    }
                    
                } catch (Exception $e) {
                    $error = "Failed to send OTP: " . $e->getMessage();
                }
                break;
                
            case 'verify_otp':
                $phone = Security::sanitizeInput($_POST['phone'] ?? '');
                $otp = Security::sanitizeInput($_POST['otp'] ?? '');
                $device_token = Security::sanitizeInput($_POST['device_token'] ?? '');
                
                try {
                    // First try to verify OTP with delivery_auth table
                    $auth_record = null;
                    try {
                        $stmt = $db->prepare("
                            SELECT da.id, da.delivery_staff_id FROM delivery_auth da
                            JOIN delivery_staff ds ON da.delivery_staff_id = ds.id
                            WHERE da.phone = ? AND da.password_hash = ? AND da.device_type = 'mobile' AND da.is_active = 1
                            ORDER BY da.created_at DESC LIMIT 1
                        ");
                        $stmt->execute([$phone, $otp]);
                        $auth_record = $stmt->fetch();
                    } catch (Exception $tableEx) {
                        // If delivery_auth table doesn't exist, check session
                        if (isset($_SESSION['temp_otp']) && isset($_SESSION['temp_phone']) && 
                            $_SESSION['temp_otp'] === $otp && $_SESSION['temp_phone'] === $phone) {
                            $auth_record = ['delivery_staff_id' => $_SESSION['temp_staff_id']];
                        }
                    }
                    
                    if ($auth_record) {
                        // Try to create auth record
                        try {
                            // Deactivate all old tokens for this phone
                            $stmt = $db->prepare("UPDATE delivery_auth SET is_active = 0 WHERE phone = ?");
                            $stmt->execute([$phone]);
                            
                            // Create new authenticated session record
                            $stmt = $db->prepare("
                                INSERT INTO delivery_auth (delivery_staff_id, phone, password_hash, device_token, device_type, last_login, is_active) 
                                VALUES (?, ?, ?, ?, 'mobile', NOW(), 1)
                            ");
                            $stmt->execute([$auth_record['delivery_staff_id'], $phone, 'authenticated', $device_token]);
                        } catch (Exception $updateEx) {
                            // If table operations fail, continue with session only
                        }
                        
                        // Set session variables
                        $_SESSION['delivery_staff_id'] = $auth_record['delivery_staff_id'];
                        $_SESSION['device_token'] = $device_token;
                        $_SESSION['phone'] = $phone;
                        $_SESSION['login_time'] = time();
                        
                        // Clear temporary session data
                        unset($_SESSION['temp_otp'], $_SESSION['temp_phone'], $_SESSION['temp_staff_id']);
                        
                        header('Location: delivery_dashboard.php');
                        exit();
                    } else {
                        $error = "Invalid OTP. Please try again.";
                    }
                } catch (Exception $e) {
                    $error = "OTP verification failed: " . $e->getMessage();
                }
                break;
                
            case 'login_password':
                $phone = Security::sanitizeInput($_POST['phone'] ?? '');
                $password = $_POST['password'] ?? '';
                
                try {
                    // Get delivery staff by phone
                    $stmt = $db->prepare("SELECT id, phone FROM delivery_staff WHERE phone = ? LIMIT 1");
                    $stmt->execute([$phone]);
                    $staff = $stmt->fetch();
                    
                    if (!$staff) {
                        $error = "Mobile number not registered.";
                        break;
                    }
                    
                    // For demo, check if password matches demo password
                    if ($password === '123456') {
                        $device_token = bin2hex(random_bytes(32));
                        
                        // Deactivate old sessions
                        $stmt = $db->prepare("UPDATE delivery_auth SET is_active = 0 WHERE phone = ?");
                        $stmt->execute([$phone]);
                        
                        // Create new session
                        $stmt = $db->prepare("
                            INSERT INTO delivery_auth (delivery_staff_id, phone, password_hash, device_token, device_type, last_login, is_active) 
                            VALUES (?, ?, ?, ?, 'mobile', NOW(), 1)
                        ");
                        $stmt->execute([$staff['id'], $phone, 'authenticated', $device_token]);
                        
                        $_SESSION['delivery_staff_id'] = $staff['id'];
                        $_SESSION['device_token'] = $device_token;
                        $_SESSION['phone'] = $phone;
                        
                        header('Location: delivery_dashboard.php');
                        exit();
                    } else {
                        $error = "Invalid phone number or password.";
                    }
                } catch (Exception $e) {
                    $error = "Login failed: " . $e->getMessage();
                }
                break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Staff Login - Restaurant Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .delivery-bg {
            background: linear-gradient(135deg, #f97316 0%, #ff6b6b 100%);
        }
    </style>
</head>
<body class="delivery-bg min-h-screen flex items-center justify-center">
    <div class="w-full max-w-md mx-auto p-4">
        <div class="bg-white rounded-lg shadow-2xl p-8">
            <div class="text-center mb-8">
                <i class="fas fa-truck text-white text-4xl mb-4"></i>
                <h1 class="text-2xl font-bold text-white">Delivery Staff</h1>
                <p class="text-white opacity-75">Sign in to manage deliveries</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <i class="fas fa-exclamation-circle mr-2"></i><?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($success)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <i class="fas fa-check-circle mr-2"></i><?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <!-- OTP Login Form -->
            <div id="otpForm" class="space-y-6">
                <h2 class="text-xl font-semibold text-gray-800 text-center mb-6">Mobile Verification</h2>
                <form method="POST" action="delivery_login.php" class="space-y-4">
                    <input type="hidden" name="action" value="send_otp">
                    <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                    
                    <div>
                        <label for="otp_phone" class="block text-sm font-medium text-gray-700">
                            Mobile Number
                        </label>
                        <div class="mt-1 relative">
                            <input 
                                type="tel" 
                                id="otp_phone" 
                                name="phone" 
                                required
                                pattern="[6-9][0-9]{9}"
                                maxlength="10"
                                class="appearance-none block w-full px-3 py-3 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-orange-500 focus:border-orange-500 sm:text-sm"
                                placeholder="Enter 10-digit mobile number"
                            >
                            <span class="absolute inset-y-0 right-0 flex items-center pr-3">
                                <i class="fas fa-mobile text-gray-400"></i>
                            </span>
                        </div>
                    </div>

                    <button 
                        type="submit" 
                        class="w-full flex justify-center items-center bg-orange-600 text-white py-3 px-4 rounded-md hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 sm:text-sm"
                    >
                        <i class="fas fa-paper-plane mr-2"></i>
                        Send OTP
                    </button>
                </form>

                <!-- OTP Verification -->
                <div id="otpVerification" class="hidden space-y-4 border-t pt-6">
                    <form method="POST" action="delivery_login.php" class="space-y-4">
                        <input type="hidden" name="action" value="verify_otp">
                        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                        <input type="hidden" name="device_token" id="device_token">
                        
                        <div>
                            <label for="otp_code" class="block text-sm font-medium text-gray-700">
                                Enter OTP
                            </label>
                            <div class="mt-1 relative">
                                <input 
                                    type="text" 
                                    id="otp_code" 
                                    name="otp" 
                                    required
                                    maxlength="6"
                                    pattern="[0-9]{6}"
                                    class="appearance-none block w-full px-3 py-3 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-orange-500 focus:border-orange-500 sm:text-sm text-center text-2xl"
                                    placeholder="123456"
                                >
                            </div>
                        </div>

                        <button 
                            type="submit" 
                            class="w-full flex justify-center items-center bg-green-600 text-white py-3 px-4 rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 sm:text-sm"
                        >
                            <i class="fas fa-check mr-2"></i>
                            Verify OTP
                        </button>
                    </form>
                </div>

                <div class="text-center">
                    <button 
                        onclick="togglePasswordForm()" 
                        class="text-white underline hover:text-gray-200 text-sm"
                    >
                        <i class="fas fa-keyboard mr-1"></i>Login with Password
                    </button>
                </div>
            </div>

            <!-- Password Login Form -->
            <div id="passwordForm" class="hidden space-y-6">
                <form method="POST" action="delivery_login.php" class="space-y-4">
                    <input type="hidden" name="action" value="login_password">
                    <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                    
                    <div>
                        <label for="login_phone" class="block text-sm font-medium text-gray-700">
                            Mobile Number
                        </label>
                        <div class="mt-1 relative">
                            <input 
                                type="tel" 
                                id="login_phone" 
                                name="phone" 
                                required
                                pattern="[6-9][0-9]{9}"
                                maxlength="10"
                                class="appearance-none block w-full px-3 py-3 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-orange-500 focus:border-orange-500 sm:text-sm"
                                placeholder="Enter 10-digit mobile number"
                            >
                            <span class="absolute inset-y-0 right-0 flex items-center pr-3">
                                <i class="fas fa-mobile text-gray-400"></i>
                            </span>
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700">
                            Password
                        </label>
                        <div class="mt-1 relative">
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                required
                                class="appearance-none block w-full px-3 py-3 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-orange-500 focus:border-orange-500 sm:text-sm"
                                placeholder="Enter your password"
                            >
                            <span class="absolute inset-y-0 right-0 flex items-center pr-3">
                                <i class="fas fa-lock text-gray-400"></i>
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center">
                        <input 
                            type="checkbox" 
                            id="remember_device" 
                            name="remember_device" 
                            class="h-4 w-4 text-orange-600 focus:ring-orange-500 border-gray-300 rounded"
                        >
                        <label for="remember_device" class="ml-2 block text-sm text-white">Remember this device</label>
                    </div>

                    <button 
                        type="submit" 
                        class="w-full flex justify-center items-center bg-orange-600 text-white py-3 px-4 rounded-md hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 sm:text-sm"
                    >
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        Sign In
                    </button>
                </form>

                <div class="text-center">
                    <button 
                        onclick="toggleOtpForm()" 
                        class="text-white underline hover:text-gray-200 text-sm"
                    >
                        <i class="fas fa-paper-plane mr-1"></i>Login with OTP
                    </button>
                </div>
            </div>
        </div>

        <!-- Demo Credentials -->
        <div class="mt-8 bg-orange-700 bg-opacity-25 rounded-lg p-4">
            <p class="text-white text-center text-sm">
                <i class="fas fa-info-circle mr-2"></i>
                <strong>Demo Credentials:</strong><br>
                Mobile: 9876543210 | 9876543211 | 9876543212 | 9876543213<br>
                OTP: 123456 (for demo numbers)<br>
                Password: 123456
            </p>
        </div>
    </div>

    <script>
        function toggleOtpForm() {
            document.getElementById('otpForm').classList.remove('hidden');
            document.getElementById('passwordForm').classList.add('hidden');
            document.getElementById('otpVerification').classList.remove('hidden');
        }

        function togglePasswordForm() {
            document.getElementById('otpForm').classList.add('hidden');
            document.getElementById('passwordForm').classList.remove('hidden');
            document.getElementById('otpVerification').classList.remove('hidden');
        }

        function showOtpVerification() {
            document.getElementById('otpVerification').classList.remove('hidden');
            document.getElementById('device_token').value = 'demo_token_' + Math.random().toString(36).substr(2, 9);
            
            // Auto-fill demo OTP for demo numbers
            const phone = document.getElementById('otp_phone').value;
            const demoPhones = ['9876543210', '9876543211', '9876543212', '9876543213'];
            if (demoPhones.includes(phone)) {
                document.getElementById('otp_code').value = '123456';
                document.getElementById('otp_code').style.backgroundColor = '#fef3c7';
                setTimeout(() => {
                    document.getElementById('otp_code').style.backgroundColor = '';
                }, 2000);
            }
        }

        // Auto-show OTP verification after sending OTP
        <?php if (isset($success) && strpos($success, 'OTP sent') !== false): ?>
        showOtpVerification();
        <?php endif; ?>
    </script>
</body>
</html>