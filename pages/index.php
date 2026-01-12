<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
$featuredItems = [];
$categories = [];

try {
    $db = new Database();
    
    // Get featured items
    $featuredSql = "SELECT mi.* FROM menu_items mi 
                   WHERE mi.is_featured = 1 AND mi.is_available = 1 
                   ORDER BY mi.sort_order, mi.created_at DESC LIMIT 8";
    $featuredStmt = $db->prepare($featuredSql);
    $featuredStmt->execute();
    $featuredItems = $featuredStmt->fetchAll();
    
    // Get categories
    $categorySql = "SELECT * FROM menu_categories WHERE is_active = 1 ORDER BY sort_order";
    $categoryStmt = $db->prepare($categorySql);
    $categoryStmt->execute();
    $categories = $categoryStmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}

?>
<!-- header -->
<?php include('layout/header.php');?>
    <!-- Hero Section -->
    <section class="hero-gradient text-white py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h1 class="text-4xl md:text-6xl font-bold mb-6">
                    Delicious Food Delivered to Your Doorstep
                </h1>
                <p class="text-xl mb-8 text-gray-100">
                    Order from our wide selection of mouth-watering dishes
                </p>
                <div class="flex justify-center space-x-4">
                    <a href="menu.php" class="bg-orange-500 text-white px-8 py-3 rounded-lg text-lg font-semibold hover:bg-orange-600 transition duration-300">
                        Order Now
                    </a>
                    <a href="reservation.php" class="bg-white text-orange-600 px-8 py-3 rounded-lg text-lg font-semibold hover:bg-gray-100 transition duration-300">
                        Reserve Table
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="text-center">
                    <div class="bg-orange-100 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-clock text-orange-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">30-Min Delivery</h3>
                    <p class="text-gray-600">Fast and reliable delivery to your location</p>
                </div>
                <div class="text-center">
                    <div class="bg-orange-100 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-utensils text-orange-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">Quality Food</h3>
                    <p class="text-gray-600">Fresh ingredients prepared by expert chefs</p>
                </div>
                <div class="text-center">
                    <div class="bg-orange-100 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-shield-alt text-orange-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">Secure Payment</h3>
                    <p class="text-gray-600">Safe and secure payment options</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Dishes -->
    <section class="py-16 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Featured Dishes</h2>
                <p class="text-gray-600">Try our most popular items</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php foreach ($featuredItems as $item): ?>
                    <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition duration-300">
                                                       <div class="relative">
                                    <?php if ($item['image_url']): ?>
                                        <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="w-full h-48 object-cover">
                                    <?php else: ?>
                                        <div class="w-full h-48 bg-gray-200 flex items-center justify-center">
                                            <i class="fas fa-utensils text-gray-400 text-4xl"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="absolute top-2 right-2">
                                        <?php if ($item['food_type'] === 'veg'): ?>
                                            <span class="veg bg-white rounded-full px-2 py-1 text-sm font-semibold">
                                                <i class="fas fa-leaf"></i> Veg
                                            </span>
                                        <?php elseif ($item['food_type'] === 'non-veg'): ?>
                                            <span class="non-veg bg-white rounded-full px-2 py-1 text-sm font-semibold">
                                                <i class="fas fa-drumstick-bite"></i> Non-Veg
                                            </span>
                                        <?php else: ?>
                                            <span class="vegan bg-white rounded-full px-2 py-1 text-sm font-semibold">
                                                <i class="fas fa-seedling"></i> Vegan
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($item['is_featured']): ?>
                                        <div class="absolute top-2 left-2">
                                            <span class="bg-orange-500 text-white rounded-full px-2 py-1 text-sm font-semibold">
                                                <i class="fas fa-star"></i> Featured
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="p-4">
                                    <h3 class="font-semibold text-lg mb-2"><?= htmlspecialchars($item['name']) ?></h3>
                                    <p class="text-gray-600 text-sm mb-3"><?= htmlspecialchars(substr($item['description'] ?? '', 0, 80)) ?>...</p>
                                    <?php if ($item['preparation_time']): ?>
                                        <p class="text-gray-500 text-sm mb-2">
                                            <i class="fas fa-clock"></i> <?= $item['preparation_time'] ?> mins
                                        </p>
                                    <?php endif; ?>
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <?php if ($item['original_price'] && $item['original_price'] > $item['price']): ?>
                                                <span class="text-gray-400 line-through text-sm">$<?= number_format($item['original_price'], 2) ?></span>
                                                <span class="text-orange-600 font-bold text-lg ml-2">$<?= number_format($item['price'], 2) ?></span>
                                            <?php else: ?>
                                                <span class="text-orange-600 font-bold text-lg">$<?= number_format($item['price'], 2) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <button onclick="addToCart(<?= $item['id'] ?>)" class="bg-orange-600 text-white px-4 py-2 rounded hover:bg-orange-700 transition duration-300">
                                            <i class="fas fa-cart-plus"></i> Add to Cart
                                        </button>
                                    </div>
                                </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center mt-8">
                <a href="menu.php" class="bg-orange-600 text-white px-8 py-3 rounded-lg font-semibold hover:bg-orange-700 transition duration-300">
                    View Full Menu
                </a>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Browse Categories</h2>
                <p class="text-gray-600">Find your favorite cuisine</p>
            </div>
            
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                <?php foreach ($categories as $category): ?>
                    <a href="menu.php?category=<?= $category['id'] ?>" 
                       class="bg-gray-50 rounded-lg p-6 text-center hover:bg-orange-50 transition duration-300">
                        <div class="bg-orange-100 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-utensils text-orange-600 text-2xl"></i>
                        </div>
                        <h3 class="font-semibold text-lg"><?= htmlspecialchars($category['name']) ?></h3>
                        <p class="text-gray-600 text-sm mt-2"><?= htmlspecialchars(substr($category['description'] ?? '', 0, 30)) ?>...</p>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Opening Hours -->
    <section class="py-16 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Opening Hours</h2>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="bg-white rounded-lg p-8 shadow-md">
                    <h3 class="text-xl font-semibold mb-4">Restaurant Hours</h3>
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span>Monday - Friday</span>
                            <span class="font-semibold">11:00 AM - 10:00 PM</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Saturday - Sunday</span>
                            <span class="font-semibold">11:00 AM - 11:00 PM</span>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg p-8 shadow-md">
                    <h3 class="text-xl font-semibold mb-4">Delivery Hours</h3>
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span>Monday - Friday</span>
                            <span class="font-semibold">11:00 AM - 10:00 PM</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Saturday - Sunday</span>
                            <span class="font-semibold">11:00 AM - 11:00 PM</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-12">
        <div class="max-w-7xl mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <h3 class="text-xl font-bold mb-4">🍽️ Restaurant</h3>
                    <p class="text-gray-400">Delicious food delivered to your doorstep</p>
                </div>
                <div>
                    <h4 class="font-semibold mb-4">Quick Links</h4>
                    <ul class="space-y-2">
                        <li><a href="about.php" class="text-gray-400 hover:text-white">About Us</a></li>
                        <li><a href="menu.php" class="text-gray-400 hover:text-white">Menu</a></li>
                        <li><a href="offers.php" class="text-gray-400 hover:text-white">Offers</a></li>
                        <li><a href="contact.php" class="text-gray-400 hover:text-white">Contact</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-semibold mb-4">Contact Info</h4>
                    <ul class="space-y-2 text-gray-400">
                        <li><i class="fas fa-phone"></i> +1 234 567 8900</li>
                        <li><i class="fas fa-envelope"></i> info@restaurant.com</li>
                        <li><i class="fas fa-map-marker-alt"></i> 123 Restaurant St, City</li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-semibold mb-4">Follow Us</h4>
                    <div class="flex space-x-4">
                        <a href="#" class="text-gray-400 hover:text-white"><i class="fab fa-facebook text-xl"></i></a>
                        <a href="#" class="text-gray-400 hover:text-white"><i class="fab fa-twitter text-xl"></i></a>
                        <a href="#" class="text-gray-400 hover:text-white"><i class="fab fa-instagram text-xl"></i></a>
                        <a href="#" class="text-gray-400 hover:text-white"><i class="fab fa-youtube text-xl"></i></a>
                    </div>
                </div>
            </div>
            <div class="border-t border-gray-700 mt-8 pt-8 text-center text-gray-400">
                <p>&copy; 2024 Restaurant Delivery. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        function addToCart(itemId) {
            <?php if (!$auth->isLoggedIn()): ?>
                window.location.href = 'login.php';
                return;
            <?php endif; ?>
            
            fetch('api/add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    item_id: itemId,
                    quantity: 1
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Item added to cart!');
                } else {
                    alert(data.message || 'Failed to add item to cart');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        }
    </script>
</body>
</html>