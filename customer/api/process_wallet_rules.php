<?php
/**
 * این فایل بعد از تایید نهایی سفارش توسط ادمین صدا زده میشه
 * بررسی میکنه آیا کاربر شرایط قوانین کیف پول رو داره یا نه
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/wallet_rules_processor.php';

header('Content-Type: application/json; charset=utf-8');

// این endpoint از پنل ادمین صدا زده میشه
// بعد از اینکه همه مدیران سفارش رو تایید کردن

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['order_id'])) {
    echo json_encode(['success' => false, 'message' => 'شناسه سفارش الزامی است']);
    exit;
}

$orderId = (int)$input['order_id'];

try {
    // گرفتن اطلاعات سفارش
    $stmt = $pdo->prepare("
        SELECT o.*, u.full_name as customer_name 
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE o.id = ?
    ");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'سفارش یافت نشد']);
        exit;
    }
    
    // بررسی آیا همه مدیران تایید کردن
    if (!$order['warehouse_approved'] || !$order['sales_approved'] || !$order['financial_approved']) {
        echo json_encode(['success' => false, 'message' => 'سفارش هنوز تایید نهایی نشده']);
        exit;
    }
    
    // اعمال قوانین کیف پول
    $result = processWalletRules($pdo, $order['user_id']);
    
    if ($result['applied']) {
        echo json_encode([
            'success' => true,
            'wallet_rule_applied' => true,
            'rule_name' => $result['rule_name'],
            'reward_amount' => $result['reward_amount'],
            'orders_used' => $result['orders_used'],
            'message' => "پاداش {$result['reward_amount']} ریال به کیف پول {$order['customer_name']} اضافه شد"
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'wallet_rule_applied' => false,
            'message' => 'شرایط قوانین کیف پول برقرار نیست'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'خطا: ' . $e->getMessage()]);
}
