<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $edit_mode ? 'Edit' : 'Add'; ?> Menu Item - Restaurant Menu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <?php include 'header.php'; ?>

    <main class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <div class="px-4 py-6 sm:px-0 max-w-3xl mx-auto">
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-medium text-gray-900">
                        <?php echo $edit_mode ? 'Edit Menu Item' : 'Add New Menu Item'; ?>
                    </h2>
                </div>

                <?php if (isset($errors) && !empty($errors)): ?>
                    <div class="px-6 py-4 bg-red-50 border-l-4 border-red-400">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-exclamation-circle text-red-400"></i>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-red-800">Error</h3>
                                <div class="mt-2 text-sm text-red-700">
                                    <?php foreach ($errors as $error): ?>
                                        <p><?php echo htmlspecialchars($error); ?></p>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="menu_items_handler.php" enctype="multipart/form-data" class="px-6 py-4 space-y-6">
                    <input type="hidden" name="action" value="<?php echo $edit_mode ? 'edit' : 'add'; ?>">
                    <?php if ($edit_mode): ?>
                        <input type="hidden" name="item_id" value="<?php echo $menu_item['id']; ?>">
                        <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($menu_item['image_url']); ?>">
                    <?php endif; ?>
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700">
                                Item Name *
                            </label>
                            <input 
                                type="text" 
                                id="name" 
                                name="name" 
                                required
                                value="<?php echo $edit_mode ? htmlspecialchars($menu_item['name']) : ''; ?>"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                                placeholder="Enter item name"
                            >
                        </div>

                        <div>
                            <label for="category_id" class="block text-sm font-medium text-gray-700">
                                Category *
                            </label>
                            <select 
                                id="category_id" 
                                name="category_id"
                                required
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                            >
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" <?php echo ($edit_mode && $menu_item['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700">
                            Description
                        </label>
                        <textarea 
                            id="description" 
                            name="description" 
                            rows="3"
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                            placeholder="Enter item description"
                        ><?php echo $edit_mode ? htmlspecialchars($menu_item['description']) : ''; ?></textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label for="price" class="block text-sm font-medium text-gray-700">
                                Price (₹) *
                            </label>
                            <input 
                                type="number" 
                                id="price" 
                                name="price" 
                                step="0.01"
                                min="0"
                                required
                                value="<?php echo $edit_mode ? $menu_item['price'] : ''; ?>"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                                placeholder="0.00"
                            >
                        </div>

                        <div>
                            <label for="discount_percentage" class="block text-sm font-medium text-gray-700">
                                Discount (%)
                            </label>
                            <input 
                                type="number" 
                                id="discount_percentage" 
                                name="discount_percentage" 
                                step="0.01"
                                min="0"
                                max="100"
                                value="<?php echo ($edit_mode && isset($menu_item['discount_percentage'])) ? $menu_item['discount_percentage'] : '0'; ?>"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                                placeholder="0.00"
                            >
                        </div>

                        <div>
                            <label for="sort_order" class="block text-sm font-medium text-gray-700">
                                Sort Order
                            </label>
                            <input 
                                type="number" 
                                id="sort_order" 
                                name="sort_order" 
                                min="0"
                                value="<?php echo ($edit_mode && isset($menu_item['sort_order'])) ? $menu_item['sort_order'] : '0'; ?>"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                                placeholder="0"
                            >
                        </div>
                    </div>

                    

                    <div>
                        <label for="image" class="block text-sm font-medium text-gray-700">
                            Item Image
                        </label>
                        <input 
                            type="file" 
                            id="image" 
                            name="image"
                            accept="image/*"
                            class="mt-1 block w-full text-sm text-gray-500
                                   file:mr-4 file:py-2 file:px-4
                                   file:rounded-md file:border-0
                                   file:text-sm file:font-semibold
                                   file:bg-purple-50 file:text-purple-700
                                   hover:file:bg-purple-100"
                        >
                        <?php if ($edit_mode && isset($menu_item['image_url']) && $menu_item['image_url']): ?>
                            <div class="mt-2">
                                <p class="text-sm text-gray-500">Current image:</p>
                                <img src="../<?php echo htmlspecialchars($menu_item['image_url']); ?>" 
                                     alt="Current image" 
                                     class="h-20 w-20 rounded object-cover mt-1">
                            </div>
                        <?php endif; ?>
                        <p class="mt-1 text-sm text-gray-500">Allowed: JPG, PNG, WebP (Max 5MB)</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-3">Diet Type</label>
                            <div class="flex items-center space-x-6">
                                <div class="flex items-center">
                                    <input 
                                        type="radio" 
                                        id="veg" 
                                        name="diet_type" 
                                        value="veg"
                                        <?php echo ($edit_mode && isset($menu_item['is_veg']) && $menu_item['is_veg']) || !$edit_mode ? 'checked' : ''; ?>
                                        class="h-4 w-4 text-purple-600 focus:ring-purple-500 border-gray-300"
                                        onchange="document.getElementById('is_veg_hidden').value='1';"
                                    >
                                    <label for="veg" class="ml-2 block text-sm text-gray-700">
                                        <i class="fas fa-leaf text-green-600 mr-1"></i> Vegetarian
                                    </label>
                                </div>
                                <div class="flex items-center">
                                    <input 
                                        type="radio" 
                                        id="non_veg" 
                                        name="diet_type" 
                                        value="non_veg"
                                        <?php echo ($edit_mode && isset($menu_item['is_veg']) && !$menu_item['is_veg']) ? 'checked' : ''; ?>
                                        class="h-4 w-4 text-purple-600 focus:ring-purple-500 border-gray-300"
                                        onchange="document.getElementById('is_veg_hidden').value='0';"
                                    >
                                    <label for="non_veg" class="ml-2 block text-sm text-gray-700">
                                        <i class="fas fa-drumstick-bite text-red-600 mr-1"></i> Non-Vegetarian
                                    </label>
                                </div>
                            </div>
                            <input type="hidden" name="is_veg" id="is_veg_hidden" value="<?php echo ($edit_mode && isset($menu_item['is_veg']) && $menu_item['is_veg']) || !$edit_mode ? '1' : '0'; ?>">
                        </div>

                        <div>
                            <label for="stock_status" class="block text-sm font-medium text-gray-700">
                                Stock Status
                            </label>
                            <select 
                                id="stock_status" 
                                name="stock_status"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                            >
                                <option value="in_stock" <?php echo ($edit_mode && isset($menu_item['stock_status']) && $menu_item['stock_status'] === 'in_stock') || !$edit_mode ? 'selected' : ''; ?>>In Stock</option>
                                <option value="limited" <?php echo ($edit_mode && isset($menu_item['stock_status']) && $menu_item['stock_status'] === 'limited') ? 'selected' : ''; ?>>Limited Stock</option>
                                <option value="out_of_stock" <?php echo ($edit_mode && isset($menu_item['stock_status']) && $menu_item['stock_status'] === 'out_of_stock') ? 'selected' : ''; ?>>Out of Stock</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="flex items-center">
                            <input 
                                type="checkbox" 
                                id="availability" 
                                name="availability"
                                <?php echo (!$edit_mode || (isset($menu_item['availability']) && $menu_item['availability'])) ? 'checked' : ''; ?>
                                class="h-4 w-4 text-purple-600 focus:ring-purple-500 border-gray-300 rounded"
                            >
                            <label for="availability" class="ml-2 block text-sm text-gray-700">
                                Available for order
                            </label>
                        </div>

                        
                    </div>

                    <div class="flex justify-end space-x-3">
                        <a href="menu_items.php" class="bg-gray-300 text-gray-800 px-4 py-2 rounded-md hover:bg-gray-400 text-sm">
                            Cancel
                        </a>
                        <button type="submit" class="bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-700 text-sm">
                            <?php echo $edit_mode ? 'Update Item' : 'Add Item'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>