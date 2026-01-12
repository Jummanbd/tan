<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Security.php';
require_once __DIR__ . '/classes/Auth.php';

$auth = new Auth();
$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!Security::verifyCSRFToken($csrf_token)) {
        $errorMessage = 'Invalid request. Please refresh and try again.';
    } else {
        try {
            $name = Security::sanitizeInput($_POST['name'] ?? '');
            $email = Security::sanitizeInput($_POST['email'] ?? '');
            $phone = Security::sanitizeInput($_POST['phone'] ?? '');
            $subject = Security::sanitizeInput($_POST['subject'] ?? '');
            $message = Security::sanitizeInput($_POST['message'] ?? '');
            
            if (empty($name) || empty($email) || empty($message)) {
                $errorMessage = 'Name, email, and message are required fields.';
            } elseif (!Security::validateEmail($email)) {
                $errorMessage = 'Please enter a valid email address.';
            } else {
                $db = new Database();
                
                // Insert contact submission
                $sql = "INSERT INTO contact_submissions 
                        (name, email, phone, subject, message, ip_address, user_agent, created_at) 
                        VALUES (:name, :email, :phone, :subject, :message, :ip_address, :user_agent, NOW())";
                
                $stmt = $db->prepare($sql);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':phone', $phone);
                $stmt->bindParam(':subject', $subject);
                $stmt->bindParam(':message', $message);
                $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
                $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT'] ?? '');
                
                if ($stmt->execute()) {
                    $successMessage = 'Thank you for contacting us! We\'ll get back to you within 24 hours.';
                    
                    // Send email notification (optional - would require email configuration)
                    // mail('restaurant@example.com', 'New Contact Form Submission', 
                    //       "Name: $name\nEmail: $email\nPhone: $phone\n\nMessage:\n$message");
                } else {
                    $errorMessage = 'Failed to submit your message. Please try again.';
                }
            }
        } catch (Exception $e) {
            error_log("Contact form error: " . $e->getMessage());
            $errorMessage = 'An error occurred. Please try again later.';
        }
    }
}

