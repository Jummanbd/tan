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

$itemParam = isset($_GET['id']) ? trim($_GET['id']) : '';
$item = null;
$category = null;
$relatedItems = [];
$error = '';

$flash = Helpers::getFlashMessage();

if (empty($itemParam)) {
    Helpers::setWarningMessage('Please select a menu item to view details.');
    header('Location: ' . BASE_URL . '/menu');
    exit;
}

try {
    if (is_numeric($itemParam)) {
        $item_id = (int)$itemParam;
        $item = Product::findById($item_id);
    } else {
        $item = Product::findBySlug($itemParam);
        if (!$item) {
            $item = Product::findByName($itemParam);
        }
        if ($item) {
            $item_id = $item->getId();
        }
    }
    
    if (!$item) {
        $error = 'Item not found';
        Helpers::setWarningMessage('The menu item you are looking for could not be found.');
    } elseif (!$item->isAvailable()) {
        $error = 'Item is not available';
        Helpers::setWarningMessage('This item is currently not available for ordering.');
    } else {
        $category = $item->getCategory();
        
        if ($category) {
            $categoryProducts = Product::findByCategory($category->getId());
            $relatedItems = [];
            foreach ($categoryProducts as $product) {
                if ($product->getId() != $item_id && $product->isAvailable()) {
                    $relatedItems[] = $product;
                    if (count($relatedItems) >= 8) break;
                }
            }
        }
    }
} catch (Exception $e) {
    error_log('Menu details error: ' . $e->getMessage());
    $error = 'Unable to load item details. Please try again later.';
    Helpers::setErrorMessage($error);
}

include_once __DIR__ . '/../layout/header.php';
?>

