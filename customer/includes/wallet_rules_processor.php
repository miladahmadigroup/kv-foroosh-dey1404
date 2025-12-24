<?php
/**
 * پردازشگر قوانین کیف پول
 * این فایل بعد از تایید نهایی سفارش صدا زده میشه
 */

/**
 * بررسی و اعمال قوانین کیف پول برای کاربر
 * @param PDO $pdo
 * @param int $userId
 * @return array نتیجه پردازش
 */
function processWalletRules($pdo, $userId) {
    $result = [
        'applied' => false,
        'rule_name' => null,
        'reward_amount' => 0,
        'orders_used' => []
    ];
    
    // گرفتن قوانین فعال به ترتیب اولویت (اولویت بیشتر = عدد کمتر)
    $stmtRules = $pdo->query("
        SELECT * FROM wallet_rules 
        WHERE is_active = 1 
        ORDER BY priority ASC
    ");
    $rules = $stmtRules->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($rules)) {
        return $result;
    }
    
    foreach ($rules as $rule) {
        // بررسی آیا این قانون برای کاربر قابل اعماله
        $applied = checkAndApplyRule($pdo, $userId, $rule);
        
        if ($applied) {
            $result = $applied;
            break; // فقط یک قانون با بالاترین اولویت اعمال میشه
        }
    }
    
    return $result;
}

/**
 * بررسی یک قانون خاص و اعمال آن
 */
function checkAndApplyRule($pdo, $userId, $rule) {
    $minOrders = (int)$rule['min_orders'];
    $minAmount = (float)$rule['min_amount'];
    $daysPeriod = (int)$rule['days_period'];
    $rewardAmount = (float)$rule['reward_amount'];
    
    // پیدا کردن سفارشات approved که هنوز برای قوانین کیف پول استفاده نشدن
    $stmt = $pdo->prepare("
        SELECT id, final_amount, created_at 
        FROM orders 
        WHERE user_id = ? 
        AND wallet_rule_applied = 0
        AND status = 'approved'
        AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
        ORDER BY created_at ASC
    ");
    $stmt->execute([$userId, $daysPeriod]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // بررسی شرایط
    $orderCount = count($orders);
    $totalAmount = array_sum(array_column($orders, 'final_amount'));
    
    if ($orderCount >= $minOrders && $totalAmount >= $minAmount) {
        // شرایط برقراره - اعمال قانون
        
        // انتخاب سفارشاتی که باید علامت بخورن (فقط به تعداد min_orders)
        $ordersToMark = array_slice($orders, 0, $minOrders);
        $orderIds = array_column($ordersToMark, 'id');
        
        $pdo->beginTransaction();
        
        try {
            // علامت‌گذاری سفارشات
            $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
            $stmtMark = $pdo->prepare("
                UPDATE orders 
                SET wallet_rule_applied = 1, 
                    wallet_rule_id = ?
                WHERE id IN ($placeholders)
            ");
            $stmtMark->execute(array_merge([$rule['id']], $orderIds));
            
            // اضافه کردن پاداش به کیف پول کاربر
            $stmtWallet = $pdo->prepare("
                UPDATE users 
                SET wallet_balance = wallet_balance + ? 
                WHERE id = ?
            ");
            $stmtWallet->execute([$rewardAmount, $userId]);
            
            // ثبت تراکنش کیف پول
            $stmtTransaction = $pdo->prepare("
                INSERT INTO wallet_transactions 
                (user_id, amount, transaction_type, description, rule_id) 
                VALUES (?, ?, 'credit', ?, ?)
            ");
            $description = "پاداش قانون کیف پول: {$rule['name']} - {$minOrders} سفارش در {$daysPeriod} روز";
            $stmtTransaction->execute([$userId, $rewardAmount, $description, $rule['id']]);
            
            $pdo->commit();
            
            return [
                'applied' => true,
                'rule_name' => $rule['name'],
                'reward_amount' => $rewardAmount,
                'orders_used' => $orderIds
            ];
            
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Wallet rule error: " . $e->getMessage());
            return false;
        }
    }
    
    return false;
}

/**
 * گرفتن وضعیت پیشرفت کاربر برای قوانین کیف پول
 * برای نمایش در داشبورد
 */
function getWalletRulesProgress($pdo, $userId) {
    $progress = [];
    
    // گرفتن قوانین فعال
    $stmtRules = $pdo->query("
        SELECT * FROM wallet_rules 
        WHERE is_active = 1 
        ORDER BY priority ASC
    ");
    $rules = $stmtRules->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($rules as $rule) {
        $daysPeriod = (int)$rule['days_period'];
        
        // سفارشات approved که هنوز استفاده نشدن
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as order_count, COALESCE(SUM(final_amount), 0) as total_amount
            FROM orders 
            WHERE user_id = ? 
            AND wallet_rule_applied = 0
            AND status = 'approved'
            AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
        ");
        $stmt->execute([$userId, $daysPeriod]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $progress[] = [
            'rule' => $rule,
            'current_orders' => (int)$stats['order_count'],
            'current_amount' => (float)$stats['total_amount'],
            'orders_needed' => max(0, (int)$rule['min_orders'] - (int)$stats['order_count']),
            'amount_needed' => max(0, (float)$rule['min_amount'] - (float)$stats['total_amount']),
            'orders_percent' => min(100, ((int)$stats['order_count'] / (int)$rule['min_orders']) * 100),
            'amount_percent' => min(100, ((float)$stats['total_amount'] / (float)$rule['min_amount']) * 100)
        ];
    }
    
    return $progress;
}
