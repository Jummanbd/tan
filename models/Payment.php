<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../config/constants.php';

class Payment {
    private $db;
    private $id;
    private $order_id;
    private $transaction_id;
    private $payment_method;
    private $amount;
    private $status;
    private $gateway_response;
    private $created_at;

    public function __construct($data = []) {
        $this->db = Database::getInstance();
        
        if ($data) {
            $this->id = $data['id'] ?? null;
            $this->order_id = $data['order_id'] ?? null;
            $this->transaction_id = $data['transaction_id'] ?? '';
            $this->payment_method = $data['payment_method'] ?? PAYMENT_COD;
            $this->amount = $data['amount'] ?? 0;
            $this->status = $data['status'] ?? PAYMENT_PENDING;
            $this->gateway_response = $data['gateway_response'] ?? '';
            $this->created_at = $data['created_at'] ?? null;
        }
    }

    public function getId() { return $this->id; }
    public function getOrderId() { return $this->order_id; }
    public function getTransactionId() { return $this->transaction_id; }
    public function getPaymentMethod() { return $this->payment_method; }
    public function getAmount() { return $this->amount; }
    public function getStatus() { return $this->status; }
    public function getGatewayResponse() { return $this->gateway_response; }
    public function getCreatedAt() { return $this->created_at; }

    public function setOrderId($order_id) { 
        $this->order_id = (int)$order_id; 
    }
    public function setTransactionId($transaction_id) { 
        $this->transaction_id = Security::sanitizeInput($transaction_id); 
    }
    public function setPaymentMethod($payment_method) { 
        $this->payment_method = $payment_method; 
    }
    public function setAmount($amount) { 
        $this->amount = (float)$amount; 
    }
    public function setStatus($status) { 
        $this->status = $status; 
    }
    public function setGatewayResponse($gateway_response) { 
        $this->gateway_response = $gateway_response; 
    }

