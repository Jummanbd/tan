<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/AuthAdmin.php';

// Start session with proper configuration for localhost
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', 0);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

// DISABLED: Check if already logged in and redirect
// $auth = new AuthAdmin();
// if ($auth->isLoggedIn()) {
//     // Admin is logged in, redirect to dashboard
//     header('Location: dashboard.php');
//     exit;
// }

// Automatically log in and redirect
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['admin_id'] = 1;
    $_SESSION['admin_username'] = 'admin';
    $_SESSION['admin_email'] = 'admin@restaurant.com';
    $_SESSION['admin_role'] = 'super_admin';
    $_SESSION['admin_login_time'] = time();
    $_SESSION['admin_ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '';
    $_SESSION['is_admin'] = true;
}

// Redirect to dashboard immediately
header('Location: dashboard.php');
exit;

// Generate or refresh CSRF token
$regenerate_token = false;
if (!isset($_SESSION['csrf_token'])) {
    $regenerate_token = true;
} elseif (isset($_SESSION['csrf_token_time']) && time() - $_SESSION['csrf_token_time'] > 3600) {
    // Token expired, regenerate
    unset($_SESSION['csrf_token']);
    unset($_SESSION['csrf_token_time']);
    $regenerate_token = true;
}

if ($regenerate_token) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['csrf_token_time'] = time();
}
$csrf_token = $_SESSION['csrf_token'];

// Handle login submission
$errors = [];
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    } else {
        $username = Security::sanitizeInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($username)) {
            $errors[] = 'Username or Email is required';
        }
        
        if (empty($password)) {
            $errors[] = 'Password is required';
        }
        
        if (empty($errors)) {
            // Try admin login
            $result = $auth->login($username, $password);
            
            if ($result['success']) {
                $success_message = 'Login successful! Redirecting...';
                
                // Redirect to admin dashboard
                header('Location: dashboard.php');
                exit;
            } else {
                $errors[] = $result['message'] ?? 'Invalid admin credentials';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Restaurant Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .login-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>
<body class="min-h-screen bg-gray-50 flex items-center justify-center">
    <div class="login-bg w-full max-w-md mx-auto p-4">
        <div class="bg-white rounded-lg shadow-xl p-8">
            <!-- Header -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-full">
                    <h1 class="text-3xl font-bold text-gray-900">
                        <i class="fas fa-user-shield mr-3 text-blue-600"></i>
                        Admin Login
                    </h1>
                </div>
                <p class="text-gray-600">Restaurant Delivery Management System</p>
            </div>

            <!-- Success/Error Messages -->
            <?php if ($success_message): ?>
                <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg text-center">
                    <div class="flex items-center text-green-800">
                        <i class="fas fa-check-circle mr-2"></i>
                        <?php echo htmlspecialchars($success_message); ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                    <div class="text-red-800">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        <?php foreach ($errors as $error): ?>
                            <div class="mb-1"><?php echo htmlspecialchars($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" class="space-y-6">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user mr-1"></i>
                        Username or Email
                    </label>
                    <div class="mt-1">
                        <input 
                            type="text" 
                            id="username" 
                            name="username" 
                            value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            placeholder="Enter your username or email"
                            required
                        >
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-lock mr-1"></i>
                        Password
                    </label>
                    <div class="mt-1">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            placeholder="Enter your password"
                            required
                        >
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <button 
                        type="submit" 
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg transition duration-200 transform hover:scale-[1.02] focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                    >
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        Sign In
                    </button>
                </div>
            </form>

            <!-- Additional Links -->
            <div class="mt-6 text-center">
                <p class="text-xs text-gray-500 mb-2">
                    <strong>Admin Credentials:</strong><br>
                    Email: admin@restaurant.com<br>
                    Password: admin123
                </p>
                <p class="text-sm text-gray-600">
                    <a href="../pages/new_menu.php" class="text-blue-600 hover:text-blue-800 font-medium">
                        <i class="fas fa-utensils mr-1"></i>
                        Browse Menu
                    </a>
                </p>
            </div>
        </div>
    </div>

    <script>
        // Auto-hide success messages after 3 seconds
        setTimeout(() => {
            const successDiv = document.querySelector('.bg-green-50');
            if (successDiv) {
                successDiv.style.transition = 'opacity 0.3s';
                setTimeout(() => {
                    successDiv.style.opacity = '0';
                    setTimeout(() => {
                        successDiv.style.display = 'none';
                    }, 300);
                }, 3000);
            }
        }, 100);

        // Add some interactivity
        document.getElementById('username')?.focus();
    </script>
</body>
</html>