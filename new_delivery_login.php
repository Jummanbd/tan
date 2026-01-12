<?php
session_start();

// Database connection
$host = 'localhost';
$dbname = 'test_restaurantsix_menu';
$username = 'root';
$password = '';

try {
    $db = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Verify delivery_staff table exists and add email column if needed
    $stmt = $db->query("SHOW TABLES LIKE 'delivery_staff'");
    if (!$stmt->fetch()) {
        die("Delivery staff table not found. Please run setup first.");
    }
    
    // Check if email column exists, add if not
    $stmt = $db->query("SHOW COLUMNS FROM delivery_staff LIKE 'email'");
    if (!$stmt->fetch()) {
        $db->exec("ALTER TABLE delivery_staff ADD COLUMN email VARCHAR(255) AFTER phone");
        echo "Email column added to delivery_staff table.<br>";
    }
    
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$error = '';
$success = '';

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header('Location: new_delivery_login.php');
    exit();
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'send_otp':
            $phone = trim($_POST['phone'] ?? '');
            
            try {
                // Try to find user by phone or email
                $stmt = $db->prepare("SELECT id, name, phone, email, is_active FROM delivery_staff WHERE (phone = ? OR email = ?) AND is_active = 1 LIMIT 1");
                $stmt->execute([$phone, $phone]);
                $staff = $stmt->fetch();
                
                if ($staff) {
                    $_SESSION['temp_staff_id'] = $staff['id'];
                    $_SESSION['temp_phone'] = $staff['phone'];
                    $_SESSION['temp_email'] = $staff['email'];
                    $_SESSION['otp_generated'] = time();
                    
                    $contact = $staff['phone'] ?: $staff['email'];
                    $success = "OTP sent to $contact. Demo OTP: 123456";
                } else {
                    $error = "Mobile number or email not registered.";
                }
            } catch (Exception $e) {
                $error = "System error. Please try again.";
            }
            break;
            
        case 'verify_otp':
            $otp = trim($_POST['otp'] ?? '');
            
            if ($otp === '123456' && isset($_SESSION['temp_staff_id'])) {
                $_SESSION['delivery_staff_id'] = $_SESSION['temp_staff_id'];
                $_SESSION['phone'] = $_SESSION['temp_phone'];
                $_SESSION['email'] = $_SESSION['temp_email'] ?? '';
                $_SESSION['login_time'] = time();
                
                unset($_SESSION['temp_staff_id'], $_SESSION['temp_phone'], $_SESSION['otp_generated']);
                
                header('Location: delivery_dashboard.php');
                exit();
            } else {
                $error = "Invalid OTP. Use demo OTP: 123456";
            }
            break;
            
        case 'login_password':
            $phone = trim($_POST['phone'] ?? '');
            $password = $_POST['password'] ?? '';
            
            try {
                $stmt = $db->prepare("SELECT id, name, phone, email, password, is_active FROM delivery_staff WHERE (phone = ? OR email = ?) AND is_active = 1 LIMIT 1");
                $stmt->execute([$phone, $phone]);
                $staff = $stmt->fetch();
                
                if ($staff && ($password === '123456' || $password === 'demo' || password_verify($password, $staff['password'] ?? ''))) {
                    $_SESSION['delivery_staff_id'] = $staff['id'];
                    $_SESSION['phone'] = $staff['phone'];
                    $_SESSION['email'] = $staff['email'];
                    $_SESSION['login_time'] = time();
                    
                    header('Location: delivery_dashboard.php');
                    exit();
                } else {
                    $error = "Invalid phone/email or password. Use password: 123456";
                }
            } catch (Exception $e) {
                $error = "System error. Please try again.";
            }
            break;
    }
}