    public function toArray() {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'transaction_id' => $this->transaction_id,
            'payment_method' => $this->payment_method,
            'amount' => $this->amount,
            'status' => $this->status,
            'gateway_response' => $this->gateway_response,
            'created_at' => $this->created_at
        ];
    }

    public static function findByOrder($order_id) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM payment_transactions WHERE order_id = :order_id ORDER BY created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    public static function findByTransactionId($transaction_id) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM payment_transactions WHERE transaction_id = :transaction_id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':transaction_id', $transaction_id);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    public static function findById($id) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM payment_transactions WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    public static function findAll($filters = []) {
        $db = Database::getInstance();
        
        $sql = "SELECT * FROM payment_transactions WHERE 1=1";
        $params = [];
        
        if (!empty($filters['status'])) {
            $sql .= " AND status = :status";
            $params[':status'] = $filters['status'];
        }
        
        if (!empty($filters['payment_method'])) {
            $sql .= " AND payment_method = :payment_method";
            $params[':payment_method'] = $filters['payment_method'];
        }
        
        if (!empty($filters['start_date'])) {
            $sql .= " AND created_at >= :start_date";
            $params[':start_date'] = $filters['start_date'];
        }
        
        if (!empty($filters['end_date'])) {
            $sql .= " AND created_at <= :end_date";
            $params[':end_date'] = $filters['end_date'];
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        if (!empty($filters['limit'])) {
            $sql .= " LIMIT " . (int)$filters['limit'];
        }
        
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        
        $payments = [];
        while ($data = $stmt->fetch()) {
            $payments[] = new self($data);
        }
        return $payments;
    }

    public function getOrder() {
        $sql = "SELECT * FROM " . TABLE_ORDERS . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $this->order_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetch();
        return $data ? new Order($data) : null;
    }

    public function generateTransactionId() {
        $this->transaction_id = 'TXN' . date('Ymd') . strtoupper(substr(md5(uniqid()), 0, 8));
    }

    public function isSuccessful() {
        return $this->status === 'completed';
    }

    public function isPending() {
        return $this->status === PAYMENT_PENDING;
    }

    public function isFailed() {
        return $this->status === PAYMENT_FAILED;
    }

    public function isRefunded() {
        return $this->status === PAYMENT_REFUNDED;
    }

    public function isCashOnDelivery() {
        return $this->payment_method === PAYMENT_COD;
    }

    public function isOnlinePayment() {
        return $this->payment_method === 'online';
    }

    public function isCardOnDelivery() {
        return $this->payment_method === 'card_on_delivery';
    }

    public function processPayment($gateway_data = []) {
        $this->gateway_response = json_encode($gateway_data);
        
        if (isset($gateway_data['success']) && $gateway_data['success']) {
            $this->status = 'completed';
            
            if (isset($gateway_data['transaction_id'])) {
                $this->transaction_id = $gateway_data['transaction_id'];
            }
            
            $this->updateOrderPaymentStatus('paid');
        } else {
            $this->status = 'failed';
        }
        
        return $this->save();
    }

    public function refund($amount = null, $reason = '') {
        if ($this->status !== 'completed') {
            return false;
        }
        
        $this->status = PAYMENT_REFUNDED;
        $this->gateway_response = json_encode([
            'refund_reason' => $reason,
            'refund_amount' => $amount ?: $this->amount,
            'refund_date' => date('Y-m-d H:i:s')
        ]);
        
        $this->updateOrderPaymentStatus('refunded');
        
        return $this->save();
    }

    private function updateOrderPaymentStatus($payment_status) {
        $sql = "UPDATE " . TABLE_ORDERS . " 
                SET payment_status = :payment_status, updated_at = NOW() 
                WHERE id = :order_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':payment_status', $payment_status);
        $stmt->bindParam(':order_id', $this->order_id, PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    public function save() {
        if (!$this->transaction_id) {
            $this->generateTransactionId();
        }
        
        if ($this->id) {
            $sql = "UPDATE payment_transactions SET 
                    transaction_id = :transaction_id, payment_method = :payment_method, 
                    amount = :amount, status = :status, gateway_response = :gateway_response 
                    WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
        } else {
            $sql = "INSERT INTO payment_transactions (order_id, transaction_id, payment_method, 
                    amount, status, gateway_response, created_at) 
                    VALUES (:order_id, :transaction_id, :payment_method, :amount, 
                    :status, :gateway_response, NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':order_id', $this->order_id, PDO::PARAM_INT);
        }
        
        $stmt->bindParam(':transaction_id', $this->transaction_id);
        $stmt->bindParam(':payment_method', $this->payment_method);
        $stmt->bindParam(':amount', $this->amount);
        $stmt->bindParam(':status', $this->status);
        $stmt->bindParam(':gateway_response', $this->gateway_response);
        
        if ($stmt->execute()) {
            if (!$this->id) {
                $this->id = $this->db->lastInsertId();
            }
            return true;
        }
        return false;
    }

    public function delete() {
        if ($this->id) {
            $sql = "DELETE FROM payment_transactions WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
            return $stmt->execute();
        }
        return false;
    }

    public static function getPaymentStats($start_date = null, $end_date = null) {
        $db = Database::getInstance();
        
        $sql = "SELECT 
                    COUNT(*) as total_transactions,
                    SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_revenue,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as successful_payments,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_payments,
                    AVG(CASE WHEN status = 'completed' THEN amount END) as avg_payment_amount
                FROM payment_transactions";
        
        $params = [];
        if ($start_date) {
            $sql .= " WHERE created_at >= :start_date";
            $params[':start_date'] = $start_date;
            
            if ($end_date) {
                $sql .= " AND created_at <= :end_date";
                $params[':end_date'] = $end_date;
            }
        }
        
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        
        return $stmt->fetch();
    }

    public static function getRevenueByMethod($start_date = null, $end_date = null) {
        $db = Database::getInstance();
        
        $sql = "SELECT 
                    payment_method,
                    COUNT(*) as transaction_count,
                    SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as revenue,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as successful_count
                FROM payment_transactions";
        
        $params = [];
        if ($start_date) {
            $sql .= " WHERE created_at >= :start_date";
            $params[':start_date'] = $start_date;
            
            if ($end_date) {
                $sql .= " AND created_at <= :end_date";
                $params[':end_date'] = $end_date;
            }
        }
        
        $sql .= " GROUP BY payment_method ORDER BY revenue DESC";
        
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public static function getPaymentMethods() {
        return [
            PAYMENT_COD => 'Cash on Delivery',
            'online' => 'Online Payment',
            'card_on_delivery' => 'Card on Delivery',
            'credit_card' => 'Credit Card',
            'debit_card' => 'Debit Card',
            'upi' => 'UPI',
            'wallet' => 'Wallet',
            'bank_transfer' => 'Bank Transfer'
        ];
    }

    public function getPaymentMethodName() {
        $methods = self::getPaymentMethods();
        return $methods[$this->payment_method] ?? $this->payment_method;
    }

    public function getStatusName() {
        $statuses = [
            PAYMENT_PENDING => 'Pending',
            'completed' => 'Completed',
            PAYMENT_FAILED => 'Failed',
            PAYMENT_REFUNDED => 'Refunded',
            'partial' => 'Partial'
        ];
        
        return $statuses[$this->status] ?? $this->status;
    }

    public function getFormattedAmount() {
        return DEFAULT_CURRENCY . number_format($this->amount, 2);
    }

    public function hasGatewayResponse() {
        return !empty($this->gateway_response);
    }

    public function getGatewayResponseData() {
        if ($this->hasGatewayResponse()) {
            return json_decode($this->gateway_response, true);
        }
        return [];
    }
}