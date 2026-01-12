<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Auth.php';

// Check if user is logged in for personalized experience
$auth = new Auth();
$is_logged_in = $auth->isLoggedIn();
$user_name = $_SESSION['user_name'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Restaurant Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        
        .animate-fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }
        
        .animate-float {
            animation: float 6s ease-in-out infinite;
        }
        
        .hero-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .card-hover {
            transition: all 0.3s ease;
        }
        
        .card-hover:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-white shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <i class="fas fa-utensils text-orange-500 text-2xl mr-3"></i>
                    <h1 class="text-xl font-bold text-gray-900">Restaurant Delivery</h1>
                </div>
                <nav class="flex items-center space-x-4">
                    <a href="index.php" class="text-gray-700 hover:text-orange-500 transition-colors">Home</a>
                    <a href="menu.php" class="text-gray-700 hover:text-orange-500 transition-colors">Menu</a>
                    <?php if ($is_logged_in): ?>
                        <a href="cart.php" class="text-gray-700 hover:text-orange-500 transition-colors">
                            <i class="fas fa-shopping-cart"></i> Cart
                        </a>
                        <a href="orders.php" class="text-gray-700 hover:text-orange-500 transition-colors">Orders</a>
                        <a href="profile.php" class="text-gray-700 hover:text-orange-500 transition-colors">
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($user_name); ?>
                        </a>
                        <a href="auth/logout.php" class="text-gray-700 hover:text-orange-500 transition-colors">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="text-gray-700 hover:text-orange-500 transition-colors">Login</a>
                        <a href="register.php" class="text-orange-500 font-semibold hover:text-orange-600 transition-colors">Sign Up</a>
                    <?php endif; ?>
                </nav>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero-gradient text-white py-20 relative overflow-hidden">
        <div class="absolute inset-0 opacity-10">
            <div class="absolute top-10 left-10 w-32 h-32 bg-white rounded-full animate-float"></div>
            <div class="absolute top-20 right-20 w-24 h-24 bg-white rounded-full animate-float" style="animation-delay: 2s;"></div>
            <div class="absolute bottom-10 left-1/4 w-20 h-20 bg-white rounded-full animate-float" style="animation-delay: 4s;"></div>
        </div>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="text-center animate-fade-in-up">
                <h1 class="text-5xl font-bold mb-6">About Restaurant Delivery</h1>
                <p class="text-xl mb-8 max-w-3xl mx-auto text-white/90">
                    Bringing delicious restaurant-quality meals to your doorstep with passion, quality, and exceptional service.
                </p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="menu.php" class="bg-white text-purple-700 px-8 py-4 rounded-full font-semibold hover:bg-gray-100 transition-all transform hover:scale-105 shadow-lg">
                        <i class="fas fa-utensils mr-2"></i>Explore Menu
                    </a>
                    <a href="register.php" class="bg-transparent border-2 border-white text-white px-8 py-4 rounded-full font-semibold hover:bg-white hover:text-purple-700 transition-all transform hover:scale-105">
                        <i class="fas fa-user-plus mr-2"></i>Join Us
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 text-center">
                <div class="animate-fade-in-up" style="animation-delay: 0.1s;">
                    <div class="stat-number mb-4">500+</div>
                    <h3 class="text-lg font-semibold text-gray-900">Menu Items</h3>
                    <p class="text-gray-600 mt-2">Delicious options to choose from</p>
                </div>
                <div class="animate-fade-in-up" style="animation-delay: 0.2s;">
                    <div class="stat-number mb-4">50K+</div>
                    <h3 class="text-lg font-semibold text-gray-900">Happy Customers</h3>
                    <p class="text-gray-600 mt-2">Trust us for their meals</p>
                </div>
                <div class="animate-fade-in-up" style="animation-delay: 0.3s;">
                    <div class="stat-number mb-4">30min</div>
                    <h3 class="text-lg font-semibold text-gray-900">Avg. Delivery</h3>
                    <p class="text-gray-600 mt-2">Fast delivery to your door</p>
                </div>
                <div class="animate-fade-in-up" style="animation-delay: 0.4s;">
                    <div class="stat-number mb-4">4.8★</div>
                    <h3 class="text-lg font-semibold text-gray-900">Rating</h3>
                    <p class="text-gray-600 mt-2">Excellent customer reviews</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Our Story Section -->
    <section class="py-20 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div class="animate-fade-in-up">
                    <h2 class="text-4xl font-bold text-gray-900 mb-6">Our Story</h2>
                    <div class="space-y-4 text-lg text-gray-700">
                        <p>
                            Founded in 2020, Restaurant Delivery began with a simple mission: to bring the joy of restaurant dining to the comfort of your home. What started as a small team passionate about food has grown into a trusted delivery service serving thousands of customers.
                        </p>
                        <p>
                            We believe that great food deserves to be experienced anywhere, anytime. Our carefully curated menu features dishes from top local restaurants, ensuring that every bite is as memorable as dining in the restaurant itself.
                        </p>
                        <p>
                            Today, we're proud to be the bridge between amazing restaurants and hungry customers, delivering happiness one meal at a time.
                        </p>
                    </div>
                </div>
                <div class="animate-fade-in-up relative">
                    <div class="relative rounded-2xl overflow-hidden shadow-2xl">
                        <img src="https://images.unsplash.com/photo-1555396273-312da4c819d6?w=600&h=400&fit=crop" 
                             alt="Restaurant Kitchen" 
                             class="w-full h-96 object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent"></div>
                        <div class="absolute bottom-6 left-6 text-white">
                            <p class="text-sm font-medium">Since 2020</p>
                            <h3 class="text-2xl font-bold">Quality & Excellence</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Values Section -->
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <h2 class="text-4xl font-bold text-gray-900 mb-4">Our Values</h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    The principles that guide everything we do
                </p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div class="text-center card-hover bg-gradient-to-br from-purple-50 to-pink-50 p-8 rounded-2xl">
                    <div class="w-16 h-16 bg-gradient-to-br from-purple-500 to-pink-500 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-heart text-white text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-4">Passion for Food</h3>
                    <p class="text-gray-600">
                        We love what we do and it shows in every meal we deliver. Every dish is prepared with care and delivered with pride.
                    </p>
                </div>
                
                <div class="text-center card-hover bg-gradient-to-br from-orange-50 to-red-50 p-8 rounded-2xl">
                    <div class="w-16 h-16 bg-gradient-to-br from-orange-500 to-red-500 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-clock text-white text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-4">Quick Delivery</h3>
                    <p class="text-gray-600">
                        Hot food delivered fast. We optimize every step to ensure your meal arrives fresh and on time.
                    </p>
                </div>
                
                <div class="text-center card-hover bg-gradient-to-br from-green-50 to-blue-50 p-8 rounded-2xl">
                    <div class="w-16 h-16 bg-gradient-to-br from-green-500 to-blue-500 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-shield-alt text-white text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-4">Quality First</h3>
                    <p class="text-gray-600">
                        From ingredients to delivery, quality is our top priority. Every meal meets our high standards.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Team Section -->
    <section class="py-20 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <h2 class="text-4xl font-bold text-gray-900 mb-4">Meet Our Team</h2>
                <p class="text-xl text-gray-600">The passionate people behind your favorite meals</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <div class="text-center card-hover bg-white p-6 rounded-2xl shadow-lg">
                    <div class="w-32 h-32 mx-auto mb-4 rounded-full overflow-hidden">
                        <img src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=150&h=150&fit=crop&crop=face" 
                             alt="Team Member" 
                             class="w-full h-full object-cover">
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-2">Sarah Johnson</h3>
                    <p class="text-purple-600 font-medium mb-2">CEO & Founder</p>
                    <p class="text-gray-600 text-sm">Leading our vision with 15+ years of restaurant industry experience.</p>
                </div>
                
                <div class="text-center card-hover bg-white p-6 rounded-2xl shadow-lg">
                    <div class="w-32 h-32 mx-auto mb-4 rounded-full overflow-hidden">
                        <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=150&h=150&fit=crop&crop=face" 
                             alt="Team Member" 
                             class="w-full h-full object-cover">
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-2">Michael Chen</h3>
                    <p class="text-purple-600 font-medium mb-2">Head Chef</p>
                    <p class="text-gray-600 text-sm">Creating delicious dishes that keep our customers coming back.</p>
                </div>
                
                <div class="text-center card-hover bg-white p-6 rounded-2xl shadow-lg">
                    <div class="w-32 h-32 mx-auto mb-4 rounded-full overflow-hidden">
                        <img src="https://images.unsplash.com/photo-1573497019940-1c28c88b4f3e?w=150&h=150&fit=crop&crop=face" 
                             alt="Team Member" 
                             class="w-full h-full object-cover">
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-2">Emily Davis</h3>
                    <p class="text-purple-600 font-medium mb-2">Operations Manager</p>
                    <p class="text-gray-600 text-sm">Ensuring smooth operations and exceptional customer service.</p>
                </div>
                
                <div class="text-center card-hover bg-white p-6 rounded-2xl shadow-lg">
                    <div class="w-32 h-32 mx-auto mb-4 rounded-full overflow-hidden">
                        <img src="https://images.unsplash.com/photo-1560250097-0b0353c5dba9?w=150&h=150&fit=crop&crop=face" 
                             alt="Team Member" 
                             class="w-full h-full object-cover">
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-2">David Kim</h3>
                    <p class="text-purple-600 font-medium mb-2">Delivery Lead</p>
                    <p class="text-gray-600 text-sm">Managing our delivery team to ensure your food arrives hot and fresh.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-20 bg-gradient-to-r from-purple-600 to-pink-600 text-white">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-4xl font-bold mb-6">Ready to Taste the Difference?</h2>
            <p class="text-xl mb-8 text-white/90">
                Join thousands of satisfied customers who trust us for their daily meals
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="menu.php" class="bg-white text-purple-600 px-8 py-4 rounded-full font-semibold hover:bg-gray-100 transition-all transform hover:scale-105 shadow-lg">
                    <i class="fas fa-utensils mr-2"></i>Order Now
                </a>
                <a href="contact.php" class="bg-transparent border-2 border-white text-white px-8 py-4 rounded-full font-semibold hover:bg-white hover:text-purple-600 transition-all transform hover:scale-105">
                    <i class="fas fa-phone mr-2"></i>Contact Us
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <h3 class="text-lg font-bold mb-4 text-orange-500">Restaurant Delivery</h3>
                    <p class="text-gray-400">
                        Bringing restaurant-quality meals to your doorstep with passion and excellence.
                    </p>
                    <div class="flex space-x-4 mt-4">
                        <a href="#" class="text-gray-400 hover:text-orange-500 transition-colors">
                            <i class="fab fa-facebook text-xl"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-orange-500 transition-colors">
                            <i class="fab fa-instagram text-xl"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-orange-500 transition-colors">
                            <i class="fab fa-twitter text-xl"></i>
                        </a>
                    </div>
                </div>
                
                <div>
                    <h4 class="text-lg font-bold mb-4">Quick Links</h4>
                    <ul class="space-y-2">
                        <li><a href="menu.php" class="text-gray-400 hover:text-orange-500 transition-colors">Menu</a></li>
                        <li><a href="about.php" class="text-gray-400 hover:text-orange-500 transition-colors">About Us</a></li>
                        <li><a href="contact.php" class="text-gray-400 hover:text-orange-500 transition-colors">Contact</a></li>
                        <li><a href="orders.php" class="text-gray-400 hover:text-orange-500 transition-colors">My Orders</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-lg font-bold mb-4">Support</h4>
                    <ul class="space-y-2">
                        <li><a href="faq.php" class="text-gray-400 hover:text-orange-500 transition-colors">FAQ</a></li>
                        <li><a href="terms.php" class="text-gray-400 hover:text-orange-500 transition-colors">Terms of Service</a></li>
                        <li><a href="privacy.php" class="text-gray-400 hover:text-orange-500 transition-colors">Privacy Policy</a></li>
                        <li><a href="help.php" class="text-gray-400 hover:text-orange-500 transition-colors">Help Center</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-lg font-bold mb-4">Contact Info</h4>
                    <ul class="space-y-2 text-gray-400">
                        <li class="flex items-center">
                            <i class="fas fa-phone mr-2 text-orange-500"></i>
                            +1 (555) 123-4567
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-envelope mr-2 text-orange-500"></i>
                            support@restaurantdelivery.com
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-map-marker-alt mr-2 text-orange-500"></i>
                            123 Food Street, Culinary City, CC 12345
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-clock mr-2 text-orange-500"></i>
                            Mon-Sun: 11AM - 11PM
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-gray-800 mt-8 pt-8 text-center text-gray-400">
                <p>&copy; 2024 Restaurant Delivery. All rights reserved.</p>
                <p class="mt-2">Made with <i class="fas fa-heart text-red-500"></i> for food lovers everywhere</p>
            </div>
        </div>
    </footer>

    <script>
        // Add smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Add parallax effect on scroll
        window.addEventListener('scroll', () => {
            const scrolled = window.pageYOffset;
            const parallax = document.querySelector('.hero-gradient');
            if (parallax) {
                parallax.style.transform = `translateY(${scrolled * 0.5}px)`;
            }
        });

        // Add counter animation for stats
        const animateValue = (element, start, end, duration) => {
            let startTimestamp = null;
            const step = (timestamp) => {
                if (!startTimestamp) startTimestamp = timestamp;
                const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                element.textContent = Math.floor(progress * (end - start) + start);
                if (progress < 1) {
                    window.requestAnimationFrame(step);
                }
            };
            window.requestAnimationFrame(step);
        };

        // Trigger animations when stats are in viewport
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const statNumbers = entry.target.querySelectorAll('.stat-number');
                    statNumbers.forEach(stat => {
                        const text = stat.textContent;
                        const number = parseInt(text.replace(/\D/g, ''));
                        animateValue(stat, 0, number, 2000);
                    });
                    observer.unobserve(entry.target);
                }
            });
        });

        const statsSection = document.querySelector('.grid .grid-cols-4');
        if (statsSection) {
            observer.observe(statsSection);
        }
    </script>
</body>
</html>