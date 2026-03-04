<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Helpers.php';
require_once __DIR__ . '/../../models/Product.php';
require_once __DIR__ . '/../../models/Category.php';

$auth = new Auth();

$selectedCategorySlug = $_GET['category'] ?? null;

$mainCategories = [];
$subcategories = [];
$menuItems = [];
$currentCategory = null;

try {
    $allCategories = Category::findAll(true);
    error_log("Total categories in DB: " . count($allCategories));
    
    $mainCategories = [];
    foreach ($allCategories as $cat) {
        if ($cat->isActive()) {
            $mainCategories[] = $cat;
        }
    }
    error_log("Active categories: " . count($mainCategories));
    
    if (empty($mainCategories)) {
        $mainCategories = Category::findMainCategories(true);
        error_log("findMainCategories(true): " . count($mainCategories));
    }
    
    if ($selectedCategorySlug) {
        $currentCategory = Category::findBySlugOrId($selectedCategorySlug);
        
        if ($currentCategory) {
            $menuItems = $currentCategory->getAllProducts();
        } else {
            $selectedCategorySlug = null;
        }
    } else {
        try {
            $menuItems = Product::findAllAvailable();
            error_log("findAllAvailable returned: " . count($menuItems) . " products");
            
            if (empty($menuItems)) {
                $menuItems = Product::findAll(true);
                error_log("findAll(true) fallback returned: " . count($menuItems) . " products");
            }
        } catch (Exception $e) {
            error_log("findAllAvailable error: " . $e->getMessage());
            
            try {
                $menuItems = Product::findAll(true);
                error_log("findAll(true) error fallback returned: " . count($menuItems) . " products");
            } catch (Exception $e2) {
                error_log("findAll error: " . $e2->getMessage());
                $menuItems = [];
            }
        }
    }
} catch (Exception $e) {
    error_log('Menu page error: ' . $e->getMessage());
    error_log('Stack trace: ' . $e->getTraceAsString());
    Helpers::setErrorMessage('Unable to load menu. Please try again later.');
}

$mainCategoriesArray = [];
try {
    if (!empty($mainCategories) && is_array($mainCategories)) {
        $mainCategoriesArray = array_map(function($cat) {
            if (is_object($cat) && method_exists($cat, 'toArray')) {
                return $cat->toArray();
            }
            return $cat;
        }, $mainCategories);
    }
} catch (Exception $e) {
    error_log("Error converting categories: " . $e->getMessage());
}

$subcategoriesArray = [];
try {
    if (!empty($subcategories)) {
        $subcategoriesArray = array_map(function($cat) {
            return $cat->toArray();
        }, $subcategories);
    }
} catch (Exception $e) {
    error_log("Error converting subcategories: " . $e->getMessage());
}

$menuItemsArray = [];
try {
    if (!empty($menuItems)) {
        $menuItemsArray = array_map(function($item) {
            return $item->toArray();
        }, $menuItems);
    }
} catch (Exception $e) {
    error_log("Error converting menu items: " . $e->getMessage());
}

$currentCategoryArray = $currentCategory ? $currentCategory->toArray() : null;

$isCategorySelected = function($category) use ($currentCategory) {
    return $currentCategory && $currentCategory->getId() == $category['id'];
};

$getCategoryUrl = function($category) {
    return BASE_URL . '/menu/' . ($category['slug'] ?? $category['id']);
};

