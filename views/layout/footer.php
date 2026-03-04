</main>
</div>

<!-- Footer -->
<footer class="bg-gray-800 text-white mt-auto">
    <div class="container mx-auto px-4 py-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <!-- Company Info -->
            <div>
                <h3 class="text-lg font-semibold mb-4">Restaurant Delivery</h3>
                <p class="text-gray-300 mb-2">Your trusted partner for delicious food delivery.</p>
                <div class="flex space-x-4">
                    <a href="/about" class="text-gray-400 hover:text-white transition">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="/about" class="text-gray-400 hover:text-white transition">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="/about" class="text-gray-400 hover:text-white transition">
                        <i class="fab fa-instagram"></i>
                    </a>
                </div>
            </div>
            
            <!-- Quick Links -->
            <div>
                <h3 class="text-lg font-semibold mb-4">Quick Links</h3>
                <ul class="space-y-2">
                    <li><a href="/menu" class="text-gray-300 hover:text-white transition">Menu</a></li>
                    <li><a href="/about" class="text-gray-300 hover:text-white transition">About Us</a></li>
                    <li><a href="/contact" class="text-gray-300 hover:text-white transition">Contact</a></li>
                    <li><a href="/faq" class="text-gray-300 hover:text-white transition">FAQ</a></li>
                </ul>
            </div>
            
            <!-- Services -->
            <div>
                <h3 class="text-lg font-semibold mb-4">Our Services</h3>
                <ul class="space-y-2">
                    <li class="flex items-center text-gray-300">
                        <i class="fas fa-check-circle text-green-400 mr-2"></i>
                        Fast Delivery
                    </li>
                    <li class="flex items-center text-gray-300">
                        <i class="fas fa-check-circle text-green-400 mr-2"></i>
                        Fresh Food
                    </li>
                    <li class="flex items-center text-gray-300">
                        <i class="fas fa-check-circle text-green-400 mr-2"></i>
                        Best Price
                    </li>
                    <li class="flex items-center text-gray-300">
                        <i class="fas fa-check-circle text-green-400 mr-2"></i>
                        24/7 Support
                    </li>
                </ul>
            </div>
            
            <!-- Contact Info -->
            <div>
                <h3 class="text-lg font-semibold mb-4">Contact Info</h3>
                <ul class="space-y-2 text-gray-300">
                    <li class="flex items-center">
                        <i class="fas fa-map-marker-alt mr-3"></i>
                        <span>123 Restaurant Street, City</span>
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-phone-alt mr-3"></i>
                        <span>+1 234 567 8900</span>
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-envelope mr-3"></i>
                        <span>info@restaurantdelivery.com</span>
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-clock mr-3"></i>
                        <span>Mon-Sun: 10AM - 11PM</span>
                    </li>
                </ul>
            </div>
        </div>
        
        <!-- Bottom Bar -->
        <div class="border-t border-gray-700 mt-8 pt-8">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <div class="text-gray-400 text-sm">
                    © <?= date('Y') ?> Restaurant Delivery. All rights reserved.
                </div>
                <div class="flex space-x-6 text-sm">
                    <a href="/privacy" class="text-gray-400 hover:text-white transition">Privacy Policy</a>
                    <a href="/terms" class="text-gray-400 hover:text-white transition">Terms of Service</a>
                    <a href="/refund" class="text-gray-400 hover:text-white transition">Refund Policy</a>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- Back to Top Button -->
<button onclick="scrollToTop()" 
        class="fixed bottom-8 right-8 bg-custom-color-2 hover:bg-custom-color-3 text-white p-3 rounded-full shadow-lg transition duration-300 z-40"
        title="Back to top">
    <i class="fas fa-arrow-up"></i>
</button>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof window.initFlashMessages === 'function') {
        window.initFlashMessages();
    }
});
</script>

</body>
</html>