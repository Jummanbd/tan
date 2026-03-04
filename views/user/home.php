
<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load required files
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../models/Product.php';
require_once __DIR__ . '/../../models/Category.php';
require_once __DIR__ . '/../../core/Helpers.php';

// Initialize session using Session class
Session::init();

// Fetch featured items and categories with fallback
$featuredItems = [];
$categories = [];
$dbConnected = false;
$dbError = '';

// Test database connection first
try {
    require_once __DIR__ . '/../../config/Database.php';
    $db = Database::getInstance();
    $dbConnected = true;
} catch (Exception $e) {
    error_log("Database connection failed: " . $e->getMessage());
    $dbConnected = false;
    $dbError = $e->getMessage();
}

// Only try to fetch data if database is connected
if ($dbConnected) {
    try {
        $products = Product::findFeatured();
        foreach ($products as $product) {
            $featuredItems[] = $product->toArray();
        }
    } catch (Exception $e) {
        error_log("Error fetching featured products: " . $e->getMessage());
        $featuredItems = [];
    }
    
    try {
        $categoryObjects = Category::findAll();
        foreach ($categoryObjects as $category) {
            $categories[] = $category->toArray();
        }
    } catch (Exception $e) {
        error_log("Error fetching categories: " . $e->getMessage());
        $categories = [];
    }
} else {
    error_log("Database not available - showing sample data");
    $featuredItems = [];
    $categories = [];
}

require_once __DIR__ . '/../layout/header.php';
?>
    <!-- Hero Section -->
    <section class="bg-gradient-to-r from-custom-color-1 to-custom-color-2 text-white py-12 sm:py-16 lg:py-20">
        <div class="max-w-7xl mx-auto px-3 sm:px-4 lg:px-8">
            <div class="text-center">
                <h1 class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl xl:text-6xl font-bold mb-4 sm:mb-6">
                    De délicieux plats livrés à votre porte.
                </h1>
                <p class="text-base sm:text-lg lg:text-xl mb-6 sm:mb-8 text-custom-color-4">
                    Commandez parmi notre large sélection de plats savoureux et fraîchement préparés
                </p>
                <div class="flex flex-col sm:flex-row justify-center gap-3 sm:gap-4">
                    <a href="<?= BASE_URL ?>/menu" class="bg-white text-custom-color-2 px-6 sm:px-8 py-2.5 sm:py-3 rounded-lg text-sm sm:text-lg font-semibold hover:bg-custom-color-4 transition-all duration-300 transform hover:scale-105 shadow-lg">
                        <i class="fas fa-shopping-cart mr-2"></i><span class="hidden xs:inline">Order Now</span><span class="xs:hidden">Order</span>
                    </a>
                    <a href="<?= BASE_URL ?>/reservation" class="bg-transparent border-2 border-white text-white px-6 sm:px-8 py-2.5 sm:py-3 rounded-lg text-sm sm:text-lg font-semibold hover:bg-white hover:text-custom-color-2 transition-all duration-300 transform hover:scale-105">
                        <i class="fas fa-calendar-alt mr-2"></i><span class="hidden xs:inline">Reserve Table</span><span class="xs:hidden">Reserve</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-10 sm:py-16 bg-white">
        <div class="max-w-7xl mx-auto px-3 sm:px-4 lg:px-8">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
                <div class="group text-center p-4 sm:p-6">
                    <div class="bg-custom-color-3  rounded-full w-12 h-12 sm:w-16 sm:h-16 flex items-center justify-center mx-auto mb-3 sm:mb-4 ">
                        <i class="fas fa-clock text-white text-xl sm:text-2xl"></i>
                    </div>
                    <h3 class="text-lg sm:text-xl font-semibold mb-2 text-gray-900">Livraison en 30 minutes</h3>
                    <p class="text-gray-600 text-lg font-normal">Livraison de repas rapide et fiable à votre domicile.</p>
                </div>
                <div class="group text-center p-4 sm:p-6">
                    <div class="bg-custom-color-3  rounded-full w-12 h-12 sm:w-16 sm:h-16 flex items-center justify-center mx-auto mb-3 sm:mb-4 ">
                        <i class="fas fa-utensils text-white text-xl sm:text-2xl"></i>
                    </div>
                    <h3 class="text-lg sm:text-xl font-semibold mb-2 text-gray-900">Aliments de qualité</h3>
                    <p class="text-gray-600 text-lg font-normal">Des ingrédients frais préparés par des chefs experts.</p>
                </div>
                <div class="group text-center p-4 sm:p-6 sm:col-span-2 lg:col-span-1">
                    <div class="bg-custom-color-3  rounded-full w-12 h-12 sm:w-16 sm:h-16 flex items-center justify-center mx-auto mb-3 sm:mb-4 ">
                        <i class="fas fa-shield-alt text-white text-xl sm:text-2xl"></i>
                    </div>
                    <h3 class="text-lg sm:text-xl font-semibold mb-2 text-gray-900">Paiement sécurisé</h3>
                    <p class="text-gray-600 text-lg font-normal ">Options de paiement sûres et sécurisées.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="py-10 sm:py-16 bg-white">
        <div class="max-w-7xl mx-auto px-3 sm:px-4 lg:px-8">
            <div class="text-center mb-8 sm:mb-12">
                <h2 class="text-2xl sm:text-3xl font-bold text-gray-900 mb-2 sm:mb-4">Menu</h2>
                <p class="text-gray-600 text-lg font-normal ">Trouvez votre cuisine préférée.</p>
            </div>
            
