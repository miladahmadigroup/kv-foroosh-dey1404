<?php
// admin/wallet_rules/index.php
require_once '../../config/config.php';

// بررسی دسترسی
check_permission('admin');

$walletRule = new WalletRule($db);

$message = '';
$error = '';

// حذف قانون
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    
    if ($walletRule->delete($delete_id)) {
        $message = 'قانون کیف پول با موفقیت حذف شد.';
    } else {
        $error = 'خطا در حذف قانون کیف پول.';
    }
}

// تغییر وضعیت قانون
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $toggle_id = (int)$_GET['toggle'];
    
    if ($walletRule->toggleStatus($toggle_id)) {
        $message = 'وضعیت قانون تغییر کرد.';
    } else {
        $error = 'خطا در تغییر وضعیت قانون.';
    }
}

$rules = $walletRule->getAll();

$page_title = 'مدیریت قوانین کیف پول';
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-star me-2"></i>مدیریت قوانین کیف پول
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="add.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>افزودن قانون جدید
                    </a>
                </div>
            </div>

            <!-- نمایش پیغام‌ها -->
            <?php if (!empty($message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- راهنما -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-info-circle me-2"></i>راهنمای قوانین کیف پول
                    </h5>
                </div>
                <div class="card-body">
                    <p>
                        قوانین کیف پول بر اساس تعداد سفارش و مجموع مبلغ سفارش‌ها در بازه زمانی مشخص، پاداش به کیف پول مشتریان اضافه می‌کند.
                        این قوانین پس از تایید نهایی سفارش توسط همه مدیران بررسی و اعمال می‌شوند.
                    </p>
                    <div class="row">
                        <div class="col-md-4">
                            <h6 class="text-primary">مثال قانون هفتگی</h6>
                            <p class="small text-muted">3 سفارش + 5 میلیون ریال در 7 روز = 200 هزار ریال پاداش</p>
                        </div>
                        <div class="col-md-4">
                            <h6 class="text-success">مثال قانون ماهانه</h6>
                            <p class="small text-muted">5 سفارش + 15 میلیون ریال در 30 روز = 750 هزار ریال پاداش</p>
                        </div>
                        <div class="col-md-4">
                            <h6 class="text-warning">مثال قانون فصلی</h6>
                            <p class="small text-muted">10 سفارش + 50 میلیون ریال در 90 روز = 3 میلیون ریال پاداش</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- لیست قوانین -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">لیست قوانین کیف پول</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($rules)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>اولویت</th>
                                        <th>نام قانون</th>
                                        <th>شرایط</th>
                                        <th>بازه زمانی</th>
                                        <th>مبلغ پاداش</th>
                                        <th>درصد پاداش</th>
                                        <th>وضعیت</th>
                                        <th>تاریخ ایجاد</th>
                                        <th>عملیات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rules as $rule): ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-info"><?php echo $rule['priority']; ?></span>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($rule['name']); ?></strong>
                                            </td>
                                            <td>
                                                <div>
                                                    <i class="fas fa-shopping-cart me-1"></i>
                                                    <strong><?php echo $rule['min_orders']; ?></strong> سفارش
                                                </div>
                                                <div>
                                                    <i class="fas fa-money-bill me-1"></i>
                                                    <strong><?php echo number_format($rule['min_amount']); ?></strong> ریال
                                                </div>
                                            </td>
                                            <td>
                                                <?php
                                                $period_labels = [
                                                    7 => 'هفتگی',
                                                    30 => 'ماهانه', 
                                                    90 => 'فصلی',
                                                    180 => 'نیم‌سالانه',
                                                    365 => 'سالانه'
                                                ];
                                                $period_label = $period_labels[$rule['days_period']] ?? $rule['days_period'] . ' روز';
                                                ?>
                                                <span class="badge bg-secondary">
                                                    <?php echo $period_label; ?>
                                                </span>
                                                <br><small class="text-muted"><?php echo $rule['days_period']; ?> روز</small>
                                            </td>
                                            <td>
                                                <strong class="text-success">
                                                    <?php echo number_format($rule['reward_amount']); ?>
                                                </strong>
                                                <small class="d-block text-muted">ریال</small>
                                            </td>
                                            <td>
                                                <?php 
                                                $reward_percent = $rule['min_amount'] > 0 ? (($rule['reward_amount'] / $rule['min_amount']) * 100) : 0;
                                                $percent_class = $reward_percent >= 10 ? 'text-success' : ($reward_percent >= 5 ? 'text-warning' : 'text-info');
                                                ?>
                                                <strong class="<?php echo $percent_class; ?>">
                                                    <?php echo number_format($reward_percent, 2); ?>%
                                                </strong>
                                            </td>
                                            <td>
                                                <?php if ($rule['is_active']): ?>
                                                    <span class="badge bg-success">فعال</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">غیرفعال</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo date('Y/m/d', strtotime($rule['created_at'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="edit.php?id=<?php echo $rule['id']; ?>" 
                                                       class="btn btn-outline-primary" title="ویرایش">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    
                                                    <a href="?toggle=<?php echo $rule['id']; ?>" 
                                                       class="btn btn-outline-warning" 
                                                       title="تغییر وضعیت"
                                                       onclick="return confirm('آیا از تغییر وضعیت این قانون اطمینان دارید؟')">
                                                        <i class="fas fa-toggle-<?php echo $rule['is_active'] ? 'on' : 'off'; ?>"></i>
                                                    </a>
                                                    
                                                    <a href="?delete=<?php echo $rule['id']; ?>" 
                                                       class="btn btn-outline-danger" 
                                                       title="حذف"
                                                       onclick="return confirm('آیا از حذف این قانون اطمینان دارید؟ این عمل قابل برگشت نیست.')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-star fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">هیچ قانونی تعریف نشده است</h5>
                            <p class="text-muted">برای شروع، اولین قانون کیف پول را اضافه کنید.</p>
                            <a href="add.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>افزودن اولین قانون
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- آمار کلی -->
            <?php if (!empty($rules)): ?>
            <div class="row mt-4">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">آمار کلی قوانین</h6>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-sm-3">
                                    <h5 class="text-primary"><?php echo count($rules); ?></h5>
                                    <small class="text-muted">کل قوانین</small>
                                </div>
                                <div class="col-sm-3">
                                    <?php
                                    $active_rules = array_filter($rules, function($rule) { 
                                        return $rule['is_active']; 
                                    });
                                    echo "<h5 class='text-success'>" . count($active_rules) . "</h5>";
                                    echo "<small class='text-muted'>فعال</small>";
                                    ?>
                                </div>
                                <div class="col-sm-3">
                                    <?php
                                    $total_reward = array_sum(array_column($rules, 'reward_amount'));
                                    echo "<h5 class='text-info'>" . number_format($total_reward) . "</h5>";
                                    echo "<small class='text-muted'>کل پاداش‌ها (ریال)</small>";
                                    ?>
                                </div>
                                <div class="col-sm-3">
                                    <?php
                                    $avg_percent = 0;
                                    $valid_rules = 0;
                                    foreach ($rules as $rule) {
                                        if ($rule['min_amount'] > 0) {
                                            $avg_percent += ($rule['reward_amount'] / $rule['min_amount']) * 100;
                                            $valid_rules++;
                                        }
                                    }
                                    $avg_percent = $valid_rules > 0 ? $avg_percent / $valid_rules : 0;
                                    echo "<h5 class='text-warning'>" . number_format($avg_percent, 1) . "%</h5>";
                                    echo "<small class='text-muted'>میانگین درصد پاداش</small>";
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- آمار تراکنش‌های کیف پول -->
            <div class="row mt-4">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">آمار تراکنش‌های کیف پول (30 روز اخیر)</h6>
                        </div>
                        <div class="card-body">
                            <?php
                            // آمار تراکنش‌های کیف پول در 30 روز اخیر
                            $wallet_stats_query = "
                                SELECT 
                                    COUNT(*) as transactions_count,
                                    SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as total_credited,
                                    COUNT(DISTINCT user_id) as unique_users
                                FROM wallet_transactions 
                                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                                AND transaction_type = 'credit'
                            ";
                            $wallet_stats_stmt = $db->prepare($wallet_stats_query);
                            $wallet_stats_stmt->execute();
                            $wallet_stats = $wallet_stats_stmt->fetch(PDO::FETCH_ASSOC);
                            ?>
                            <div class="row text-center">
                                <div class="col-sm-4">
                                    <h5 class="text-primary"><?php echo number_format($wallet_stats['transactions_count'] ?? 0); ?></h5>
                                    <small class="text-muted">تراکنش‌های شارژ</small>
                                </div>
                                <div class="col-sm-4">
                                    <h5 class="text-success"><?php echo number_format($wallet_stats['total_credited'] ?? 0); ?></h5>
                                    <small class="text-muted">کل مبلغ شارژ (ریال)</small>
                                </div>
                                <div class="col-sm-4">
                                    <h5 class="text-info"><?php echo number_format($wallet_stats['unique_users'] ?? 0); ?></h5>
                                    <small class="text-muted">کاربران بهره‌مند</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>