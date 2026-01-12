<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';

// Check admin authentication
requireAdminAuth();

$db = new Database();

// Handle GET requests for filters
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? 'all';

try {
    $where_clause = "1=1";
    $params = [];
    
    if (!empty($search)) {
        $where_clause .= " AND (u.name LIKE ? OR u.phone LIKE ? OR u.email LIKE ?)";
        $search_term = '%' . $search . '%';
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    if ($status_filter !== 'all') {
        if ($status_filter === 'blocked') {
            $where_clause .= " AND u.account_status = 'suspended'";
        } elseif ($status_filter === 'active') {
            $where_clause .= " AND u.account_status = 'active'";
        }
    }
    
    $stmt = $db->prepare("
        SELECT u.*, 
               COUNT(o.id) as recent_orders,
               COALESCE(SUM(o.total_amount), 0) as recent_spent,
               MAX(o.created_at) as last_order_date
        FROM users u
        LEFT JOIN orders o ON u.id = o.user_id 
                           AND o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        WHERE $where_clause
        GROUP BY u.id, u.name, u.phone, u.email, u.account_status, 
                 u.last_login, u.created_at, u.updated_at
        ORDER BY u.created_at DESC
    ");
    $stmt->execute($params);
    $customers = $stmt->fetchAll();
    
} catch (Exception $e) {
    $customers = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Management - Restaurant Menu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <?php include 'header.php'; ?>

    <main class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <div class="px-4 py-6 sm:px-0">
            <!-- Success/Error Messages -->
            <?php if (isset($_GET['success'])): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <i class="fas fa-check-circle mr-2"></i><?php echo htmlspecialchars($_GET['success']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <i class="fas fa-exclamation-circle mr-2"></i><?php echo htmlspecialchars($_GET['error']); ?>
                </div>
            <?php endif; ?>

            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                    <h2 class="text-lg font-medium text-gray-900">Customer Management</h2>
                    <div class="flex items-center space-x-4">
                        <!-- Search -->
                        <form method="GET" class="flex items-center">
                            <div class="relative">
                                <input 
                                    type="text" 
                                    name="search" 
                                    value="<?php echo htmlspecialchars($search); ?>"
                                    placeholder="Search customers..." 
                                    class="border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 pr-10 w-64 border"
                                >
                                <div class="absolute inset-y-0 right-0 flex items-center pr-3">
                                    <i class="fas fa-search text-gray-400"></i>
                                </div>
                            </div>
                        </form>
                        
                        <!-- Status Filter -->
                        <select onchange="location.href='customers.php?search=<?php echo urlencode($search); ?>&status=' + this.value" 
                                class="border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border">
                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Customers</option>
                            <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="blocked" <?php echo $status_filter === 'blocked' ? 'selected' : ''; ?>>Blocked</option>
                        </select>
                        
                        <!-- Add Customer Button -->
                        <a href="customers_handler.php?action=add" class="bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-700 text-sm">
                            <i class="fas fa-plus mr-2"></i>Add Customer
                        </a>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statistics</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Last Order</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($customers as $customer): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($customer['name']); ?>
                                        <?php if ($customer['account_status'] === 'suspended'): ?>
                                        <span class="text-xs text-red-600 ml-2">Blocked</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        <?php echo htmlspecialchars($customer['phone']); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?php echo htmlspecialchars($customer['email']); ?></div>
                                    <div class="text-xs text-gray-500 truncate max-w-xs">
                                        <?php echo htmlspecialchars($customer['email_verified'] ? 'Verified' : 'Not Verified'); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">
                                        <div>Recent Orders: <?php echo $customer['recent_orders']; ?></div>
                                        <div>Recent Spent: ₹<?php echo number_format($customer['recent_spent'], 2); ?></div>
                                        <div>Last Login: <?php echo $customer['last_login'] ? date('M j, Y', strtotime($customer['last_login'])) : 'Never'; ?></div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo $customer['last_order_date'] ? date('M j, Y', strtotime($customer['last_order_date'])) : 'Never'; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if ($customer['account_status'] === 'suspended'): ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Blocked</span>
                                    <?php else: ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                    <a href="customer_details.php?id=<?php echo $customer['id']; ?>" class="text-purple-600 hover:text-purple-900">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <a href="customers_handler.php?action=edit&id=<?php echo $customer['id']; ?>" class="text-blue-600 hover:text-blue-900">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <?php if ($customer['account_status'] === 'suspended'): ?>
                                    <button onclick="unblockCustomer(<?php echo $customer['id']; ?>)" 
                                            class="text-green-600 hover:text-green-900" title="Unblock Customer">
                                        <i class="fas fa-user-check"></i>
                                    </button>
                                    <?php else: ?>
                                    <button onclick="blockCustomer(<?php echo $customer['id']; ?>, '<?php echo htmlspecialchars($customer['name']); ?>')" 
                                            class="text-orange-600 hover:text-orange-900" title="Block Customer">
                                        <i class="fas fa-user-slash"></i>
                                    </button>
                                    <?php endif; ?>
                                    <button onclick="deleteCustomer(<?php echo $customer['id']; ?>, '<?php echo htmlspecialchars($customer['name']); ?>')" 
                                            class="text-red-600 hover:text-red-900" title="Delete Customer">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Block Customer Modal -->
    <div id="blockModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-orange-100">
                    <i class="fas fa-user-slash text-orange-600"></i>
                </div>
                <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Block Customer</h3>
                <form id="blockForm" method="POST" action="customers_handler.php">
                    <input type="hidden" name="action" value="block">
                    <input type="hidden" name="customer_id" id="blockCustomerId">
                    <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                    
                    <div class="mt-2 px-7 py-3">
                        <label class="block text-sm font-medium text-gray-700">Reason for blocking</label>
                        <textarea 
                            name="blocked_reason" 
                            rows="3"
                            required
                            class="w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm px-3 py-2 border"
                            placeholder="Enter reason for blocking this customer"
                        ></textarea>
                    </div>
                    <div class="items-center px-4 py-3">
                        <button type="button" onclick="closeBlockModal()" class="px-4 py-2 bg-gray-300 text-gray-800 rounded-md hover:bg-gray-400 mr-2">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-orange-600 text-white rounded-md hover:bg-orange-700">Block</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                    <i class="fas fa-exclamation-triangle text-red-600"></i>
                </div>
                <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Delete Customer</h3>
                <div class="mt-2 px-7 py-3">
                    <p class="text-sm text-gray-500">Are you sure you want to delete "<span id="deleteCustomerName"></span>"? This action cannot be undone.</p>
                </div>
                <div class="items-center px-4 py-3">
                    <form id="deleteForm" method="POST" action="customers_handler.php">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="customer_id" id="deleteCustomerId">
                        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                        <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-300 text-gray-800 rounded-md hover:bg-gray-400 mr-2">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Forms (Hidden) -->
    <form id="blockFormMain" method="POST" action="customers_handler.php">
        <input type="hidden" name="action" value="block">
        <input type="hidden" name="customer_id" id="blockCustomerIdMain">
        <input type="hidden" name="blocked_reason" id="blockedReasonMain">
        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
    </form>

    <form id="unblockForm" method="POST" action="customers_handler.php">
        <input type="hidden" name="action" value="unblock">
        <input type="hidden" name="customer_id" id="unblockCustomerId">
        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
    </form>

    <script>
        function blockCustomer(customerId, name) {
            if (confirm('Are you sure you want to block customer "' + name + '"?')) {
                document.getElementById('blockCustomerId').value = customerId;
                document.getElementById('blockCustomerName').textContent = name;
                document.getElementById('blockModal').classList.remove('hidden');
            }
        }

        function unblockCustomer(customerId) {
            if (confirm('Are you sure you want to unblock this customer?')) {
                document.getElementById('unblockCustomerId').value = customerId;
                document.getElementById('unblockForm').submit();
            }
        }

        function deleteCustomer(customerId, name) {
            if (confirm('Are you sure you want to delete customer "' + name + '"? This action cannot be undone.')) {
                document.getElementById('deleteCustomerId').value = customerId;
                document.getElementById('deleteCustomerName').textContent = name;
                document.getElementById('deleteModal').classList.remove('hidden');
            }
        }

        function closeBlockModal() {
            document.getElementById('blockModal').classList.add('hidden');
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.add('hidden');
        }
    </script>
</body>
</html>