<div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 sm:gap-4 lg:gap-6">
    <?php if (!empty($categories)): ?>
        <?php foreach ($categories as $category): ?>
            <a href="<?= BASE_URL ?>/menu/<?= urlencode($category['slug'] ?? $category['id']) ?>" 
               class="group bg-gradient-to-br from-gray-50 to-white hover:from-custom-color-4 hover:to-white rounded-xl p-4 sm:p-6 text-center transition-all duration-300 transform hover:scale-105 shadow-md hover:shadow-xl border border-gray-200">
                <div class="bg-custom-color-3 rounded-full w-12 h-12 sm:w-16 sm:h-16 flex items-center justify-center mx-auto mb-2 sm:mb-4 transition-all duration-300">
                    <?php if (!empty($category['icon'])): ?>
                        <i class="<?= htmlspecialchars($category['icon']) ?> text-custom-color-2 text-xl sm:text-2xl"></i>
                    <?php else: ?>
                        <i class="fas fa-utensils text-white text-xl sm:text-2xl"></i>
                    <?php endif; ?>
                </div>
                <h3 class="font-semibold text-sm sm:text-base lg:text-lg text-gray-900 group-hover:text-custom-color-2 transition-colors"><?= htmlspecialchars($category['name']) ?></h3>
            </a>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-span-full text-center py-8">
            <i class="fas fa-th-large text-gray-400 text-3xl sm:text-4xl mb-4"></i>
            <p class="text-gray-500 text-sm sm:text-base">No categories available at the moment.</p>
        </div>
    <?php endif; ?>
