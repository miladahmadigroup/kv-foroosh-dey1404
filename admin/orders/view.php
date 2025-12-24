<?php
// admin/orders/view.php
require_once '../../config/config.php';

check_permission('admin');

$order = new Order($db);
$user = new User($db);

$order_id = (int)($_GET['id'] ?? 0);
if (!$order_id) {
    redirect('index.php');
}

$order_data = $order->getById($order_id);
if (!$order_data) {
    $_SESSION['error_message'] = 'سفارش یافت نشد.';
    redirect('index.php');
}

$order_items = $order->getOrderItems($order_id);
$customer = $user->getById($order_data['user_id']);

// جدا کردن محصولات اصلی و اکسسوری‌های رایگان
$main_products = [];
$free_accessories = [];
$total_consumer = 0;

foreach ($order_items as $item) {
    if (!empty($item['is_accessory'])) {
        $free_accessories[] = $item;
    } else {
        $main_products[] = $item;
        $total_consumer += ($item['consumer_price'] ?? 0) * $item['quantity'];
    }
}

// محاسبه ارزش اکسسوری‌ها
$accessories_total = 0;
foreach ($free_accessories as $acc) {
    $accessories_total += ($acc['consumer_price'] ?? $acc['unit_price']) * $acc['quantity'];
}

// گرفتن اطلاعات قانون اعمال شده
$applied_rule = null;
if ($order_data['applied_rule_id']) {
    $stmt = $db->prepare("SELECT * FROM order_rules WHERE id = ?");
    $stmt->execute([$order_data['applied_rule_id']]);
    $applied_rule = $stmt->fetch(PDO::FETCH_ASSOC);
}

// محاسبه سود
$consumer_total = $order_data['total_consumer_price'] ?? $total_consumer;
$profit = $consumer_total - $order_data['final_amount'] + $accessories_total;

// نقش کاربر فعلی
$user_role = $_SESSION['user_role'] ?? '';
$is_admin = ($user_role == 'system_admin');

$can_approve = [
    'warehouse' => in_array($user_role, ['warehouse_manager', 'system_admin']),
    'sales' => in_array($user_role, ['sales_manager', 'system_admin']),
    'financial' => in_array($user_role, ['financial_manager', 'system_admin'])
];

// پیغام‌ها
$message = $_SESSION['success_message'] ?? '';
$error = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

