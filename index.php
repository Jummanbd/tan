<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Menu - Delicious Food</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .scrollbar-hide::-webkit-scrollbar {
            display: none;
        }
        .scrollbar-hide {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-white shadow-md sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <i class="fas fa-utensils text-orange-600 text-2xl mr-3"></i>
                    <h1 class="text-2xl font-bold text-gray-900">Delicious Restaurant</h1>
                </div>
                
                <div class="flex items-center space-x-4">
                    <a href="pages/cart.php" id="cartButton" class="relative bg-orange-600 text-white px-4 py-2 rounded-lg hover:bg-orange-700 transition">
                        <i class="fas fa-shopping-cart mr-2"></i>
                        Cart
                        <span id="cartCount" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs">0</span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Categories Navigation -->
    <nav class="bg-orange-50 border-b sticky top-16 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex space-x-1 py-3 overflow-x-auto scrollbar-hide" id="categoryNav">
                <!-- Categories will be loaded here -->
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Featured Section -->
        <section class="mb-12">
            <div class="bg-gradient-to-r from-orange-500 to-red-600 rounded-2xl p-8 text-white">
                <h2 class="text-3xl font-bold mb-4">Today's Special</h2>
                <p class="text-lg mb-6">Discover our handpicked selection of delicious dishes</p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6" id="featuredItems">
                    <!-- Featured items will be loaded here -->
                </div>
            </div>
        </section>

        <!-- Menu Sections -->
        <div id="menuSections">
            <!-- Menu categories will be loaded here -->
        </div>
    </main>



    <!-- Toast Notification -->
    <div id="toast" class="fixed bottom-4 right-4 bg-green-600 text-white px-6 py-3 rounded-lg shadow-lg transform translate-y-full transition-transform duration-300 z-50">
        <div class="flex items-center">
            <i class="fas fa-check-circle mr-2"></i>
            <span id="toastMessage">Item added to cart!</span>
        </div>
    </div>

    <script>
        let cart = [];
        let categories = [];
        let menuItems = [];
        let currentCategory = null;

        // Load menu data
        async function loadMenuData() {
            try {
                const response = await fetch('api_menu.php');
                const data = await response.json();
                categories = data.categories;
                menuItems = data.menuItems;
                
                renderCategories();
                renderMenuSections();
                renderFeaturedItems();
            } catch (error) {
                console.error('Error loading menu data:', error);
            }
        }

        // Render category navigation
        function renderCategories() {
            const categoryNav = document.getElementById('categoryNav');
            categoryNav.innerHTML = `
                <button onclick="filterByCategory(null)" class="px-4 py-2 rounded-lg text-sm font-medium transition ${currentCategory === null ? 'bg-orange-600 text-white' : 'bg-white text-gray-700 hover:bg-orange-100'}">
                    All Items
                </button>
                ${categories.map(cat => `
                    <button onclick="filterByCategory(${cat.id})" class="px-4 py-2 rounded-lg text-sm font-medium transition whitespace-nowrap ${currentCategory === cat.id ? 'bg-orange-600 text-white' : 'bg-white text-gray-700 hover:bg-orange-100'}">
                        ${cat.name}
                    </button>
                `).join('')}
            `;
        }

        // Render menu sections
        function renderMenuSections() {
            const menuSections = document.getElementById('menuSections');
            const filteredItems = currentCategory 
                ? menuItems.filter(item => item.category_id === currentCategory)
                : menuItems;

            // Group items by category
            const itemsByCategory = {};
            filteredItems.forEach(item => {
                if (!itemsByCategory[item.category_id]) {
                    itemsByCategory[item.category_id] = {
                        category: categories.find(cat => cat.id === item.category_id),
                        items: []
                    };
                }
                itemsByCategory[item.category_id].items.push(item);
            });

            menuSections.innerHTML = Object.values(itemsByCategory).map(section => `
                <section class="mb-12">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6 flex items-center">
                        <i class="fas fa-utensils text-orange-600 mr-3"></i>
                        ${section.category.name}
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        ${section.items.map(item => renderMenuItem(item)).join('')}
                    </div>
                </section>
            `).join('');
        }

        // Render individual menu item
        function renderMenuItem(item) {
            const discountedPrice = item.discount_percentage > 0 
                ? item.price * (1 - item.discount_percentage / 100) 
                : item.price;

            return `
                <div class="bg-white rounded-lg shadow-md hover:shadow-lg transition-shadow duration-300 overflow-hidden">
                    <div class="relative">
                        ${item.image_url ? `
                            <img src="${item.image_url}" alt="${item.name}" class="w-full h-48 object-cover">
                        ` : `
                            <div class="w-full h-48 bg-gray-200 flex items-center justify-center">
                                <i class="fas fa-image text-gray-400 text-3xl"></i>
                            </div>
                        `}
                        ${item.is_veg ? `
                            <span class="absolute top-2 left-2 bg-green-500 text-white px-2 py-1 rounded-full text-xs font-semibold">
                                <i class="fas fa-leaf mr-1"></i>Veg
                            </span>
                        ` : `
                            <span class="absolute top-2 left-2 bg-red-500 text-white px-2 py-1 rounded-full text-xs font-semibold">
                                <i class="fas fa-drumstick-bite mr-1"></i>Non-Veg
                            </span>
                        `}
                        ${item.discount_percentage > 0 ? `
                            <span class="absolute top-2 right-2 bg-red-500 text-white px-2 py-1 rounded-full text-xs font-semibold">
                                -${item.discount_percentage}%
                            </span>
                        ` : ''}
                    </div>
                    
                    <div class="p-4">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">${item.name}</h3>
                        ${item.description ? `<p class="text-gray-600 text-sm mb-3">${item.description}</p>` : ''}
                        ${item.ingredients ? `
                            <p class="text-xs text-gray-500 mb-3">
                                <i class="fas fa-pepper-hot mr-1"></i>${item.ingredients}
                            </p>
                        ` : ''}
                        
                        <div class="flex items-center justify-between mb-3">
                            <div>
                                ${item.discount_percentage > 0 ? `
                                    <span class="text-gray-500 line-through text-sm">₹${item.price.toFixed(2)}</span>
                                    <span class="text-xl font-bold text-orange-600 ml-2">₹${discountedPrice.toFixed(2)}</span>
                                ` : `
                                    <span class="text-xl font-bold text-gray-900">₹${item.price.toFixed(2)}</span>
                                `}
                            </div>
                            ${getStockStatusBadge(item.stock_status)}
                        </div>
                        
                        <button 
                            onclick="addToCart(${item.id})" 
                            class="w-full bg-orange-600 text-white py-2 rounded-lg hover:bg-orange-700 transition flex items-center justify-center ${!item.availability || item.stock_status === 'out_of_stock' ? 'opacity-50 cursor-not-allowed' : ''}"
                            ${!item.availability || item.stock_status === 'out_of_stock' ? 'disabled' : ''}
                        >
                            <i class="fas fa-plus-circle mr-2"></i>
                            ${!item.availability || item.stock_status === 'out_of_stock' ? 'Unavailable' : 'Add to Cart'}
                        </button>
                    </div>
                </div>
            `;
        }

        // Render featured items
        function renderFeaturedItems() {
            const featuredContainer = document.getElementById('featuredItems');
            const featuredItems = menuItems
                .filter(item => item.availability && item.stock_status !== 'out_of_stock')
                .slice(0, 3);

            featuredContainer.innerHTML = featuredItems.map(item => {
                const discountedPrice = item.discount_percentage > 0 
                    ? item.price * (1 - item.discount_percentage / 100) 
                    : item.price;

                return `
                    <div class="bg-white bg-opacity-20 rounded-lg p-4 backdrop-blur-sm">
                        ${item.image_url ? `
                            <img src="${item.image_url}" alt="${item.name}" class="w-full h-32 object-cover rounded-lg mb-3">
                        ` : ''}
                        <h4 class="font-semibold text-lg mb-2">${item.name}</h4>
                        <p class="text-sm mb-3 opacity-90">${item.description || 'Delicious item'}</p>
                        <div class="flex items-center justify-between">
                            <span class="text-xl font-bold">₹${discountedPrice.toFixed(2)}</span>
                            <button onclick="addToCart(${item.id})" class="bg-white text-orange-600 px-3 py-1 rounded-full text-sm font-semibold hover:bg-opacity-90 transition">
                                Order Now
                            </button>
                        </div>
                    </div>
                `;
            }).join('');
        }

        // Get stock status badge
        function getStockStatusBadge(status) {
            switch (status) {
                case 'limited':
                    return '<span class="px-2 py-1 bg-yellow-100 text-yellow-800 text-xs rounded-full">Limited</span>';
                case 'out_of_stock':
                    return '<span class="px-2 py-1 bg-red-100 text-red-800 text-xs rounded-full">Out of Stock</span>';
                default:
                    return '<span class="px-2 py-1 bg-green-100 text-green-800 text-xs rounded-full">Available</span>';
            }
        }

        // Filter by category
        function filterByCategory(categoryId) {
            currentCategory = categoryId;
            renderCategories();
            renderMenuSections();
        }

        // Add item to cart
        async function addToCart(itemId) {
            const item = menuItems.find(i => i.id === itemId);
            if (!item || !item.availability || item.stock_status === 'out_of_stock') return;

            try {
                const response = await fetch('api/add_to_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        item_id: itemId,
                        quantity: 1
                    })
                });

                const result = await response.json();
                
                if (result.success) {
                    // Update local cart display
                    const existingItem = cart.find(cartItem => cartItem.id === itemId);
                    if (existingItem) {
                        existingItem.quantity++;
                    } else {
                        cart.push({ ...item, quantity: 1 });
                    }
                    updateCart();
                    showToast(`${item.name} added to cart!`);
                } else {
                    showToast(result.message || 'Failed to add item to cart', 'error');
                }
            } catch (error) {
                console.error('Error adding to cart:', error);
                showToast('Failed to add item to cart', 'error');
            }
        }

        // Show toast notification
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            const toastMessage = document.getElementById('toastMessage');
            
            toastMessage.textContent = message;
            
            // Update toast background based on type
            if (type === 'error') {
                toast.className = toast.className.replace('bg-green-600', 'bg-red-600');
            } else {
                toast.className = toast.className.replace('bg-red-600', 'bg-green-600');
            }
            
            toast.classList.remove('translate-y-full');
            
            setTimeout(() => {
                toast.classList.add('translate-y-full');
            }, 3000);
        }

        // Update cart display
        async function updateCart() {
            const cartCount = document.getElementById('cartCount');
            
            // Fetch cart count from backend
            try {
                const response = await fetch('api/get_cart_count.php');
                const result = await response.json();
                
                if (result.success) {
                    cartCount.textContent = result.count;
                }
            } catch (error) {
                console.error('Error fetching cart count:', error);
            }
        }

        // Update item quantity
        function updateQuantity(itemId, change) {
            const item = cart.find(cartItem => cartItem.id === itemId);
            if (item) {
                item.quantity += change;
                if (item.quantity <= 0) {
                    removeFromCart(itemId);
                } else {
                    updateCart();
                }
            }
        }

        // Toggle cart sidebar
        function toggleCart() {
            const sidebar = document.getElementById('cartSidebar');
            const overlay = document.getElementById('cartOverlay');
            
            sidebar.classList.toggle('translate-x-full');
            overlay.classList.toggle('hidden');
        }

        // Show toast notification
        function showToast(message) {
            const toast = document.getElementById('toast');
            const toastMessage = document.getElementById('toastMessage');
            
            toastMessage.textContent = message;
            toast.classList.remove('translate-y-full');
            
            setTimeout(() => {
                toast.classList.add('translate-y-full');
            }, 3000);
        }

        // Initialize menu when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadMenuData();
            updateCart();
        });
    </script>
</body>
</html>