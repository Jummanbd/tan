<?php
// Include header
require_once __DIR__ . '/../layout/header.php';
?>

<!-- Gallery Page Content -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    
    <!-- Page Header -->
    <div class="text-center mb-16">
        <h1 class="text-4xl md:text-5xl font-bold text-gray-900 mb-6">Our Gallery</h1>
        <p class="text-xl text-gray-600 max-w-3xl mx-auto">
            Take a visual tour of our restaurant, delicious dishes, and memorable moments
        </p>
    </div>

    <!-- Gallery Categories -->
    <section class="mb-12">
        <div class="flex flex-wrap justify-center gap-4">
            <button onclick="filterGallery('all')" class="gallery-filter active bg-orange-600 text-white px-6 py-2 rounded-full font-semibold transition duration-300">
                All Photos
            </button>
            <button onclick="filterGallery('food')" class="gallery-filter bg-gray-200 text-gray-700 px-6 py-2 rounded-full font-semibold hover:bg-gray-300 transition duration-300">
                Food & Dishes
            </button>
            <button onclick="filterGallery('interior')" class="gallery-filter bg-gray-200 text-gray-700 px-6 py-2 rounded-full font-semibold hover:bg-gray-300 transition duration-300">
                Restaurant Interior
            </button>
            <button onclick="filterGallery('events')" class="gallery-filter bg-gray-200 text-gray-700 px-6 py-2 rounded-full font-semibold hover:bg-gray-300 transition duration-300">
                Events & Moments
            </button>
            <button onclick="filterGallery('team')" class="gallery-filter bg-gray-200 text-gray-700 px-6 py-2 rounded-full font-semibold hover:bg-gray-300 transition duration-300">
                Our Team
            </button>
        </div>
    </section>

    <!-- Gallery Grid -->
    <section class="mb-16">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6" id="gallery-grid">
            
            <!-- Featured Dish 1 -->
            <div class="gallery-item food relative group cursor-pointer overflow-hidden rounded-lg shadow-lg hover:shadow-xl transition duration-300" onclick="openLightbox(0)">
                <img src="https://images.unsplash.com/photo-1565299624946-b28f40a0ca39?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=800&q=80" 
                     alt="Grilled Salmon" 
                     class="w-full h-64 object-cover transition duration-300 group-hover:scale-110">
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent opacity-0 group-hover:opacity-100 transition duration-300">
                    <div class="absolute bottom-4 left-4 text-white">
                        <h3 class="text-lg font-semibold">Grilled Salmon</h3>
                        <p class="text-sm text-gray-200">Signature Dish</p>
                    </div>
                </div>
            </div>

            <!-- Restaurant Interior 1 -->
            <div class="gallery-item interior relative group cursor-pointer overflow-hidden rounded-lg shadow-lg hover:shadow-xl transition duration-300" onclick="openLightbox(1)">
                <img src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=800&q=80" 
                     alt="Dining Area" 
                     class="w-full h-64 object-cover transition duration-300 group-hover:scale-110">
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent opacity-0 group-hover:opacity-100 transition duration-300">
                    <div class="absolute bottom-4 left-4 text-white">
                        <h3 class="text-lg font-semibold">Main Dining Area</h3>
                        <p class="text-sm text-gray-200">Elegant Ambiance</p>
                    </div>
                </div>
            </div>

            <!-- Food Dish 2 -->
            <div class="gallery-item food relative group cursor-pointer overflow-hidden rounded-lg shadow-lg hover:shadow-xl transition duration-300" onclick="openLightbox(2)">
                <img src="https://images.unsplash.com/photo-1567620905732-2d1ec7ab7445?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=800&q=80" 
                     alt="Pasta Dish" 
                     class="w-full h-64 object-cover transition duration-300 group-hover:scale-110">
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent opacity-0 group-hover:opacity-100 transition duration-300">
                    <div class="absolute bottom-4 left-4 text-white">
                        <h3 class="text-lg font-semibold">Truffle Pasta</h3>
                        <p class="text-sm text-gray-200">Chef's Special</p>
                    </div>
                </div>
            </div>

            <!-- Event 1 -->
            <div class="gallery-item events relative group cursor-pointer overflow-hidden rounded-lg shadow-lg hover:shadow-xl transition duration-300" onclick="openLightbox(3)">
                <img src="https://images.unsplash.com/photo-1511795409834-ef04bbd61622?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=800&q=80" 
                     alt="Birthday Celebration" 
                     class="w-full h-64 object-cover transition duration-300 group-hover:scale-110">
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent opacity-0 group-hover:opacity-100 transition duration-300">
                    <div class="absolute bottom-4 left-4 text-white">
                        <h3 class="text-lg font-semibold">Birthday Celebration</h3>
                        <p class="text-sm text-gray-200">Special Moments</p>
                    </div>
                </div>
            </div>

            <!-- Team 1 -->
            <div class="gallery-item team relative group cursor-pointer overflow-hidden rounded-lg shadow-lg hover:shadow-xl transition duration-300" onclick="openLightbox(4)">
                <img src="https://images.unsplash.com/photo-1556910103-1c02745aae4d?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=800&q=80" 
                     alt="Chef at Work" 
                     class="w-full h-64 object-cover transition duration-300 group-hover:scale-110">
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent opacity-0 group-hover:opacity-100 transition duration-300">
                    <div class="absolute bottom-4 left-4 text-white">
                        <h3 class="text-lg font-semibold">Chef in Action</h3>
                        <p class="text-sm text-gray-200">Kitchen Excellence</p>
                    </div>
                </div>
            </div>

            <!-- Food Dish 3 -->
            <div class="gallery-item food relative group cursor-pointer overflow-hidden rounded-lg shadow-lg hover:shadow-xl transition duration-300" onclick="openLightbox(5)">
                <img src="https://images.unsplash.com/photo-1473093295043-cdd812d1e565?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=800&q=80" 
                     alt="Steak Dinner" 
                     class="w-full h-64 object-cover transition duration-300 group-hover:scale-110">
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent opacity-0 group-hover:opacity-100 transition duration-300">
                    <div class="absolute bottom-4 left-4 text-white">
                        <h3 class="text-lg font-semibold">Prime Rib Steak</h3>
                        <p class="text-sm text-gray-200">Premium Cut</p>
                    </div>
                </div>
            </div>

            <!-- Interior 2 -->
            <div class="gallery-item interior relative group cursor-pointer overflow-hidden rounded-lg shadow-lg hover:shadow-xl transition duration-300" onclick="openLightbox(6)">
                <img src="https://images.unsplash.com/photo-1554118811-1e0d58224f24?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=800&q=80" 
                     alt="Bar Area" 
                     class="w-full h-64 object-cover transition duration-300 group-hover:scale-110">
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent opacity-0 group-hover:opacity-100 transition duration-300">
                    <div class="absolute bottom-4 left-4 text-white">
                        <h3 class="text-lg font-semibold">Bar & Lounge</h3>
                        <p class="text-sm text-gray-200">Relaxing Atmosphere</p>
                    </div>
                </div>
            </div>

            <!-- Food Dish 4 -->
            <div class="gallery-item food relative group cursor-pointer overflow-hidden rounded-lg shadow-lg hover:shadow-xl transition duration-300" onclick="openLightbox(7)">
                <img src="https://images.unsplash.com/photo-1551183053-bf91a1d81141?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=800&q=80" 
                     alt="Sushi Platter" 
                     class="w-full h-64 object-cover transition duration-300 group-hover:scale-110">
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent opacity-0 group-hover:opacity-100 transition duration-300">
                    <div class="absolute bottom-4 left-4 text-white">
                        <h3 class="text-lg font-semibold">Sushi Platter</h3>
                        <p class="text-sm text-gray-200">Fresh & Delicious</p>
                    </div>
                </div>
            </div>

            <!-- Event 2 -->
            <div class="gallery-item events relative group cursor-pointer overflow-hidden rounded-lg shadow-lg hover:shadow-xl transition duration-300" onclick="openLightbox(8)">
                <img src="https://images.unsplash.com/photo-1469447834689-7e81bf1cd41a?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=800&q=80" 
                     alt="Live Music Night" 
                     class="w-full h-64 object-cover transition duration-300 group-hover:scale-110">
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent opacity-0 group-hover:opacity-100 transition duration-300">
                    <div class="absolute bottom-4 left-4 text-white">
                        <h3 class="text-lg font-semibold">Live Music Night</h3>
                        <p class="text-sm text-gray-200">Entertainment</p>
                    </div>
                </div>
            </div>

            <!-- Interior 3 -->
            <div class="gallery-item interior relative group cursor-pointer overflow-hidden rounded-lg shadow-lg hover:shadow-xl transition duration-300" onclick="openLightbox(9)">
                <img src="https://images.unsplash.com/photo-1522383225653-ed111181a951?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=800&q=80" 
                     alt="Private Dining" 
                     class="w-full h-64 object-cover transition duration-300 group-hover:scale-110">
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent opacity-0 group-hover:opacity-100 transition duration-300">
                    <div class="absolute bottom-4 left-4 text-white">
                        <h3 class="text-lg font-semibold">Private Dining</h3>
                        <p class="text-sm text-gray-200">Exclusive Events</p>
                    </div>
                </div>
            </div>

            <!-- Food Dish 5 -->
            <div class="gallery-item food relative group cursor-pointer overflow-hidden rounded-lg shadow-lg hover:shadow-xl transition duration-300" onclick="openLightbox(10)">
                <img src="https://images.unsplash.com/photo-1571091718767-18b5b1457add?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=800&q=80" 
                     alt="Burger Platter" 
                     class="w-full h-64 object-cover transition duration-300 group-hover:scale-110">
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent opacity-0 group-hover:opacity-100 transition duration-300">
                    <div class="absolute bottom-4 left-4 text-white">
                        <h3 class="text-lg font-semibold">Gourmet Burger</h3>
                        <p class="text-sm text-gray-200">Causal Dining</p>
                    </div>
                </div>
            </div>

            <!-- Team 2 -->
            <div class="gallery-item team relative group cursor-pointer overflow-hidden rounded-lg shadow-lg hover:shadow-xl transition duration-300" onclick="openLightbox(11)">
                <img src="https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=800&q=80" 
                     alt="Bartender" 
                     class="w-full h-64 object-cover transition duration-300 group-hover:scale-110">
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent opacity-0 group-hover:opacity-100 transition duration-300">
                    <div class="absolute bottom-4 left-4 text-white">
                        <h3 class="text-lg font-semibold">Mixology Expert</h3>
                        <p class="text-sm text-gray-200">Craft Cocktails</p>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- Instagram Feed Section -->
    <section class="mb-16">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-bold text-gray-900 mb-4">Follow Us on Instagram</h2>
            <p class="text-gray-600 max-w-2xl mx-auto">
                Tag us @restaurant in your photos and use #RestaurantMoments for a chance to be featured!
            </p>
        </div>
        
        <div class="bg-gradient-to-r from-purple-600 to-pink-600 text-white rounded-lg p-12 text-center">
            <div class="max-w-4xl mx-auto">
                <i class="fab fa-instagram text-6xl mb-6"></i>
                <h3 class="text-2xl font-bold mb-4">@restaurant</h3>
                <p class="text-lg mb-8">Join our community of food lovers and stay updated with our latest offerings</p>
                <button class="bg-white text-purple-600 px-8 py-3 rounded-lg font-semibold hover:bg-gray-100 transition duration-300">
                    <i class="fab fa-instagram mr-2"></i> Follow Us
                </button>
            </div>
        </div>
    </section>

    <!-- Upload Your Photos -->
    <section class="mb-16">
        <div class="bg-gray-50 rounded-lg p-8">
            <div class="text-center mb-8">
                <h3 class="text-2xl font-bold mb-4">Share Your Experience</h3>
                <p class="text-gray-600 max-w-2xl mx-auto">
                    Dined with us? Share your photos and memories! We love seeing our dishes through your eyes.
                </p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="text-center">
                    <div class="bg-white rounded-lg p-6 shadow-md">
                        <i class="fas fa-camera text-orange-600 text-3xl mb-4"></i>
                        <h4 class="font-semibold mb-2">Take Photos</h4>
                        <p class="text-gray-600 text-sm">Capture your favorite dishes and moments</p>
                    </div>
                </div>
                
                <div class="text-center">
                    <div class="bg-white rounded-lg p-6 shadow-md">
                        <i class="fas fa-hashtag text-orange-600 text-3xl mb-4"></i>
                        <h4 class="font-semibold mb-2">Tag Us</h4>
                        <p class="text-gray-600 text-sm">Use #RestaurantMoments and tag @restaurant</p>
                    </div>
                </div>
                
                <div class="text-center">
                    <div class="bg-white rounded-lg p-6 shadow-md">
                        <i class="fas fa-star text-orange-600 text-3xl mb-4"></i>
                        <h4 class="font-semibold mb-2">Get Featured</h4>
                        <p class="text-gray-600 text-sm">Best photos get featured in our gallery</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Call to Action -->
    <section class="text-center">
        <div class="bg-gray-800 text-white rounded-lg p-12">
            <h2 class="text-3xl font-bold mb-4">Visit Us Today!</h2>
            <p class="text-gray-300 mb-8 max-w-2xl mx-auto">
                Experience the ambiance and taste that make our restaurant special. 
                Create your own memorable moments with us.
            </p>
            <div class="flex justify-center space-x-4">
                <a href="menu.php" class="bg-orange-600 text-white px-8 py-3 rounded-lg font-semibold hover:bg-orange-700 transition duration-300">
                    View Menu
                </a>
                <a href="reservation.php" class="bg-white text-gray-800 px-8 py-3 rounded-lg font-semibold hover:bg-gray-100 transition duration-300">
                    Reserve Table
                </a>
            </div>
        </div>
    </section>
