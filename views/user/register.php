<?php
/**
 * User Registration Page
 * 
 * Professional registration form with TailwindCSS design
 * Creates user accounts in restaurantsix_menu.users table
 * 
 * @package RestaurantDelivery\views\user
 * @author RestaurantDelivery Team
 * @version 1.0.0
 */

// Professional redirect for direct .php access to maintain clean URLs
// If someone accesses register.php directly, redirect to clean URL
$request_uri = $_SERVER['REQUEST_URI'] ?? '';
$script_name = $_SERVER['SCRIPT_NAME'] ?? '';

// Check if this is direct access to register.php
if (strpos($request_uri, 'register.php') !== false || strpos($script_name, 'register.php') !== false) {
    // Get query parameters to preserve them
    $query_string = $_SERVER['QUERY_STRING'] ?? '';
    $redirect_url = BASE_URL . '/register';
    
    if (!empty($query_string)) {
        $redirect_url .= '?' . $query_string;
    }
    
    header('Location: ' . $redirect_url);
    exit();
}

// Start session first before any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/constants.php';

// Redirect if already logged in
if (isset($_SESSION[SESSION_USER_ID]) && !empty($_SESSION[SESSION_USER_ID])) {
    header('Location: ' . BASE_URL . '/');
    exit;
}

// Get any error or success messages from URL
$error = $_GET['error'] ?? null;
$success = $_GET['success'] ?? null;

// Initialize Auth for CSRF token generation
require_once __DIR__ . '/../../core/Auth.php';
$auth = new Auth();

