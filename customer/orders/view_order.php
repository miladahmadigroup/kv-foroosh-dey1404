<?php
/**
 * View Order Details
 * جزئیات کامل سفارش
 */

// تابع تاریخ - fallback به میلادی
if (!function_exists('jdate')) {
    function jdate($format, $timestamp = null) {
        if ($timestamp === null) $timestamp = time();
        return date($format, $timestamp);
    }
}

require_once '../includes/config.php';
requireLogin();

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$userId = $_SESSION['user_id'];

// Get order
$stmt = $pdo->prepare("
    SELECT o.*, r.name as rule_name, r.min_amount as rule_min_amount
    FROM orders o
    LEFT JOIN order_rules r ON o.applied_rule_id = r.id
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('error', 'سفارش یافت نشد');
    header('Location: my_orders.php');
    exit;
}

$pageTitle = 'سفارش ' . $order['order_number'];

// Get order items
$stmt = $pdo->prepare("
    SELECT * FROM order_items 
    WHERE order_id = ?
    ORDER BY is_accessory ASC, id ASC
");
$stmt->execute([$orderId]);
$items = $stmt->fetchAll();

// Get order history
$stmt = $pdo->prepare("
    SELECT h.*, u.full_name as changed_by_name
    FROM order_history h
    LEFT JOIN users u ON h.changed_by = u.id
    WHERE h.order_id = ?
    ORDER BY h.created_at DESC
");
$stmt->execute([$orderId]);
$history = $stmt->fetchAll();

// Status labels and colors
$statusLabels = [
    'pending' => ['label' => 'در انتظار بررسی', 'class' => 'warning', 'icon' => 'hourglass-split'],
    'approved' => ['label' => 'تایید شده', 'class' => 'success', 'icon' => 'check-circle'],
    'preparing' => ['label' => 'در حال آماده‌سازی', 'class' => 'info', 'icon' => 'box-seam'],
    'ready' => ['label' => 'آماده ارسال', 'class' => 'primary', 'icon' => 'box-seam-fill'],
    'shipped' => ['label' => 'ارسال شده', 'class' => 'info', 'icon' => 'truck'],
    'delivered' => ['label' => 'تحویل شده', 'class' => 'success', 'icon' => 'check-circle-fill'],
    'cancelled' => ['label' => 'لغو شده', 'class' => 'danger', 'icon' => 'x-circle']
];

$currentStatus = $statusLabels[$order['status']] ?? ['label' => $order['status'], 'class' => 'secondary', 'icon' => 'question'];

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="my_orders.php" class="btn btn-outline-secondary btn-sm mb-2">
            <i class="bi bi-arrow-right"></i> بازگشت به لیست
        </a>
        <h4 class="mb-0">سفارش <?= htmlspecialchars($order['order_number']) ?></h4>
    </div>
    <span class="badge bg-<?= $currentStatus['class'] ?> fs-6 p-2">
        <i class="bi bi-<?= $currentStatus['icon'] ?>"></i>
        <?= $currentStatus['label'] ?>
    </span>
</div>

<div class="row">
    <!-- Order Info -->
    <div class="col-lg-8">
        <!-- Items Table -->
        <div class="card card-custom mb-4">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-box-seam text-primary"></i> اقلام سفارش</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>محصول</th>
                                <th class="text-center">تعداد</th>
                                <th class="text-center">قیمت واحد</th>
                                <th class="text-center">قیمت مصرف‌کننده</th>
                                <th class="text-center">جمع</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $regularItems = array_filter($items, fn($i) => !$i['is_accessory']);
                            $accessoryItems = array_filter($items, fn($i) => $i['is_accessory']);
                            
                            foreach ($regularItems as $item): 
                            ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['product_name']) ?></td>
                                    <td class="text-center"><?= $item['quantity'] ?></td>
                                    <td class="text-center"><?= formatPrice($item['unit_price']) ?></td>
                                    <td class="text-center text-muted"><?= formatPrice($item['consumer_price']) ?></td>
                                    <td class="text-center fw-bold"><?= formatPrice($item['total_price']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            
                            <?php if (!empty($accessoryItems)): ?>
                                <tr class="table-success">
                                    <td colspan="5"><strong><i class="bi bi-gift"></i> اکسسوری رایگان</strong></td>
                                </tr>
                                <?php foreach ($accessoryItems as $item): ?>
                                    <tr class="table-success">
                                        <td><?= htmlspecialchars($item['product_name']) ?></td>
                                        <td class="text-center"><?= $item['quantity'] ?></td>
                                        <td class="text-center text-success">رایگان</td>
                                        <td class="text-center text-muted"><?= formatPrice($item['consumer_price']) ?></td>
                                        <td class="text-center text-success">۰</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Order History -->
        <div class="card card-custom">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-clock-history text-primary"></i> تاریخچه سفارش</h6>
            </div>
            <div class="card-body">
                <div class="timeline">
                    <?php foreach ($history as $h): ?>
                        <div class="timeline-item mb-3 pb-3 border-bottom">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <span class="badge bg-<?= $statusLabels[$h['status']]['class'] ?? 'secondary' ?>">
                                        <?= $statusLabels[$h['status']]['label'] ?? $h['status'] ?>
                                    </span>
                                    <?php if ($h['notes']): ?>
                                        <p class="mb-0 mt-1 text-muted small"><?= htmlspecialchars($h['notes']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="text-end">
                                    <small class="text-muted d-block"><?= jdate('Y/m/d H:i', strtotime($h['created_at'])) ?></small>
                                    <?php if ($h['changed_by_name']): ?>
                                        <small class="text-muted">توسط: <?= htmlspecialchars($h['changed_by_name']) ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Summary -->
    <div class="col-lg-4">
        <!-- Order Summary Card -->
        <div class="card card-custom mb-4" style="background: linear-gradient(135deg, #1e40af, #2563eb); color: white;">
            <div class="card-body">
                <h6 class="border-bottom pb-2 mb-3" style="border-color: rgba(255,255,255,0.3) !important;">
                    <i class="bi bi-receipt"></i> خلاصه فاکتور
                </h6>
                
                <div class="mb-2 d-flex justify-content-between">
                    <span>جمع کل:</span>
                    <span><?= formatPrice($order['total_amount']) ?></span>
                </div>
                
                <?php if ($order['discount_amount'] > 0): ?>
                    <div class="mb-2 d-flex justify-content-between text-warning">
                        <span>تخفیف برای سفارش بالای <?= formatPrice($order['rule_min_amount'] ?? 0) ?>:</span>
                        <span>-<?= formatPrice($order['discount_amount']) ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($order['first_order_discount'] > 0): ?>
                    <div class="mb-2 d-flex justify-content-between text-warning">
                        <span>تخفیف اولین سفارش:</span>
                        <span>-<?= formatPrice($order['first_order_discount']) ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($order['wallet_used'] > 0): ?>
                    <div class="mb-2 d-flex justify-content-between text-info">
                        <span>کسر از کیف پول:</span>
                        <span>-<?= formatPrice($order['wallet_used']) ?></span>
                    </div>
                <?php endif; ?>
                
                <hr style="border-color: rgba(255,255,255,0.3);">
                
                <div class="d-flex justify-content-between fs-5 fw-bold">
                    <span>مبلغ نهایی:</span>
                    <span><?= formatPrice($order['final_amount']) ?></span>
                </div>
                
                <?php if ($order['profit_vs_consumer'] > 0): ?>
                    <div class="mt-3 p-2 rounded" style="background: rgba(255,255,255,0.1);">
                        <div class="text-center">
                            <small>سود شما نسبت به قیمت مصرف‌کننده</small>
                            <div class="fs-5 fw-bold text-warning"><?= formatPrice($order['profit_vs_consumer']) ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Benefits Card -->
        <?php if ($order['applied_rule_id'] || $order['first_order_discount'] > 0 || $order['wallet_used'] > 0): ?>
            <div class="card card-custom mb-4">
                <div class="card-header bg-white">
                    <h6 class="mb-0"><i class="bi bi-gift text-success"></i> امتیازات این سفارش</h6>
                </div>
                <div class="card-body">
                    <?php if ($order['is_first_order'] && $order['first_order_discount'] > 0): ?>
                        <div class="d-flex align-items-center mb-2 p-2 bg-light rounded">
                            <i class="bi bi-star-fill text-warning me-2"></i>
                            <span>تخفیف اولین سفارش (۱۰٪)</span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($order['discount_amount'] > 0): ?>
                        <div class="d-flex align-items-center mb-2 p-2 bg-success-subtle rounded">
                            <i class="bi bi-percent text-success me-2"></i>
                            <span>تخفیف نقدی از قانون</span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($order['payment_method'] === 'check'): ?>
                        <div class="d-flex align-items-center mb-2 p-2 bg-primary-subtle rounded">
                            <i class="bi bi-credit-card text-primary me-2"></i>
                            <span>پرداخت چکی <?= $order['check_days'] ?> روزه</span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($order['accessory_value'] > 0): ?>
                        <div class="d-flex align-items-center mb-2 p-2 bg-warning-subtle rounded">
                            <i class="bi bi-gift text-warning me-2"></i>
                            <span>اکسسوری رایگان: <?= formatPrice($order['accessory_value']) ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($order['wallet_used'] > 0): ?>
                        <div class="d-flex align-items-center mb-2 p-2 bg-info-subtle rounded">
                            <i class="bi bi-wallet2 text-info me-2"></i>
                            <span>استفاده از کیف پول: <?= formatPrice($order['wallet_used']) ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($order['rule_name']): ?>
                        <hr>
                        <small class="text-muted">قانون اعمال شده: <?= htmlspecialchars($order['rule_name']) ?></small>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Order Info -->
        <div class="card card-custom">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-info-circle text-primary"></i> اطلاعات سفارش</h6>
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="text-muted">شماره سفارش:</td>
                        <td class="fw-bold"><?= htmlspecialchars($order['order_number']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">تاریخ ثبت:</td>
                        <td><?= jdate('Y/m/d', strtotime($order['created_at'])) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">ساعت ثبت:</td>
                        <td><?= jdate('H:i', strtotime($order['created_at'])) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">تعداد اقلام:</td>
                        <td><?= count($regularItems) ?> قلم</td>
                    </tr>
                    <tr>
                        <td class="text-muted">روش پرداخت:</td>
                        <td>
                            <?php if ($order['payment_method'] === 'check'): ?>
                                چک <?= $order['check_days'] ?> روزه
                            <?php else: ?>
                                نقدی
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<?php 
// Persian date function (if not exists)
if (!function_exists('jdate')) {
    function jdate($format, $timestamp = null) {
        if ($timestamp === null) $timestamp = time();
        return date($format, $timestamp); // Fallback to Gregorian
    }
}

require_once '../includes/footer.php'; 
?>