</div>

<!-- Lightbox Modal -->
<div id="lightbox-modal" class="fixed inset-0 bg-black bg-opacity-90 z-50 hidden flex items-center justify-center">
    <div class="relative max-w-6xl mx-auto p-4">
        <button onclick="closeLightbox()" class="absolute top-4 right-4 text-white text-4xl hover:text-gray-300 transition duration-300">
            <i class="fas fa-times"></i>
        </button>
        <img id="lightbox-image" src="" alt="" class="max-w-full max-h-screen rounded-lg">
        <div class="absolute bottom-8 left-1/2 transform -translate-x-1/2 text-white text-center">
            <h3 id="lightbox-title" class="text-2xl font-bold mb-2"></h3>
            <p id="lightbox-description" class="text-gray-300"></p>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="bg-gray-800 text-white py-12 mt-16">
    <div class="max-w-7xl mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <div>
                <h3 class="text-xl font-bold mb-4">🍽️ Restaurant</h3>
                <p class="text-gray-400">Visual journey of our delicious dishes and memorable moments</p>
            </div>
            <div>
                <h4 class="font-semibold mb-4">Quick Links</h4>
                <ul class="space-y-2">
                    <li><a href="home.php" class="text-gray-400 hover:text-white">Home</a></li>
                    <li><a href="menu.php" class="text-gray-400 hover:text-white">Menu</a></li>
                    <li><a href="gallery.php" class="text-gray-400 hover:text-white">Gallery</a></li>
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
// Gallery data
const galleryData = [
    {
        src: 'https://images.unsplash.com/photo-1565299624946-b28f40a0ca39?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
        title: 'Grilled Salmon',
        description: 'Our signature grilled salmon with seasonal vegetables'
    },
    {
        src: 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
        title: 'Main Dining Area',
        description: 'Elegant ambiance perfect for any occasion'
    },
    {
        src: 'https://images.unsplash.com/photo-1567620905732-2d1ec7ab7445?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
        title: 'Truffle Pasta',
        description: 'Handmade pasta with black truffle and parmesan'
    },
    {
        src: 'https://images.unsplash.com/photo-1511795409834-ef04bbd61622?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
        title: 'Birthday Celebration',
        description: 'Creating unforgettable memories for our guests'
    },
    {
        src: 'https://images.unsplash.com/photo-1556910103-1c02745aae4d?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
        title: 'Chef in Action',
        description: 'Our talented chefs preparing your meal with passion'
    },
    {
        src: 'https://images.unsplash.com/photo-1473093295043-cdd812d1e565?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
        title: 'Prime Rib Steak',
        description: 'Premium cut cooked to perfection'
    },
    {
        src: 'https://images.unsplash.com/photo-1554118811-1e0d58224f24?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
        title: 'Bar & Lounge',
        description: 'Perfect spot for cocktails and conversation'
    },
    {
        src: 'https://images.unsplash.com/photo-1551183053-bf91a1d81141?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
        title: 'Sushi Platter',
        description: 'Fresh selection of premium sushi and sashimi'
    },
    {
        src: 'https://images.unsplash.com/photo-1469447834689-7e81bf1cd41a?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
        title: 'Live Music Night',
        description: 'Weekly live music performances'
    },
    {
        src: 'https://images.unsplash.com/photo-1522383225653-ed111181a951?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
        title: 'Private Dining',
        description: 'Exclusive space for private events and celebrations'
    },
    {
        src: 'https://images.unsplash.com/photo-1571091718767-18b5b1457add?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
        title: 'Gourmet Burger',
        description: 'Stacked high with premium ingredients'
    },
    {
        src: 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
        title: 'Mixology Expert',
        description: 'Crafting unique cocktails and drinks'
    }
];

