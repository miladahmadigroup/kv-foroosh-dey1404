<?php
// admin/reports/wallets_functions.php

function processWalletFilters($get_params) {
    $filters = [];
    
    // تاریخ شروع
    $filters['date_from'] = isset($get_params['date_from']) ? $get_params['date_from'] : date('Y-m-01');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_from'])) {
        $filters['date_from'] = date('Y-m-01');
    }
    
    // تاریخ پایان
    $filters['date_to'] = isset($get_params['date_to']) ? $get_params['date_to'] : date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_to'])) {
        $filters['date_to'] = date('Y-m-d');
    }
    
    $filters['customer_type'] = isset($get_params['customer_type']) ? $get_params['customer_type'] : '';
    $filters['min_balance'] = isset($get_params['min_balance']) ? (float)$get_params['min_balance'] : 0;
    
    return $filters;
}

function getWalletReportStats($filters) {
    $stats = [];
    
    // آمار کلی
    $stats['general'] = getWalletGeneralStats($filters);
    
    // جزئیات کیف پول‌ها
    $stats['wallet_details'] = getWalletDetails($filters);
    
    // تراکنش‌های اخیر
    $stats['transactions'] = getWalletTransactions($filters);
    
    // آمار قوانین
    $stats['rules_stats'] = getWalletRulesStats($filters);
    
    // آمار بر اساس نوع مشتری
    $stats['by_customer_type'] = getWalletStatsByCustomerType($filters);
    
    return $stats;
}

