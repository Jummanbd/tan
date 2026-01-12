<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $edit_mode ? 'Edit' : 'Add'; ?> Category - Restaurant Menu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <?php include 'header.php'; ?>

    <main class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <div class="px-4 py-6 sm:px-0 max-w-2xl mx-auto">
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-medium text-gray-900">
                        <?php echo $edit_mode ? 'Edit Category' : 'Add New Category'; ?>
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

                <form method="POST" action="categories_handler.php" class="px-6 py-4 space-y-6">
                    <input type="hidden" name="action" value="<?php echo $edit_mode ? 'edit' : 'add'; ?>">
                    <?php if ($edit_mode): ?>
                        <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                    <?php endif; ?>
                    <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">

                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700">
                            Category Name *
                        </label>
                        <input 
                            type="text" 
                            id="name" 
                            name="name" 
                            required
                            value="<?php echo $edit_mode ? htmlspecialchars($category['name']) : ''; ?>"
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                            placeholder="Enter category name"
                        >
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
                            placeholder="Enter category description"
                        ><?php echo $edit_mode ? htmlspecialchars($category['description']) : ''; ?></textarea>
                    </div>

                    <div>
                        <label for="parent_id" class="block text-sm font-medium text-gray-700">
                            Parent Category
                        </label>
                        <select 
                            id="parent_id" 
                            name="parent_id"
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                        >
                            <option value="">None (Main Category)</option>
                            <?php foreach ($parent_categories as $parent): ?>
                                <?php if (!$edit_mode || $parent['id'] != $category['id']): ?>
                                    <option value="<?php echo $parent['id']; ?>" <?php echo ($edit_mode && $category['parent_id'] == $parent['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($parent['name']); ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <p class="mt-1 text-sm text-gray-500">Select a parent category to create a subcategory</p>
                    </div>

                    <div>
                        <label for="sort_order" class="block text-sm font-medium text-gray-700">
                            Display Order
                        </label>
                        <input 
                            type="number" 
                            id="sort_order" 
                            name="sort_order" 
                            min="0"
                            value="<?php echo $edit_mode ? $category['sort_order'] : 0; ?>"
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                        >
                        <p class="mt-1 text-sm text-gray-500">Lower numbers appear first</p>
                    </div>

                    <div>
                        <div class="flex items-center">
                            <input 
                                type="checkbox" 
                                id="is_active" 
                                name="is_active"
                                <?php echo (!$edit_mode || $category['is_active']) ? 'checked' : ''; ?>
                                class="h-4 w-4 text-purple-600 focus:ring-purple-500 border-gray-300 rounded"
                            >
                            <label for="is_active" class="ml-2 block text-sm text-gray-700">
                                Active
                            </label>
                        </div>
                        <p class="mt-1 text-sm text-gray-500">Only active categories will be shown on the menu</p>
                    </div>

                    <div class="flex justify-end space-x-3">
                        <a href="categories.php" class="bg-gray-300 text-gray-800 px-4 py-2 rounded-md hover:bg-gray-400 text-sm">
                            Cancel
                        </a>
                        <button type="submit" class="bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-700 text-sm">
                            <?php echo $edit_mode ? 'Update Category' : 'Add Category'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>