// Filter gallery
function filterGallery(category) {
    const items = document.querySelectorAll('.gallery-item');
    const buttons = document.querySelectorAll('.gallery-filter');
    
    // Update button states
    buttons.forEach(btn => {
        btn.classList.remove('bg-orange-600', 'text-white');
        btn.classList.add('bg-gray-200', 'text-gray-700');
    });
    
    event.target.classList.remove('bg-gray-200', 'text-gray-700');
    event.target.classList.add('bg-orange-600', 'text-white');
    
    // Filter items
    items.forEach(item => {
        if (category === 'all' || item.classList.contains(category)) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
}

// Open lightbox
function openLightbox(index) {
    const modal = document.getElementById('lightbox-modal');
    const image = document.getElementById('lightbox-image');
    const title = document.getElementById('lightbox-title');
    const description = document.getElementById('lightbox-description');
    
    const data = galleryData[index];
    image.src = data.src;
    title.textContent = data.title;
    description.textContent = data.description;
    
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

// Close lightbox
function closeLightbox() {
    const modal = document.getElementById('lightbox-modal');
    modal.classList.add('hidden');
    document.body.style.overflow = 'auto';
}

// Close lightbox on escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeLightbox();
    }
});

// Close lightbox on background click
document.getElementById('lightbox-modal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeLightbox();
    }
});
</script>

</body>
</html>