// Generate CSRF token for form
$csrf_token = Security::generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Restaurant Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-2xl font-bold text-orange-600">🍽️ Restaurant</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="index.php" class="text-gray-700 hover:text-orange-600">Home</a>
                    <a href="about.php" class="text-gray-700 hover:text-orange-600">About</a>
                    <a href="new_menu.php" class="text-gray-700 hover:text-orange-600">Menu</a>
                    <a href="offers.php" class="text-gray-700 hover:text-orange-600">Offers</a>
                    <a href="gallery.php" class="text-gray-700 hover:text-orange-600">Gallery</a>
                    <a href="contact.php" class="text-orange-600 font-semibold">Contact</a>
                    
                    <?php if ($auth->isLoggedIn()): ?>
                        <a href="profile.php" class="text-gray-700 hover:text-orange-600">Profile</a>
                        <a href="cart.php" class="relative text-gray-700 hover:text-orange-600">
                            <i class="fas fa-shopping-cart text-xl"></i>
                        </a>
                        <a href="auth/logout.php" class="text-gray-700 hover:text-orange-600">Logout</a>
                    <?php else: ?>
                        <a href="pages/login.php" class="text-orange-600 font-semibold">Login</a>
                        <a href="pages/register.php" class="bg-orange-600 text-white px-4 py-2 rounded-md hover:bg-orange-700">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-gradient text-white py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h1 class="text-4xl md:text-5xl font-bold mb-4">
                    Contact Us
                </h1>
                <p class="text-xl text-gray-100">
                    We'd love to hear from you! Get in touch with any questions or feedback.
                </p>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <section class="py-12 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Success/Error Messages -->
            <?php if ($successMessage): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-8">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-circle text-green-500 text-xl mr-3"></i>
                        </div>
                        <div>
                            <?= htmlspecialchars($successMessage) ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($errorMessage): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-8">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-circle text-red-500 text-xl mr-3"></i>
                        </div>
                        <div>
                            <?= htmlspecialchars($errorMessage) ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
                <!-- Contact Form -->
                <div>
                    <div class="bg-white rounded-lg shadow-md p-8">
                        <h2 class="text-2xl font-bold text-gray-900 mb-6">Send us a Message</h2>
                        
                        <form method="POST" class="space-y-6">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                                        Full Name *
                                    </label>
                                    <input type="text" id="name" name="name" required
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                           placeholder="John Doe">
                                </div>
                                
                                <div>
                                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                        Email Address *
                                    </label>
                                    <input type="email" id="email" name="email" required
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                           placeholder="john@example.com">
                                </div>
                            </div>
                            
                            <div>
                                <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">
                                    Phone Number
                                </label>
                                <input type="tel" id="phone" name="phone"
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                       placeholder="+1 (555) 123-4567">
                            </div>
                            
                            <div>
                                <label for="subject" class="block text-sm font-medium text-gray-700 mb-2">
                                    Subject
                                </label>
                                <select id="subject" name="subject"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                                    <option value="">Select a subject</option>
                                    <option value="order">Order Issue</option>
                                    <option value="delivery">Delivery Question</option>
                                    <option value="menu">Menu Inquiry</option>
                                    <option value="feedback">Feedback</option>
                                    <option value="partnership">Partnership</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            
                            <div>
                                <label for="message" class="block text-sm font-medium text-gray-700 mb-2">
                                    Message *
                                </label>
                                <textarea id="message" name="message" rows="6" required
                                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                          placeholder="Tell us how we can help you..."></textarea>
                            </div>
                            
                            <div class="flex justify-end">
                                <button type="submit"
                                        class="bg-orange-600 text-white px-8 py-3 rounded-lg font-medium hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 transition duration-300">
                                    <i class="fas fa-paper-plane mr-2"></i>
                                    Send Message
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Contact Information -->
                <div class="space-y-8">
                    <!-- Quick Contact -->
                    <div class="bg-white rounded-lg shadow-md p-8">
                        <h2 class="text-2xl font-bold text-gray-900 mb-6">Get in Touch</h2>
                        
                        <div class="space-y-6">
                            <div class="flex items-start space-x-4">
                                <div class="flex-shrink-0 w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-phone text-orange-600 text-lg"></i>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-gray-900">Phone</h3>
                                    <p class="text-gray-600">+1 234 567 8900</p>
                                    <p class="text-sm text-gray-500">Mon-Fri: 9AM-10PM, Sat-Sun: 10AM-11PM</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start space-x-4">
                                <div class="flex-shrink-0 w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-envelope text-orange-600 text-lg"></i>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-gray-900">Email</h3>
                                    <p class="text-gray-600">info@restaurant.com</p>
                                    <p class="text-sm text-gray-500">We respond within 24 hours</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start space-x-4">
                                <div class="flex-shrink-0 w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-map-marker-alt text-orange-600 text-lg"></i>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-gray-900">Location</h3>
                                    <p class="text-gray-600">123 Restaurant Street</p>
                                    <p class="text-gray-600">New York, NY 10001</p>
                                    <p class="text-sm text-gray-500">Free parking available</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Hours -->
                    <div class="bg-white rounded-lg shadow-md p-8">
                        <h2 class="text-2xl font-bold text-gray-900 mb-6">Business Hours</h2>
                        
                        <div class="space-y-3">
                            <div class="flex justify-between">
                                <span class="font-medium text-gray-700">Monday - Friday</span>
                                <span class="text-gray-600">9:00 AM - 10:00 PM</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="font-medium text-gray-700">Saturday</span>
                                <span class="text-gray-600">10:00 AM - 11:00 PM</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="font-medium text-gray-700">Sunday</span>
                                <span class="text-gray-600">10:00 AM - 11:00 PM</span>
                            </div>
                            <div class="mt-4 p-3 bg-orange-50 rounded-lg">
                                <p class="text-sm text-orange-800">
                                    <i class="fas fa-info-circle mr-2"></i>
                                    We're open 365 days a year! Holiday hours may vary.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Social Media -->
                    <div class="bg-white rounded-lg shadow-md p-8">
                        <h2 class="text-2xl font-bold text-gray-900 mb-6">Follow Us</h2>
                        
                        <div class="flex space-x-4">
                            <a href="#" class="w-12 h-12 bg-blue-600 text-white rounded-full flex items-center justify-center hover:bg-blue-700 transition duration-300">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="#" class="w-12 h-12 bg-blue-400 text-white rounded-full flex items-center justify-center hover:bg-blue-500 transition duration-300">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="#" class="w-12 h-12 bg-pink-600 text-white rounded-full flex items-center justify-center hover:bg-pink-700 transition duration-300">
                                <i class="fab fa-instagram"></i>
                            </a>
                            <a href="#" class="w-12 h-12 bg-red-600 text-white rounded-full flex items-center justify-center hover:bg-red-700 transition duration-300">
                                <i class="fab fa-youtube"></i>
                            </a>
                        </div>
                        
                        <p class="mt-4 text-sm text-gray-600">
                            Stay updated with our latest offers and new dishes!
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Map Section -->
    <section class="py-12 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-8">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Find Us</h2>
                <p class="text-lg text-gray-600">Visit our restaurant for an amazing dining experience</p>
            </div>
            
            <div class="rounded-lg overflow-hidden shadow-lg h-96 bg-gray-200 flex items-center justify-center">
                <div class="text-center">
                    <i class="fas fa-map-marked-alt text-6xl text-gray-400 mb-4"></i>
                    <p class="text-gray-600">Interactive Map</p>
                    <p class="text-sm text-gray-500">Map integration coming soon!</p>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="py-12 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Frequently Asked Questions</h2>
                <p class="text-lg text-gray-600">Quick answers to common questions</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="font-semibold text-lg text-gray-900 mb-3">
                        <i class="fas fa-clock text-orange-600 mr-2"></i>
                        What are your delivery hours?
                    </h3>
                    <p class="text-gray-600">
                        We deliver from 10 AM to 11 PM, 7 days a week. Delivery times may vary based on your location and order volume.
                    </p>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="font-semibold text-lg text-gray-900 mb-3">
                        <i class="fas fa-truck text-orange-600 mr-2"></i>
                        What's your delivery area?
                    </h3>
                    <p class="text-gray-600">
                        We deliver within 10 miles of our restaurant. Enter your address during checkout to check if we deliver to your area.
                    </p>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="font-semibold text-lg text-gray-900 mb-3">
                        <i class="fas fa-dollar-sign text-orange-600 mr-2"></i>
                        Is there a delivery fee?
                    </h3>
                    <p class="text-gray-600">
                        Delivery fee is $2.99 for orders under $30. Free delivery for orders $30 and above.
                    </p>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="font-semibold text-lg text-gray-900 mb-3">
                        <i class="fas fa-credit-card text-orange-600 mr-2"></i>
                        What payment methods do you accept?
                    </h3>
                    <p class="text-gray-600">
                        We accept all major credit cards, debit cards, and digital payments like Apple Pay and Google Pay.
                    </p>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="font-semibold text-lg text-gray-900 mb-3">
                        <i class="fa-leaf text-orange-600 mr-2"></i>
                        Do you have vegetarian options?
                    </h3>
                    <p class="text-gray-600">
                        Yes! We have extensive vegetarian and vegan options. Look for the 🥗 and 🌱 symbols on our menu.
                    </p>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="font-semibold text-lg text-gray-900 mb-3">
                        <i class="fas fa-undo text-orange-600 mr-2"></i>
                        What's your cancellation policy?
                    </h3>
                    <p class="text-gray-600">
                        Free cancellation up to 30 minutes after order placement. After that, a 50% fee may apply.
                    </p>
                </div>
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
                        <li><a href="about.php" class="text-gray-400 hover:text-white">About Us</a></li>
                        <li><a href="new_menu.php" class="text-gray-400 hover:text-white">Menu</a></li>
                        <li><a href="offers.php" class="text-gray-400 hover:text-white">Offers</a></li>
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
</body>
</html>