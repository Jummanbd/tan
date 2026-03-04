<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Helpers.php';
require_once __DIR__ . '/../../models/Product.php';
require_once __DIR__ . '/../../models/Category.php';

Session::init();

$auth = new Auth();
$categories = [];
$categoryProducts = [];
$error = null;

try {
    $allCategories = Category::findAll(true);
    
    foreach ($allCategories as $cat) {
        if ($cat->isActive()) {
            $categories[] = $cat;
        }
    }
    
    if (empty($categories)) {
        $categories = Category::findMainCategories(true);
    }
    
    foreach ($categories as $category) {
        $products = $category->getAllProducts();
        $categoryProducts[$category->getId()] = array_slice($products, 0, 5);
    }
} catch (Exception $e) {
    error_log('New Menu page error: ' . $e->getMessage());
    $error = 'Unable to load menu. Please try again later.';
    Helpers::setErrorMessage($error);
}

$categoriesArray = array_map(function($cat) {
    return $cat->toArray();
}, $categories);

include_once __DIR__ . '/../layout/header.php';
?>

<style>
    .line-clamp-1 {
        display: -webkit-box;
        -webkit-line-clamp: 1;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .menu-card {
        transition: all 0.3s ease;
    }
    .menu-card:hover {
        transform: translateY(-4px);
    }
</style>

<div class="bg-gray-50 min-h-screen">
    <!-- Hero Banner -->
    <div class="bg-gradient-to-r from-custom-color-1 to-custom-color-2 py-8 sm:py-12">
        <div class="max-w-7xl mx-auto px-3 sm:px-4 lg:px-8 text-center">
            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-white mb-2 sm:mb-4">
                Our Menu
            </h1>
            <p class="text-custom-color-4 text-base sm:text-lg">
                Explore our delicious selection of freshly prepared dishes
            </p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-3 sm:px-4 lg:px-8 py-6 sm:py-8 lg:py-10">
        
        <?php if ($error): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-r-lg shadow-md mb-6" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            </div>
        <?php endif; ?>

        <?php if (empty($categoriesArray)): ?>
            <div class="text-center py-16 bg-white rounded-2xl shadow-lg">
                <div class="bg-gray-100 rounded-full w-20 h-20 flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-utensils text-gray-400 text-4xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-700 mb-2">No categories available</h3>
                <p class="text-gray-500">Please check back later for our menu.</p>
            </div>
        <?php else: ?>
            <?php foreach ($categoriesArray as $index => $category): ?>
                <?php 
                $categoryId = $category['id'];
                $products = $categoryProducts[$categoryId] ?? [];
                $totalProducts = $category['product_count'] ?? Category::findById($categoryId)?->getTotalProductCount() ?? count($products);
                ?>
                
                <div class="mb-10 sm:mb-12 lg:mb-14">
                    <!-- Category Header -->
                    <div class="flex items-center justify-between mb-4 sm:mb-6">
                        <div class="flex items-center">
                            <div class="bg-gradient-to-br from-custom-color-2 to-custom-color-3 rounded-xl p-2 sm:p-3 mr-3 sm:mr-4">
                                <?php if (!empty($category['icon'])): ?>
                                    <i class="<?= htmlspecialchars($category['icon']) ?> text-white text-lg sm:text-xl"></i>
                                <?php else: ?>
                                    <i class="fas fa-utensils text-white text-lg sm:text-xl"></i>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h2 class="text-xl sm:text-2xl font-bold text-gray-900">
                                    <?= htmlspecialchars($category['name']) ?>
                                </h2>
                                <p class="text-gray-500 text-sm">
                                    <?= count($products) ?> items shown
                                </p>
                            </div>
                        </div>
                        <?php if ($totalProducts > 5): ?>
                            <a href="<?= BASE_URL ?>/menu/<?= urlencode($category['slug'] ?? $categoryId) ?>" 
                               class="group inline-flex items-center text-custom-color-2 hover:text-custom-color-3 font-semibold text-sm transition-colors duration-300">
                                View All 
                                <i class="fas fa-arrow-right ml-2 group-hover:translate-x-1 transition-transform duration-300"></i>
                            </a>
                        <?php endif; ?>
                    </div>

                    <!-- Products Grid - 5 cards per row -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4 sm:gap-5 lg:gap-6">
                        <?php if (empty($products)): ?>
                            <div class="col-span-full text-center py-10 bg-white rounded-2xl shadow-sm border border-gray-100">
                                <div class="bg-gray-50 rounded-full w-14 h-14 flex items-center justify-center mx-auto mb-3">
                                    <i class="fas fa-box-open text-gray-400 text-2xl"></i>
                                </div>
                                <p class="text-gray-500">No items available in this category</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($products as $product): ?>
                                <?php 
                                $productArray = is_array($product) ? $product : $product->toArray(); 
                                $productSlug = !empty($productArray['slug']) ? $productArray['slug'] : rawurlencode($productArray['name']);
                                ?>
                                <div class="menu-card bg-white rounded-xl shadow-md overflow-hidden border border-gray-100 hover:shadow-xl cursor-pointer group"
                                     onclick="window.location.href='<?= BASE_URL ?>/menu/<?= $productSlug ?>'">
                                    
                                    <!-- Image Container -->
                                    <div class="relative overflow-hidden">
                                        <?php if (!empty($productArray['image_url'])): ?>
                                            <img src="<?= htmlspecialchars(BASE_URL . '/public' . '/' . ltrim($productArray['image_url'], '/')) ?>"
                                                 alt="<?= htmlspecialchars($productArray['name']) ?>"
                                                 class="w-full h-28 sm:h-32 lg:h-36 object-cover group-hover:scale-110 transition-transform duration-500">
                                        <?php else: ?>
                                            <div class="w-full h-28 sm:h-32 lg:h-36 bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center group-hover:scale-110 transition-transform duration-500">
                                                <i class="fas fa-utensils text-gray-400 text-3xl"></i>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- Featured Badge -->
                                        <?php if (!empty($productArray['is_featured'])): ?>
                                            <div class="absolute top-2 left-2">
                                                <span class="bg-yellow-500 text-white rounded-full px-2 py-1 text-xs font-bold shadow-md">
                                                    <i class="fas fa-star mr-1"></i>Featured
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- Discount Badge -->
                                        <?php if (!empty($productArray['original_price']) && $productArray['original_price'] > $productArray['price']): ?>
                                            <?php $discount = round(($productArray['original_price'] - $productArray['price']) / $productArray['original_price'] * 100); ?>
                                            <div class="absolute top-2 right-2">
                                                <span class="bg-red-500 text-white rounded-full px-2 py-1 text-xs font-bold shadow-md">
                                                    -<?= $discount ?>%
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Content -->
                                    <div class="p-3 sm:p-4">
                                        <h3 class="font-bold text-sm sm:text-base text-gray-900 mb-1 line-clamp-1 group-hover:text-custom-color-2 transition-colors">
                                            <?= htmlspecialchars($productArray['name']) ?>
                                        </h3>
                                        <p class="text-gray-500 text-xs sm:text-sm mb-2 line-clamp-2 min-h-[2.5rem]">
                                            <?= htmlspecialchars(substr($productArray['description'] ?? '', 0, 60)) ?>
                                        </p>
                                        
                                        <?php if (!empty($productArray['preparation_time'])): ?>
                                            <div class="flex items-center text-gray-400 text-xs mb-2">
                                                <i class="fas fa-clock mr-1"></i>
                                                <span><?= $productArray['preparation_time'] ?> mins</span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="flex items-center justify-between mt-2">
                                            <div class="flex flex-col">
                                                <?php if (!empty($productArray['original_price']) && $productArray['original_price'] > $productArray['price']): ?>
                                                    <span class="text-gray-400 line-through text-xs">
                                                        ₹<?= number_format($productArray['original_price'], 2) ?>
                                                    </span>
                                                <?php endif; ?>
                                                <span class="text-custom-color-2 font-bold text-sm sm:text-lg">
                                                    ₹<?= number_format($productArray['price'], 2) ?>
                                                </span>
                                            </div>
                                            
                                            <button onclick="event.stopPropagation(); addToCart(<?= $productArray['id'] ?>)"
                                                    class="bg-gradient-to-r from-custom-color-2 to-custom-color-3 text-white px-3 sm:px-4 py-1.5 sm:py-2 rounded-lg hover:from-custom-color-3 hover:to-custom-color-2 transition-all duration-300 text-xs sm:text-sm font-semibold shadow-md hover:shadow-lg transform hover:scale-105">
                                                <i class="fas fa-cart-plus mr-1"></i>
                                                <span class="hidden sm:inline">Add</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Divider between categories -->
                <?php if ($index < count($categoriesArray) - 1): ?>
                    <div class="border-t border-gray-200 my-8 sm:my-10"></div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof window.loadCartCount === 'function') {
        window.loadCartCount();
    }
    
    document.querySelectorAll('.menu-card').forEach(function(item) {
        item.addEventListener('touchstart', function() {
            this.classList.add('scale-[1.02]');
        });
        item.addEventListener('touchend', function() {
            this.classList.remove('scale-[1.02]');
        });
    });
});
</script>

<?php include_once __DIR__ . '/../layout/footer.php';
