<?php
// admin/reports/includes/customers_export.php

// دریافت داده‌ها برای اکسپورت
require_once 'customers_stats.php';

// تابع اکسپورت به اکسل
function exportCustomersToExcel($customer_details, $customer_stats, $date_from, $date_to) {
    $filename = "customers_report_" . $date_from . "_to_" . $date_to . ".csv";
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // خروجی UTF-8 BOM برای اکسل
    echo "\xEF\xBB\xBF";
    
    $output = fopen('php://output', 'w');
    
    // اطلاعات گزارش
    fputcsv($output, ['گزارش مشتریان']);
    fputcsv($output, ['بازه زمانی:', $date_from . ' تا ' . $date_to]);
    fputcsv($output, ['تاریخ تولید:', date('Y-m-d H:i:s')]);
    fputcsv($output, []);
    
    // آمار کلی
    fputcsv($output, ['آمار کلی']);
    fputcsv($output, ['کل مشتریان', $customer_stats['total_customers']]);
    fputcsv($output, ['مشتریان فعال', $customer_stats['customers_with_orders']]);
    fputcsv($output, ['کل سفارش‌ها', $customer_stats['total_orders']]);
    fputcsv($output, ['کل فروش (ریال)', number_format($customer_stats['total_revenue'])]);
    fputcsv($output, ['میانگین سفارش (ریال)', number_format($customer_stats['avg_order_value'])]);
    fputcsv($output, ['مشتریان جدید', $customer_stats['new_customers']]);
    fputcsv($output, []);
    fputcsv($output, []);
    
    // جزئیات مشتریان
    fputcsv($output, ['جزئیات مشتریان']);
    fputcsv($output, [
        'نام مشتری',
        'نام کاربری',
        'موبایل',
        'ایمیل',
        'نوع مشتری',
        'استان',
        'تاریخ عضویت',
        'کل سفارش‌ها',
        'سفارش در بازه',
        'کل خریدها (ریال)',
        'خرید در بازه (ریال)',
        'میانگین سفارش (ریال)',
        'موجودی کیف پول (ریال)',
        'اولین خرید',
        'آخرین خرید',
        'وضعیت مشتری',
        'روزهای عضویت',
        'روزهای از آخرین خرید'
    ]);
    
    foreach ($customer_details as $customer) {
        // محاسبه وضعیت مشتری
        $status = 'بدون خرید';
        if ($customer['orders_in_period'] > 0) {
            $status = 'فعال';
        } elseif ($customer['order_count'] > 0) {
            $days_since_last = $customer['last_order_date'] ? 
                round((time() - strtotime($customer['last_order_date'])) / (60 * 60 * 24)) : 9999;
            if ($days_since_last <= 90) {
                $status = 'کم‌فعال';
            } else {
                $status = 'غیرفعال';
            }
        }
        
        // محاسبه روزها
        $days_since_registration = round((time() - strtotime($customer['registration_date'])) / (60 * 60 * 24));
        $days_since_last_order = $customer['last_order_date'] ? 
            round((time() - strtotime($customer['last_order_date'])) / (60 * 60 * 24)) : '-';
        
        fputcsv($output, [
            $customer['full_name'],
            $customer['username'],
            $customer['mobile'],
            $customer['email'] ?? '-',
            translate_customer_type($customer['customer_type']),
            $customer['province'],
            date('Y/m/d', strtotime($customer['registration_date'])),
            $customer['order_count'],
            $customer['orders_in_period'],
            number_format($customer['total_spent']),
            number_format($customer['spent_in_period']),
            number_format($customer['avg_order_value']),
            number_format($customer['wallet_balance']),
            $customer['first_order_date'] ? date('Y/m/d', strtotime($customer['first_order_date'])) : '-',
            $customer['last_order_date'] ? date('Y/m/d', strtotime($customer['last_order_date'])) : '-',
            $status,
            $days_since_registration,
            $days_since_last_order
        ]);
    }
    
    fclose($output);
}

// اجرای اکسپورت
exportCustomersToExcel($customer_details, $customer_stats, $date_from, $date_to);
?>