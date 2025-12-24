<?php
// admin/orders/approve.php
require_once '../../config/config.php';

check_permission('admin');

$order_id = (int)($_GET['id'] ?? $_POST['order_id'] ?? 0);
$type = $_GET['type'] ?? $_POST['type'] ?? '';

if (!$order_id || !$type) {
    $_SESSION['error_message'] = 'پارامترهای نامعتبر';
    redirect('index.php');
}

// بررسی نوع معتبر
if (!in_array($type, ['warehouse', 'sales', 'financial'])) {
    $_SESSION['error_message'] = 'نوع تایید نامعتبر است';
    redirect('index.php');
}

// بررسی مجوز
$user_role = get_user_role();
$allowed = false;

switch ($type) {
    case 'warehouse':
        $allowed = in_array($user_role, ['warehouse_manager', 'system_admin']);
        break;
    case 'sales':
        $allowed = in_array($user_role, ['sales_manager', 'system_admin']);
        break;
    case 'financial':
        $allowed = in_array($user_role, ['financial_manager', 'system_admin']);
        break;
}

if (!$allowed) {
    $_SESSION['error_message'] = 'شما مجاز به این عملیات نیستید';
    redirect("view.php?id=$order_id");
}

$order = new Order($db);
$order_data = $order->getById($order_id);

if (!$order_data) {
    $_SESSION['error_message'] = 'سفارش یافت نشد';
    redirect('index.php');
}

// فقط سفارشات pending قابل تاییدن
if ($order_data['status'] != 'pending') {
    $_SESSION['error_message'] = 'این سفارش قابل تایید نیست';
    redirect("view.php?id=$order_id");
}

// بررسی تایید قبلی
$approved_field = $type . '_approved';
if ($order_data[$approved_field]) {
    $_SESSION['error_message'] = 'این بخش قبلاً تایید شده';
    redirect("view.php?id=$order_id");
}

// انجام تایید
if ($order->approve($order_id, $type, $_SESSION['user_id'])) {
    $type_names = ['warehouse' => 'انبار', 'sales' => 'فروش', 'financial' => 'مالی'];
    $_SESSION['success_message'] = "تایید {$type_names[$type]} انجام شد";
    
    // چک کن آیا همه تایید کردن
    $updated = $order->getById($order_id);
    if ($updated['status'] == 'approved') {
        $_SESSION['success_message'] .= ' - سفارش به طور کامل تایید شد و قوانین کیف پول بررسی شد';
    }
} else {
    $_SESSION['error_message'] = 'خطا در تایید سفارش';
}

redirect("view.php?id=$order_id");
