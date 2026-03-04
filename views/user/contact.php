<?php
/**
 * Contact Page
 * 
 * Professional contact page with TailwindCSS design
 * Contact form validation and email sending
 * Integrates with existing contact management system
 * 
 * @package RestaurantDelivery\views\user
 * @author RestaurantDelivery Team
 * @version 1.0.0
 */

// Include required files
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../core/Helpers.php';

// Initialize session using Session class
Session::init();
require_once __DIR__ . '/../../config/constants.php';

// Initialize variables
$errors = [];
$success = false;

// Get messages from session flash first
$flash = Helpers::getFlashMessage();
if ($flash) {
    $error = $flash['type'] === FLASH_ERROR ? $flash['message'] : null;
    $successMsg = $flash['type'] === FLASH_SUCCESS ? $flash['message'] : null;
} else {
    // Get messages from URL as fallback
    $error = $_GET['error'] ?? null;
    $successMsg = $_GET['success'] ?? null;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'] ?? '';
    
    // Basic validation
    if (empty($name)) {
        $errors['name'] = VALIDATION_REQUIRED;
    }
    
    if (empty($email)) {
        $errors['email'] = VALIDATION_EMAIL;
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = VALIDATION_EMAIL;
    }
    
    if (empty($message)) {
        $errors['message'] = VALIDATION_REQUIRED;
    }
    
    // If there are validation errors, include them in session flash
    if (!empty($errors)) {
        require_once __DIR__ . '/../../core/Helpers.php';
        Helpers::setErrorMessage('Please fix the following errors: ' . implode(', ', $errors));
        header('Location: ' . BASE_URL . '/contact');
        exit;
    }
    
    // Process the contact (you can implement email sending here)
    try {
        // For demo purposes, just show success message
        require_once __DIR__ . '/../../core/Helpers.php';
        Helpers::setSuccessMessage('Thank you for contacting us! We will get back to you soon.');
        header('Location: ' . BASE_URL . '/contact?success=Thank you for contacting us!');
        exit;
        
    } catch (Exception $e) {
        require_once __DIR__ . '/../../core/Helpers.php';
        Helpers::setErrorMessage('An error occurred while sending your message. Please try again.');
        header('Location: ' . BASE_URL . '/contact?error=Message failed to send');
        exit;
    }
}

// Include header
include_once __DIR__ . '/../layout/header.php';
?>

<!-- Contact Content -->
<div class="min-h-screen bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-4xl mx-auto">
        <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
            <div class="px-8 py-6 sm:px-10">
                <div class="text-center mb-8">
                    <h1 class="text-4xl font-bold text-gray-900 mb-4">Contact Us</h1>
                    <p class="text-lg text-gray-600 mb-8">We'd love to hear from you! Please fill out the form below and we'll get back to you as soon as possible.</p>
                </div>

                <!-- Flash Messages -->
                <?php if ($error): ?>
                    <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-circle mr-3"></i>
                            <p class="font-medium"><?= htmlspecialchars($error) ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-check-circle mr-3"></i>
                            <p class="font-medium"><?= htmlspecialchars($success) ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="space-y-6">
                        <div>
                            <form method="POST" class="space-y-6">
                                <div>
                                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Full Name *</label>
                                    <input type="text" 
                                           id="name" 
                                           name="name" 
                                           value="<?= htmlspecialchars($name) ?>" 
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-colors duration-200" 
                                           required>
                                </div>

                                <div>
                                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email Address *</label>
                                    <input type="email" 
                                           id="email" 
                                           name="email" 
                                           value="<?= htmlspecialchars($email) ?>" 
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-colors duration-200" 
                                           required>
                                </div>

                                <div>
                                    <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">Phone Number</label>
                                    <input type="tel" 
                                           id="phone" 
                                           name="phone" 
                                           value="<?= htmlspecialchars($phone) ?>" 
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-colors duration-200">
                                </div>

                                <div>
                                    <label for="subject" class="block text-sm font-medium text-gray-700 mb-2">Subject</label>
                                    <input type="text" 
                                           id="subject" 
                                           name="subject" 
                                           value="<?= htmlspecialchars($subject) ?>" 
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-colors duration-200">
                                </div>

                                <div>
                                    <label for="message" class="block text-sm font-medium text-gray-700 mb-2">Message *</label>
                                    <textarea id="message" 
                                              name="message" 
                                              rows="6" 
                                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-colors duration-200" 
                                              required><?= htmlspecialchars($message) ?></textarea>
                                </div>

                                <div class="flex justify-center">
                                    <button type="submit" 
                                            class="w-full bg-orange-600 text-white py-3 px-6 rounded-lg font-medium hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition-colors duration-200">
                                        <i class="fas fa-paper-plane mr-2"></i>
                                        Send Message
                                    </button>
                                </div>
                            </form>
                        </div>

                        <div>
                            <h3 class="text-xl font-semibold text-gray-900 mb-4">Contact Information</h3>
                            
                            <div class="space-y-4">
                                <div class="flex items-center space-x-4">
                                    <div class="flex items-center justify-center h-12 w-12">
                                        <div class="bg-orange-100 rounded-full flex items-center justify-center">
                                            <i class="fas fa-phone text-orange-600 text-xl"></i>
                                        </div>
                                        <div class="ml-4">
                                            <p class="font-medium text-gray-900">Phone</p>
                                            <p class="text-lg text-orange-600 font-bold">+1 234 567 8900</p>
                                        </div>
                                    </div>

                                    <div class="flex items-center space-x-4">
                                        <div class="flex items-center justify-center h-12 w-12">
                                            <div class="bg-orange-100 rounded-full flex items-center justify-center">
                                                <i class="fas fa-envelope text-orange-600 text-xl"></i>
                                            </div>
                                            <div class="ml-4">
                                                <p class="font-medium text-gray-900">Email</p>
                                                <p class="text-lg text-orange-600 font-bold">info@restaurant.com</p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center space-x-4">
                                        <div class="flex items-center justify-center h-12 w-12">
                                            <div class="bg-orange-100 rounded-full flex items-center justify-center">
                                                <i class="fas fa-map-marker-alt text-orange-600 text-xl"></i>
                                            </div>
                                            <div class="ml-4">
                                                <p class="font-medium text-gray-900">Address</p>
                                                <p class="text-lg text-orange-600 font-bold">123 Restaurant St, City</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../layout/footer.php'; ?>