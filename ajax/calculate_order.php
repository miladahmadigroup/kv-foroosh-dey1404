<?php
// ajax/calculate_order.php
require_once '../config/config.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'لطفاً وارد شوید']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'متد نامعتبر']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['items'])) {
    echo json_encode(['success' => false, 'message' => 'داده‌های ورودی نامعتبر']);
    exit;
}

try {
    $user_id = $_SESSION['user_id'];
    $customer_type = get_customer_type();
    $items = $input['items'];
    $accessories = $input['accessories'] ?? [];
    $selected_benefit = $input['selected_benefit'] ?? null;
    $wallet_used = floatval($input['wallet_used'] ?? 0);

    // محاسبه مجموع آیتم‌های اصلی
    $total_amount = 0;
    $validated_items = [];

    $product = new Product($db);
    
    foreach ($items as $item) {
        if (!isset($item['productId']) || !isset($item['quantity']) || $item['quantity'] <= 0) {
            continue;
        }

        $product_id = intval($item['productId']);
        $quantity = intval($item['quantity']);
        
        // دریافت قیمت واقعی از دیتابیس
        $actual_price = $product->getPrice($product_id, $customer_type);
        $product_info = $product->getById($product_id);
        
        if (!$product_info) {
            continue;
        }
        
        $item_total = $actual_price * $quantity;
        $total_amount += $item_total;
        
        $validated_items[] = [
            'product_id' => $product_id,
            'product_name' => $product_info['name'],
            'product_code' => $product_info['code'],
            'unit_price' => $actual_price,
            'quantity' => $quantity,
            'total_price' => $item_total
        ];
    }

    // محاسبه آیتم‌های اکسسوری
    $accessories_total = 0;
    $validated_accessories = [];
    
    foreach ($accessories as $accessory) {
        if (!isset($accessory['productId']) || !isset($accessory['quantity'])) {
            continue;
        }

        $product_id = intval($accessory['productId']);
        $quantity = intval($accessory['quantity']);
        
        $accessory_price = $product->getPrice($product_id, $customer_type);
        $accessory_info = $product->getById($product_id);
        
        if (!$accessory_info) {
            continue;
        }
        
        $accessory_total = $accessory_price * $quantity;
        $accessories_total += $accessory_total;
        
        $validated_accessories[] = [
            'product_id' => $product_id,
            'product_name' => $accessory_info['name'],
            'product_code' => $accessory_info['code'],
            'unit_price' => $accessory_price,
            'quantity' => $quantity,
            'total_price' => $accessory_total
        ];
    }

    // بررسی قوانین قابل اعمال
    $orderRule = new OrderRule($db);
    $applicable_rule = $orderRule->getApplicableRule($total_amount);
    
    $discount_amount = 0;
    $accessories_value = 0;
    $check_days = 0;
    $payment_method = 'cash';

    // اعمال قوانین بر اساس انتخاب مشتری
    if ($applicable_rule && $selected_benefit) {
        switch ($selected_benefit) {
            case 'discount':
                if ($applicable_rule['benefit_type'] === 'discount') {
                    $discount_amount = ($total_amount * $applicable_rule['benefit_value']) / 100;
                }
                break;
                
            case 'check':
                if ($applicable_rule['benefit_type'] === 'check') {
                    $check_days = intval($applicable_rule['benefit_value']);
                    $payment_method = 'check';
                }
                break;
                
            case 'accessories':
                if ($applicable_rule['benefit_type'] === 'accessories') {
                    $max_accessories_value = $applicable_rule['benefit_value'];
                    $accessories_value = min($accessories_total, $max_accessories_value);
                }
                break;
        }
    }

    // بررسی اولین سفارش مشتری
    $order = new Order($db);
    $is_first_order = $order->isFirstOrder($user_id);
    
    if ($is_first_order && (!$applicable_rule || $applicable_rule['benefit_type'] !== 'discount')) {
        // 10 درصد تخفیف برای اولین سفارش
        $discount_amount = max($discount_amount, $total_amount * 0.1);
    }

    // محدود کردن استفاده از کیف پول
    $wallet = new Wallet($db);
    $wallet_balance = $wallet->getBalance($user_id);
    $wallet_used = min($wallet_used, $wallet_balance, $total_amount - $discount_amount);

    // محاسبه مبلغ نهایی
    $final_amount = max(0, $total_amount - $discount_amount - $wallet_used);

    // محاسبه سود مشتری
    $profit_details = calculateCustomerProfit($validated_items, $customer_type, $discount_amount, $accessories_value, $wallet_used, $product);

    $response = [
        'success' => true,
        'total_amount' => $total_amount,
        'discount_amount' => $discount_amount,
        'wallet_used' => $wallet_used,
        'final_amount' => $final_amount,
        'accessories_value' => $accessories_value,
        'payment_method' => $payment_method,
        'check_days' => $check_days,
        'applicable_rule' => $applicable_rule,
        'is_first_order' => $is_first_order,
        'items' => $validated_items,
        'accessories' => $validated_accessories,
        'profit_details' => $profit_details
    ];

    echo json_encode($response, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    error_log("خطا در محاسبه سفارش: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'خطا در محاسبه سفارش'
    ]);
}

/**
 * محاسبه سود مشتری
 */
function calculateCustomerProfit($items, $customer_type, $discount_amount, $accessories_value, $wallet_used, $product) {
    $price_difference = 0;
    
    // محاسبه تفاوت قیمت با مصرف‌کننده
    foreach ($items as $item) {
        $consumer_price = $product->getPrice($item['product_id'], 'consumer');
        $customer_price = $item['unit_price'];
        $quantity = $item['quantity'];
        
        if ($consumer_price > $customer_price) {
            $price_difference += ($consumer_price - $customer_price) * $quantity;
        }
    }
    
    $total_profit = $price_difference + $accessories_value + $wallet_used + $discount_amount;
    
    return [
        'price_difference' => $price_difference,
        'accessories_value' => $accessories_value,
        'wallet_used' => $wallet_used,
        'discount_amount' => $discount_amount,
        'total_profit' => $total_profit
    ];
}
?>