// Generate CSRF token using Auth class
$csrf_token = $auth->generateCsrfToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Create your account and start ordering delicious food online">
    <meta name="robots" content="noindex, nofollow">
    <title>Register - Restaurant Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'custom-color-1': '#235402',
                        'custom-color-2': '#386424',
                        'custom-color-3': '#77966b',
                        'custom-color-4': '#b9c9b3',
                        'custom-color-5': '#8da783',
                        'custom-color-6': '#EF4444',
                        'custom-color-7': '#DC2626'
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .register-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .form-input:focus {
            border-color: #386424;
            box-shadow: 0 0 0 3px rgba(56, 100, 36, 0.1);
        }
        .social-btn {
            transition: all 0.3s ease;
        }
        .social-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .password-strength-bar {
            transition: width 0.3s ease, background-color 0.3s ease;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    
    <!-- Background Pattern -->
    <div class="absolute inset-0 z-0">
        <div class="absolute inset-0 bg-gradient-to-br from-orange-50 via-white to-purple-50 opacity-70"></div>
        <div class="absolute inset-0" style="background-image: url('data:image/svg+xml,%3Csvg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"%3E%3Cg fill="none" fill-rule="evenodd"%3E%3Cg fill="%23ea580c" fill-opacity="0.03"%3E%3Cpath d="M36 34v-4h-2v4h-4v2h4v-4h4v2h-4zm0-30V0h-2v4h-4v2h4v2h4V6h4V4h-4zm0-30V0h-2v4h-4v2h4v2H6zm6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');"></div>
    </div>
    
    <!-- Register Container -->
    <div class="relative z-10 w-full max-w-md">
        
        <!-- Logo and Brand -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-custom-color-2 rounded-full mb-4 shadow-lg">
                <i class="fas fa-user-plus text-white text-3xl"></i>
            </div>
            <h2 class="text-3xl font-bold text-gray-900 mb-2">Create Account</h2>
            <p class="text-gray-600">Join us and start ordering delicious food</p>
        </div>

        <!-- Register Form Card -->
        <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
            
            <!-- Alert Messages -->
            <?php if ($error): ?>
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-0">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-circle text-red-500"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-red-700">
                                <?= htmlspecialchars($error) ?>
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-0">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-circle text-green-500"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-green-700">
                                <?= htmlspecialchars($success) ?>
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Registration Form -->
            <form id="registerForm" action="<?= BASE_URL ?>/register" method="POST" class="p-8">
                
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                
                <!-- Name Field -->
                <div class="mb-6">
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user text-gray-400 mr-2"></i>Full Name
                    </label>
                    <input 
                        type="text" 
                        id="name" 
                        name="name" 
                        required
                        class="form-input w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition duration-200"
                        placeholder="Enter your full name"
                        autocomplete="name"
                    >
                    <span class="text-xs text-gray-500 mt-1 hidden" id="name-error"></span>
                </div>

                <!-- Email Field -->
                <div class="mb-6">
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-envelope text-gray-400 mr-2"></i>Email Address
                    </label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        required
                        class="form-input w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition duration-200"
                        placeholder="Enter your email address"
                        autocomplete="email"
                    >
                    <span class="text-xs text-gray-500 mt-1 hidden" id="email-error"></span>
                </div>

                <!-- Phone Field -->
                <div class="mb-6">
                    <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-phone text-gray-400 mr-2"></i>Phone Number
                    </label>
                    <input 
                        type="tel" 
                        id="phone" 
                        name="phone" 
                        required
                        class="form-input w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition duration-200"
                        placeholder="Enter your phone number"
                        autocomplete="tel"
                    >
                    <span class="text-xs text-gray-500 mt-1 hidden" id="phone-error"></span>
                </div>

                <!-- Password Field -->
                <div class="mb-6">
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-lock text-gray-400 mr-2"></i>Password
                    </label>
                    <div class="relative">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            required
                            class="form-input w-full px-4 py-3 pr-12 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition duration-200"
                            placeholder="Create a strong password"
                            autocomplete="new-password"
                        >
                        <button 
                            type="button" 
                            id="togglePassword"
                            class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600 focus:outline-none"
                        >
                            <i class="fas fa-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                    <!-- Password Strength Indicator -->
                    <div class="mt-2">
                        <div class="h-2 bg-gray-200 rounded-full overflow-hidden">
                            <div id="passwordStrength" class="password-strength-bar h-full w-0"></div>
                        </div>
                        <span id="strengthText" class="text-xs text-gray-500 mt-1"></span>
                    </div>
                    <span class="text-xs text-gray-500 mt-1 hidden" id="password-error"></span>
                </div>

                <!-- Confirm Password Field -->
                <div class="mb-6">
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-lock text-gray-400 mr-2"></i>Confirm Password
                    </label>
                    <div class="relative">
                        <input 
                            type="password" 
                            id="password_confirmation" 
                            name="password_confirmation" 
                            required
                            class="form-input w-full px-4 py-3 pr-12 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition duration-200"
                            placeholder="Confirm your password"
                            autocomplete="new-password"
                        >
                        <button 
                            type="button" 
                            id="toggleConfirmPassword"
                            class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600 focus:outline-none"
                        >
                            <i class="fas fa-eye" id="confirmEyeIcon"></i>
                        </button>
                    </div>
                    <span class="text-xs text-gray-500 mt-1 hidden" id="password_confirmation-error"></span>
                </div>

                <!-- Terms and Privacy -->
                <div class="mb-6">
                    <div class="flex items-start">
                        <input 
                            type="checkbox" 
                            id="terms" 
                            name="terms" 
                            required
                            class="h-4 w-4 text-custom-color-2 focus:ring-orange-500 border-gray-300 rounded mt-1"
                        >
                        <label for="terms" class="ml-2 block text-sm text-gray-700">
                            I agree to the <a href="#" class="text-custom-color-2 hover:text-orange-500">Terms of Service</a> and 
                            <a href="#" class="text-custom-color-2 hover:text-orange-500">Privacy Policy</a>
                        </label>
                    </div>
                </div>

                <!-- Submit Button -->
                <button 
                    type="submit" 
                    id="submitBtn"
                    class="w-full bg-custom-color-2 text-white py-3 px-4 rounded-lg font-semibold hover:bg-custom-color-3 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition duration-200 transform hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <i class="fas fa-user-plus mr-2"></i>
                    <span id="submitText">Create Account</span>
                </button>
            </form>
        </div>

        <!-- Login Link -->
        <div class="mt-6 text-center">
            <p class="text-sm text-gray-600">
                Already have an account? 
                <a href="<?= BASE_URL ?>/login" class="font-medium text-custom-color-2 hover:text-orange-500 transition duration-200">
                    Sign in here
                </a>
            </p>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
        <div class="bg-white rounded-lg p-6 flex flex-col items-center">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-custom-color-2 mb-4"></div>
            <p class="text-gray-700">Creating your account...</p>
        </div>
    </div>

    <script>
        // Form elements
        const registerForm = document.getElementById('registerForm');
        const nameInput = document.getElementById('name');
        const emailInput = document.getElementById('email');
        const phoneInput = document.getElementById('phone');
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('password_confirmation');
        const termsCheckbox = document.getElementById('terms');
        const submitBtn = document.getElementById('submitBtn');
        const submitText = document.getElementById('submitText');
        const loadingOverlay = document.getElementById('loadingOverlay');
        
        // Password visibility elements
        const togglePassword = document.getElementById('togglePassword');
        const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
        const eyeIcon = document.getElementById('eyeIcon');
        const confirmEyeIcon = document.getElementById('confirmEyeIcon');

        // Password visibility toggles
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            if (type === 'text') {
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        });

        toggleConfirmPassword.addEventListener('click', function() {
            const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmPasswordInput.setAttribute('type', type);
            
            if (type === 'text') {
                confirmEyeIcon.classList.remove('fa-eye');
                confirmEyeIcon.classList.add('fa-eye-slash');
            } else {
                confirmEyeIcon.classList.remove('fa-eye-slash');
                confirmEyeIcon.classList.add('fa-eye');
            }
        });

        // Password strength checker
        function checkPasswordStrength(password) {
            let strength = 0;
            let feedback = '';

            if (password.length >= 8) strength++;
            if (password.match(/[a-z]+/)) strength++;
            if (password.match(/[A-Z]+/)) strength++;
            if (password.match(/[0-9]+/)) strength++;
            if (password.match(/[@$#&!]+/)) strength++;

            const strengthBar = document.getElementById('passwordStrength');
            const strengthText = document.getElementById('strengthText');

            strengthBar.className = 'password-strength-bar h-full';

            switch (strength) {
                case 0:
                case 1:
                    strengthBar.style.width = '20%';
                    strengthBar.style.backgroundColor = '#ef4444';
                    feedback = 'Very Weak';
                    break;
                case 2:
                    strengthBar.style.width = '40%';
                    strengthBar.style.backgroundColor = '#f59e0b';
                    feedback = 'Weak';
                    break;
                case 3:
                    strengthBar.style.width = '60%';
                    strengthBar.style.backgroundColor = '#eab308';
                    feedback = 'Fair';
                    break;
                case 4:
                    strengthBar.style.width = '80%';
                    strengthBar.style.backgroundColor = '#84cc16';
                    feedback = 'Strong';
                    break;
                case 5:
                    strengthBar.style.width = '100%';
                    strengthBar.style.backgroundColor = '#22c55e';
                    feedback = 'Very Strong';
                    break;
            }

            strengthText.textContent = feedback;
            strengthText.className = `text-xs mt-1 ${
                strength <= 2 ? 'text-red-500' :
                strength <= 3 ? 'text-yellow-500' :
                'text-green-500'
            }`;

            return strength;
        }

        // Professional real-time validation functions
        const errors = {
            name: null,
            email: null,
            phone: null,
            password: null,
            password_confirmation: null,
            terms: null
        };
        
        function validateField(field, value, rules) {
            for (const rule of rules) {
                if (!rule.test(value)) {
                    return rule.message;
                }
            }
            return null;
        }
        
        // Validation rules
        const validationRules = {
            name: [
                { test: v => v && v.trim().length >= 2, message: 'Name must be at least 2 characters' },
                { test: v => v && v.trim().length <= 100, message: 'Name cannot exceed 100 characters' },
                { test: v => v && /^[a-zA-Z\s\-\'\.]+$/.test(v.trim()), message: 'Name can only contain letters, spaces, hyphens, apostrophes, and periods' }
            ],
            email: [
                { test: v => v && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()), message: 'Please enter a valid email address' },
                { test: v => v && v.trim().length <= 254, message: 'Email cannot exceed 254 characters' }
            ],
            phone: [
                { test: v => v && /^[0-9]{10,15}$/.test(v.trim()), message: 'Please enter a valid phone number (10-15 digits)' }
            ],
            password: [
                { test: v => v && v.length >= 8, message: 'Password must be at least 8 characters' },
                { test: v => v && v.length <= 128, message: 'Password cannot exceed 128 characters' },
                { test: v => v && /(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$#&!])/.test(v), message: 'Password must contain lowercase, uppercase, number, and special character' }
            ]
        };
        
        // Professional real-time validation
        function validateAllFields() {
            let isValid = true;
            
            errors.name = validateField(nameInput, nameInput.value.trim(), validationRules.name);
            errors.email = validateField(emailInput, emailInput.value.trim(), validationRules.email);
            errors.phone = validateField(phoneInput, phoneInput.value.trim(), validationRules.phone);
            errors.password = validateField(passwordInput, passwordInput.value, validationRules.password);
            errors.password_confirmation = confirmPasswordInput.value.trim() === passwordInput.value ? null : 'Passwords do not match';
            errors.terms = termsCheckbox.checked ? null : 'You must accept the terms and conditions';
            
            // Update UI with validation results
            Object.keys(errors).forEach(field => {
                const input = document.getElementById(field);
                const errorElement = document.getElementById(field + '-error');
                
                if (errors[field]) {
                    errorElement.textContent = errors[field];
                    errorElement.classList.remove('hidden');
                    errorElement.classList.remove('text-green-600');
                    errorElement.classList.add('text-red-600');
                    input.classList.add('border-red-500');
                    input.classList.remove('border-green-500');
                    isValid = false;
                } else {
                    errorElement.textContent = '';
                    errorElement.classList.add('hidden');
                    errorElement.classList.remove('text-red-600');
                    input.classList.remove('border-red-500');
                }
            });
            
            return isValid;
        }

        // Real-time validation using professional validation functions
        nameInput.addEventListener('blur', () => validateAllFields());
        emailInput.addEventListener('blur', () => validateAllFields());
        phoneInput.addEventListener('blur', () => validateAllFields());
        passwordInput.addEventListener('input', function() {
            checkPasswordStrength(this.value);
            validateAllFields();
        });
        confirmPasswordInput.addEventListener('blur', () => validateAllFields());

        // Form submission
        registerForm.addEventListener('submit', function(e) {
            // Professional validation using new validation system
            const isValid = validateAllFields();

            if (!isValid) {
                e.preventDefault();
                return false;
            }

            // Check terms acceptance
            if (!termsCheckbox.checked) {
                e.preventDefault();
                alert('Please accept terms and conditions to continue.');
                return false;
            }

            // Show loading state
            submitBtn.disabled = true;
            submitText.textContent = 'Creating Account...';
            loadingOverlay.classList.remove('hidden');

            // Allow form to submit normally - let server handle redirect
            return true;
        });

        // Clear error states on input
        [nameInput, emailInput, phoneInput, passwordInput, confirmPasswordInput].forEach(input => {
            input.addEventListener('input', function() {
                const errorId = this.id + '-error';
                const errorElement = document.getElementById(errorId);
                if (errorElement) {
                    errorElement.classList.add('hidden');
                    this.classList.remove('border-red-500', 'border-green-500');
                }
            });
        });

        // Auto-focus on name field
        nameInput.focus();

        // Check for OAuth errors on page load
        const urlParams = new URLSearchParams(window.location.search);
        const oauthError = urlParams.get('error');
        
        if (oauthError) {
            if (typeof window.showNotification === 'function') {
                window.showNotification(decodeURIComponent(oauthError), 'error');
            }
            
            // Clean URL
            const cleanUrl = window.location.pathname;
            window.history.replaceState({}, document.title, cleanUrl);
        }
    </script>
    <script src="<?= BASE_URL ?>/public/js/main.js"></script>
</body>
</html>