<?php
/**
 * My Orders Page
 * لیست سفارشات مشتری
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

$pageTitle = 'سفارشات من';
$userId = $_SESSION['user_id'];

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Filter by status
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';

// Build query
$whereClause = "WHERE user_id = ?";
$params = [$userId];

if ($statusFilter) {
    $whereClause .= " AND status = ?";
    $params[] = $statusFilter;
}

// Count total
$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders $whereClause");
$stmt->execute($params);
$totalOrders = $stmt->fetchColumn();
$totalPages = ceil($totalOrders / $perPage);

// Get orders
$stmt = $pdo->prepare("
    SELECT o.*, 
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id AND is_accessory = 0) as item_count
    FROM orders o
    $whereClause
    ORDER BY o.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Get statistics
$statsStmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_orders,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as completed_count,
        SUM(CASE WHEN status = 'delivered' THEN final_amount ELSE 0 END) as total_spent,
        SUM(CASE WHEN status = 'delivered' THEN profit_vs_consumer ELSE 0 END) as total_profit
    FROM orders 
    WHERE user_id = ?
");
$statsStmt->execute([$userId]);
$stats = $statsStmt->fetch();

// Status labels and colors
$statusLabels = [
    'pending' => ['label' => 'در انتظار', 'class' => 'warning'],
    'approved' => ['label' => 'تایید شده', 'class' => 'success'],
    'preparing' => ['label' => 'در حال آماده‌سازی', 'class' => 'info'],
    'ready' => ['label' => 'آماده ارسال', 'class' => 'primary'],
    'shipped' => ['label' => 'ارسال شده', 'class' => 'info'],
    'delivered' => ['label' => 'تحویل شده', 'class' => 'success'],
    'cancelled' => ['label' => 'لغو شده', 'class' => 'danger']
];

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4><i class="bi bi-list-check text-primary"></i> سفارشات من</h4>
    <a href="<?= SITE_URL ?>/orders/new_order.php" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> ثبت سفارش جدید
    </a>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3 col-6 mb-3">
        <div class="card card-custom text-center p-3">
            <div class="text-muted small">کل سفارشات</div>
            <div class="fs-4 fw-bold text-primary"><?= number_format($stats['total_orders']) ?></div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-3">
        <div class="card card-custom text-center p-3">
            <div class="text-muted small">در انتظار</div>
            <div class="fs-4 fw-bold text-warning"><?= number_format($stats['pending_count']) ?></div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-3">
        <div class="card card-custom text-center p-3">
            <div class="text-muted small">مجموع خرید</div>
            <div class="fs-5 fw-bold text-success"><?= formatPrice($stats['total_spent']) ?></div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-3">
        <div class="card card-custom text-center p-3">
            <div class="text-muted small">سود کل شما</div>
            <div class="fs-5 fw-bold text-info"><?= formatPrice($stats['total_profit']) ?></div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="card card-custom mb-4">
    <div class="card-body py-2">
        <form method="get" class="row align-items-center">
            <div class="col-auto">
                <label class="form-label mb-0 small">وضعیت:</label>
            </div>
            <div class="col-auto">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">همه</option>
                    <?php foreach ($statusLabels as $key => $val): ?>
                        <option value="<?= $key ?>" <?= $statusFilter === $key ? 'selected' : '' ?>><?= $val['label'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($statusFilter): ?>
                <div class="col-auto">
                    <a href="?" class="btn btn-sm btn-outline-secondary">پاک کردن فیلتر</a>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Orders List -->
<div class="card card-custom">
    <div class="card-body p-0">
        <?php if (empty($orders)): ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox text-muted" style="font-size: 4rem;"></i>
                <p class="text-muted mt-3">هیچ سفارشی یافت نشد</p>
                <a href="<?= SITE_URL ?>/orders/new_order.php" class="btn btn-primary">ثبت اولین سفارش</a>
            </div>
        <?php else: ?>
            <!-- Desktop View -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>شماره سفارش</th>
                            <th>تاریخ</th>
                            <th>تعداد اقلام</th>
                            <th>مبلغ نهایی</th>
                            <th>وضعیت</th>
                            <th>امتیازات</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($order['order_number']) ?></strong>
                                </td>
                                <td>
                                    <?= jdate('Y/m/d', strtotime($order['created_at'])) ?>
                                    <br><small class="text-muted"><?= jdate('H:i', strtotime($order['created_at'])) ?></small>
                                </td>
                                <td><?= $order['item_count'] ?> قلم</td>
                                <td>
                                    <strong><?= formatPrice($order['final_amount']) ?></strong>
                                    <?php if ($order['profit_vs_consumer'] > 0): ?>
                                        <br><small class="text-success">سود: <?= formatPrice($order['profit_vs_consumer']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $statusLabels[$order['status']]['class'] ?>">
                                        <?= $statusLabels[$order['status']]['label'] ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($order['discount_amount'] > 0 || $order['first_order_discount'] > 0): ?>
                                        <span class="badge bg-success-subtle text-success">تخفیف</span>
                                    <?php endif; ?>
                                    <?php if ($order['payment_method'] === 'check'): ?>
                                        <span class="badge bg-primary-subtle text-primary">چک <?= $order['check_days'] ?> روزه</span>
                                    <?php endif; ?>
                                    <?php if ($order['accessory_value'] > 0): ?>
                                        <span class="badge bg-warning-subtle text-warning">اکسسوری</span>
                                    <?php endif; ?>
                                    <?php if ($order['wallet_used'] > 0): ?>
                                        <span class="badge bg-info-subtle text-info">کیف پول</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="view_order.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i> جزئیات
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Mobile View -->
            <div class="d-md-none">
                <?php foreach ($orders as $order): ?>
                    <div class="border-bottom p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <strong><?= htmlspecialchars($order['order_number']) ?></strong>
                                <span class="badge bg-<?= $statusLabels[$order['status']]['class'] ?> ms-2">
                                    <?= $statusLabels[$order['status']]['label'] ?>
                                </span>
                            </div>
                            <small class="text-muted"><?= jdate('Y/m/d', strtotime($order['created_at'])) ?></small>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold"><?= formatPrice($order['final_amount']) ?></div>
                                <small class="text-muted"><?= $order['item_count'] ?> قلم</small>
                            </div>
                            <a href="view_order.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-primary">
                                جزئیات
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
    <nav class="mt-4">
        <ul class="pagination justify-content-center">
            <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?= $page - 1 ?>&status=<?= $statusFilter ?>">قبلی</a>
                </li>
            <?php endif; ?>
            
            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&status=<?= $statusFilter ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
            
            <?php if ($page < $totalPages): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?= $page + 1 ?>&status=<?= $statusFilter ?>">بعدی</a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
<?php endif; ?>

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