$page_title = 'سفارش #' . $order_data['order_number'];
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h4">
            <i class="bi bi-file-text me-2"></i>
            سفارش #<?= htmlspecialchars($order_data['order_number']) ?>
            <?php if (!empty($order_data['is_first_order'])): ?>
                <span class="badge bg-info">اولین سفارش</span>
            <?php endif; ?>
        </h1>
        <div>
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-printer me-1"></i>چاپ
            </button>
            <a href="index.php" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-arrow-right me-1"></i>بازگشت
            </a>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($message) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8">
            
            <!-- وضعیت سفارش -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>وضعیت سفارش</h6>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center mb-4">
                        <span class="me-3">وضعیت فعلی:</span>
                        <?php
                        $status_badges = [
                            'pending' => 'bg-warning text-dark',
                            'approved' => 'bg-success',
                            'preparing' => 'bg-info',
                            'ready' => 'bg-primary',
                            'shipped' => 'bg-dark',
                            'delivered' => 'bg-success',
                            'cancelled' => 'bg-danger'
                        ];
                        $status_labels = [
                            'pending' => 'در انتظار تایید',
                            'approved' => 'تایید شده',
                            'preparing' => 'در حال آماده‌سازی',
                            'ready' => 'آماده ارسال',
                            'shipped' => 'ارسال شده',
                            'delivered' => 'تحویل داده شده',
                            'cancelled' => 'لغو شده'
                        ];
                        ?>
                        <span class="badge <?= $status_badges[$order_data['status']] ?? 'bg-secondary' ?> fs-6 px-3">
                            <?= $status_labels[$order_data['status']] ?? $order_data['status'] ?>
                        </span>
                    </div>

                    <!-- تاییدات مدیران -->
                    <h6 class="mb-3"><i class="bi bi-check-circle me-2"></i>تاییدات مدیران:</h6>
                    <div class="row mb-4">
                        <?php 
                        $approvals = [
                            'warehouse' => ['icon' => 'bi-box-seam', 'title' => 'انبار'],
                            'sales' => ['icon' => 'bi-graph-up', 'title' => 'فروش'],
                            'financial' => ['icon' => 'bi-cash-stack', 'title' => 'مالی']
                        ];
                        foreach ($approvals as $type => $info):
                            $is_approved = ((int)$order_data[$type . '_approved'] === 1);
                            $approved_at = $order_data[$type . '_approved_at'];
                        ?>
                        <div class="col-md-4 mb-2">
                            <div class="card text-center <?= $is_approved ? 'border-success bg-success bg-opacity-10' : 'border-danger bg-danger bg-opacity-10' ?>">
                                <div class="card-body py-3">
                                    <i class="bi <?= $info['icon'] ?> fs-2 mb-2 <?= $is_approved ? 'text-success' : 'text-danger' ?>"></i>
                                    <h6 class="mb-2"><?= $info['title'] ?></h6>
                                    <?php if ($is_approved): ?>
                                        <span class="badge bg-success"><i class="bi bi-check-lg"></i> تایید شده</span>
                                        <?php if ($approved_at): ?>
                                            <div class="small text-muted mt-1"><?= date('Y/m/d H:i', strtotime($approved_at)) ?></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-danger"><i class="bi bi-x-lg"></i> تایید نشده</span>
                                        <?php if ($order_data['status'] == 'pending' && $can_approve[$type]): ?>
                                            <div class="mt-2">
                                                <a href="approve.php?id=<?= $order_id ?>&type=<?= $type ?>" 
                                                   class="btn btn-outline-danger btn-sm" 
                                                   onclick="return confirm('آیا از تایید <?= $info['title'] ?> اطمینان دارید؟')">
                                                    <i class="bi bi-check-lg"></i> تایید کن
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- دکمه‌های تغییر وضعیت -->
                    <?php if ($order_data['status'] == 'pending'): ?>
                        <?php if (in_array($user_role, ['sales_manager', 'system_admin'])): ?>
                        <a href="change_status.php?id=<?= $order_id ?>&status=cancelled" 
                           class="btn btn-danger" 
                           onclick="return confirm('آیا از لغو سفارش اطمینان دارید؟')">
                            <i class="bi bi-x-lg me-1"></i>لغو سفارش
                        </a>
                        <?php endif; ?>
                    <?php elseif ($order_data['status'] == 'approved'): ?>
                        <?php if (in_array($user_role, ['warehouse_manager', 'system_admin'])): ?>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="change_status.php?id=<?= $order_id ?>&status=preparing" class="btn btn-info">
                                <i class="bi bi-gear me-1"></i>شروع آماده‌سازی
                            </a>
                            <a href="change_status.php?id=<?= $order_id ?>&status=ready" class="btn btn-primary">
                                <i class="bi bi-box me-1"></i>آماده ارسال
                            </a>
                            <a href="change_status.php?id=<?= $order_id ?>&status=shipped" class="btn btn-dark">
                                <i class="bi bi-truck me-1"></i>ارسال شده
                            </a>
                            <a href="change_status.php?id=<?= $order_id ?>&status=delivered" class="btn btn-success">
                                <i class="bi bi-check2-all me-1"></i>تحویل داده شد
                            </a>
                        </div>
                        <?php endif; ?>
                    <?php elseif (in_array($order_data['status'], ['preparing', 'ready', 'shipped'])): ?>
                        <?php if (in_array($user_role, ['warehouse_manager', 'system_admin'])): ?>
                        <div class="d-flex flex-wrap gap-2">
                            <?php if ($order_data['status'] == 'preparing'): ?>
                                <a href="change_status.php?id=<?= $order_id ?>&status=ready" class="btn btn-primary">
                                    <i class="bi bi-box me-1"></i>آماده ارسال
                                </a>
                            <?php endif; ?>
                            <?php if (in_array($order_data['status'], ['preparing', 'ready'])): ?>
                                <a href="change_status.php?id=<?= $order_id ?>&status=shipped" class="btn btn-dark">
                                    <i class="bi bi-truck me-1"></i>ارسال شده
                                </a>
                            <?php endif; ?>
                            <a href="change_status.php?id=<?= $order_id ?>&status=delivered" class="btn btn-success">
                                <i class="bi bi-check2-all me-1"></i>تحویل داده شد
                            </a>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- محصولات سفارش -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="bi bi-cart me-2"></i>محصولات سفارش (<?= count($main_products) ?> قلم)</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>محصول</th>
                                <th>کد</th>
                                <th class="text-center">تعداد</th>
                                <th class="text-end">قیمت نماینده</th>
                                <th class="text-end">قیمت مصرف‌کننده</th>
                                <th class="text-end">جمع</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($main_products as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['product_name']) ?></td>
                                <td><code><?= htmlspecialchars($item['product_code']) ?></code></td>
                                <td class="text-center"><?= number_format($item['quantity']) ?></td>
                                <td class="text-end"><?= number_format($item['unit_price']) ?></td>
                                <td class="text-end text-muted"><?= number_format($item['consumer_price'] ?? 0) ?></td>
                                <td class="text-end"><strong><?= number_format($item['unit_price'] * $item['quantity']) ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- اکسسوری‌های رایگان -->
            <?php if (!empty($free_accessories)): ?>
            <div class="card mb-4 border-success">
                <div class="card-header bg-success text-white">
                    <h6 class="mb-0"><i class="bi bi-gift me-2"></i>اکسسوری‌های رایگان</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>محصول</th>
                                <th>کد</th>
                                <th class="text-center">تعداد</th>
                                <th class="text-end">ارزش واحد</th>
                                <th class="text-end">ارزش کل</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($free_accessories as $acc): ?>
                            <tr>
                                <td><?= htmlspecialchars($acc['product_name']) ?></td>
                                <td><code><?= htmlspecialchars($acc['product_code']) ?></code></td>
                                <td class="text-center"><?= number_format($acc['quantity']) ?></td>
                                <td class="text-end"><?= number_format($acc['consumer_price'] ?? $acc['unit_price']) ?></td>
                                <td class="text-end"><strong><?= number_format(($acc['consumer_price'] ?? $acc['unit_price']) * $acc['quantity']) ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-success">
                            <tr>
                                <th colspan="4">مجموع ارزش اکسسوری‌ها</th>
                                <th class="text-end"><?= number_format($accessories_total) ?> ریال</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- امتیاز/قانون دریافتی -->
            <?php if ($applied_rule): ?>
            <div class="card mb-4 border-warning">
                <div class="card-header bg-warning">
                    <h6 class="mb-0"><i class="bi bi-star me-2"></i>امتیاز دریافتی</h6>
                </div>
                <div class="card-body">
                    <p class="mb-2"><strong>قانون:</strong> <?= htmlspecialchars($applied_rule['name']) ?></p>
                    <p class="mb-2"><strong>شرط:</strong> سفارش بین <?= number_format($applied_rule['min_amount']) ?> تا <?= number_format($applied_rule['max_amount']) ?> ریال</p>
                    <p class="mb-2"><strong>نوع امتیاز:</strong> 
                        <?php
                        $benefit_types = [
                            'discount' => 'تخفیف',
                            'check' => 'چک مدت‌دار',
                            'accessories' => 'اکسسوری رایگان'
                        ];
                        echo $benefit_types[$applied_rule['benefit_type']] ?? $applied_rule['benefit_type'];
                        ?>
                    </p>
                    <p class="mb-0"><strong>مقدار:</strong> 
                        <?php
                        if ($applied_rule['benefit_type'] == 'discount') {
                            echo $applied_rule['benefit_value'] . '% تخفیف';
                        } elseif ($applied_rule['benefit_type'] == 'check') {
                            echo $applied_rule['benefit_value'] . ' روز مهلت پرداخت';
                        } else {
                            echo number_format($applied_rule['benefit_value']) . ' ریال اکسسوری';
                        }
                        ?>
                    </p>
                </div>
            </div>
            <?php endif; ?>

            <!-- محاسبات مالی -->
            <div class="card mb-4 border-primary">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="bi bi-calculator me-2"></i>محاسبات مالی</h6>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr>
                            <td>جمع قیمت نماینده:</td>
                            <td class="text-end"><?= number_format($order_data['total_amount']) ?> ریال</td>
                        </tr>
                        <tr class="text-muted">
                            <td>جمع قیمت مصرف‌کننده:</td>
                            <td class="text-end"><?= number_format($consumer_total) ?> ریال</td>
                        </tr>
                        
                        <?php if (!empty($order_data['first_order_discount']) && $order_data['first_order_discount'] > 0): ?>
                        <tr class="text-info">
                            <td><i class="bi bi-star me-1"></i>تخفیف اولین سفارش (10%):</td>
                            <td class="text-end">-<?= number_format($order_data['first_order_discount']) ?> ریال</td>
                        </tr>
                        <?php endif; ?>
                        
                        <?php if ($order_data['discount_amount'] > 0): ?>
                        <tr class="text-success">
                            <td><i class="bi bi-percent me-1"></i>تخفیف قانون:</td>
                            <td class="text-end">-<?= number_format($order_data['discount_amount']) ?> ریال</td>
                        </tr>
                        <?php endif; ?>
                        
                        <?php if ($order_data['wallet_used'] > 0): ?>
                        <tr class="text-info">
                            <td><i class="bi bi-wallet me-1"></i>استفاده از کیف پول:</td>
                            <td class="text-end">-<?= number_format($order_data['wallet_used']) ?> ریال</td>
                        </tr>
                        <?php endif; ?>
                        
                        <tr class="border-top">
                            <td><strong>مبلغ قابل پرداخت:</strong></td>
                            <td class="text-end">
                                <strong class="text-primary fs-5"><?= number_format($order_data['final_amount']) ?> ریال</strong>
                            </td>
                        </tr>
                        
                        <tr>
                            <td>روش پرداخت:</td>
                            <td class="text-end">
                                <?php
                                $payment_methods = [
                                    'cash' => 'نقدی',
                                    'check' => 'چک',
                                    'wallet' => 'کیف پول'
                                ];
                                echo $payment_methods[$order_data['payment_method']] ?? $order_data['payment_method'];
                                if ($order_data['check_days'] > 0) {
                                    echo ' (' . $order_data['check_days'] . ' روزه)';
                                }
                                ?>
                            </td>
                        </tr>
                        
                        <?php if ($accessories_total > 0): ?>
                        <tr class="text-success">
                            <td><i class="bi bi-gift me-1"></i>ارزش اکسسوری رایگان:</td>
                            <td class="text-end">+<?= number_format($accessories_total) ?> ریال</td>
                        </tr>
                        <?php endif; ?>
                        
                        <tr class="table-success border-top">
                            <td><strong><i class="bi bi-graph-up-arrow me-1"></i>سود نسبت به قیمت مصرف‌کننده:</strong></td>
                            <td class="text-end">
                                <strong class="text-success fs-5"><?= number_format($profit) ?> ریال</strong>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- ستون کناری -->
        <div class="col-lg-4">
            <!-- اطلاعات مشتری -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="bi bi-person me-2"></i>اطلاعات مشتری</h6>
                </div>
                <div class="card-body">
                    <?php if ($customer): ?>
                    <p class="mb-2"><strong><?= htmlspecialchars($customer['full_name']) ?></strong></p>
                    <p class="mb-2"><i class="bi bi-phone me-2 text-muted"></i><?= htmlspecialchars($customer['mobile']) ?></p>
                    <p class="mb-2"><i class="bi bi-geo-alt me-2 text-muted"></i><?= htmlspecialchars($customer['province']) ?></p>
                    <p class="mb-2">
                        <i class="bi bi-person-badge me-2 text-muted"></i>
                        <?php
                        $customer_types = [
                            'representative' => 'نماینده',
                            'partner' => 'همکار',
                            'expert' => 'متخصص',
                            'consumer' => 'مصرف‌کننده'
                        ];
                        echo $customer_types[$customer['customer_type']] ?? $customer['customer_type'];
                        ?>
                    </p>
                    <p class="mb-0">
                        <i class="bi bi-wallet me-2 text-muted"></i>
                        موجودی کیف پول: <strong class="text-success"><?= number_format($customer['wallet_balance']) ?></strong> ریال
                    </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- اطلاعات سفارش -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>اطلاعات سفارش</h6>
                </div>
                <div class="card-body">
                    <p class="mb-2">
                        <strong>شماره سفارش:</strong> 
                        <?= htmlspecialchars($order_data['order_number']) ?>
                    </p>
                    <p class="mb-2">
                        <strong>تاریخ ثبت:</strong> 
                        <?= date('Y/m/d H:i', strtotime($order_data['created_at'])) ?>
                    </p>
                    <p class="mb-2">
                        <strong>آخرین بروزرسانی:</strong> 
                        <?= date('Y/m/d H:i', strtotime($order_data['updated_at'])) ?>
                    </p>
                    <?php if (!empty($order_data['is_first_order'])): ?>
                    <p class="mb-2">
                        <span class="badge bg-info"><i class="bi bi-star me-1"></i>اولین سفارش این مشتری</span>
                    </p>
                    <?php endif; ?>
                    <?php if (!empty($order_data['notes'])): ?>
                    <hr>
                    <p class="mb-0">
                        <strong>یادداشت:</strong><br>
                        <span class="text-muted"><?= nl2br(htmlspecialchars($order_data['notes'])) ?></span>
                    </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .btn, .card-header, nav, .sidebar, header, footer { display: none !important; }
    .card { border: 1px solid #ddd !important; break-inside: avoid; }
    .col-lg-8 { width: 100% !important; }
    .col-lg-4 { width: 100% !important; }
}
</style>

<?php include '../../includes/footer.php'; ?>
