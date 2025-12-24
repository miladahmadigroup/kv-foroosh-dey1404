<?php
// admin/reports/includes/orders_functions.php

function processOrderFilters($get_params) {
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
    
    // اطمینان از اینکه تاریخ پایان از تاریخ شروع بزرگتر است
    if ($filters['date_to'] < $filters['date_from']) {
        $filters['date_to'] = $filters['date_from'];
    }
    
    $filters['status'] = isset($get_params['status']) ? $get_params['status'] : '';
    $filters['customer_type'] = isset($get_params['customer_type']) ? $get_params['customer_type'] : '';
    
    return $filters;
}

function getOrderReportStats($filters) {
    global $db;
    
    $stats = [];
    
    // آمار کلی
    $stats['total'] = getOrderTotalStats($filters);
    
    // آمار بر اساس وضعیت
    $stats['by_status'] = getOrderStatsByStatus($filters);
    
    // آمار بر اساس نوع مشتری
    $stats['by_customer_type'] = getOrderStatsByCustomerType($filters);
    
    // آمار روزانه
    $stats['daily'] = getDailyOrderStats($filters);
    
    // جزئیات سفارش‌ها
    $stats['detailed_orders'] = getDetailedOrdersReport($filters);
    
    return $stats;
}

function getOrderTotalStats($filters) {
    global $db;
    
    $conditions = [];
    $params = [];
    
    $conditions[] = "o.created_at BETWEEN :date_from AND DATE_ADD(:date_to, INTERVAL 1 DAY)";
    $params[':date_from'] = $filters['date_from'];
    $params[':date_to'] = $filters['date_to'];
    
    if ($filters['status']) {
        $conditions[] = "o.status = :status";
        $params[':status'] = $filters['status'];
    }
    
    if ($filters['customer_type']) {
        $conditions[] = "u.customer_type = :customer_type";
        $params[':customer_type'] = $filters['customer_type'];
    }
    
    $where_clause = implode(' AND ', $conditions);
    
    $query = "
        SELECT 
            COUNT(o.id) as total_orders,
            COALESCE(SUM(o.final_amount), 0) as total_amount,
            COALESCE(AVG(o.final_amount), 0) as avg_order_value,
            COUNT(DISTINCT o.user_id) as unique_customers
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE {$where_clause}
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getOrderStatsByStatus($filters) {
    global $db;
    
    $conditions = [];
    $params = [];
    
    $conditions[] = "o.created_at BETWEEN :date_from AND DATE_ADD(:date_to, INTERVAL 1 DAY)";
    $params[':date_from'] = $filters['date_from'];
    $params[':date_to'] = $filters['date_to'];
    
    if ($filters['customer_type']) {
        $conditions[] = "u.customer_type = :customer_type";
        $params[':customer_type'] = $filters['customer_type'];
    }
    
    $where_clause = implode(' AND ', $conditions);
    
    $query = "
        SELECT 
            o.status,
            COUNT(o.id) as order_count,
            COALESCE(SUM(o.final_amount), 0) as total_amount
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE {$where_clause}
        GROUP BY o.status
        ORDER BY order_count DESC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getOrderStatsByCustomerType($filters) {
    global $db;
    
    $conditions = [];
    $params = [];
    
    $conditions[] = "o.created_at BETWEEN :date_from AND DATE_ADD(:date_to, INTERVAL 1 DAY)";
    $params[':date_from'] = $filters['date_from'];
    $params[':date_to'] = $filters['date_to'];
    
    if ($filters['status']) {
        $conditions[] = "o.status = :status";
        $params[':status'] = $filters['status'];
    }
    
    $where_clause = implode(' AND ', $conditions);
    
    $query = "
        SELECT 
            u.customer_type,
            COUNT(o.id) as order_count,
            COALESCE(SUM(o.final_amount), 0) as total_amount
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE {$where_clause}
        GROUP BY u.customer_type
        ORDER BY total_amount DESC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getDailyOrderStats($filters) {
    global $db;
    
    $conditions = [];
    $params = [];
    
    $conditions[] = "o.created_at BETWEEN :date_from AND DATE_ADD(:date_to, INTERVAL 1 DAY)";
    $params[':date_from'] = $filters['date_from'];
    $params[':date_to'] = $filters['date_to'];
    
    if ($filters['status']) {
        $conditions[] = "o.status = :status";
        $params[':status'] = $filters['status'];
    }
    
    if ($filters['customer_type']) {
        $conditions[] = "u.customer_type = :customer_type";
        $params[':customer_type'] = $filters['customer_type'];
    }
    
    $where_clause = implode(' AND ', $conditions);
    
    $query = "
        SELECT 
            DATE(o.created_at) as order_date,
            COUNT(o.id) as order_count,
            COALESCE(SUM(o.final_amount), 0) as total_amount
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE {$where_clause}
        GROUP BY DATE(o.created_at)
        ORDER BY order_date
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getDetailedOrdersReport($filters) {
    global $db;
    
    $conditions = [];
    $params = [];
    
    $conditions[] = "o.created_at BETWEEN :date_from AND DATE_ADD(:date_to, INTERVAL 1 DAY)";
    $params[':date_from'] = $filters['date_from'];
    $params[':date_to'] = $filters['date_to'];
    
    if ($filters['status']) {
        $conditions[] = "o.status = :status";
        $params[':status'] = $filters['status'];
    }
    
    if ($filters['customer_type']) {
        $conditions[] = "u.customer_type = :customer_type";
        $params[':customer_type'] = $filters['customer_type'];
    }
    
    $where_clause = implode(' AND ', $conditions);
    
    $query = "
        SELECT 
            o.*,
            u.full_name as customer_name,
            u.mobile,
            u.customer_type,
            (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) as items_count
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE {$where_clause}
        ORDER BY o.created_at DESC
        LIMIT 1000
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function exportOrdersToExcel($filters) {
    $detailed_orders = getDetailedOrdersReport($filters);
    $filename = "orders_report_" . $filters['date_from'] . "_to_" . $filters['date_to'] . ".csv";
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // خروجی UTF-8 BOM برای اکسل
    echo "\xEF\xBB\xBF";
    
    $output = fopen('php://output', 'w');
    
    // سرتیترها
    fputcsv($output, [
        'شماره سفارش',
        'تاریخ',
        'نام مشتری',
        'موبایل مشتری',
        'نوع مشتری',
        'تعداد آیتم',
        'مبلغ کل',
        'تخفیف',
        'استفاده از کیف پول',
        'مبلغ نهایی',
        'وضعیت',
        'روش پرداخت',
        'اولین سفارش'
    ]);
    
    // داده‌ها
    foreach ($detailed_orders as $order) {
        fputcsv($output, [
            $order['order_number'],
            date('Y/m/d H:i', strtotime($order['created_at'])),
            $order['customer_name'],
            $order['mobile'],
            translate_customer_type($order['customer_type']),
            $order['items_count'],
            number_format($order['total_amount']),
            number_format($order['discount_amount']),
            number_format($order['wallet_used']),
            number_format($order['final_amount']),
            Order::translateStatus($order['status']),
            Order::translatePaymentMethod($order['payment_method']),
            $order['is_first_order'] ? 'بله' : 'خیر'
        ]);
    }
    
    fclose($output);
}
?>