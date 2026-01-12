

<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/Auth.php';

// Initialize auth and get user info
$auth = new Auth();
$user_name = $auth->isLoggedIn() ? ($_SESSION['user_name'] ?? 'User') : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Delivery - Order Delicious Food Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .hero-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .veg { color: #10b981; }
        .non-veg { color: #ef4444; }
        .vegan { color: #8b5cf6; }
                        .cart-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: #ef4444;
            color: white;
            border-radius: 50%;
            width: 20px; 
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
        }
    </style>
</head>
<body class="bg-gray-50">

    <!-- Navigation -->
    <nav class="bg-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-2xl font-bold text-orange-600">🍽️ Restaurant</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="index.php" class="text-gray-700 hover:text-orange-600 font-semibold">Home</a>
                    <a href="about.php" class="text-gray-700 hover:text-orange-600">About</a>
                    <a href="menu.php" class="text-gray-700 hover:text-orange-600">Menu</a>
                    <a href="offers.php" class="text-gray-700 hover:text-orange-600">Offers</a>
                    <a href="gallery.php" class="text-gray-700 hover:text-orange-600">Gallery</a>
                    <a href="contact.php" class="text-gray-700 hover:text-orange-600">Contact</a>
                     <a href="cart.php" class="relative text-gray-700 hover:text-orange-600">
                            <i class="fas fa-shopping-cart text-xl"></i>
                            <span id="cart-count" class="cart-badge">0</span>
                        </a>
                    <?php if ($auth->isLoggedIn()): ?>
                        <!-- <a href="profile.php" class="text-gray-700 hover:text-orange-600"><i class="fa-solid fa-user"></i></a>
                        <a href="cart.php" class="bg-orange-600 text-white px-4 py-2 rounded-md hover:bg-orange-700">
                            <i class="fas fa-shopping-cart"></i> Cart
                        </a>
                        <a href="auth/logout.php" class="text-gray-700 hover:text-orange-600">Logout</a> -->


                                            
                    <!-- Account Dropdown -->
                    <div class="relative group">
                        <!-- Button -->
                    <button class="text-gray-700 hover:text-orange-600"><i class="fa-solid fa-user"></i></button>
                        <!-- Dropdown Menu -->
                        <div
                        class="absolute right-0 mt-2 w-56 bg-white rounded-lg shadow-lg
                                opacity-0 invisible group-hover:opacity-100 group-hover:visible
                                   transition-all duration-[600ms] ease-in-out z-50">
                         <h4 class = "py-2 px-4"><?php echo htmlspecialchars($user_name ?? 'User'); ?></h4>   
                        <ul class="py-2 text-sm text-gray-700">
                            <li><a href="profile.php" class="block px-4 py-2 hover:bg-gray-100">My Account</a></li>
                            <li><a href="orders.php" class="block px-4 py-2 hover:bg-gray-100">My Orders</a></li>
                            <li><a href="addresses.php" class="block px-4 py-2 hover:bg-gray-100">Addresses</a></li>
                        </ul>

                        <div class="border-t px-4 py-2">
                            <a href="auth/logout.php" class="text-gray-700 hover:text-orange-600">Logout</a>
                        </div>
                        </div>

                    </div>
                    <?php else: ?>
                        <a href="login.php" class="text-orange-600 font-semibold">Login</a>
                        <a href="register.php" class="bg-orange-600 text-white px-4 py-2 rounded-md hover:bg-orange-700">Register</a>
                    <?php endif; ?>
                    
                </div>
            </div>
        </div>
    </nav>