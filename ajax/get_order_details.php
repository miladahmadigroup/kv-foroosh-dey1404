<?php
// ajax/get_order_details.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'دسترسی غیرمجاز']);
    exit;
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    echo json_encode(['success' => false, 'message' => 'شناسه سفارش نامعتبر']);
    exit;
}

try {
    $order = new Order($db);
    $order_data = $order->getById($order_id);
    
    if (!$order_data) {
        echo json_encode(['success' => false, 'message' => 'سفارش یافت نشد']);
        exit;
    }
    
    // بررسی مالکیت سفارش
    if (get_user_role() == 'customer' && $order_data['user_id'] != $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'دسترسی غیرمجاز به این سفارش']);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'order' => $order_data
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'خطا در دریافت جزئیات سفارش'
    ]);
}
?>