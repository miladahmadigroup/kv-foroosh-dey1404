<?php
/**
 * Customer Dashboard
 * داشبورد اصلی مشتری
 */

// تابع تاریخ - fallback به میلادی
if (!function_exists('jdate')) {
    function jdate($format, $timestamp = null) {
        if ($timestamp === null) $timestamp = time();
        return date($format, $timestamp);
    }
}

require_once 'includes/config.php';
requireLogin();

$pageTitle = 'داشبورد';
$userId = $_SESSION['user_id'];
$currentUser = getCurrentUser($pdo);

// Get statistics
$stats = [];

// Wallet balance from users table
$stats['wallet_balance'] = (float)$currentUser['wallet_balance'];

// Orders stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_orders,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
        SUM(CASE WHEN status = 'completed' THEN final_amount ELSE 0 END) as total_spent,
        SUM(CASE WHEN status = 'completed' THEN profit_vs_consumer ELSE 0 END) as total_profit
    FROM orders 
    WHERE user_id = ?
");
$stmt->execute([$userId]);
$orderStats = $stmt->fetch();

// Recent orders
$stmt = $pdo->prepare("
    SELECT o.*, 
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id AND is_accessory = 0) as item_count
    FROM orders o
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
    LIMIT 5
");
$stmt->execute([$userId]);
$recentOrders = $stmt->fetchAll();

// Is first order?
$isFirstOrder = isFirstOrder($pdo, $userId);

// Status labels
$statusLabels = [
    'pending' => ['label' => 'در انتظار تایید', 'class' => 'warning'],
    'approved' => ['label' => 'تایید شده', 'class' => 'success'],
    'preparing' => ['label' => 'در حال آماده‌سازی', 'class' => 'info'],
    'ready' => ['label' => 'آماده ارسال', 'class' => 'primary'],
    'shipped' => ['label' => 'ارسال شده', 'class' => 'dark'],
    'delivered' => ['label' => 'تحویل داده شده', 'class' => 'success'],
    'cancelled' => ['label' => 'لغو شده', 'class' => 'danger']
];

// Customer type labels
$customerTypeLabels = [
    'representative' => 'نماینده',
    'partner' => 'همکار',
    'expert' => 'کارشناس',
    'consumer' => 'مصرف‌کننده'
];

