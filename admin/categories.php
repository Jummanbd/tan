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

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        die('CSRF token validation failed');
    }
    
    if ($action === 'delete') {
        $category_id = $_POST['category_id'] ?? 0;
        
        if ($category_id > 0) {
            try {
                // Check if category has child categories
                $check_children = $db->prepare("SELECT COUNT(*) as count FROM menu_categories WHERE parent_id = ?");
                $check_children->execute([$category_id]);
                $children_count = $check_children->fetch()['count'];
                
                if ($children_count > 0) {
                    $error_message = "Cannot delete category with subcategories. Please delete subcategories first.";
                } else {
                    // Delete the category
                    $stmt = $db->prepare("DELETE FROM menu_categories WHERE id = ?");
                    $stmt->execute([$category_id]);
                    
                    if ($stmt->rowCount() > 0) {
                        $success_message = "Category deleted successfully.";
                    } else {
                        $error_message = "Category not found or could not be deleted.";
                    }
                }
            } catch (Exception $e) {
                $error_message = "Error deleting category: " . $e->getMessage();
            }
        } else {
            $error_message = "Invalid category ID.";
        }
    }
}

// Handle GET requests for add/edit forms
$action = $_GET['action'] ?? '';
if (in_array($action, ['add', 'edit'])) {
    // Redirect to handler which will show form
    header('Location: categories_handler.php?action=' . urlencode($action) . (isset($_GET['id']) ? '&id=' . urlencode($_GET['id']) : ''));
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Restaurant Menu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <?php include 'header.php'; ?>

    <main class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <div class="px-4 py-6 sm:px-0">
            <?php if (isset($error_message)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($success_message)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                    <h2 class="text-lg font-medium text-gray-900">Categories</h2>
                    <a href="categories.php?action=add" class="bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-700 text-sm">
                        <i class="fas fa-plus mr-2"></i>Add Category
                    </a>
                </div>
                
                <div class="overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Parent</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php
                            try {
                                // Get categories with parent info
                                $stmt = $db->prepare("
                                    SELECT c1.*, c2.name as parent_name 
                                    FROM menu_categories c1 
                                    LEFT JOIN menu_categories c2 ON c1.parent_id = c2.id 
                                    ORDER BY c1.parent_id ASC, c1.sort_order ASC, c1.name ASC
                                ");
                                $stmt->execute();
                                $categories = $stmt->fetchAll();

                                foreach ($categories as $category):
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($category['name']); ?>
                                        <?php if ($category['parent_id']): ?>
                                        <span class="text-xs text-gray-500 ml-2">(Subcategory)</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($category['description']): ?>
                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars(substr($category['description'], 0, 100)); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo $category['parent_name'] ? htmlspecialchars($category['parent_name']) : '-'; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo $category['sort_order']; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if ($category['is_active']): ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                    <?php else: ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="categories.php?action=edit&id=<?php echo $category['id']; ?>" class="text-purple-600 hover:text-purple-900 mr-3">Edit</a>
                                    <button onclick="deleteCategory(<?php echo $category['id']; ?>, '<?php echo htmlspecialchars($category['name']); ?>')" class="text-red-600 hover:text-red-900">Delete</button>
                                </td>
                            </tr>
                            <?php
                                endforeach;
                            } catch (Exception $e) {
                                error_log("Categories query error: " . $e->getMessage());
                                echo '<tr><td colspan="5" class="px-6 py-4 text-center text-red-500">Error loading categories: ' . htmlspecialchars($e->getMessage()) . '</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                    <i class="fas fa-exclamation-triangle text-red-600"></i>
                </div>
                <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Delete Category</h3>
                <div class="mt-2 px-7 py-3">
                    <p class="text-sm text-gray-500">Are you sure you want to delete "<span id="deleteCategoryName"></span>"? This action cannot be undone.</p>
                </div>
                <div class="items-center px-4 py-3">
                    <form id="deleteForm" method="POST" action="categories.php">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="category_id" id="deleteCategoryId">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                        <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-300 text-gray-800 rounded-md hover:bg-gray-400 mr-2">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function deleteCategory(id, name) {
            document.getElementById('deleteCategoryId').value = id;
            document.getElementById('deleteCategoryName').textContent = name;
            document.getElementById('deleteModal').classList.remove('hidden');
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.add('hidden');
        }
    </script>
</body>
</html>