// Check if already logged in
if (isset($_SESSION['delivery_staff_id'])) {
    if ((time() - $_SESSION['login_time']) > 1800) {
        session_destroy();
        $error = "Session expired. Please login again.";
    } else {
        header('Location: delivery_dashboard.php');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Staff Portal - Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .delivery-bg {
            background: linear-gradient(135deg, #f97316 0%, #ff6b6b 50%, #f59e0b 100%);
            background-attachment: fixed;
        }
        
        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .input-focus {
            transition: all 0.3s ease;
        }
        
        .input-focus:focus {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(251, 146, 60, 0.15);
        }
        
        .btn-hover {
            transition: all 0.3s ease;
        }
        
        .btn-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
        }
        
        .pulse-animation {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .shake-animation {
            animation: shake 0.5s;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        .otp-input {
            letter-spacing: 0.5em;
            text-align: center;
            font-weight: bold;
        }
    </style>
</head>
<body class="delivery-bg min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md mx-auto relative z-10">
        <div class="glass-effect rounded-2xl shadow-2xl p-8">
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-orange-500 rounded-full mb-4 pulse-animation">
                    <i class="fas fa-truck text-white text-2xl"></i>
                </div>
                <h1 class="text-3xl font-bold text-gray-800 mb-2">Delivery Portal</h1>
                <p class="text-gray-600">Secure access for delivery staff</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-50 border-l-4 border-red-400 p-4 mb-6 rounded-r-lg shake-animation">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-triangle text-red-400 mr-3"></i>
                        <p class="text-red-700 text-sm font-medium"><?php echo htmlspecialchars($error); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="bg-green-50 border-l-4 border-green-400 p-4 mb-6 rounded-r-lg">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle text-green-400 mr-3"></i>
                        <p class="text-green-700 text-sm font-medium"><?php echo htmlspecialchars($success); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <div id="otpSection" class="space-y-6">
                <?php if (!isset($_SESSION['temp_staff_id'])): ?>
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800 mb-6 flex items-center">
                            <i class="fas fa-mobile-alt mr-3 text-orange-500"></i>
                            Contact Verification
                        </h2>
                        <form method="POST" action="new_delivery_login.php" class="space-y-4">
                            <input type="hidden" name="action" value="send_otp">
                            
                            <div>
                                <label for="otp_phone" class="block text-sm font-medium text-gray-700 mb-2">
                                    Mobile Number or Email
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-phone text-gray-400"></i>
                                    </div>
                                    <input 
                                        type="tel" 
                                        id="otp_phone" 
                                        name="phone" 
                                        required
                                        pattern="[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}|[6-9][0-9]{9}"
                                        maxlength="255"
                                        class="input-focus appearance-none block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg shadow-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 sm:text-sm"
placeholder="Enter mobile number or email"
                                        value="9876543210"
                                    >
                                </div>
                            </div>

                            <button 
                                type="submit" 
                                class="btn-hover w-full flex justify-center items-center bg-gradient-to-r from-orange-500 to-orange-600 text-white py-3 px-4 rounded-lg font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500"
                            >
                                <i class="fas fa-paper-plane mr-2"></i>
                                Send OTP
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800 mb-6 flex items-center">
                            <i class="fas fa-key mr-3 text-green-500"></i>
                            Enter OTP
                        </h2>
                        <form method="POST" action="new_delivery_login.php" class="space-y-4">
                            <input type="hidden" name="action" value="verify_otp">
                            
                            <div>
                                <label for="otp_code" class="block text-sm font-medium text-gray-700 mb-2">
                                    One-Time Password
                                </label>
                                <input 
                                    type="text" 
                                    id="otp_code" 
                                    name="otp" 
                                    required
                                    maxlength="6"
                                    pattern="[0-9]{6}"
                                    class="otp-input input-focus appearance-none block w-full px-3 py-3 border border-gray-300 rounded-lg shadow-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 text-2xl"
                                    placeholder="123456"
                                    value="123456"
                                    autocomplete="off"
                                >
                                <p class="mt-2 text-sm text-gray-600 text-center">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Demo OTP: <span class="font-mono font-bold text-green-600">123456</span>
                                </p>
                            </div>

                            <div class="flex space-x-3">
                                <button 
                                    type="submit" 
                                    class="btn-hover flex-1 flex justify-center items-center bg-gradient-to-r from-green-500 to-green-600 text-white py-3 px-4 rounded-lg font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500"
                                >
                                    <i class="fas fa-check-circle mr-2"></i>
                                    Verify OTP
                                </button>
                                <button 
                                    type="button" 
                                    onclick="window.location.href='new_delivery_login.php'"
                                    class="btn-hover flex-1 flex justify-center items-center bg-gray-500 text-white py-3 px-4 rounded-lg font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500"
                                >
                                    <i class="fas fa-arrow-left mr-2"></i>
                                    Back
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <div class="relative my-8">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-gray-300"></div>
                </div>
                <div class="relative flex justify-center text-sm">
                    <span class="px-4 bg-white text-gray-500">OR</span>
                </div>
            </div>

            <div class="space-y-6">
                <h2 class="text-xl font-semibold text-gray-800 flex items-center">
                    <i class="fas fa-lock mr-3 text-blue-500"></i>
                    Password Login
                </h2>
                <form method="POST" action="new_delivery_login.php" class="space-y-4">
                    <input type="hidden" name="action" value="login_password">
                    
                    <div>
<label for="login_phone" class="block text-sm font-medium text-gray-700 mb-2">
                                    Mobile Number or Email
                                </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-phone text-gray-400"></i>
                            </div>
                            <input 
                                type="tel" 
                                id="login_phone" 
                                name="phone" 
                                required
                                pattern="[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}|[6-9][0-9]{9}"
                                maxlength="255"
                                class="input-focus appearance-none block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg shadow-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 sm:text-sm"
                                placeholder="Enter mobile number or email"
                                value="9876543210"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                            Password
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-lock text-gray-400"></i>
                            </div>
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                required
                                class="input-focus appearance-none block w-full pl-10 pr-10 py-3 border border-gray-300 rounded-lg shadow-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 sm:text-sm"
                                placeholder="Enter your password"
                                value="123456"
                            >
                            <button type="button" onclick="togglePassword()" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                <i id="passwordToggle" class="fas fa-eye text-gray-400 hover:text-gray-600"></i>
                            </button>
                        </div>
                    </div>

                    <button 
                        type="submit" 
                        class="btn-hover w-full flex justify-center items-center bg-gradient-to-r from-blue-500 to-blue-600 text-white py-3 px-4 rounded-lg font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                    >
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        Sign In
                    </button>
                </form>
            </div>
        </div>

        <div class="mt-6 bg-gradient-to-r from-orange-600 to-orange-700 bg-opacity-90 rounded-2xl p-6 text-white shadow-xl">
            <div class="text-center">
                <h3 class="text-lg font-semibold mb-3 flex items-center justify-center">
                    <i class="fas fa-info-circle mr-2"></i>
                    Demo Credentials
                </h3>
                <div class="space-y-2 text-sm">
                    <div class="flex items-center justify-center space-x-2">
                        <span class="font-medium">Mobile:</span>
                        <code class="bg-white bg-opacity-20 px-2 py-1 rounded">9876543210</code>
                        <span>Email:</span>
                        <code class="bg-white bg-opacity-20 px-2 py-1 rounded">delivery@test.com</code>
                    </div>
                    <div class="flex items-center justify-center space-x-2">
                        <span class="font-medium">OTP:</span>
                        <code class="bg-green-500 bg-opacity-50 px-2 py-1 rounded font-mono">123456</code>
                    </div>
                    <div class="flex items-center justify-center space-x-2">
                        <span class="font-medium">Password:</span>
                        <code class="bg-blue-500 bg-opacity-50 px-2 py-1 rounded font-mono">123456</code>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 text-center text-white text-sm opacity-75">
            <p>
                <i class="fas fa-shield-alt mr-1"></i>
                Secured with 256-bit encryption
            </p>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const passwordToggle = document.getElementById('passwordToggle');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                passwordToggle.classList.remove('fa-eye');
                passwordToggle.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                passwordToggle.classList.remove('fa-eye-slash');
                passwordToggle.classList.add('fa-eye');
            }
        }

        document.querySelectorAll('input[type="tel"]').forEach(input => {
            input.addEventListener('input', function(e) {
                // Don't limit to numbers only - allow email format too
                if (this.value.includes('@')) {
                    // Email input
                    this.value = this.value.slice(0, 255);
                } else {
                    // Phone input
                    this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);
                }
            });
        });

        const otpInput = document.getElementById('otp_code');
        if (otpInput) {
            otpInput.addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);
            });
        }

        setTimeout(() => {
            document.querySelectorAll('.shake-animation').forEach(el => {
                el.classList.remove('shake-animation');
            });
        }, 500);

        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }

        window.addEventListener('load', () => {
            const firstInput = document.querySelector('input:not([type="hidden"])');
            if (firstInput) {
                firstInput.focus();
            }
        });
    </script>
</body>
</html>