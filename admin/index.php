<?php
// admin/index.php - داشبورد مدیریت
require_once '../config/config.php';

check_permission('admin');

$user_role = get_user_role();
$user_name = $_SESSION['full_name'] ?? 'مدیر';

// آمار سفارشات
$stats = [];

// تعداد سفارشات بر اساس وضعیت
$stmt = $db->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status");
$status_counts = [];
while ($row = $stmt->fetch()) {
    $status_counts[$row['status']] = $row['count'];
}

$stats['pending'] = $status_counts['pending'] ?? 0;
$stats['approved'] = $status_counts['approved'] ?? 0;
$stats['preparing'] = $status_counts['preparing'] ?? 0;
$stats['shipped'] = $status_counts['shipped'] ?? 0;
$stats['delivered'] = $status_counts['delivered'] ?? 0;
$stats['cancelled'] = $status_counts['cancelled'] ?? 0;
$stats['total'] = array_sum($status_counts);

// سفارشات در انتظار تایید من
$my_pending = 0;
if ($user_role == 'warehouse_manager') {
    $stmt = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending' AND warehouse_approved = 0");
    $my_pending = $stmt->fetchColumn();
} elseif ($user_role == 'sales_manager') {
    $stmt = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending' AND sales_approved = 0");
    $my_pending = $stmt->fetchColumn();
} elseif ($user_role == 'financial_manager') {
    $stmt = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending' AND financial_approved = 0");
    $my_pending = $stmt->fetchColumn();
} elseif ($user_role == 'system_admin') {
    $stmt = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'");
    $my_pending = $stmt->fetchColumn();
}

