<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
$categories = [];
$menuItems = [];
$selectedCategory = isset($_GET['category']) ? $_GET['category'] : 0;

$databaseError = false;
try {
    $db = new Database();
    
    // Get categories with subcategories
    $categorySql = "SELECT * FROM menu_categories WHERE is_active = 1 ORDER BY sort_order";
    $categoryStmt = $db->prepare($categorySql);
    $categoryStmt->execute();
    $allCategories = $categoryStmt->fetchAll();
    
    // Organize categories into parent and subcategories
    $categories = [];
    $subcategories = [];
    
    foreach ($allCategories as $category) {
        if ($category['parent_id'] == null || $category['parent_id'] == 0) {
            $categories[] = $category;
        } else {
            $subcategories[$category['parent_id']][] = $category;
        }
    }
    
    // Get menu items
    if ($selectedCategory !== 0 && $selectedCategory !== 'snake') {
        $itemSql = "SELECT mi.*, mc.name as category_name, parent.name as parent_category_name
                   FROM menu_items mi 
                   JOIN menu_categories mc ON mi.category_id = mc.id 
                   LEFT JOIN menu_categories parent ON mc.parent_id = parent.id
                   WHERE mi.category_id = :category_id AND mi.is_available = 1 
                   ORDER BY mi.sort_order, mi.name";
        $itemStmt = $db->prepare($itemSql);
        $itemStmt->bindParam(':category_id', $selectedCategory);
    } else if ($selectedCategory === 'snake') {
        // Snake category - could be a special category or you can filter items by some criteria
        $itemSql = "SELECT mi.*, mc.name as category_name, parent.name as parent_category_name
                   FROM menu_items mi 
                   JOIN menu_categories mc ON mi.category_id = mc.id 
                   LEFT JOIN menu_categories parent ON mc.parent_id = parent.id
                   WHERE mi.is_available = 1 AND (mi.name LIKE '%snake%' OR mi.description LIKE '%snake%')
                   ORDER BY mi.sort_order, mi.name";
        $itemStmt = $db->prepare($itemSql);
    } else {
        $itemSql = "SELECT mi.*, mc.name as category_name, parent.name as parent_category_name
                   FROM menu_items mi 
                   JOIN menu_categories mc ON mi.category_id = mc.id 
                   LEFT JOIN menu_categories parent ON mc.parent_id = parent.id
                   WHERE mi.is_available = 1 
                   ORDER BY parent.sort_order, mc.sort_order, mi.sort_order, mi.name";
        $itemStmt = $db->prepare($itemSql);
    }
    $itemStmt->execute();
    $menuItems = $itemStmt->fetchAll();
    
} catch (Exception $e) {
    $databaseError = true;
    error_log("Database error: " . $e->getMessage());
    
    // Provide sample data when database is not available
    $categories = [
        ['id' => 1, 'name' => 'Appetizers', 'parent_id' => null],
        ['id' => 2, 'name' => 'Main Course', 'parent_id' => null],
        ['id' => 3, 'name' => 'Desserts', 'parent_id' => null]
    ];
    
    $menuItems = [
        [
            'id' => 1,
            'name' => 'Pizza Margherita',
            'description' => 'Fresh tomatoes, mozzarella cheese, and basil on a crispy crust',
            'price' => 12.99,
            'original_price' => null,
            'image_url' => null,
            'category_name' => 'Main Course',
            'parent_category_name' => null,
            'food_type' => 'veg',
            'is_featured' => true,
            'preparation_time' => 20
        ],
        [
            'id' => 2,
            'name' => 'Grilled Chicken Burger',
            'description' => 'Juicy grilled chicken patty with lettuce, tomato, and our special sauce',
            'price' => 8.99,
            'original_price' => 10.99,
            'image_url' => null,
            'category_name' => 'Main Course',
            'parent_category_name' => null,
            'food_type' => 'non-veg',
            'is_featured' => false,
            'preparation_time' => 15
        ],
        [
            'id' => 3,
            'name' => 'Caesar Salad',
            'description' => 'Crisp romaine lettuce, parmesan cheese, croutons, and Caesar dressing',
            'price' => 7.99,
            'original_price' => null,
            'image_url' => null,
            'category_name' => 'Appetizers',
            'parent_category_name' => null,
            'food_type' => 'veg',
            'is_featured' => false,
            'preparation_time' => 10
        ]
    ];
}