include_once __DIR__ . '/../layout/header.php';
?>
<div class="bg-gray-50 min-h-screen pb-8 sm:pb-12">
    <!-- Page Header -->
    <div class="bg-gradient-to-r from-custom-color-1 via-custom-color-2 to-custom-color-3 py-10 sm:py-14 lg:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-white mb-3 sm:mb-4 tracking-tight">
                    Our Menu
                </h1>
                <p class="text-white/90 text-lg sm:text-xl max-w-2xl mx-auto">
                    <?php if ($currentCategoryArray): ?>
                        Explore our delicious <span class="font-semibold"><?= htmlspecialchars($currentCategoryArray['name']) ?></span> selection
                    <?php else: ?>
                        Discover our carefully crafted dishes made with love
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-6 sm:-mt-8">
        <!-- Search and Filters Card -->
        <div class="bg-white rounded-2xl shadow-xl shadow-gray-200/50 p-4 sm:p-6 mb-6 sm:mb-8">
            <div class="flex flex-col lg:flex-row gap-4 lg:items-center lg:justify-between">
                <!-- Search Input -->
                <div class="relative flex-1 max-w-xl">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fas fa-search text-gray-400"></i>
                    </div>
                    <input type="text" 
                           id="search-input" 
                           placeholder="Search for dishes..." 
                           class="w-full pl-11 pr-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-custom-color-2 focus:border-transparent text-gray-700 placeholder-gray-400 transition-all duration-300">
                </div>
                
                <!-- Filter Buttons -->
                <div class="flex flex-wrap gap-2">
                    <button onclick="filterByFoodType('all')" 
                            class="food-type-filter active px-4 sm:px-5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-300 bg-custom-color-2 text-white shadow-lg shadow-custom-color-2/30 hover:shadow-xl">
                        <i class="fas fa-th-large mr-2"></i>All
                    </button>
                    <button onclick="filterByFoodType('veg')" 
                            class="food-type-filter px-4 sm:px-5 py-2.5 rounded-xl text-sm font-medium transition-all duration-300 bg-gray-100 text-gray-700 hover:bg-green-50 hover:text-green-700 border border-gray-200 hover:border-green-300">
                        <i class="fas fa-leaf mr-2 text-green-600"></i>Veg
                    </button>
                    <button onclick="filterByFoodType('non-veg')" 
                            class="food-type-filter px-4 sm:px-5 py-2.5 rounded-xl text-sm font-medium transition-all duration-300 bg-gray-100 text-gray-700 hover:bg-red-50 hover:text-red-700 border border-gray-200 hover:border-red-300">
                        <i class="fas fa-drumstick-bite mr-2 text-red-600"></i>Non-Veg
                    </button>
                    <button onclick="filterByFoodType('vegan')" 
                            class="food-type-filter px-4 sm:px-5 py-2.5 rounded-xl text-sm font-medium transition-all duration-300 bg-gray-100 text-gray-700 hover:bg-purple-50 hover:text-purple-700 border border-gray-200 hover:border-purple-300">
                        <i class="fas fa-seedling mr-2 text-purple-600"></i>Vegan
                    </button>
                </div>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="flex flex-col lg:flex-row gap-6 lg:gap-8">
            <!-- Category Navigation Sidebar -->
            <div id="categorySidebar" class="hidden lg:block lg:w-72 xl:w-80 flex-shrink-0">
                <div class="bg-white rounded-2xl shadow-lg shadow-gray-200/50 p-5 sticky top-24">
                    <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center">
                        <div class="w-10 h-10 bg-gradient-to-br from-custom-color-2 to-custom-color-3 rounded-xl flex items-center justify-center mr-3">
                            <i class="fas fa-stream text-white"></i>
                        </div>
                        Categories
                    </h2>
                    
                    <!-- Main Categories -->
                    <nav class="space-y-2">
                        <a href="<?= BASE_URL ?>/menu" 
                           class="flex items-center justify-between px-4 py-3 rounded-xl font-medium transition-all duration-300
                                  <?= !$currentCategory ? 'bg-gradient-to-r from-custom-color-2 to-custom-color-3 text-white shadow-lg shadow-custom-color-2/30' : 'bg-gray-50 text-gray-700 hover:bg-gray-100 hover:text-gray-900' ?>">
                            <span class="flex items-center">
                                <i class="fas fa-border-all w-5 mr-3"></i>
                                All Items
                            </span>
                            <span class="text-xs opacity-75 bg-white/20 px-2 py-1 rounded-full">
                                <?= count($menuItemsArray) ?>
                            </span>
                        </a>
                        
                        <?php foreach ($mainCategoriesArray as $category): ?>
                            <?php 
                            $categoryProductCount = 0;
                            try {
                                $categoryProductCount = Category::findById($category['id'])->getTotalProductCount() ?? 0;
                            } catch (Exception $e) {
                                $categoryProductCount = 0;
                            }
                            ?>
                            <a href="<?= BASE_URL ?>/menu/<?= urlencode($category['slug'] ?? $category['id']) ?>" 
                               class="flex items-center justify-between px-4 py-3 rounded-xl font-medium transition-all duration-300
                                      <?= $isCategorySelected($category) ? 'bg-gradient-to-r from-custom-color-2 to-custom-color-3 text-white shadow-lg shadow-custom-color-2/30' : 'bg-gray-50 text-gray-700 hover:bg-gray-100 hover:text-gray-900' ?>">
                                <span class="flex items-center">
                                    <i class="fas fa-utensils w-5 mr-3 opacity-70"></i>
                                    <?= htmlspecialchars($category['name']) ?>
                                </span>
                                <span class="text-xs opacity-75 bg-white/20 px-2 py-1 rounded-full">
                                    <?= $categoryProductCount ?>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                </div>
            </div>

            <!-- Menu Items Grid -->
            <div id="menu-items-container" class="flex-1 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5 sm:gap-6">
                <?php if (empty($menuItemsArray)): ?>
                    <div class="col-span-full">
                        <div class="bg-white rounded-2xl shadow-lg p-12 text-center">
                            <div class="w-24 h-24 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full flex items-center justify-center mx-auto mb-6">
                                <i class="fas fa-utensils text-gray-400 text-4xl"></i>
                            </div>
                            <h3 class="text-xl font-bold text-gray-800 mb-2">No items found</h3>
                            <p class="text-gray-500 max-w-md mx-auto">Try selecting a different category or search for something else.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($menuItemsArray as $item): 
                        $itemSlug = !empty($item['slug']) ? $item['slug'] : rawurlencode($item['name']);
                        $foodType = strtolower($item['food_type'] ?? 'veg');
                    ?>
                        <div class="menu-item bg-white rounded-2xl shadow-md shadow-gray-200/50 overflow-hidden hover:shadow-2xl hover:shadow-gray-300/50 transition-all duration-500 group cursor-pointer" 
                             data-name="<?= htmlspecialchars(strtolower($item['name'])) ?>"
                             data-description="<?= htmlspecialchars(strtolower($item['description'] ?? '')) ?>"
                             data-food-type="<?= $foodType ?>"
                             onclick="window.location.href='<?= BASE_URL ?>/menu/<?= $itemSlug ?>'">
                            
                            <!-- Image -->
                            <div class="relative overflow-hidden">
                                <?php if ($item['image_url']): ?>
                                    <img src="<?= htmlspecialchars(BASE_URL . '/public'. '/' . ltrim($item['image_url'], '/')) ?>" 
                                         alt="<?= htmlspecialchars($item['name']) ?>" 
                                         class="w-full h-48 sm:h-52 object-cover transform group-hover:scale-110 transition-transform duration-700">
                                <?php else: ?>
                                    <div class="w-full h-48 sm:h-52 bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
                                        <i class="fas fa-utensils text-gray-400 text-4xl"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Badges -->
                                <div class="absolute top-3 left-3 flex flex-col gap-2">
                                    <?php if ($item['is_featured']): ?>
                                        <span class="bg-yellow-500 text-white px-3 py-1.5 rounded-full text-xs font-bold shadow-lg">
                                            <i class="fas fa-star mr-1"></i>Featured
                                        </span>
                                    <?php endif; ?>
                                    
                                    <?php if ($item['original_price'] && $item['original_price'] > $item['price']): ?>
                                        <?php $discount = round(($item['original_price'] - $item['price']) / $item['original_price'] * 100); ?>
                                        <span class="bg-red-500 text-white px-3 py-1.5 rounded-full text-xs font-bold shadow-lg">
                                            -<?= $discount ?>%
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Food Type Badge -->
                                <div class="absolute top-3 right-3">
                                    <?php 
                                    $foodTypeClass = '';
                                    $foodTypeIcon = '';
                                    switch($foodType) {
                                        case 'veg':
                                            $foodTypeClass = 'bg-green-500';
                                            $foodTypeIcon = 'fas fa-leaf';
                                            break;
                                        case 'non-veg':
                                            $foodTypeClass = 'bg-red-500';
                                            $foodTypeIcon = 'fas fa-drumstick-bite';
                                            break;
                                        case 'vegan':
                                            $foodTypeClass = 'bg-purple-500';
                                            $foodTypeIcon = 'fas fa-seedling';
                                            break;
                                        case 'egg':
                                            $foodTypeClass = 'bg-yellow-500';
                                            $foodTypeIcon = 'fas fa-egg';
                                            break;
                                        default:
                                            $foodTypeClass = 'bg-green-500';
                                            $foodTypeIcon = 'fas fa-leaf';
                                    }
                                    ?>
                                    <span class="<?= $foodTypeClass ?> text-white w-8 h-8 rounded-full flex items-center justify-center shadow-lg">
                                        <i class="<?= $foodTypeIcon ?> text-xs"></i>
                                    </span>
                                </div>
                                
                                <!-- Add to Cart Overlay -->
                                <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/70 to-transparent p-4 translate-y-full group-hover:translate-y-0 transition-transform duration-300">
                                    <button onclick="event.stopPropagation(); addToCart(<?= $item['id'] ?>)" 
                                            class="w-full bg-white text-custom-color-2 font-semibold py-2.5 rounded-xl hover:bg-custom-color-2 hover:text-white transition-all duration-300 flex items-center justify-center gap-2 shadow-lg">
                                        <i class="fas fa-cart-plus"></i>
                                        Add to Cart
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Content -->
                            <div class="p-4 sm:p-5">
                                <h3 class="font-bold text-gray-900 text-lg mb-2 group-hover:text-custom-color-2 transition-colors">
                                    <?= htmlspecialchars($item['name']) ?>
                                </h3>
                                <p class="text-gray-500 text-sm mb-3 line-clamp-2">
                                    <?= htmlspecialchars(substr($item['description'] ?? 'Delicious dish made with fresh ingredients', 0, 80)) ?>
                                </p>
                                
                                <?php if ($item['preparation_time']): ?>
                                    <div class="flex items-center text-gray-400 text-sm mb-3">
                                        <i class="fas fa-clock mr-2"></i>
                                        <span><?= $item['preparation_time'] ?> mins</span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <?php if ($item['original_price'] && $item['original_price'] > $item['price']): ?>
                                            <span class="text-gray-400 line-through text-sm">
                                                ₹<?= number_format($item['original_price'], 2) ?>
                                            </span>
                                        <?php endif; ?>
                                        <span class="text-2xl font-bold text-custom-color-2">
                                            ₹<?= number_format($item['price'], 2) ?>
                                        </span>
                                    </div>
                                    
                                    <button onclick="event.stopPropagation(); addToCart(<?= $item['id'] ?>)" 
                                            class="bg-gradient-to-r from-custom-color-2 to-custom-color-3 text-white px-5 py-2.5 rounded-xl font-semibold hover:shadow-lg hover:shadow-custom-color-2/30 transition-all duration-300 flex items-center gap-2">
                                        <i class="fas fa-cart-plus"></i>
                                        <span class="hidden sm:inline">Add</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../layout/footer.php';