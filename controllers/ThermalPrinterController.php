<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../config/constants.php';

// Include the ESC/POS library
require_once __DIR__ . '/../vendor/autoload.php';

use Mike42\Escpos\Printer;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\PrintConnectors\FilePrintConnector;
use Mike42\Escpos\PrintConnectors\NetworkPrintConnector;
use Mike42\Escpos\CapabilityProfiles\DefaultCapabilityProfile;

class ThermalPrinterController {
    private $db;
    private $printerName;
    private $connectorType;
    private $connector;
    private $printer;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->loadPrinterSettings();
    }
    
    /**
     * Load printer settings from database or config
     */
    private function loadPrinterSettings() {
        // Default settings - can be overridden by database
        $this->printerName = 'TM-T88V'; // Default Epson thermal printer
        $this->connectorType = 'windows'; // windows, network, or file
        
        // Try to load from settings table if it exists
        try {
            $stmt = $this->db->query("SELECT setting_key, setting_value FROM printer_settings WHERE active = 1");
            $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            
            if (isset($settings['printer_name'])) {
                $this->printerName = $settings['printer_name'];
            }
            if (isset($settings['connector_type'])) {
                $this->connectorType = $settings['connector_type'];
            }
        } catch (Exception $e) {
            // Settings table doesn't exist yet, use defaults
            error_log("Printer settings not loaded: " . $e->getMessage());
        }
    }
    
    /**
     * Initialize printer connection
     */
    private function initializePrinter() {
        try {
            switch ($this->connectorType) {
                case 'network':
                    $host = $this->getSetting('printer_host', '192.168.1.100');
                    $port = $this->getSetting('printer_port', 9100);
                    $this->connector = new NetworkPrintConnector($host, $port);
                    break;
                    
                case 'file':
                    $filePath = $this->getSetting('printer_file', '/dev/usb/lp0');
                    $this->connector = new FilePrintConnector($filePath);
                    break;
                    
                case 'windows':
                default:
                    $this->connector = new WindowsPrintConnector($this->printerName);
                    break;
            }
            
            $profile = DefaultCapabilityProfile::getInstance();
            $this->printer = new Printer($this->connector, $profile);
            
            return true;
        } catch (Exception $e) {
            error_log("Printer initialization failed: " . $e->getMessage());
            throw new Exception("Failed to initialize printer: " . $e->getMessage());
        }
    }
    
    /**
     * Close printer connection
     */
    private function closePrinter() {
        try {
            if ($this->printer) {
                $this->printer->cut();
                $this->printer->close();
            }
        } catch (Exception $e) {
            error_log("Error closing printer: " . $e->getMessage());
        }
    }
    
    /**
     * Print order receipt
     */
    public function printOrderReceipt($orderId) {
        try {
            $orderId = (int)$orderId;
            if ($orderId <= 0) {
                throw new Exception("Invalid Order ID");
            }
            
            // Initialize printer
            $this->initializePrinter();
            
            // Get order details
            $order = $this->getOrderDetails($orderId);
            if (!$order) {
                throw new Exception("Order not found");
            }
            
            // Get order items
            $items = $this->getOrderItems($orderId);
            
            // Print receipt
            $this->printReceiptHeader($order);
            $this->printOrderItems($items);
            $this->printReceiptFooter($order);
            
            // Close printer
            $this->closePrinter();
            
            return [
                'success' => true,
                'message' => 'Receipt printed successfully'
            ];
            
        } catch (Exception $e) {
            $this->closePrinter();
            error_log("Print receipt error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Print receipt header
     */
    private function printReceiptHeader($order) {
        $printer = $this->printer;
        
        // Restaurant info
        $restaurantName = $this->getSetting('restaurant_name', 'Restaurant Delivery');
        $restaurantAddress = $this->getSetting('restaurant_address', '123 Main Street');
        $restaurantPhone = $this->getSetting('restaurant_phone', '+91 9876543210');
        
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->setTextSize(2, 2);
        $printer->text($restaurantName . "\n");
        $printer->setTextSize(1, 1);
        $printer->text($restaurantAddress . "\n");
        $printer->text("Phone: " . $restaurantPhone . "\n");
        $printer->text(str_repeat("=", 32) . "\n");
        
        // Order info
        $printer->setJustification(Printer::JUSTIFY_LEFT);
        $printer->text("Order #: " . $order['order_number'] . "\n");
        $printer->text("Date: " . date('d/m/Y H:i:s', strtotime($order['created_at'])) . "\n");
        $printer->text("Customer: " . ($order['customer_name'] ?: 'Guest') . "\n");
        $printer->text("Phone: " . ($order['customer_phone'] ?: 'N/A') . "\n");
        
        if ($order['delivery_address']) {
            $printer->text("Delivery: " . substr($order['delivery_address'], 0, 30) . "\n");
        }
        
        $printer->text(str_repeat("-", 32) . "\n");
    }
    
    /**
     * Print order items
     */
    private function printOrderItems($items) {
        $printer = $this->printer;
        
        $printer->setEmphasis(true);
        $printer->text("ITEMS\n");
        $printer->setEmphasis(false);
        
        foreach ($items as $item) {
            $itemName = $item['product_name'] ?: 'Unknown Item';
            $quantity = $item['quantity'];
            $unitPrice = number_format($item['unit_price'], 2);
            $totalPrice = number_format($item['subtotal'], 2);
            
            // Item name and quantity
            $printer->text($itemName . "\n");
            $printer->text("  " . $quantity . " x ₹" . $unitPrice . "\n");
            
            // Customizations if any
            if ($item['customizations'] && $item['customizations'] !== '[]') {
                $customizations = json_decode($item['customizations'], true);
                if (is_array($customizations)) {
                    foreach ($customizations as $customization) {
                        $printer->text("    + " . substr($customization, 0, 25) . "\n");
                    }
                }
            }
        }
        
        $printer->text(str_repeat("-", 32) . "\n");
    }
    
    /**
     * Print receipt footer
     */
    private function printReceiptFooter($order) {
        $printer = $this->printer;
        
        // Price breakdown - just subtotal and total (no delivery fee or tax)
        $subtotal = number_format($order['subtotal'], 2);
        $totalAmount = number_format($order['total_amount'], 2);
        
        $printer->setJustification(Printer::JUSTIFY_RIGHT);
        $printer->text("Subtotal: " . str_pad("₹" . $subtotal, 15, " ", STR_PAD_LEFT) . "\n");
        
        if ($order['discount_amount'] > 0) {
            $discount = number_format($order['discount_amount'], 2);
            $printer->text("Discount: " . str_pad("-₹" . $discount, 15, " ", STR_PAD_LEFT) . "\n");
        }
        
        $printer->setEmphasis(true);
        $printer->setTextSize(1, 2);
        $printer->text("TOTAL: " . str_pad("₹" . $totalAmount, 13, " ", STR_PAD_LEFT) . "\n");
        $printer->setEmphasis(false);
        $printer->setTextSize(1, 1);
        
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->text(str_repeat("=", 32) . "\n");
        
        // Payment info
        $printer->text("Payment: " . ucfirst($order['payment_method']) . "\n");
        $printer->text("Status: " . ucfirst($order['payment_status']) . "\n");
        $printer->text("Order Status: " . ucfirst(str_replace('_', ' ', $order['order_status'])) . "\n");
        
        // Special instructions
        if ($order['special_instructions']) {
            $printer->text(str_repeat("-", 32) . "\n");
            $printer->text("Special Instructions:\n");
            $printer->text(wordwrap($order['special_instructions'], 30, "\n") . "\n");
        }
        
        $printer->text(str_repeat("=", 32) . "\n");
        $printer->text("Thank you for your order!\n");
        $printer->text("Please visit again\n");
    }
    
    /**
     * Get order details
     */
    private function getOrderDetails($orderId) {
        $sql = "SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone, o.status as order_status
                FROM " . TABLE_ORDERS . " o
                LEFT JOIN " . TABLE_USERS . " u ON o.user_id = u.id
                WHERE o.id = :id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get order items
     */
    private function getOrderItems($orderId) {
        $sql = "SELECT oi.*, mi.name as product_name, mi.image_url 
                FROM " . TABLE_ORDER_ITEMS . " oi
                LEFT JOIN " . TABLE_MENU_ITEMS . " mi ON oi.item_id = mi.id
                WHERE oi.order_id = :order_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get setting value with default
     */
    private function getSetting($key, $default = null) {
        try {
            $stmt = $this->db->prepare("SELECT setting_value FROM printer_settings WHERE setting_key = :key AND active = 1");
            $stmt->bindValue(':key', $key);
            $stmt->execute();
            $result = $stmt->fetch();
            
            return $result ? $result['setting_value'] : $default;
        } catch (Exception $e) {
            return $default;
        }
    }
    
    /**
     * Test printer connection
     */
    public function testPrinter() {
        try {
            $this->initializePrinter();
            
            $this->printer->setJustification(Printer::JUSTIFY_CENTER);
            $this->printer->text("PRINTER TEST\n");
            $this->printer->text("Printer working correctly!\n");
            $this->printer->text(date('Y-m-d H:i:s') . "\n");
            
            $this->closePrinter();
            
            return ['success' => true, 'message' => 'Test printed successfully'];
            
        } catch (Exception $e) {
            $this->closePrinter();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Get available printers (Windows only)
     */
    public function getAvailablePrinters() {
        try {
            // For Windows, we can try to get printers from the system
            $printers = [];
            
            // Common thermal printer names
            $commonPrinters = [
                'TM-T88V',
                'TM-T82',
                'TM-T20',
                'POS-58',
                'POS-80',
                'GP-58MB',
                'GP-80MB'
            ];
            
            // Try to detect installed printers
            exec('wmic printer get name', $output);
            
            foreach ($output as $line) {
                $line = trim($line);
                if (!empty($line) && $line !== 'Name') {
                    $printers[] = $line;
                }
            }
            
            // Add common printers if not found
            foreach ($commonPrinters as $printer) {
                if (!in_array($printer, $printers)) {
                    $printers[] = $printer;
                }
            }
            
            return ['success' => true, 'printers' => $printers];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}