?>


<!-- header -->
<?php include('layout/header.php');?>
    <!-- Hero Section -->
    <section class="hero-gradient text-white py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h1 class="text-4xl md:text-5xl font-bold mb-4">
                    Our Delicious Menu
                </h1>
                <p class="text-xl text-gray-100">
                    Explore our wide selection of mouth-watering dishes
                </p>
            </div>
        </div>
    </section>

    <!-- Database Error Notice -->
    <?php if ($databaseError): ?>
    <section class="bg-red-50 border-l-4 border-red-500 p-4 mx-4 mt-4">
        <div class="flex">
            <div class="flex-shrink-0">
                <i class="fas fa-exclamation-triangle text-red-500 text-xl"></i>
            </div>
            <div class="ml-3">
                <h3 class="text-sm font-medium text-red-800">Database Connection Issue</h3>
                <div class="mt-2 text-sm text-red-700">
                    <p>We're having trouble connecting to our database. Please start the MySQL service in XAMPP and refresh this page.</p>
                    <p class="mt-1">Showing sample menu items below for demonstration.</p>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Main Content Area with Categories and Menu Items -->
    <section class="py-8 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row gap-8">
                <!-- Categories Sidebar -->
                <aside class="lg:w-1/4">
                <div class="bg-white rounded-lg shadow-md p-6 sticky top-24">
                    <h3 class="text-xl font-bold text-gray-900 mb-4">Categories</h3>
                    <div class="space-y-2">
                        <a href="menu.php" class="<?= $selectedCategory == 0 ? 'bg-orange-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-orange-100' ?> block px-4 py-3 rounded-lg font-semibold transition duration-300">
                            <i class="fas fa-th-large mr-2"></i> All Items
                        </a>
                        <a href="menu.php?category=snake" 
                           class="<?= $selectedCategory == 'snake' ? 'bg-orange-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-orange-100' ?> block px-4 py-3 rounded-lg font-semibold transition duration-300">
                            🐍 Snake
                        </a>
                        
                        <?php foreach ($categories as $category): ?>
                            <a href="menu.php?category=<?= $category['id'] ?>" 
                               class="<?= $selectedCategory == $category['id'] ? 'bg-orange-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-orange-100' ?> block px-4 py-3 rounded-lg font-semibold transition duration-300">
                                <i class="fas fa-folder mr-2"></i> <?= htmlspecialchars($category['name']) ?>
                            </a>
                            
                            <!-- Subcategories -->
                            <?php if (isset($subcategories[$category['id']]) && !empty($subcategories[$category['id']])): ?>
                                <div class="ml-4 mt-2 space-y-1">
                                    <?php foreach ($subcategories[$category['id']] as $subcategory): ?>
                                        <a href="menu.php?category=<?= $subcategory['id'] ?>" 
                                           class="<?= $selectedCategory == $subcategory['id'] ? 'bg-orange-100 text-orange-700 border-l-4 border-orange-600' : 'text-gray-600 hover:text-orange-600 hover:bg-gray-50' ?> block px-4 py-2 rounded text-sm transition duration-300">
                                            <i class="fas fa-angle-right mr-2 text-xs"></i> <?= htmlspecialchars($subcategory['name']) ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
                </aside>

                <!-- Menu Items Section -->
                <main class="lg:w-3/4">
                    <?php if (empty($menuItems)): ?>
                        <div class="text-center py-12 bg-white rounded-lg shadow-md">
                            <i class="fas fa-utensils text-gray-300 text-6xl mb-4"></i>
                            <h3 class="text-xl font-semibold text-gray-600 mb-2">No menu items available</h3>
                            <p class="text-gray-500">Please check back later for our delicious offerings</p>
                        </div>
                    <?php else: ?>
                        <?php
                        $currentCategory = '';
                        $currentParentCategory = '';
                        foreach ($menuItems as $item):
                            $categoryDisplay = $item['parent_category_name'] ? $item['parent_category_name'] . ' - ' . $item['category_name'] : $item['category_name'];
                            
                            if ($selectedCategory == 0 && $currentCategory != $item['category_name']):
                                if ($currentCategory != ''): ?>
                                    </div>
                                <?php endif; ?>
                                <?php $currentCategory = $item['category_name']; ?>
                                <div class="mb-8">
                                    <?php if ($item['parent_category_name']): ?>
                                        <h3 class="text-lg font-semibold text-gray-600 mb-2"><?= htmlspecialchars($item['parent_category_name']) ?></h3>
                                    <?php endif; ?>
                                    <h2 class="text-2xl font-bold text-gray-900 mb-6"><?= htmlspecialchars($item['category_name']) ?></h2>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <?php endif; ?>
                            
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
                        
                        <?php if ($selectedCategory == 0 && $currentCategory != ''): ?>
                            </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </main>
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
                        <li><a href="../about.php" class="text-gray-400 hover:text-white">About Us</a></li>
                        <li><a href="menu.php" class="text-gray-400 hover:text-white">Menu</a></li>
                        <li><a href="../offers.php" class="text-gray-400 hover:text-white">Offers</a></li>
                        <li><a href="../contact.php" class="text-gray-400 hover:text-white">Contact</a></li>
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
        // Load cart count on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateCartCount();
        });

        function updateCartCount() {
            fetch('../api/get_cart_count.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const cartCountElement = document.getElementById('cart-count');
                        if (cartCountElement) {
                            cartCountElement.textContent = data.count;
                            cartCountElement.style.display = data.count > 0 ? 'flex' : 'none';
                        }
                    }
                })
                .catch(error => {
                    console.error('Error updating cart count:', error);
                });
        }

        function addToCart(itemId) {
            <?php if (!$auth->isLoggedIn()): ?>
                window.location.href = 'login.php';
                return;
            <?php endif; ?>
            
            const button = event.target.closest('button');
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
            button.disabled = true;
            
            fetch('../api/add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    item_id: itemId,
                    quantity: 1
                })
            })
            .then(response => {
                console.log('Response status:', response.status);
                console.log('Response headers:', response.headers);
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('Response data:', data);
                
                if (data.success) {
                    // Show success message with cart icon
                    showNotification('Item added to cart! Taking you to cart...', 'success', 2500);
                    // Update cart count immediately
                    updateCartCount();
                    
                    // Brief delay then redirect to cart page
                    setTimeout(() => {
                        window.location.href = 'cart.php';
                    }, 2000);
                } else {
                    // Show specific error message from server
                    const errorMsg = data.message || 'Failed to add item to cart';
                    showNotification(errorMsg, 'error', 5000); // Longer display for errors
                    console.error('Server error:', errorMsg);
                }
            })
            .catch(error => {
                console.error('Network/JS Error:', error);
                let errorMsg = 'Network error. Please check your connection.';
                
                // More specific error messages
                if (error.message.includes('Failed to fetch')) {
                    errorMsg = 'Network error. Please check your internet connection.';
                } else if (error.message.includes('JSON')) {
                    errorMsg = 'Server response error. Please try again.';
                } else {
                    errorMsg = `Error: ${error.message}`;
                }
                
                showNotification(errorMsg, 'error', 5000);
            })
            .finally(() => {
                // Restore button
                button.innerHTML = originalText;
                button.disabled = false;
            });
        }

        function showNotification(message, type, duration = 4000) {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `fixed top-20 right-4 px-6 py-3 rounded-lg shadow-lg z-50 transform transition-all duration-300 ${
                type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
            }`;
            notification.innerHTML = `
                <div class="flex items-center">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} mr-2"></i>
                    <span>${message}</span>
                    ${message.includes('Redirecting') ? '<i class="fas fa-shopping-cart ml-2"></i>' : ''}
                </div>
            `;
            
            document.body.appendChild(notification);
            
            // Animate in
            setTimeout(() => {
                notification.style.transform = 'translateX(0)';
            }, 10);
            
            // Remove after specified duration (shorter for redirects)
            setTimeout(() => {
                notification.style.transform = 'translateX(400px)';
                setTimeout(() => {
                    if (notification.parentNode) {
                        document.body.removeChild(notification);
                    }
                }, 300);
            }, duration);
        }
    </script>
</body>
</html>