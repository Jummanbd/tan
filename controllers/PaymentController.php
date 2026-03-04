<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../config/constants.php';

class PaymentController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public function authenticate() {
        if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            return false;
        }
        return true;
    }
    
    public function index() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $auth = $this->authenticate();
        if (!$auth) return;
        
        try {
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 10);
            $status = Security::sanitizeInput($_GET['status'] ?? '');
            $payment_method = Security::sanitizeInput($_GET['payment_method'] ?? '');
            $start_date = Security::sanitizeInput($_GET['start_date'] ?? '');
            $end_date = Security::sanitizeInput($_GET['end_date'] ?? '');
            
            if ($limit > 50) {
                $limit = 50;
            }
            
            $offset = ($page - 1) * $limit;
            
            $filters = [];
            if (!empty($status)) {
                $filters['status'] = $status;
            }
            if (!empty($payment_method)) {
                $filters['payment_method'] = $payment_method;
            }
            if (!empty($start_date)) {
                $filters['start_date'] = $start_date;
            }
            if (!empty($end_date)) {
                $filters['end_date'] = $end_date;
            }
            
            $payments = Payment::findAll($filters);
            
            $paymentData = [];
            foreach ($payments as $payment) {
                $data = $payment->toArray();
                $data['order'] = $payment->getOrder() ? $payment->getOrder()->toArray() : null;
                $data['status_name'] = $payment->getStatusName();
                $data['method_name'] = $payment->getPaymentMethodName();
                $data['formatted_amount'] = $payment->getFormattedAmount();
                $paymentData[] = $data;
            }
            
            $totalPayments = count($paymentData);
            $totalPages = ceil($totalPayments / $limit);
            
            echo json_encode([
                'success' => true,
                'data' => array_slice($paymentData, $offset, $limit),
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => $totalPages,
                    'total_payments' => $totalPayments,
                    'per_page' => $limit
                ]
            ]);
            
        } catch (Exception $e) {
            error_log("Get payments error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch payments']);
        }
    }
    
    public function show($id) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $auth = $this->authenticate();
        if (!$auth) return;
        
        try {
            $id = (int)$id;
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid payment ID']);
                return;
            }
            
            $payment = Payment::findById($id);
            
            if (!$payment) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Payment not found']);
                return;
            }
            
            $paymentData = $payment->toArray();
            $paymentData['order'] = $payment->getOrder() ? $payment->getOrder()->toArray() : null;
            $paymentData['status_name'] = $payment->getStatusName();
            $paymentData['method_name'] = $payment->getPaymentMethodName();
            $paymentData['formatted_amount'] = $payment->getFormattedAmount();
            $paymentData['gateway_response_data'] = $payment->getGatewayResponseData();
            
            echo json_encode([
                'success' => true,
                'data' => $paymentData
            ]);
            
        } catch (Exception $e) {
            error_log("Get payment error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch payment']);
        }
    }
    
    public function process() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            return;
        }
        
        $auth = $this->authenticate();
        if (!$auth) return;
        
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                return;
            }
            
            $order_id = (int)($input['order_id'] ?? 0);
            $payment_method = Security::sanitizeInput($input['payment_method'] ?? PAYMENT_COD);
            $gateway_data = $input['gateway_data'] ?? [];
            
            $validation_errors = [];
            
            if ($order_id <= 0) {
                $validation_errors['order_id'] = 'Order ID is required';
            }
            
            if (!in_array($payment_method, [PAYMENT_COD, 'online', 'card_on_delivery'])) {
                $validation_errors['payment_method'] = 'Invalid payment method';
            }
            
            if (!is_array($gateway_data)) {
                $validation_errors['gateway_data'] = 'Gateway data must be an array';
            }
            
            if (!empty($validation_errors)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'errors' => $validation_errors]);
                return;
            }
            
            $order = Order::findById($order_id);
            if (!$order) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Order not found']);
                return;
            }
            
            if ($order->getUserId() != $_SESSION['user_id']) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Access denied']);
                return;
            }
            
            if ($order->isPaymentFailed()) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Payment already failed for this order']);
                return;
            }
            
            if ($order->isPaid()) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Order is already paid']);
                return;
            }
            
            $this->db->beginTransaction();
            
            try {
                $payment = new Payment([
                    'order_id' => $order_id,
                    'payment_method' => $payment_method,
                    'amount' => $order->getTotalAmount(),
                    'status' => 'pending'
                ]);
                
                if ($payment_method != PAYMENT_COD) {
                    $payment->processPayment($gateway_data);
                } else {
                    $payment->setGatewayResponse(['method' => 'cash_on_delivery']);
                    if ($payment->save()) {
                        $order = new Order();
                        $order->updatePaymentStatus($payment->getOrderId(), 'pending');
                    }
                }
                
                $this->db->commit();
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Payment processed successfully',
                    'data' => $payment->toArray()
                ]);
                
            } catch (Exception $e) {
                $this->db->rollback();
                throw $e;
            }
            
        } catch (Exception $e) {
            error_log("Process payment error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to process payment']);
        }
    }
    
    public function refund($id) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            return;
        }
        
        $auth = $this->authenticate();
        if (!$auth) return;
        
        try {
            $id = (int)$id;
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid payment ID']);
                return;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
                return;
            }
            
            $amount = isset($input['amount']) ? (float)$input['amount'] : null;
            $reason = Security::sanitizeInput($input['reason'] ?? '');
            
            $payment = Payment::findById($id);
            
            if (!$payment) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Payment not found']);
                return;
            }
            
            if (!$payment->isSuccessful()) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Cannot refund unsuccessful payment']);
                return;
            }
            
            if ($payment->isRefunded()) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Payment is already refunded']);
                return;
            }
            
            if ($payment->refund($amount, $reason)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Payment refunded successfully',
                    'data' => $payment->toArray()
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to refund payment']);
            }
            
        } catch (Exception $e) {
            error_log("Refund payment error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to refund payment']);
        }
    }
    
    public function methods() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        try {
            $methods = Payment::getPaymentMethods();
            
            echo json_encode([
                'success' => true,
                'data' => $methods
            ]);
            
        } catch (Exception $e) {
            error_log("Get payment methods error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch payment methods']);
        }
    }
    
    public function stats() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        
        $auth = $this->authenticate();
        if (!$auth) return;
        
        try {
            $start_date = Security::sanitizeInput($_GET['start_date'] ?? '');
            $end_date = Security::sanitizeInput($_GET['end_date'] ?? '');
            
            $stats = Payment::getPaymentStats($start_date, $end_date);
            $revenueByMethod = Payment::getRevenueByMethod($start_date, $end_date);
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'overview' => $stats,
                    'revenue_by_method' => $revenueByMethod
                ]
            ]);
            
        } catch (Exception $e) {
            error_log("Get payment stats error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch payment statistics']);
        }
    }
}