</div>
        </div>
    </section>

    <!-- Horaires d'ouverture -->
    <section class="py-10 sm:py-16 bg-gradient-to-br from-gray-50 to-white">
        <div class="max-w-7xl mx-auto px-3 sm:px-4 lg:px-8">
            <div class="text-center mb-8 sm:mb-12">
                <h2 class="text-2xl sm:text-3xl font-bold text-gray-900 mb-2 sm:mb-4">Horaires d'ouverture</h2>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-8">
                <div class="bg-white rounded-xl p-5 sm:p-8 shadow-lg hover:shadow-xl transition-all duration-300 border border-gray-100">
                    <div class="flex items-center mb-3 sm:mb-4">
                        <div class="bg-custom-color-3 rounded-full w-10 h-10 sm:w-12 sm:h-12 flex items-center justify-center mr-3 sm:mr-4">
                            <i class="fas fa-store text-white text-lg sm:text-xl"></i>
                        </div>
                        <h3 class="text-lg sm:text-xl font-semibold text-gray-900">Horaires du restaurant</h3>
                    </div>
                    <div class="space-y-2 sm:space-y-3">
                        <div class="flex justify-between items-center py-2 border-b border-gray-100">
                            <span class="text-gray-600 text-lg font-normal">Monday - Friday</span>
                            <span class="font-semibold text-custom-color-2 text-lg ">11:00 AM - 10:00 PM</span>
                        </div>
                        <div class="flex justify-between items-center py-2">
                            <span class="text-gray-600 text-lg font-normal">Saturday - Sunday</span>
                            <span class="font-semibold text-custom-color-2 text-lg">11:00 AM - 11:00 PM</span>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl p-5 sm:p-8 shadow-lg hover:shadow-xl transition-all duration-300 border border-gray-100">
                    <div class="flex items-center mb-3 sm:mb-4">
                        <div class="bg-custom-color-3 rounded-full w-10 h-10 sm:w-12 sm:h-12 flex items-center justify-center mr-3 sm:mr-4">
                            <i class="fas fa-truck text-white text-lg sm:text-xl"></i>
                        </div>
                        <h3 class="text-lg sm:text-xl font-semibold text-gray-900">Heures de livraison</h3>
                    </div>
                    <div class="space-y-2 sm:space-y-3">
                        <div class="flex justify-between items-center py-2 border-b border-gray-100">
                            <span class="text-gray-600 text-lg font-normal">Monday - Friday</span>
                            <span class="font-semibold text-custom-color-2 text-lg">11:00 AM - 10:00 PM</span>
                        </div>
                        <div class="flex justify-between items-center py-2">
                            <span class="text-gray-600 text-lg font-normal">Saturday - Sunday</span>
                            <span class="font-semibold text-custom-color-2 text-lg ">11:00 AM - 11:00 PM</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gradient-to-b from-gray-800 to-gray-900 text-white py-8 sm:py-12">
        <div class="max-w-7xl mx-auto px-3 sm:px-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-8">
                <div>
                    <h3 class="text-lg sm:text-xl font-bold mb-3 sm:mb-4 flex items-center">
                        <span class="text-xl sm:text-2xl mr-2">🍽️</span> <span class="hidden sm:inline">Restaurant</span>
                    </h3>
                    <p class="text-gray-400 text-sm sm:text-base">Delicious food delivered to your doorstep</p>
                </div>
                <div>
                    <h4 class="font-semibold mb-3 sm:mb-4 text-sm sm:text-base">Quick Links</h4>
                    <ul class="space-y-2">
                        <li><a href="<?= BASE_URL ?>/about" class="text-gray-400 hover:text-orange-400 transition-colors text-sm sm:text-base">About Us</a></li>
                        <li><a href="<?= BASE_URL ?>/menu" class="text-gray-400 hover:text-orange-400 transition-colors text-sm sm:text-base">Menu</a></li>
                        <li><a href="<?= BASE_URL ?>/offers" class="text-gray-400 hover:text-orange-400 transition-colors text-sm sm:text-base">Offers</a></li>
                        <li><a href="<?= BASE_URL ?>/contact" class="text-gray-400 hover:text-orange-400 transition-colors text-sm sm:text-base">Contact</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-semibold mb-3 sm:mb-4 text-sm sm:text-base">Contact Info</h4>
                    <ul class="space-y-2 text-gray-400 text-sm sm:text-base">
                        <li class="flex items-center"><i class="fas fa-phone mr-2 text-orange-400 w-5"></i> +1 234 567 8900</li>
                        <li class="flex items-center"><i class="fas fa-envelope mr-2 text-orange-400 w-5"></i> info@restaurant.com</li>
                        <li class="flex items-center"><i class="fas fa-map-marker-alt mr-2 text-orange-400 w-5"></i> 123 Restaurant St</li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-semibold mb-3 sm:mb-4 text-sm sm:text-base">Follow Us</h4>
                    <div class="flex space-x-4">
                        <a href="#" class="text-gray-400 hover:text-orange-400 transition-colors transform hover:scale-110">
                            <i class="fab fa-facebook text-xl"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-orange-400 transition-colors transform hover:scale-110">
                            <i class="fab fa-twitter text-xl"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-orange-400 transition-colors transform hover:scale-110">
                            <i class="fab fa-instagram text-xl"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-orange-400 transition-colors transform hover:scale-110">
                            <i class="fab fa-youtube text-xl"></i>
                        </a>
                    </div>
                </div>
            </div>
            <div class="border-t border-gray-700 mt-8 pt-8 text-center text-gray-400">
                <p>&copy; <?php echo date('Y'); ?> Restaurant Delivery. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Load main.js for common functions -->
    <script src="<?= BASE_URL ?>/public/js/main.js"></script>
</body>
</html>