// چک کردن آخرین پاداش کیف پول (برای نمایش نوتیفیکیشن)
$stmt = $pdo->prepare("
    SELECT wt.*, wr.name as rule_name
    FROM wallet_transactions wt
    LEFT JOIN wallet_rules wr ON wt.rule_id = wr.id
    WHERE wt.user_id = ? 
    AND wt.transaction_type = 'credit' 
    AND wt.rule_id IS NOT NULL
    AND wt.created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
    ORDER BY wt.created_at DESC
    LIMIT 1
");
$stmt->execute([$userId]);
$recentReward = $stmt->fetch();

require_once 'includes/header.php';
?>

<style>
    .stat-card {
        border-radius: 15px;
        padding: 20px;
        color: white;
        position: relative;
        overflow: hidden;
    }
    .stat-card::after {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 100%;
        height: 200%;
        background: rgba(255,255,255,0.1);
        transform: rotate(30deg);
    }
    .stat-card-primary { background: linear-gradient(135deg, #2563eb, #1d4ed8); }
    .stat-card-success { background: linear-gradient(135deg, #10b981, #059669); }
    .stat-card-warning { background: linear-gradient(135deg, #f59e0b, #d97706); }
    .stat-card-info { background: linear-gradient(135deg, #06b6d4, #0891b2); }
    
    .welcome-card {
        background: linear-gradient(135deg, #1e40af, #2563eb);
        color: white;
        border-radius: 20px;
        padding: 30px;
        position: relative;
        overflow: hidden;
    }
    .welcome-card::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 300px;
        height: 300px;
        background: rgba(255,255,255,0.05);
        border-radius: 50%;
        transform: translate(50%, -50%);
    }
    
    .first-order-promo {
        background: linear-gradient(135deg, #8b5cf6, #7c3aed);
        color: white;
        border-radius: 15px;
        padding: 20px;
        text-align: center;
    }
    .first-order-promo i {
        font-size: 3rem;
        margin-bottom: 10px;
    }
</style>

<!-- نوتیفیکیشن پاداش کیف پول -->
<?php if ($recentReward): ?>
<div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="background: linear-gradient(135deg, #10b981, #059669); color: white; border-radius: 15px;">
    <div class="d-flex align-items-center">
        <div class="me-3">
            <span style="font-size: 3rem;">🎉</span>
        </div>
        <div class="flex-grow-1">
            <h5 class="mb-1">تبریک! کیف پول شما شارژ شد!</h5>
            <p class="mb-0">
                به خاطر خریدهای موفق شما، مبلغ 
                <strong><?= number_format($recentReward['amount']) ?> ریال</strong>
                به کیف پولتان اضافه شد.
                <a href="wallet.php" class="text-white text-decoration-underline">مشاهده جزئیات</a>
            </p>
        </div>
        <div>
            <a href="wallet.php" class="btn btn-light btn-sm">
                <i class="bi bi-wallet2 me-1"></i>
                کیف پول
            </a>
        </div>
    </div>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Welcome Card -->
<div class="welcome-card mb-4">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h3>سلام <?= htmlspecialchars($currentUser['full_name']) ?>! 👋</h3>
            <p class="mb-2 opacity-75">
                به پنل مشتریان خوش آمدید
            </p>
            <span class="badge bg-white text-primary">
                <?= $customerTypeLabels[$currentUser['customer_type']] ?? $currentUser['customer_type'] ?>
            </span>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <a href="<?= SITE_URL ?>/orders/new_order.php" class="btn btn-light btn-lg">
                <i class="bi bi-cart-plus"></i> ثبت سفارش جدید
            </a>
        </div>
    </div>
</div>

<?php if ($isFirstOrder): ?>
    <!-- First Order Promotion -->
    <div class="first-order-promo mb-4">
        <i class="bi bi-gift"></i>
        <h4>اولین سفارش شما!</h4>
        <p class="mb-3">با ثبت اولین سفارش، <strong>۱۰٪ تخفیف ویژه</strong> دریافت کنید</p>
        <a href="<?= SITE_URL ?>/orders/new_order.php" class="btn btn-light">
            همین الان سفارش بدهید <i class="bi bi-arrow-left"></i>
        </a>
    </div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3 col-6 mb-3">
        <a href="wallet.php" class="text-decoration-none">
            <div class="stat-card stat-card-info" style="cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.03)'" onmouseout="this.style.transform='scale(1)'">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="small opacity-75">موجودی کیف پول</div>
                        <div class="fs-4 fw-bold"><?= formatPrice($stats['wallet_balance']) ?></div>
                        <div class="small opacity-75 mt-1"><i class="bi bi-arrow-left"></i> مشاهده تاریخچه</div>
                    </div>
                    <i class="bi bi-wallet2 fs-3 opacity-50"></i>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-3 col-6 mb-3">
        <div class="stat-card stat-card-primary">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small opacity-75">کل سفارشات</div>
                    <div class="fs-4 fw-bold"><?= number_format($orderStats['total_orders']) ?></div>
                </div>
                <i class="bi bi-box-seam fs-3 opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-3">
        <div class="stat-card stat-card-success">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small opacity-75">مجموع خرید</div>
                    <div class="fs-5 fw-bold"><?= formatPrice($orderStats['total_spent']) ?></div>
                </div>
                <i class="bi bi-cash-coin fs-3 opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-3">
        <div class="stat-card stat-card-warning">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small opacity-75">سود کل شما</div>
                    <div class="fs-5 fw-bold"><?= formatPrice($orderStats['total_profit']) ?></div>
                </div>
                <i class="bi bi-graph-up-arrow fs-3 opacity-50"></i>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Orders -->
    <div class="col-lg-8 mb-4">
        <div class="card card-custom">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-clock-history text-primary"></i> آخرین سفارشات</h6>
                <a href="<?= SITE_URL ?>/orders/my_orders.php" class="btn btn-sm btn-outline-primary">مشاهده همه</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentOrders)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-2">هنوز سفارشی ثبت نکرده‌اید</p>
                        <a href="<?= SITE_URL ?>/orders/new_order.php" class="btn btn-primary">ثبت اولین سفارش</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>شماره</th>
                                    <th>تاریخ</th>
                                    <th>مبلغ</th>
                                    <th>وضعیت</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                    <tr>
                                        <td><strong>#<?= $order['id'] ?></strong></td>
                                        <td><?= jdate('Y/m/d', strtotime($order['created_at'])) ?></td>
                                        <td><?= formatPrice($order['final_amount']) ?></td>
                                        <td>
                                            <?php 
                                            $status = $order['status'] ?? 'pending';
                                            $statusInfo = $statusLabels[$status] ?? ['label' => $status, 'class' => 'secondary'];
                                            ?>
                                            <span class="badge bg-<?= $statusInfo['class'] ?>">
                                                <?= $statusInfo['label'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="<?= SITE_URL ?>/orders/view_order.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-link">
                                                جزئیات
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Quick Links & Info -->
    <div class="col-lg-4 mb-4">
        <!-- Quick Actions -->
        <div class="card card-custom mb-4">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-lightning text-warning"></i> دسترسی سریع</h6>
            </div>
            <div class="card-body">
                <a href="<?= SITE_URL ?>/orders/new_order.php" class="btn btn-outline-primary w-100 mb-2 text-start">
                    <i class="bi bi-cart-plus"></i> ثبت سفارش جدید
                </a>
                <a href="<?= SITE_URL ?>/orders/my_orders.php" class="btn btn-outline-secondary w-100 mb-2 text-start">
                    <i class="bi bi-list-check"></i> سفارشات من
                </a>
                <?php if ($orderStats['pending_orders'] > 0): ?>
                    <a href="<?= SITE_URL ?>/orders/my_orders.php?status=pending" class="btn btn-outline-warning w-100 text-start">
                        <i class="bi bi-hourglass-split"></i> 
                        سفارشات در انتظار
                        <span class="badge bg-warning text-dark float-end"><?= $orderStats['pending_orders'] ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Account Info -->
        <div class="card card-custom">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-person text-primary"></i> اطلاعات حساب</h6>
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="text-muted">نام:</td>
                        <td><?= htmlspecialchars($currentUser['full_name']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">نوع حساب:</td>
                        <td>
                            <span class="badge bg-primary">
                                <?= $customerTypeLabels[$currentUser['customer_type']] ?? $currentUser['customer_type'] ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">موبایل:</td>
                        <td><?= htmlspecialchars($currentUser['mobile'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">کیف پول:</td>
                        <td class="fw-bold text-success"><?= formatPrice($stats['wallet_balance']) ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<?php 
// Persian date function
if (!function_exists('jdate')) {
    function jdate($format, $timestamp = null) {
        if ($timestamp === null) $timestamp = time();
        return date($format, $timestamp);
    }
}

require_once 'includes/footer.php'; 
?>
