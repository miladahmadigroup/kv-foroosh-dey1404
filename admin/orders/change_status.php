<?php
// admin/orders/change_status.php
require_once '../../config/config.php';

check_permission('admin');

$order_id = (int)($_GET['id'] ?? $_POST['order_id'] ?? 0);
$new_status = $_GET['status'] ?? $_POST['status'] ?? '';

if (!$order_id || !$new_status) {
    $_SESSION['error_message'] = 'پارامترهای نامعتبر';
    redirect('index.php');
}

$order = new Order($db);
$order_data = $order->getById($order_id);

if (!$order_data) {
    $_SESSION['error_message'] = 'سفارش یافت نشد';
    redirect('index.php');
}

$user_role = get_user_role();
$current_status = $order_data['status'];
$allowed = false;
$error_msg = '';

// قوانین تغییر وضعیت
switch ($new_status) {
    case 'cancelled':
        // لغو: فقط از pending یا approved مجازه
        if (in_array($current_status, ['pending', 'approved'])) {
            $allowed = in_array($user_role, ['sales_manager', 'system_admin']);
            if (!$allowed) {
                $error_msg = 'فقط مدیر فروش یا سیستم میتونه لغو کنه';
            }
        } else {
            $error_msg = 'این سفارش قابل لغو نیست';
        }
        break;
        
    case 'preparing':
    case 'ready':
    case 'shipped':
    case 'delivered':
        // این وضعیت‌ها فقط از approved به بعد مجازن
        if ($current_status == 'approved' || in_array($current_status, ['preparing', 'ready', 'shipped'])) {
            $allowed = in_array($user_role, ['warehouse_manager', 'system_admin']);
            if (!$allowed) {
                $error_msg = 'فقط مدیر انبار یا سیستم میتونه وضعیت رو تغییر بده';
            }
        } else {
            $error_msg = 'سفارش باید اول تایید بشه';
        }
        break;
        
    default:
        $error_msg = 'وضعیت نامعتبر';
}

if (!$allowed) {
    $_SESSION['error_message'] = $error_msg ?: 'شما مجاز به این عملیات نیستید';
    redirect("view.php?id=$order_id");
}

// تغییر وضعیت
if ($order->changeStatus($order_id, $new_status, $_SESSION['user_id'])) {
    $status_names = [
        'cancelled' => 'لغو شده',
        'preparing' => 'در حال آماده‌سازی',
        'ready' => 'آماده ارسال',
        'shipped' => 'ارسال شده',
        'delivered' => 'تحویل شده'
    ];
    
    $_SESSION['success_message'] = "وضعیت به «{$status_names[$new_status]}» تغییر کرد";
    
    // اگه لغو شد و از کیف پول استفاده شده بود، برگردون
    if ($new_status == 'cancelled' && $order_data['wallet_used'] > 0) {
        try {
            $user = new User($db);
            $user->addToWallet(
                $order_data['user_id'],
                $order_data['wallet_used'],
                "بازگشت از سفارش لغو شده #{$order_data['order_number']}"
            );
            $_SESSION['success_message'] .= ' - موجودی کیف پول برگردانده شد';
        } catch (Exception $e) {
            error_log("Wallet refund error: " . $e->getMessage());
        }
    }
} else {
    $_SESSION['error_message'] = 'خطا در تغییر وضعیت';
}

redirect("view.php?id=$order_id");