// مجموع فروش ماه جاری
$stmt = $db->query("SELECT COALESCE(SUM(final_amount), 0) FROM orders WHERE status NOT IN ('cancelled') AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
$monthly_sales = $stmt->fetchColumn();

// تعداد مشتریان
$stmt = $db->query("SELECT COUNT(*) FROM users WHERE user_role = 'customer'");
$total_customers = $stmt->fetchColumn();

// تعداد محصولات
$stmt = $db->query("SELECT COUNT(*) FROM products WHERE is_active = 1");
$total_products = $stmt->fetchColumn();

// آخرین سفارشات
$stmt = $db->query("
    SELECT o.*, u.full_name as customer_name 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 10
");
$recent_orders = $stmt->fetchAll();

// آخرین کاربران
$stmt = $db->query("
    SELECT * FROM users 
    WHERE user_role = 'customer' 
    ORDER BY created_at DESC 
    LIMIT 5
");
$recent_customers = $stmt->fetchAll();

$page_title = 'داشبورد';
include '../includes/header.php';
?>

<style>
    .dashboard-card {
        border-radius: 16px;
        border: none;
        box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .dashboard-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.12);
    }
    .stat-card {
        border-radius: 16px;
        padding: 24px;
        color: white;
        position: relative;
        overflow: hidden;
    }
    .stat-card::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 100%;
        height: 200%;
        background: rgba(255,255,255,0.1);
        transform: rotate(30deg);
    }
    .stat-card-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .stat-card-success { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
    .stat-card-warning { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
    .stat-card-info { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
    .stat-card-danger { background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%); }
    .stat-card-dark { background: linear-gradient(135deg, #232526 0%, #414345 100%); }
    
    .stat-icon {
        font-size: 3rem;
        opacity: 0.3;
        position: absolute;
        left: 20px;
        bottom: 10px;
    }
    
    .welcome-banner {
        background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
        border-radius: 20px;
        padding: 30px;
        color: white;
        position: relative;
        overflow: hidden;
    }
    .welcome-banner::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 300px;
        height: 300px;
        background: rgba(255,255,255,0.05);
        border-radius: 50%;
        transform: translate(-50%, -50%);
    }
    .welcome-banner::after {
        content: '';
        position: absolute;
        bottom: 0;
        right: 0;
        width: 200px;
        height: 200px;
        background: rgba(255,255,255,0.05);
        border-radius: 50%;
        transform: translate(30%, 30%);
    }
    
    .alert-pending {
        background: linear-gradient(135deg, #ff9a56 0%, #ff6b6b 100%);
        border: none;
        color: white;
        border-radius: 12px;
    }
    
    .table-modern th {
        background: #f8fafc;
        font-weight: 600;
        color: #475569;
        border: none;
        padding: 14px 16px;
    }
    .table-modern td {
        padding: 14px 16px;
        vertical-align: middle;
        border-color: #f1f5f9;
    }
    .table-modern tbody tr:hover {
        background: #f8fafc;
    }
    
    .badge-status {
        padding: 6px 12px;
        border-radius: 20px;
        font-weight: 500;
        font-size: 0.8rem;
    }
    
    .quick-action-btn {
        border-radius: 12px;
        padding: 16px;
        text-align: center;
        transition: all 0.3s;
        border: 2px solid transparent;
    }
    .quick-action-btn:hover {
        transform: translateY(-3px);
        border-color: var(--bs-primary);
    }
    .quick-action-btn i {
        font-size: 2rem;
        margin-bottom: 10px;
    }
</style>

<!-- بنر خوش‌آمدگویی -->
<div class="welcome-banner mb-4">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h3 class="mb-2">سلام <?= htmlspecialchars($user_name) ?>! 👋</h3>
            <p class="mb-0 opacity-75">
                به پنل مدیریت کیان ورنا خوش آمدید
                <span class="badge bg-light text-dark ms-2"><?= translate_user_role($user_role) ?></span>
            </p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <a href="orders/" class="btn btn-light btn-lg">
                <i class="bi bi-list-check me-2"></i>مدیریت سفارشات
            </a>
        </div>
    </div>
</div>

<?php if ($my_pending > 0): ?>
<!-- هشدار سفارشات در انتظار -->
<div class="alert alert-pending d-flex align-items-center mb-4">
    <i class="bi bi-exclamation-triangle-fill fs-4 me-3"></i>
    <div>
        <strong><?= $my_pending ?> سفارش</strong> در انتظار تایید شما هستند!
        <a href="orders/?status=pending" class="text-white text-decoration-underline me-2">مشاهده و تایید</a>
    </div>
</div>
<?php endif; ?>

<!-- کارت‌های آمار -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="stat-card stat-card-warning">
            <div class="d-flex justify-content-between">
                <div>
                    <h6 class="text-white-50 mb-2">در انتظار تایید</h6>
                    <h2 class="mb-0"><?= number_format($stats['pending']) ?></h2>
                </div>
            </div>
            <i class="bi bi-hourglass-split stat-icon"></i>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="stat-card stat-card-success">
            <div class="d-flex justify-content-between">
                <div>
                    <h6 class="text-white-50 mb-2">تایید شده</h6>
                    <h2 class="mb-0"><?= number_format($stats['approved'] + $stats['preparing'] + $stats['shipped']) ?></h2>
                </div>
            </div>
            <i class="bi bi-check-circle stat-icon"></i>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="stat-card stat-card-info">
            <div class="d-flex justify-content-between">
                <div>
                    <h6 class="text-white-50 mb-2">فروش این ماه</h6>
                    <h2 class="mb-0"><?= number_format($monthly_sales / 1000000, 1) ?></h2>
                    <small class="opacity-75">میلیون ریال</small>
                </div>
            </div>
            <i class="bi bi-cash-stack stat-icon"></i>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="stat-card stat-card-primary">
            <div class="d-flex justify-content-between">
                <div>
                    <h6 class="text-white-50 mb-2">کل مشتریان</h6>
                    <h2 class="mb-0"><?= number_format($total_customers) ?></h2>
                </div>
            </div>
            <i class="bi bi-people stat-icon"></i>
        </div>
    </div>
</div>

<!-- دسترسی سریع -->
<div class="row mb-4">
    <div class="col-12">
        <h5 class="mb-3"><i class="bi bi-lightning-charge me-2"></i>دسترسی سریع</h5>
    </div>
    <div class="col-md-2 col-4 mb-3">
        <a href="orders/?status=pending" class="quick-action-btn d-block bg-white text-decoration-none text-dark dashboard-card">
            <i class="bi bi-hourglass-split text-warning d-block"></i>
            <small>در انتظار</small>
        </a>
    </div>
    <div class="col-md-2 col-4 mb-3">
        <a href="orders/" class="quick-action-btn d-block bg-white text-decoration-none text-dark dashboard-card">
            <i class="bi bi-list-check text-primary d-block"></i>
            <small>سفارشات</small>
        </a>
    </div>
    <div class="col-md-2 col-4 mb-3">
        <a href="users/" class="quick-action-btn d-block bg-white text-decoration-none text-dark dashboard-card">
            <i class="bi bi-people text-success d-block"></i>
            <small>کاربران</small>
        </a>
    </div>
    <div class="col-md-2 col-4 mb-3">
        <a href="products/" class="quick-action-btn d-block bg-white text-decoration-none text-dark dashboard-card">
            <i class="bi bi-box-seam text-info d-block"></i>
            <small>محصولات</small>
        </a>
    </div>
    <div class="col-md-2 col-4 mb-3">
        <a href="order_rules/" class="quick-action-btn d-block bg-white text-decoration-none text-dark dashboard-card">
            <i class="bi bi-sliders text-danger d-block"></i>
            <small>قوانین</small>
        </a>
    </div>
    <div class="col-md-2 col-4 mb-3">
        <a href="reports/orders.php" class="quick-action-btn d-block bg-white text-decoration-none text-dark dashboard-card">
            <i class="bi bi-bar-chart text-secondary d-block"></i>
            <small>گزارشات</small>
        </a>
    </div>
</div>

<div class="row">
    <!-- آخرین سفارشات -->
    <div class="col-lg-8 mb-4">
        <div class="card dashboard-card">
            <div class="card-header bg-white border-0 py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-cart3 me-2 text-primary"></i>آخرین سفارشات</h5>
                    <a href="orders/" class="btn btn-sm btn-outline-primary">مشاهده همه</a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-modern mb-0">
                        <thead>
                            <tr>
                                <th>شماره</th>
                                <th>مشتری</th>
                                <th>مبلغ</th>
                                <th>وضعیت</th>
                                <th>تاریخ</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_orders)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">سفارشی ثبت نشده</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($recent_orders as $order): ?>
                            <tr>
                                <td><strong>#<?= htmlspecialchars($order['order_number']) ?></strong></td>
                                <td><?= htmlspecialchars($order['customer_name']) ?></td>
                                <td><?= number_format($order['final_amount']) ?></td>
                                <td>
                                    <?php
                                    $badges = [
                                        'pending' => 'bg-warning text-dark',
                                        'approved' => 'bg-success',
                                        'preparing' => 'bg-info',
                                        'shipped' => 'bg-dark',
                                        'delivered' => 'bg-success',
                                        'cancelled' => 'bg-danger'
                                    ];
                                    $labels = [
                                        'pending' => 'در انتظار',
                                        'approved' => 'تایید شده',
                                        'preparing' => 'آماده‌سازی',
                                        'shipped' => 'ارسال شده',
                                        'delivered' => 'تحویل شده',
                                        'cancelled' => 'لغو شده'
                                    ];
                                    ?>
                                    <span class="badge badge-status <?= $badges[$order['status']] ?? 'bg-secondary' ?>">
                                        <?= $labels[$order['status']] ?? $order['status'] ?>
                                    </span>
                                </td>
                                <td class="text-muted small"><?= date('m/d H:i', strtotime($order['created_at'])) ?></td>
                                <td>
                                    <a href="orders/view.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-light">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- آمار وضعیت و مشتریان جدید -->
    <div class="col-lg-4 mb-4">
        <!-- وضعیت سفارشات -->
        <div class="card dashboard-card mb-4">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="mb-0"><i class="bi bi-pie-chart me-2 text-primary"></i>وضعیت سفارشات</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span><i class="bi bi-circle-fill text-warning me-2"></i>در انتظار تایید</span>
                    <strong><?= $stats['pending'] ?></strong>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span><i class="bi bi-circle-fill text-success me-2"></i>تایید شده</span>
                    <strong><?= $stats['approved'] ?></strong>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span><i class="bi bi-circle-fill text-info me-2"></i>در حال آماده‌سازی</span>
                    <strong><?= $stats['preparing'] ?? 0 ?></strong>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span><i class="bi bi-circle-fill text-dark me-2"></i>ارسال شده</span>
                    <strong><?= $stats['shipped'] ?? 0 ?></strong>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-circle-fill text-secondary me-2"></i>تحویل داده شده</span>
                    <strong><?= $stats['delivered'] ?? 0 ?></strong>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-bold">مجموع</span>
                    <strong class="text-primary fs-5"><?= $stats['total'] ?></strong>
                </div>
            </div>
        </div>
        
        <!-- مشتریان جدید -->
        <div class="card dashboard-card">
            <div class="card-header bg-white border-0 py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-person-plus me-2 text-success"></i>مشتریان جدید</h5>
                    <a href="users/" class="btn btn-sm btn-outline-success">همه</a>
                </div>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php if (empty($recent_customers)): ?>
                    <li class="list-group-item text-center text-muted py-4">مشتری جدیدی نیست</li>
                    <?php else: ?>
                    <?php foreach ($recent_customers as $customer): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <i class="bi bi-person-circle text-muted me-2"></i>
                            <?= htmlspecialchars($customer['full_name']) ?>
                            <br>
                            <small class="text-muted"><?= htmlspecialchars($customer['province']) ?></small>
                        </div>
                        <small class="text-muted"><?= date('m/d', strtotime($customer['created_at'])) ?></small>
                    </li>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
