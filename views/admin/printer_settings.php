<?php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/Security.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../core/AuthAdmin.php';
require_once __DIR__ . '/../../core/Helpers.php';

$currentUser = AuthAdmin::requireAuth();

// Initialize database
$db = Database::getInstance();

// Create printer_settings table if it doesn't exist
function createPrinterSettingsTable() {
    global $db;
    
    $sql = "CREATE TABLE IF NOT EXISTS printer_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT,
        setting_type ENUM('text', 'number', 'boolean', 'select') DEFAULT 'text',
        setting_options JSON,
        description TEXT,
        active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    try {
        $db->exec($sql);
        return true;
    } catch (Exception $e) {
        error_log("Error creating printer settings table: " . $e->getMessage());
        return false;
    }
}

// Insert default printer settings
function insertDefaultPrinterSettings() {
    global $db;
    
    $defaultSettings = [
        [
            'setting_key' => 'printer_name',
            'setting_value' => 'TM-T88V',
            'setting_type' => 'select',
            'setting_options' => json_encode(['TM-T88V', 'TM-T82', 'TM-T20', 'POS-58', 'POS-80', 'GP-58MB', 'GP-80MB']),
            'description' => 'Thermal printer model name'
        ],
        [
            'setting_key' => 'connector_type',
            'setting_value' => 'windows',
            'setting_type' => 'select',
            'setting_options' => json_encode(['windows', 'network', 'file']),
            'description' => 'Printer connection type'
        ],
        [
            'setting_key' => 'printer_host',
            'setting_value' => '192.168.1.100',
            'setting_type' => 'text',
            'setting_options' => null,
            'description' => 'Network printer IP address'
        ],
        [
            'setting_key' => 'printer_port',
            'setting_value' => '9100',
            'setting_type' => 'number',
            'setting_options' => null,
            'description' => 'Network printer port'
        ],
        [
            'setting_key' => 'printer_file',
            'setting_value' => '/dev/usb/lp0',
            'setting_type' => 'text',
            'setting_options' => null,
            'description' => 'File path for USB/Parallel printer'
        ],
        [
            'setting_key' => 'restaurant_name',
            'setting_value' => 'Restaurant Delivery',
            'setting_type' => 'text',
            'setting_options' => null,
            'description' => 'Restaurant name for receipt header'
        ],
        [
            'setting_key' => 'restaurant_address',
            'setting_value' => '123 Main Street',
            'setting_type' => 'text',
            'setting_options' => null,
            'description' => 'Restaurant address for receipt header'
        ],
        [
            'setting_key' => 'restaurant_phone',
            'setting_value' => '+91 9876543210',
            'setting_type' => 'text',
            'setting_options' => null,
            'description' => 'Restaurant phone for receipt header'
        ],
        [
            'setting_key' => 'auto_print',
            'setting_value' => '0',
            'setting_type' => 'boolean',
            'setting_options' => null,
            'description' => 'Automatically print receipt when order is confirmed'
        ],
        [
            'setting_key' => 'print_copies',
            'setting_value' => '1',
            'setting_type' => 'number',
            'setting_options' => null,
            'description' => 'Number of receipt copies to print'
        ]
    ];
    
    try {
        foreach ($defaultSettings as $setting) {
            $stmt = $db->prepare("INSERT IGNORE INTO printer_settings 
                (setting_key, setting_value, setting_type, setting_options, description) 
                VALUES (:key, :value, :type, :options, :description)");
            
            $stmt->bindValue(':key', $setting['setting_key']);
            $stmt->bindValue(':value', $setting['setting_value']);
            $stmt->bindValue(':type', $setting['setting_type']);
            $stmt->bindValue(':options', $setting['setting_options']);
            $stmt->bindValue(':description', $setting['description']);
            
            $stmt->execute();
        }
        return true;
    } catch (Exception $e) {
        error_log("Error inserting default settings: " . $e->getMessage());
        return false;
    }
}

// Handle API requests
$action = $_GET['action'] ?? 'view';

if ($action === 'api') {
    header('Content-Type: application/json');
    
    $apiAction = $_POST['api_action'] ?? $_GET['api_action'] ?? '';
    
    try {
        switch ($apiAction) {
            case 'get_settings':
                $stmt = $db->query("SELECT * FROM printer_settings WHERE active = 1 ORDER BY setting_key");
                $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Convert setting_options from JSON to array for select fields
                foreach ($settings as &$setting) {
                    if ($setting['setting_options']) {
                        $setting['setting_options'] = json_decode($setting['setting_options'], true);
                    }
                }
                
                echo json_encode(['success' => true, 'data' => $settings]);
                break;
                
            case 'save_settings':
                $settings = $_POST['settings'] ?? [];
                
                foreach ($settings as $key => $value) {
                    $stmt = $db->prepare("UPDATE printer_settings SET setting_value = :value, updated_at = NOW() WHERE setting_key = :key");
                    $stmt->bindValue(':key', $key);
                    $stmt->bindValue(':value', is_bool($value) ? ($value ? '1' : '0') : $value);
                    $stmt->execute();
                }
                
                echo json_encode(['success' => true, 'message' => 'Settings saved successfully']);
                break;
                
            case 'test_printer':
                require_once __DIR__ . '/../../controllers/ThermalPrinterController.php';
                $printer = new ThermalPrinterController();
                $result = $printer->testPrinter();
                echo json_encode($result);
                break;
                
            case 'get_available_printers':
                require_once __DIR__ . '/../../controllers/ThermalPrinterController.php';
                $printer = new ThermalPrinterController();
                $result = $printer->getAvailablePrinters();
                echo json_encode($result);
                break;
                
            default:
                echo json_encode(['success' => false, 'error' => 'Invalid API action']);
                break;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// Initialize tables and default settings
createPrinterSettingsTable();
insertDefaultPrinterSettings();

// Get current settings for display
$stmt = $db->query("SELECT * FROM printer_settings WHERE active = 1 ORDER BY setting_key");
$settings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group settings by category
$generalSettings = [];
$connectionSettings = [];
$receiptSettings = [];

foreach ($settings as $setting) {
    switch ($setting['setting_key']) {
        case 'printer_name':
        case 'connector_type':
        case 'printer_host':
        case 'printer_port':
        case 'printer_file':
            $connectionSettings[] = $setting;
            break;
            
        case 'restaurant_name':
        case 'restaurant_address':
        case 'restaurant_phone':
        case 'print_copies':
            $receiptSettings[] = $setting;
            break;
            
        default:
            $generalSettings[] = $setting;
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Printer Settings - Restaurant Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    screens: {
                        'xs': '480px',
                        'sm': '576px',
                        '3xl': '1440px',
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen">
        <!-- Header -->
        <header class="bg-white shadow-sm border-b">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center py-4 space-y-3 sm:space-y-0">
                    <div class="flex items-center space-x-3 sm:space-x-4 w-full sm:w-auto">
                        <a href="dashboard.php" class="text-gray-600 hover:text-gray-800">
                            <i class="fas fa-arrow-left text-xl"></i>
                        </a>
                        <div>
                            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Printer Settings</h1>
                            <p class="text-sm text-gray-500">Configure thermal printer settings</p>
                        </div>
                    </div>
                    <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-3 w-full sm:w-auto">
                        <button onclick="testPrinter()" class="bg-blue-500 text-white px-4 sm:px-5 py-2 rounded-lg hover:bg-blue-600 transition-colors flex items-center justify-center text-sm sm:text-base">
                            <i class="fas fa-print mr-2"></i>Test
                        </button>
                        <button onclick="refreshPrinters()" class="bg-gray-500 text-white px-4 sm:px-5 py-2 rounded-lg hover:bg-gray-600 transition-colors flex items-center justify-center text-sm sm:text-base">
                            <i class="fas fa-sync mr-2"></i>Refresh
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
            <form id="settingsForm" class="space-y-6 sm:space-y-8">
                <!-- Connection Settings -->
                <div class="bg-white rounded-xl shadow-md p-4 sm:p-6">
                    <h2 class="text-lg sm:text-xl font-semibold text-gray-800 mb-4 sm:mb-6 flex items-center">
                        <i class="fas fa-plug mr-2 sm:mr-3 text-blue-500"></i>
                        Connection Settings
                    </h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6">
                        <?php foreach ($connectionSettings as $setting): ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo ucfirst(str_replace('_', ' ', $setting['setting_key'])); ?>
                            </label>
                            
                            <?php if ($setting['setting_type'] === 'select'): ?>
                            <select name="settings[<?php echo $setting['setting_key']; ?>]" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <?php 
                                $options = json_decode($setting['setting_options'], true);
                                foreach ($options as $option): 
                                ?>
                                <option value="<?php echo $option; ?>" <?php echo $setting['setting_value'] === $option ? 'selected' : ''; ?>>
                                    <?php echo $option; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            
                            <?php else: ?>
                            <input type="<?php echo $setting['setting_type']; ?>" 
                                   name="settings[<?php echo $setting['setting_key']; ?>]"
                                   value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <?php endif; ?>
                            
                            <p class="text-xs text-gray-500 mt-1"><?php echo $setting['description']; ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Receipt Settings -->
                <div class="bg-white rounded-xl shadow-md p-4 sm:p-6">
                    <h2 class="text-lg sm:text-xl font-semibold text-gray-800 mb-4 sm:mb-6 flex items-center">
                        <i class="fas fa-receipt mr-2 sm:mr-3 text-green-500"></i>
                        Receipt Settings
                    </h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6">
                        <?php foreach ($receiptSettings as $setting): ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo ucfirst(str_replace('_', ' ', $setting['setting_key'])); ?>
                            </label>
                            
                            <?php if ($setting['setting_type'] === 'boolean'): ?>
                            <div class="flex items-center">
                                <input type="checkbox" 
                                       name="settings[<?php echo $setting['setting_key']; ?>]"
                                       value="1"
                                       <?php echo $setting['setting_value'] === '1' ? 'checked' : ''; ?>
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <span class="ml-2 text-sm text-gray-700">Enable</span>
                            </div>
                            
                            <?php else: ?>
                            <input type="<?php echo $setting['setting_type']; ?>" 
                                   name="settings[<?php echo $setting['setting_key']; ?>]"
                                   value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <?php endif; ?>
                            
                            <p class="text-xs text-gray-500 mt-1"><?php echo $setting['description']; ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- General Settings -->
                <?php if (!empty($generalSettings)): ?>
                <div class="bg-white rounded-xl shadow-md p-4 sm:p-6">
                    <h2 class="text-lg sm:text-xl font-semibold text-gray-800 mb-4 sm:mb-6 flex items-center">
                        <i class="fas fa-cog mr-2 sm:mr-3 text-gray-500"></i>
                        General Settings
                    </h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6">
                        <?php foreach ($generalSettings as $setting): ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo ucfirst(str_replace('_', ' ', $setting['setting_key'])); ?>
                            </label>
                            
                            <?php if ($setting['setting_type'] === 'boolean'): ?>
                            <div class="flex items-center">
                                <input type="checkbox" 
                                       name="settings[<?php echo $setting['setting_key']; ?>]"
                                       value="1"
                                       <?php echo $setting['setting_value'] === '1' ? 'checked' : ''; ?>
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <span class="ml-2 text-sm text-gray-700">Enable</span>
                            </div>
                            
                            <?php else: ?>
                            <input type="<?php echo $setting['setting_type']; ?>" 
                                   name="settings[<?php echo $setting['setting_key']; ?>]"
                                   value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <?php endif; ?>
                            
                            <p class="text-xs text-gray-500 mt-1"><?php echo $setting['description']; ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Save Button -->
                <div class="flex justify-end">
                    <button type="submit" class="bg-green-500 text-white px-5 sm:px-6 py-2.5 sm:py-3 rounded-lg hover:bg-green-600 transition-colors flex items-center space-x-2 text-sm sm:text-base">
                        <i class="fas fa-save"></i>
                        <span>Save Settings</span>
                    </button>
                </div>
            </form>
        </main>
    </div>

    <!-- Toast Notification Container -->
    <div id="toastContainer"></div>

    <script>
        // Show toast notification
        function showToast(message, type = 'info') {
            const toast = $(`
                <div class="toast bg-${type === 'success' ? 'green' : type === 'error' ? 'red' : 'blue'}-500 text-white px-6 py-4 rounded-lg shadow-lg">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                        <span>${message}</span>
                    </div>
                </div>
            `);
            
            $('#toastContainer').append(toast);
            
            setTimeout(() => {
                toast.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 3000);
        }

        // Save settings
        $('#settingsForm').on('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('api_action', 'save_settings');
            
            $.ajax({
                url: 'printer_settings.php?api=1',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                beforeSend: function() {
                    showToast('Saving settings...', 'info');
                },
                success: function(response) {
                    if (response.success) {
                        showToast(response.message || 'Settings saved successfully', 'success');
                    } else {
                        showToast(response.error || 'Failed to save settings', 'error');
                    }
                },
                error: function() {
                    showToast('Error saving settings', 'error');
                }
            });
        });

        // Test printer
        function testPrinter() {
            $.ajax({
                url: 'printer_settings.php?api=1&api_action=test_printer',
                method: 'GET',
                beforeSend: function() {
                    showToast('Testing printer...', 'info');
                },
                success: function(response) {
                    if (response.success) {
                        showToast(response.message || 'Printer test successful', 'success');
                    } else {
                        showToast(response.error || 'Printer test failed', 'error');
                    }
                },
                error: function() {
                    showToast('Error testing printer', 'error');
                }
            });
        }

        // Refresh available printers
        function refreshPrinters() {
            $.ajax({
                url: 'printer_settings.php?api=1&api_action=get_available_printers',
                method: 'GET',
                success: function(response) {
                    if (response.success && response.printers) {
                        const printers = response.printers;
                        const printerSelect = $('select[name="settings[printer_name]"]');
                        
                        // Clear existing options
                        printerSelect.empty();
                        
                        // Add available printers
                        printers.forEach(printer => {
                            printerSelect.append(`<option value="${printer}">${printer}</option>`);
                        });
                        
                        showToast(`Found ${printers.length} printers`, 'success');
                    } else {
                        showToast(response.error || 'Failed to get printers', 'error');
                    }
                },
                error: function() {
                    showToast('Error getting printers', 'error');
                }
            });
        }

        // Initialize page
        $(document).ready(function() {
            // Refresh printers on page load
            refreshPrinters();
        });
    </script>
</body>
</html>