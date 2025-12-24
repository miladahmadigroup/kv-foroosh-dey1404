<?php
// admin/reports/includes/customers_stats.php

// دریافت آمار کلی مشتریان
function getCustomerStats($db, $date_from, $date_to, $customer_type_filter, $province_filter) {
    $conditions = ['u.user_role = "customer"'];
    $params = [':date_from' => $date_from, ':date_to' => $date_to];
    
    if ($customer_type_filter) {
        $conditions[] = 'u.customer_type = :customer_type';
        $params[':customer_type'] = $customer_type_filter;
    }
    
    if ($province_filter) {
        $conditions[] = 'u.province = :province';
        $params[':province'] = $province_filter;
    }
    
    $where_clause = implode(' AND ', $conditions);
    
    $query = "
        SELECT 
            COUNT(DISTINCT u.id) as total_customers,
            COUNT(DISTINCT CASE WHEN o.id IS NOT NULL THEN u.id END) as customers_with_orders,
            COUNT(DISTINCT o.id) as total_orders,
            COALESCE(SUM(o.final_amount), 0) as total_revenue,
            COALESCE(AVG(o.final_amount), 0) as avg_order_value,
            COUNT(DISTINCT CASE WHEN u.created_at BETWEEN :date_from AND DATE_ADD(:date_to, INTERVAL 1 DAY) THEN u.id END) as new_customers
        FROM users u
        LEFT JOIN orders o ON u.id = o.user_id 
            AND o.status IN ('approved', 'preparing', 'ready', 'shipped', 'delivered')
            AND o.created_at BETWEEN :date_from AND DATE_ADD(:date_to, INTERVAL 1 DAY)
        WHERE {$where_clause}
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// دریافت جزئیات مشتریان
function getCustomerDetails($db, $date_from, $date_to, $customer_type_filter, $province_filter, $min_orders) {
    $conditions = ['u.user_role = "customer"'];
    $params = [':date_from' => $date_from, ':date_to' => $date_to];
    
    if ($customer_type_filter) {
        $conditions[] = 'u.customer_type = :customer_type';
        $params[':customer_type'] = $customer_type_filter;
    }
    
    if ($province_filter) {
        $conditions[] = 'u.province = :province';
        $params[':province'] = $province_filter;
    }
    
    $having_clause = '';
    if ($min_orders > 0) {
        $having_clause = 'HAVING order_count >= :min_orders';
        $params[':min_orders'] = $min_orders;
    }
    
    $where_clause = implode(' AND ', $conditions);
    
    $query = "
        SELECT 
            u.id,
            u.full_name,
            u.username,
            u.mobile,
            u.email,
            u.customer_type,
            u.province,
            u.wallet_balance,
            u.created_at as registration_date,
            COUNT(DISTINCT o.id) as order_count,
            COALESCE(SUM(o.final_amount), 0) as total_spent,
            COALESCE(AVG(o.final_amount), 0) as avg_order_value,
            MAX(o.created_at) as last_order_date,
            MIN(o.created_at) as first_order_date,
            COUNT(DISTINCT CASE WHEN o.created_at BETWEEN :date_from AND DATE_ADD(:date_to, INTERVAL 1 DAY) THEN o.id END) as orders_in_period,
            COALESCE(SUM(CASE WHEN o.created_at BETWEEN :date_from AND DATE_ADD(:date_to, INTERVAL 1 DAY) THEN o.final_amount END), 0) as spent_in_period
        FROM users u
        LEFT JOIN orders o ON u.id = o.user_id 
            AND o.status IN ('approved', 'preparing', 'ready', 'shipped', 'delivered')
        WHERE {$where_clause}
        GROUP BY u.id
        {$having_clause}
        ORDER BY total_spent DESC, order_count DESC
        LIMIT 500
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// دریافت آمار بر اساس نوع مشتری
function getCustomerStatsByType($db, $date_from, $date_to, $province_filter) {
    $province_condition = '';
    $params = [':date_from' => $date_from, ':date_to' => $date_to];
    
    if ($province_filter) {
        $province_condition = 'AND u.province = :province';
        $params[':province'] = $province_filter;
    }
    
    $query = "
        SELECT 
            u.customer_type,
            COUNT(DISTINCT u.id) as customer_count,
            COUNT(DISTINCT o.id) as total_orders,
            COALESCE(SUM(o.final_amount), 0) as total_revenue,
            COALESCE(AVG(o.final_amount), 0) as avg_order_value,
            COUNT(DISTINCT CASE WHEN o.created_at BETWEEN :date_from AND DATE_ADD(:date_to, INTERVAL 1 DAY) THEN o.id END) as orders_in_period,
            COALESCE(SUM(CASE WHEN o.created_at BETWEEN :date_from AND DATE_ADD(:date_to, INTERVAL 1 DAY) THEN o.final_amount END), 0) as revenue_in_period
        FROM users u
        LEFT JOIN orders o ON u.id = o.user_id 
            AND o.status IN ('approved', 'preparing', 'ready', 'shipped', 'delivered')
        WHERE u.user_role = 'customer' 
        {$province_condition}
        GROUP BY u.customer_type
        ORDER BY total_revenue DESC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// دریافت آمار بر اساس استان
function getCustomerStatsByProvince($db, $date_from, $date_to, $customer_type_filter) {
    $customer_type_condition = '';
    $params = [':date_from' => $date_from, ':date_to' => $date_to];
    
    if ($customer_type_filter) {
        $customer_type_condition = 'AND u.customer_type = :customer_type';
        $params[':customer_type'] = $customer_type_filter;
    }
    
    $query = "
        SELECT 
            u.province,
            COUNT(DISTINCT u.id) as customer_count,
            COUNT(DISTINCT o.id) as total_orders,
            COALESCE(SUM(o.final_amount), 0) as total_revenue,
            COUNT(DISTINCT CASE WHEN o.created_at BETWEEN :date_from AND DATE_ADD(:date_to, INTERVAL 1 DAY) THEN o.id END) as orders_in_period,
            COALESCE(SUM(CASE WHEN o.created_at BETWEEN :date_from AND DATE_ADD(:date_to, INTERVAL 1 DAY) THEN o.final_amount END), 0) as revenue_in_period
        FROM users u
        LEFT JOIN orders o ON u.id = o.user_id 
            AND o.status IN ('approved', 'preparing', 'ready', 'shipped', 'delivered')
        WHERE u.user_role = 'customer' 
        {$customer_type_condition}
        GROUP BY u.province
        ORDER BY total_revenue DESC
        LIMIT 20
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// دریافت مشتریان برتر
function getTopCustomers($db, $date_from, $date_to, $customer_type_filter, $province_filter) {
    $conditions = ['u.user_role = "customer"'];
    $params = [':date_from' => $date_from, ':date_to' => $date_to];
    
    if ($customer_type_filter) {
        $conditions[] = 'u.customer_type = :customer_type';
        $params[':customer_type'] = $customer_type_filter;
    }
    
    if ($province_filter) {
        $conditions[] = 'u.province = :province';
        $params[':province'] = $province_filter;
    }
    
    $where_clause = implode(' AND ', $conditions);
    
    $query = "
        SELECT 
            u.id,
            u.full_name,
            u.customer_type,
            u.province,
            COUNT(DISTINCT o.id) as order_count,
            COALESCE(SUM(o.final_amount), 0) as total_spent,
            COALESCE(SUM(CASE WHEN o.created_at BETWEEN :date_from AND DATE_ADD(:date_to, INTERVAL 1 DAY) THEN o.final_amount END), 0) as spent_in_period,
            COALESCE(AVG(o.final_amount), 0) as avg_order_value,
            MAX(o.created_at) as last_order_date
        FROM users u
        INNER JOIN orders o ON u.id = o.user_id 
            AND o.status IN ('approved', 'preparing', 'ready', 'shipped', 'delivered')
        WHERE {$where_clause}
        GROUP BY u.id
        HAVING spent_in_period > 0
        ORDER BY spent_in_period DESC, total_spent DESC
        LIMIT 10
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// اجرای توابع و ذخیره نتایج
$customer_stats = getCustomerStats($db, $date_from, $date_to, $customer_type_filter, $province_filter);
$customer_details = getCustomerDetails($db, $date_from, $date_to, $customer_type_filter, $province_filter, $min_orders);
$customer_type_stats = getCustomerStatsByType($db, $date_from, $date_to, $province_filter);
$province_stats = getCustomerStatsByProvince($db, $date_from, $date_to, $customer_type_filter);
$top_customers = getTopCustomers($db, $date_from, $date_to, $customer_type_filter, $province_filter);
?>