function getWalletGeneralStats($filters) {
    global $db;
    
    $customer_type_condition = '';
    $params = [':date_from' => $filters['date_from'], ':date_to' => $filters['date_to']];
    
    if ($filters['customer_type']) {
        $customer_type_condition = 'AND u.customer_type = :customer_type';
        $params[':customer_type'] = $filters['customer_type'];
    }
    
    $query = "
        SELECT 
            COUNT(DISTINCT u.id) as total_customers,
            COALESCE(SUM(u.wallet_balance), 0) as total_balance,
            COUNT(wt.id) as total_transactions,
            COALESCE(SUM(CASE WHEN wt.transaction_type = 'credit' THEN wt.amount END), 0) as total_credited
        FROM users u 
        LEFT JOIN wallet_transactions wt ON u.id = wt.user_id 
            AND wt.created_at BETWEEN :date_from AND DATE_ADD(:date_to, INTERVAL 1 DAY)
        WHERE u.user_role = 'customer' 
        {$customer_type_condition}
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getWalletDetails($filters) {
    global $db;
    
    $conditions = ['u.user_role = "customer"'];
    $params = [];
    
    if ($filters['customer_type']) {
        $conditions[] = 'u.customer_type = :customer_type';
        $params[':customer_type'] = $filters['customer_type'];
    }
    
    if ($filters['min_balance'] > 0) {
        $conditions[] = 'u.wallet_balance >= :min_balance';
        $params[':min_balance'] = $filters['min_balance'];
    }
    
    $where_clause = implode(' AND ', $conditions);
    
    $query = "
        SELECT 
            u.id,
            u.full_name,
            u.username,
            u.mobile,
            u.customer_type,
            u.wallet_balance,
            COALESCE(credit_sum.total_credit, 0) as total_credit,
            COALESCE(debit_sum.total_debit, 0) as total_debit,
            COALESCE(trans_count.transaction_count, 0) as transaction_count,
            last_trans.last_transaction
        FROM users u
        LEFT JOIN (
            SELECT user_id, SUM(amount) as total_credit
            FROM wallet_transactions 
            WHERE transaction_type = 'credit'
            GROUP BY user_id
        ) credit_sum ON u.id = credit_sum.user_id
        LEFT JOIN (
            SELECT user_id, SUM(amount) as total_debit
            FROM wallet_transactions 
            WHERE transaction_type = 'debit'
            GROUP BY user_id
        ) debit_sum ON u.id = debit_sum.user_id
        LEFT JOIN (
            SELECT user_id, COUNT(*) as transaction_count
            FROM wallet_transactions 
            GROUP BY user_id
        ) trans_count ON u.id = trans_count.user_id
        LEFT JOIN (
            SELECT user_id, MAX(created_at) as last_transaction
            FROM wallet_transactions 
            GROUP BY user_id
        ) last_trans ON u.id = last_trans.user_id
        WHERE {$where_clause}
        ORDER BY u.wallet_balance DESC, u.full_name
        LIMIT 100
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getWalletTransactions($filters) {
    global $db;
    
    $customer_type_condition = '';
    $params = [':date_from' => $filters['date_from'], ':date_to' => $filters['date_to']];
    
    if ($filters['customer_type']) {
        $customer_type_condition = 'AND u.customer_type = :customer_type';
        $params[':customer_type'] = $filters['customer_type'];
    }
    
    $query = "
        SELECT 
            wt.*,
            u.full_name as customer_name,
            u.customer_type,
            wr.name as rule_name,
            o.order_number
        FROM wallet_transactions wt
        JOIN users u ON wt.user_id = u.id
        LEFT JOIN wallet_rules wr ON wt.rule_id = wr.id
        LEFT JOIN orders o ON wt.order_id = o.id
        WHERE wt.created_at BETWEEN :date_from AND DATE_ADD(:date_to, INTERVAL 1 DAY)
        {$customer_type_condition}
        ORDER BY wt.created_at DESC
        LIMIT 50
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getWalletRulesStats($filters) {
    global $db;
    
    $query = "
        SELECT 
            wr.id,
            wr.name as rule_name,
            wr.min_orders,
            wr.min_amount,
            wr.reward_amount,
            COUNT(wt.id) as applications_count,
            COUNT(DISTINCT wt.user_id) as unique_users,
            SUM(wt.amount) as total_rewarded
        FROM wallet_rules wr
        LEFT JOIN wallet_transactions wt ON wr.id = wt.rule_id
            AND wt.created_at BETWEEN :date_from AND DATE_ADD(:date_to, INTERVAL 1 DAY)
            AND wt.transaction_type = 'credit'
        WHERE wr.is_active = 1
        GROUP BY wr.id
        HAVING applications_count > 0
        ORDER BY applications_count DESC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute([':date_from' => $filters['date_from'], ':date_to' => $filters['date_to']]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getWalletStatsByCustomerType($filters) {
    global $db;
    
    $customer_type_condition = '';
    $params = [];
    
    if ($filters['customer_type']) {
        $customer_type_condition = 'WHERE u.customer_type = :customer_type';
        $params[':customer_type'] = $filters['customer_type'];
    }
    
    $query = "
        SELECT 
            u.customer_type,
            COUNT(u.id) as user_count,
            SUM(u.wallet_balance) as total_balance,
            COALESCE(SUM(credit_sum.total_credit), 0) as total_credit,
            COALESCE(SUM(debit_sum.total_debit), 0) as total_debit
        FROM users u
        LEFT JOIN (
            SELECT user_id, SUM(amount) as total_credit
            FROM wallet_transactions 
            WHERE transaction_type = 'credit'
            GROUP BY user_id
        ) credit_sum ON u.id = credit_sum.user_id
        LEFT JOIN (
            SELECT user_id, SUM(amount) as total_debit
            FROM wallet_transactions 
            WHERE transaction_type = 'debit'
            GROUP BY user_id
        ) debit_sum ON u.id = debit_sum.user_id
        {$customer_type_condition}
        AND u.user_role = 'customer'
        GROUP BY u.customer_type
        ORDER BY total_balance DESC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function exportWalletsToExcel($filters) {
    $wallet_details = getWalletDetails($filters);
    $wallet_transactions = getWalletTransactions($filters);
    $filename = "wallets_report_" . $filters['date_from'] . "_to_" . $filters['date_to'] . ".csv";
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    echo "\xEF\xBB\xBF"; // UTF-8 BOM
    
    $output = fopen('php://output', 'w');
    
    // جزئیات کیف پول‌ها
    fputcsv($output, ['جزئیات کیف پول مشتریان']);
    fputcsv($output, [
        'نام مشتری',
        'نام کاربری',
        'موبایل',
        'نوع مشتری',
        'موجودی فعلی',
        'کل دریافتی',
        'کل استفاده شده',
        'تعداد تراکنش',
        'آخرین فعالیت'
    ]);
    
    foreach ($wallet_details as $wallet) {
        fputcsv($output, [
            $wallet['full_name'],
            $wallet['username'],
            $wallet['mobile'],
            translate_customer_type($wallet['customer_type']),
            number_format($wallet['wallet_balance']),
            number_format($wallet['total_credit']),
            number_format($wallet['total_debit']),
            $wallet['transaction_count'],
            $wallet['last_transaction'] ? date('Y/m/d', strtotime($wallet['last_transaction'])) : '-'
        ]);
    }
    
    fclose($output);
}
?>