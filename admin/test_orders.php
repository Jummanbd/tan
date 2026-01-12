<?php
// Test script for orders functionality
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';

$db = new Database();

// Test query
$stmt = $db->prepare("
    SELECT o.*, u.name as customer_name, u.phone as customer_phone,
           COALESCE(ds.name, 'Not Assigned') as delivery_staff_name, 
           COUNT(oi.id) as item_count
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    LEFT JOIN delivery_staff ds ON o.delivery_partner_id = ds.id
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE 1=1
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT 5
");
$stmt->execute([]);
$orders = $stmt->fetchAll();

echo "<h2>Orders Test</h2>";
echo "<pre>";
print_r($orders);
echo "</pre>";

// Test status filter
$stmt = $db->prepare("SELECT DISTINCT order_status FROM orders");
$stmt->execute([]);
$statuses = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo "<h2>Available Statuses</h2>";
echo "<pre>";
print_r($statuses);
echo "</pre>";
?>