<div class="bg-gray-50 min-h-screen pb-8 sm:pb-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        <?php if ($error && !$item): ?>
            <div class="bg-white rounded-2xl shadow-lg p-12 text-center">
                <div class="w-24 h-24 bg-gradient-to-br from-red-100 to-red-200 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-exclamation-triangle text-red-500 text-4xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-800 mb-3">Item Not Found</h2>
                <p class="text-gray-500 mb-8 max-w-md mx-auto">The menu item you are looking for could not be found.</p>
                <a href="<?= BASE_URL ?>/menu" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-custom-color-2 to-custom-color-3 text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-custom-color-2/30 transition-all duration-300">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Menu
                </a>
            </div>
        <?php elseif ($item): ?>
            <?php 
            $itemArray = $item->toArray();
            $categoryArray = $category ? $category->toArray() : null;
            ?>
            
            <!-- Breadcrumb -->
            <nav class="flex items-center text-sm text-gray-500 mb-6 sm:mb-8 bg-white p-4 rounded-xl shadow-sm">
                <a href="<?= BASE_URL ?>/" class="hover:text-custom-color-2 font-medium transition-colors">Home</a>
                <i class="fas fa-chevron-right mx-3 text-gray-300 text-xs"></i>
                <a href="<?= BASE_URL ?>/menu" class="hover:text-custom-color-2 font-medium transition-colors">Menu</a>
                <?php if ($categoryArray): ?>
                    <i class="fas fa-chevron-right mx-3 text-gray-300 text-xs"></i>
                    <a href="<?= BASE_URL ?>/menu/<?= urlencode($categoryArray['slug'] ?? $categoryArray['id']) ?>" class="hover:text-custom-color-2 font-medium transition-colors"><?= htmlspecialchars($categoryArray['name']) ?></a>
                <?php endif; ?>
                <i class="fas fa-chevron-right mx-3 text-gray-300 text-xs"></i>
                <span class="text-gray-700 font-semibold"><?= htmlspecialchars($itemArray['name']) ?></span>
            </nav>

            <!-- Product Details -->
            <div class="bg-white rounded-2xl shadow-xl shadow-gray-200/50 overflow-hidden">
                <div class="grid grid-cols-1 lg:grid-cols-2">
                    <!-- Image -->
                    <div class="relative h-64 sm:h-80 lg:h-auto">
                        <?php if (!empty($itemArray['image_url'])): ?>
                            <img src="<?= htmlspecialchars(BASE_URL . '/public/' . ltrim($itemArray['image_url'], '/')) ?>" 
                                 alt="<?= htmlspecialchars($itemArray['name']) ?>" 
                                 class="w-full h-full object-cover">
                        <?php else: ?>
                            <div class="w-full h-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
                                <i class="fas fa-utensils text-gray-400 text-6xl lg:text-8xl"></i>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($itemArray['is_featured']): ?>
                            <div class="absolute top-4 left-4">
                                <span class="bg-yellow-500 text-white px-4 py-2 rounded-full text-sm font-bold shadow-lg">
                                    <i class="fas fa-star mr-2"></i>Featured
                                </span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($itemArray['original_price']) && $itemArray['original_price'] > $itemArray['price']): ?>
                            <?php $discount = round(($itemArray['original_price'] - $itemArray['price']) / $itemArray['original_price'] * 100); ?>
                            <div class="absolute top-4 right-4">
                                <span class="bg-red-500 text-white px-4 py-2 rounded-full text-sm font-bold shadow-lg">
                                    -<?= $discount ?>% OFF
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Details -->
                    <div class="p-6 sm:p-8 lg:p-10">
                        <div class="flex items-center justify-between mb-4">
                            <?php if ($categoryArray): ?>
                                <a href="<?= BASE_URL ?>/menu/<?= urlencode($categoryArray['slug'] ?? $categoryArray['id']) ?>" 
                                   class="text-custom-color-2 font-semibold hover:underline text-sm bg-green-50 px-4 py-2 rounded-full transition-colors">
                                    <i class="fas fa-tag mr-2"></i><?= htmlspecialchars($categoryArray['name']) ?>
                                </a>
                            <?php endif; ?>
                            
                            <?php if (!empty($itemArray['food_type'])): ?>
                                <?php 
                                $foodTypeClass = '';
                                $foodTypeIcon = '';
                                $foodTypeBg = '';
                                switch($itemArray['food_type']) {
                                    case 'veg':
                                        $foodTypeClass = 'text-green-600';
                                        $foodTypeIcon = 'fas fa-leaf';
                                        $foodTypeBg = 'bg-green-100';
                                        break;
                                    case 'non-veg':
                                        $foodTypeClass = 'text-red-600';
                                        $foodTypeIcon = 'fas fa-drumstick-bite';
                                        $foodTypeBg = 'bg-red-100';
                                        break;
                                    case 'vegan':
                                        $foodTypeClass = 'text-purple-600';
                                        $foodTypeIcon = 'fas fa-seedling';
                                        $foodTypeBg = 'bg-purple-100';
                                        break;
                                    case 'egg':
                                        $foodTypeClass = 'text-yellow-600';
                                        $foodTypeIcon = 'fas fa-egg';
                                        $foodTypeBg = 'bg-yellow-100';
                                        break;
                                }
                                ?>
                                <span class="<?= $foodTypeBg ?> <?= $foodTypeClass ?> px-4 py-2 rounded-full">
                                    <i class="<?= $foodTypeIcon ?>"></i>
                                </span>
                            <?php endif; ?>
                        </div>

                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-gray-900 mb-4">
                            <?= htmlspecialchars($itemArray['name']) ?>
                        </h1>

                        <?php if (!empty($itemArray['description'])): ?>
                            <p class="text-gray-600 text-lg mb-6 leading-relaxed">
                                <?= htmlspecialchars($itemArray['description']) ?>
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($itemArray['preparation_time'])): ?>
                            <div class="flex items-center text-gray-500 mb-6 bg-gray-50 p-4 rounded-xl">
                                <div class="w-12 h-12 bg-gradient-to-br from-custom-color-2 to-custom-color-3 rounded-xl flex items-center justify-center mr-4">
                                    <i class="fas fa-clock text-white"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Preparation Time</p>
                                    <p class="font-semibold text-gray-900"><?= $itemArray['preparation_time'] ?> minutes</p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="flex items-center justify-between mb-8">
                            <div class="flex items-baseline gap-3">
                                <?php if (!empty($itemArray['original_price']) && $itemArray['original_price'] > $itemArray['price']): ?>
                                    <span class="text-gray-400 line-through text-xl">
                                        ₹<?= number_format($itemArray['original_price'], 2) ?>
                                    </span>
                                <?php endif; ?>
                                <span class="text-4xl font-bold text-custom-color-2">
                                    ₹<?= number_format($itemArray['price'], 2) ?>
                                </span>
                            </div>
                        </div>

                        <?php if ($itemArray['is_available']): ?>
                            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-4">
                                <div class="flex items-center border-2 border-gray-200 rounded-xl">
                                    <button onclick="updateDetailsQuantity(-1)" class="px-5 py-4 text-gray-600 hover:bg-gray-50 transition font-bold text-lg">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <input type="number" id="quantity" value="1" min="1" max="10" 
                                           class="w-20 text-center border-0 focus:outline-none focus:ring-0 font-bold text-lg">
                                    <button onclick="updateDetailsQuantity(1)" class="px-5 py-4 text-gray-600 hover:bg-gray-50 transition font-bold text-lg">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                                <button onclick="addToCartDetails(<?= $itemArray['id'] ?>)" 
                                        class="flex-1 bg-gradient-to-r from-custom-color-2 to-custom-color-3 text-white px-8 py-4 rounded-xl hover:shadow-xl hover:shadow-custom-color-2/30 transition-all duration-300 font-bold text-lg flex items-center justify-center gap-3">
                                    <i class="fas fa-cart-plus"></i>
                                    Add to Cart
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="bg-red-50 text-red-700 px-6 py-4 rounded-xl text-center font-semibold">
                                <i class="fas fa-exclamation-circle mr-2"></i>This item is currently unavailable
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Related Items -->
            <?php if (!empty($relatedItems)): ?>
                <div class="mt-10 sm:mt-12">
                    <h2 class="text-xl sm:text-2xl font-bold text-gray-900 mb-6 sm:mb-8 flex items-center">
                        <div class="w-12 h-12 bg-gradient-to-br from-custom-color-2 to-custom-color-3 rounded-xl flex items-center justify-center mr-4">
                            <i class="fas fa-utensils text-white"></i>
                        </div>
                        Related Items
                    </h2>
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
                        <?php foreach ($relatedItems as $related): ?>
                            <?php 
                            $relatedArray = $related->toArray();
                            $relatedSlug = !empty($relatedArray['slug']) ? $relatedArray['slug'] : rawurlencode($relatedArray['name']);
                            ?>
                            <div class="menu-item bg-white rounded-2xl shadow-md shadow-gray-200/50 overflow-hidden hover:shadow-2xl hover:shadow-gray-300/50 transition-all duration-500 cursor-pointer group"
                                 onclick="window.location.href='<?= BASE_URL ?>/menu/<?= $relatedSlug ?>'">
                                <?php if (!empty($relatedArray['image_url'])): ?>
                                    <img src="<?= htmlspecialchars(BASE_URL . '/public/' . ltrim($relatedArray['image_url'], '/')) ?>" 
                                         alt="<?= htmlspecialchars($relatedArray['name']) ?>" 
                                         class="w-full h-36 sm:h-44 object-cover transform group-hover:scale-110 transition-transform duration-700">
                                <?php else: ?>
                                    <div class="w-full h-36 sm:h-44 bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
                                        <i class="fas fa-utensils text-gray-400 text-3xl"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="p-4 sm:p-5">
                                    <h3 class="font-bold text-gray-900 mb-2 group-hover:text-custom-color-2 transition-colors line-clamp-1">
                                        <?= htmlspecialchars($relatedArray['name']) ?>
                                    </h3>
                                    <p class="text-custom-color-2 font-bold text-lg">
                                        ₹<?= number_format($relatedArray['price'], 2) ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include_once __DIR__ . '/../layout/footer.php'; ?>
