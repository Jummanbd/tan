<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';

// Check admin authentication
requireAdminAuth();

// Start session for CSRF
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$db = new Database();
$errors = [];
$success = '';

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    
    // CSRF validation
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        $errors[] = "Invalid request. Please try again.";
    } else {
        
        // Get and sanitize input
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $original_price = (float)($_POST['original_price'] ?? $price);
        $food_type = $_POST['food_type'] ?? 'veg';
        $is_available = isset($_POST['is_available']) ? 1 : 0;
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        $preparation_time = (int)($_POST['preparation_time'] ?? 15);
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        // Handle allergens - convert to JSON array or null
        $allergens_input = trim($_POST['allergens'] ?? '');
        if (empty($allergens_input)) {
            $allergens = null;
        } else {
            // Split by comma and create JSON array
            $allergen_array = array_map('trim', explode(',', $allergens_input));
            $allergen_array = array_filter($allergen_array, function($item) {
                return !empty($item);
            });
            $allergens = !empty($allergen_array) ? json_encode($allergen_array, JSON_UNESCAPED_UNICODE) : null;
        }
        
        // Handle nutritional info - convert to JSON object or null
        $nutritional_info_input = trim($_POST['nutritional_info'] ?? '');
        if (empty($nutritional_info_input)) {
            $nutritional_info = null;
        } else {
            // Parse nutritional info into JSON object
            $nutritional_data = [];
            $pairs = explode(',', $nutritional_info_input);
            foreach ($pairs as $pair) {
                $pair = trim($pair);
                if (strpos($pair, ':') !== false) {
                    list($key, $value) = explode(':', $pair, 2);
                    $nutritional_data[trim($key)] = trim($value);
                }
            }
            $nutritional_info = !empty($nutritional_data) ? json_encode($nutritional_data, JSON_UNESCAPED_UNICODE) : null;
        }
        
        // Basic validation
        if (empty($name)) $errors[] = "Name is required.";
        if (empty($category_id)) $errors[] = "Category is required.";
        if ($price <= 0) $errors[] = "Price must be greater than 0.";
        if (!in_array($food_type, ['veg', 'non-veg', 'vegan'])) {
            $errors[] = "Invalid food type selected.";
        }
        if ($preparation_time < 0) $errors[] = "Preparation time must be positive.";
        
        // Handle image upload
        $image_url = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $maxSize = 5 * 1024 * 1024; // 5MB
            
            $fileInfo = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $extension = strtolower($fileInfo);
            
            if (!in_array($extension, $allowedTypes)) {
                $errors[] = "Invalid file type. Only JPG, JPEG, PNG, GIF, and WebP are allowed.";
            } elseif ($_FILES['image']['size'] > $maxSize) {
                $errors[] = "File size too large. Maximum size is 5MB.";
            } else {
                $uploadDir = '../uploads/menu/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $filename = uniqid() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $_FILES['image']['name']);
                $filepath = $uploadDir . $filename;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $filepath)) {
                    $image_url = 'uploads/menu/' . $filename;
                } else {
                    $errors[] = "Failed to upload image.";
                }
            }
        }
        
        if (empty($errors)) {
            try {
                $db->beginTransaction();
                
                $stmt = $db->prepare("
                    INSERT INTO menu_items (name, description, category_id, price, original_price, 
                                            image_url, food_type, is_available, is_featured, 
                                            preparation_time, allergens, nutritional_info, sort_order) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $name, $description, $category_id, $price, $original_price,
                    $image_url, $food_type, $is_available, $is_featured,
                    $preparation_time, $allergens, $nutritional_info, $sort_order
                ]);
                
                $db->commit();
                $success = "Menu item added successfully!";
                
                // Redirect to menu items list
                header('Location: menu_items.php?success=' . urlencode($success));
                exit();
                
            } catch (Exception $e) {
                $db->rollback();
                $errors[] = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Get categories for dropdown
try {
    $stmt = $db->prepare("SELECT id, name FROM menu_categories WHERE is_active = 1 ORDER BY sort_order, name");
    $stmt->execute();
    $categories = $stmt->fetchAll();
} catch (Exception $e) {
    $categories = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Menu Item - Restaurant Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <?php include 'header.php'; ?>

    <main class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <div class="px-4 py-6 sm:px-0">
            <!-- Success/Error Messages -->
            <?php if ($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <i class="fas fa-check-circle mr-2"></i><?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($errors)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <ul class="list-disc list-inside">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Add Menu Item Form -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h1 class="text-2xl font-bold text-gray-900">
                        <i class="fas fa-plus-circle text-purple-600 mr-2"></i>Add New Menu Item
                    </h1>
                </div>

                <form method="POST" enctype="multipart/form-data" class="p-6">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- Left Column -->
                        <div class="space-y-6">
                            <!-- Basic Info -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Item Name *</label>
                                <input type="text" name="name" required
                                       class="w-full border-gray-500 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500"
                                       placeholder="Enter item name"
                                       value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Category *</label>
                                <select name="category_id" required
                                        class="w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500">
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>" <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                                <textarea name="description" rows="4"
                                          class="w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500"
                                          placeholder="Enter item description"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Food Type *</label>
                                <select name="food_type" required
                                        class="w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500">
                                    <option value="veg" <?php echo (isset($_POST['food_type']) && $_POST['food_type'] === 'veg') ? 'selected' : ''; ?>>Vegetarian</option>
                                    <option value="non-veg" <?php echo (isset($_POST['food_type']) && $_POST['food_type'] === 'non-veg') ? 'selected' : ''; ?>>Non-Vegetarian</option>
                                    <option value="vegan" <?php echo (isset($_POST['food_type']) && $_POST['food_type'] === 'vegan') ? 'selected' : ''; ?>>Vegan</option>
                                </select>
                            </div>
                        </div>

                        <!-- Right Column -->
                        <div class="space-y-6">
                            <!-- Pricing -->
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Price (₹) *</label>
                                    <input type="number" name="price" step="0.01" min="0" required
                                           class="w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500"
                                           placeholder="0.00"
                                           value="<?php echo isset($_POST['price']) ? htmlspecialchars($_POST['price']) : ''; ?>">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Original Price (₹)</label>
                                    <input type="number" name="original_price" step="0.01" min="0"
                                           class="w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500"
                                           placeholder="0.00"
                                           value="<?php echo isset($_POST['original_price']) ? htmlspecialchars($_POST['original_price']) : ''; ?>">
                                </div>
                            </div>

                            <!-- Additional Settings -->
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Preparation Time (min)</label>
                                    <input type="number" name="preparation_time" min="1"
                                           class="w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500"
                                           placeholder="15"
                                           value="<?php echo isset($_POST['preparation_time']) ? htmlspecialchars($_POST['preparation_time']) : '15'; ?>">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Sort Order</label>
                                    <input type="number" name="sort_order" min="0"
                                           class="w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500"
                                           placeholder="0"
                                           value="<?php echo isset($_POST['sort_order']) ? htmlspecialchars($_POST['sort_order']) : '0'; ?>">
                                </div>
                            </div>

                            <!-- Checkboxes -->
                            <div class="space-y-3">
                                <div class="flex items-center">
                                    <input type="checkbox" name="is_available" id="is_available" value="1"
                                           class="h-4 w-4 text-purple-600 focus:ring-purple-500 border-gray-300 rounded"
                                           <?php echo (isset($_POST['is_available']) && $_POST['is_available']) ? 'checked' : ''; ?>>
                                    <label for="is_available" class="ml-2 text-sm text-gray-700">
                                        <i class="fas fa-check-circle mr-1"></i>Available for Order
                                    </label>
                                </div>
                                <div class="flex items-center">
                                    <input type="checkbox" name="is_featured" id="is_featured" value="1"
                                           class="h-4 w-4 text-purple-600 focus:ring-purple-500 border-gray-300 rounded"
                                           <?php echo (isset($_POST['is_featured']) && $_POST['is_featured']) ? 'checked' : ''; ?>>
                                    <label for="is_featured" class="ml-2 text-sm text-gray-700">
                                        <i class="fas fa-star mr-1"></i>Featured Item
                                    </label>
                                </div>
                            </div>

                            <!-- Text Areas -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Allergens</label>
                                <textarea name="allergens" rows="2"
                                          class="w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500"
                                          placeholder="e.g., Nuts, Dairy, Gluten"><?php echo isset($_POST['allergens']) ? htmlspecialchars($_POST['allergens']) : ''; ?></textarea>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Nutritional Info</label>
                                <textarea name="nutritional_info" rows="2"
                                          class="w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500"
                                          placeholder="e.g., Calories: 250, Protein: 15g"><?php echo isset($_POST['nutritional_info']) ? htmlspecialchars($_POST['nutritional_info']) : ''; ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Image Upload -->
                    <div class="mt-6 border-t pt-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Item Image</label>
                        <div class="flex items-center space-x-4">
                            <div class="flex-1">
                                <input type="file" name="image" accept="image/*"
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500">
                                <p class="text-xs text-gray-500 mt-1">
                                    Accepts: JPG, JPEG, PNG, GIF, WebP (Max 5MB)
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="mt-8 flex justify-end space-x-4">
                        <a href="menu_items.php" 
                           class="px-6 py-2 border border-gray-300 rounded-md shadow-sm text-gray-700 hover:bg-gray-50">
                            <i class="fas fa-times mr-2"></i>Cancel
                        </a>
                        <button type="submit" 
                                class="px-6 py-2 bg-purple-600 text-white rounded-md shadow-sm hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <i class="fas fa-save mr-2"></i>Add Menu Item
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const name = document.querySelector('input[name="name"]').value.trim();
            const category = document.querySelector('select[name="category_id"]').value;
            const price = parseFloat(document.querySelector('input[name="price"]').value) || 0;
            
            if (!name) {
                alert('Item name is required');
                e.preventDefault();
                return;
            }
            
            if (!category) {
                alert('Please select a category');
                e.preventDefault();
                return;
            }
            
            if (price <= 0) {
                alert('Price must be greater than 0');
                e.preventDefault();
                return;
            }
        });
    </script>
</body>
</html>