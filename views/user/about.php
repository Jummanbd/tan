<?php
// Include header
require_once __DIR__ . '/../layout/header.php';
?>

<!-- About Page Content -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    
    <!-- Page Header -->
    <div class="text-center mb-16">
        <h1 class="text-4xl md:text-5xl font-bold text-gray-900 mb-6">À propos de notre restaurant</h1>
        <p class="text-xl text-gray-600 max-w-3xl mx-auto">
           Nous vous proposons des saveurs authentiques et des expériences culinaires inoubliables depuis 2025.
        </p>
    </div>

    <!-- Our Story -->
    <section class="mb-20">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
            <div>
                <h2 class="text-3xl font-bold text-gray-900 mb-6">Notre histoire</h2>
                <p class="text-gray-600 mb-4 leading-relaxed">
                    What started as a small family kitchen has grown into a beloved restaurant serving the community. 
                    Our journey began with a simple mission: to share our grandmother's recipes and bring people together 
                    through the joy of good food.
                </p>
                <p class="text-gray-600 mb-4 leading-relaxed">
                    Today, we continue that tradition by using only the freshest ingredients, time-honored cooking techniques, 
                    and a whole lot of love in every dish we prepare. Whether you're dining in or having us deliver to your doorstep, 
                    you're tasting our commitment to quality and flavor.
                </p>
                <div class="flex items-center space-x-8 mt-6">
                    <div class="text-center">
                        <div class="text-3xl font-bold text-orange-600">4+ years</div>
                        <div class="text-gray-600">Serving Community</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-orange-600">50,000+</div>
                        <div class="text-gray-600">Happy Customers</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-orange-600">100+</div>
                        <div class="text-gray-600">Menu Items</div>
                    </div>
                </div>
            </div>
            <div class="relative">
                <img src="https://images.unsplash.com/photo-1552566626-52f8b828add9?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1000&q=80" 
                     alt="Restaurant Interior" 
                     class="rounded-lg shadow-lg w-full h-96 object-cover">
                <div class="absolute -bottom-6 -left-6 bg-orange-600 text-white p-6 rounded-lg shadow-lg">
                    <div class="text-2xl font-bold">Family Owned</div>
                    <div class="text-orange-100">Since 2020</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Mission & Values -->
    <section class="mb-20">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-bold text-gray-900 mb-4">Notre mission et nos valeurs</h2>
            <p class="text-gray-600 max-w-2xl mx-auto">
                Les principes qui guident tout ce que nous faisons, de la cuisine à la table.
            </p>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="text-center bg-white p-8 rounded-lg shadow-md hover:shadow-xl transition duration-300">
                <div class="bg-orange-100 rounded-full w-20 h-20 flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-leaf text-orange-600 text-3xl"></i>
                </div>
                <h3 class="text-xl font-semibold mb-4">Fresh Ingredients</h3>
                <p class="text-gray-600">
                   Nous privilégions les produits locaux autant que possible, afin de garantir que chaque ingrédient soit frais, de saison et de la plus haute qualité.
                </p>
            </div>
            
            <div class="text-center bg-white p-8 rounded-lg shadow-md hover:shadow-xl transition duration-300">
                <div class="bg-orange-100 rounded-full w-20 h-20 flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-heart text-orange-600 text-3xl"></i>
                </div>
                <h3 class="text-xl font-semibold mb-4">Fait avec amour</h3>
                <p class="text-gray-600">
                    Chaque plat est préparé avec soin et souci du détail, comme si nous cuisinions pour notre propre famille.
                </p>
            </div>
            
            <div class="text-center bg-white p-8 rounded-lg shadow-md hover:shadow-xl transition duration-300">
                <div class="bg-orange-100 rounded-full w-20 h-20 flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-users text-orange-600 text-3xl"></i>
                </div>
                <h3 class="text-xl font-semibold mb-4">La communauté d'abord</h3>
                <p class="text-gray-600">
                    Nous croyons qu'il est important de redonner à notre communauté par le biais de partenariats, d'événements et du soutien aux causes locales.
                </p>
            </div>
        </div>
    </section>

    <!-- Our Team -->
    <section class="mb-20">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-bold text-gray-900 mb-4">Découvrez notre équipe</h2>
            <p class="text-gray-600 max-w-2xl mx-auto">
                Les personnes passionnées qui se cachent derrière chaque délicieux repas.
            </p>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <div class="text-center">
                <img src="https://images.unsplash.com/photo-1577219491135-ce391730fb2c?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=400&q=80" 
                     alt="Head Chef" 
                     class="w-32 h-32 rounded-full mx-auto mb-4 object-cover">
                <h3 class="text-xl font-semibold mb-2">Michael Chen</h3>
                <p class="text-orange-600 mb-2">Head Chef</p>
                <p class="text-gray-600 text-sm">15+ years experience in fine dining</p>
            </div>
            
            <div class="text-center">
                <img src="https://images.unsplash.com/photo-1580489944761-15a19d654956?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=400&q=80" 
                     alt="Sous Chef" 
                     class="w-32 h-32 rounded-full mx-auto mb-4 object-cover">
                <h3 class="text-xl font-semibold mb-2">Sarah Johnson</h3>
                <p class="text-orange-600 mb-2">Sous Chef</p>
                <p class="text-gray-600 text-sm">Pastry specialist and dessert artist</p>
            </div>
            
            <div class="text-center">
                <img src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=400&q=80" 
                     alt="Manager" 
                     class="w-32 h-32 rounded-full mx-auto mb-4 object-cover">
                <h3 class="text-xl font-semibold mb-2">David Martinez</h3>
                <p class="text-orange-600 mb-2">Restaurant Manager</p>
                <p class="text-gray-600 text-sm">Ensuring perfect dining experiences</p>
            </div>
            
            <div class="text-center">
                <img src="https://images.unsplash.com/photo-1494790108755-2616b612b786?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=400&q=80" 
                     alt="Sommelier" 
                     class="w-32 h-32 rounded-full mx-auto mb-4 object-cover">
                <h3 class="text-xl font-semibold mb-2">Emma Wilson</h3>
                <p class="text-orange-600 mb-2">Wine Sommelier</p>
                <p class="text-gray-600 text-sm">Perfect pairings for every dish</p>
            </div>
        </div>
    </section>

    <!-- Awards & Recognition -->
    <section class="mb-20">
        <div class="bg-orange-50 rounded-lg p-12">
            <div class="text-center mb-8">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Prix ​​et distinctions</h2>
                <p class="text-gray-600">Fiers de nos réalisations en matière d'excellence culinaire.</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="text-center">
                    <div class="bg-white rounded-lg p-6 shadow-md">
                        <i class="fas fa-award text-orange-600 text-4xl mb-4"></i>
                        <h3 class="font-semibold mb-2 text-xl">Meilleur nouveau restaurant 2021</h3>
                        <p class="text-gray-600 text-lg font-normal ">Prix ​​de la gastronomie et des restaurants de la ville</p>
                    </div>
                </div>
                
                <div class="text-center">
                    <div class="bg-white rounded-lg p-6 shadow-md">
                        <i class="fas fa-star text-orange-600 text-4xl mb-4"></i>
                        <h3 class="font-semibold mb-2 text-xl">Note de 5 étoiles</h3>
                        <p class="text-gray-600 text-lg font-normal ">Plus de 500 avis clients.</p>
                    </div>
                </div>
                
                <div class="text-center">
                    <div class="bg-white rounded-lg p-6 shadow-md">
                        <i class="fas fa-certificate text-orange-600 text-4xl mb-4"></i>
                        <h3 class="font-semibold mb-2 text-xl">Certifié en sécurité alimentaire</h3>
                        <p class="text-gray-600 text-lg font-normal">Score d'inspection sanitaire : 100 %.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Call to Action -->
    <section class="text-center">
        <div class="bg-gray-800 text-white rounded-lg p-12">
            <h2 class="text-3xl font-bold mb-4">Venez nous rendre visite aujourd'hui !</h2>
            <p class="text-gray-300 mb-8 max-w-2xl text-lg font-normal mx-auto">
           Découvrez l'ambiance chaleureuse et les saveurs qui font la particularité de notre restaurant. Nous avons hâte de vous accueillir et de créer ensemble des moments culinaires inoubliables.
            </p>
            <div class="flex justify-center space-x-4">
                <a href="menu.php" class="bg-orange-600 text-white px-8 py-3 rounded-lg font-semibold hover:bg-orange-700 transition duration-300">
                    View Menu
                </a>
                <a href="contact.php" class="bg-white text-gray-800 px-8 py-3 rounded-lg font-semibold hover:bg-gray-100 transition duration-300">
                    Get Directions
                </a>
            </div>
        </div>
    </section>
</div>

<!-- Footer -->
<footer class="bg-gray-800 text-white py-12 mt-16">
    <div class="max-w-7xl mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <div>
                <h3 class="text-xl font-bold mb-4">🍽️ Restaurant</h3>
                <p class="text-gray-400">Bringing authentic flavors and unforgettable dining experiences since 2020</p>
            </div>
            <div>
                <h4 class="font-semibold mb-4">Quick Links</h4>
                <ul class="space-y-2">
                    <li><a href="<?= BASE_URL ?>/home.php" class="text-gray-400 hover:text-white">Home</a></li>
                    <li><a href="<?= BASE_URL ?>/menu.php" class="text-gray-400 hover:text-white">Menu</a></li>
                    <li><a href="<?= BASE_URL ?>/about.php" class="text-gray-400 hover:text-white">About Us</a></li>
                    <li><a href="<?= BASE_URL ?>/contact.php" class="text-gray-400 hover:text-white">Contact</a></li>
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

</body>
</html>