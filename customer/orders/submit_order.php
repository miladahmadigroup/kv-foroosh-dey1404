<?php
/**
 * Submit Order API
 * سازگار با ساختار دیتابیس فعلی
 */

require_once '../includes/config.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['items'])) {
    echo json_encode(['success' => false, 'message' => 'داده‌های نامعتبر']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    $userId = $_SESSION['user_id'];
    
    // Validate minimum order
    $minOrderAmount = (float)getSetting($pdo, 'min_order_amount', 0);
    if ($input['total_amount'] < $minOrderAmount) {
        throw new Exception('مبلغ سفارش کمتر از حداقل مجاز است');
    }
    
    $isFirstOrder = isFirstOrder($pdo, $userId);
    
    // Generate order number
    $orderNumber = generateOrderNumber($pdo);
    
    // Payment method
    $paymentMethod = $input['payment_method'] ?? 'cash';
    $checkDays = (int)($input['check_days'] ?? 0);
    
    // Insert order
    $stmt = $pdo->prepare("
        INSERT INTO orders (
            user_id, order_number, status, total_amount, total_consumer_price,
            discount_amount, first_order_discount, wallet_used, final_amount,
            profit_vs_consumer, applied_rule_id, selected_benefit,
            payment_method, check_days, accessories_value, accessory_value,
            is_first_order, created_at
        ) VALUES (?, ?, 'pending', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $accessoriesValue = (float)($input['accessories_value'] ?? 0);
    
    $stmt->execute([
        $userId,
        $orderNumber,
        $input['total_amount'],
        $input['total_consumer_price'],
        $input['discount_amount'],
        $input['first_order_discount'],
        $input['wallet_used'],
        $input['final_amount'],
        $input['profit_vs_consumer'],
        $input['applied_rule_id'],
        $input['selected_benefit'],
        $paymentMethod,
        $checkDays,
        $accessoriesValue,
        $accessoriesValue,
        $isFirstOrder ? 1 : 0
    ]);
    
    $orderId = $pdo->lastInsertId();
    
    // Insert order items
    $stmtItem = $pdo->prepare("
        INSERT INTO order_items (order_id, product_id, product_name, product_code, unit_price, quantity, total_price, consumer_price, is_accessory)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    foreach ($input['items'] as $item) {
        $stmtItem->execute([
            $orderId,
            $item['id'],
            $item['name'],
            $item['code'] ?? '',
            $item['price'],
            $item['quantity'],
            $item['price'] * $item['quantity'],
            $item['consumerPrice'],
            0
        ]);
    }
    
    // Accessory items
    if (!empty($input['accessories'])) {
        foreach ($input['accessories'] as $acc) {
            $qty = isset($acc['quantity']) ? (int)$acc['quantity'] : 1;
            $stmtItem->execute([
                $orderId,
                $acc['id'],
                $acc['name'],
                '',
                0,
                $qty,
                0,
                $acc['price'],
                1
            ]);
        }
    }
    
    // Deduct wallet
    if ($input['wallet_used'] > 0) {
        // Update users.wallet_balance
        $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?")->execute([$input['wallet_used'], $userId]);
        
        // Record transaction
        $pdo->prepare("
            INSERT INTO wallet_transactions (user_id, amount, transaction_type, description, order_id)
            VALUES (?, ?, 'debit', ?, ?)
        ")->execute([$userId, $input['wallet_used'], 'استفاده در سفارش #'.$orderNumber, $orderId]);
    }
    
    // Update rule usage
    if ($input['applied_rule_id']) {
        $pdo->prepare("UPDATE order_rules SET usage_count = usage_count + 1 WHERE id = ?")->execute([$input['applied_rule_id']]);
    }
    
    // Order history
    $pdo->prepare("INSERT INTO order_history (order_id, status, changed_by, notes) VALUES (?, 'pending', ?, 'سفارش ثبت شد')")->execute([$orderId, $userId]);
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'سفارش ثبت شد', 'order_id' => $orderId, 'order_number' => $orderNumber]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
