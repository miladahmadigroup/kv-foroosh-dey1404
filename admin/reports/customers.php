<?php
// admin/reports/customers.php
require_once '../../config/config.php';

// بررسی دسترسی
check_permission('admin');

$user = new User($db);
$order = new Order($db);

// تنظیمات فیلتر
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01');
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');
$customer_type_filter = isset($_GET['customer_type']) ? $_GET['customer_type'] : '';
$province_filter = isset($_GET['province']) ? $_GET['province'] : '';
$min_orders = isset($_GET['min_orders']) ? (int)$_GET['min_orders'] : 0;
$export = isset($_GET['export']) ? $_GET['export'] : '';

// اعتبارسنجی تاریخ‌ها
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from)) {
    $date_from = date('Y-m-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to)) {
    $date_to = date('Y-m-d');
}

// اگر درخواست اکسپورت باشد
if ($export == 'excel') {
    require_once 'includes/customers_export.php';
    exit;
}

// دریافت آمار
require_once 'includes/customers_stats.php';

$page_title = 'گزارش مشتریان';
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-users me-2"></i>گزارش مشتریان
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <button onclick="window.print()" class="btn btn-outline-info">
                            <i class="fas fa-print me-2"></i>چاپ
                        </button>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'excel'])); ?>" 
                           class="btn btn-outline-success">
                            <i class="fas fa-file-excel me-2"></i>اکسل
                        </a>
                    </div>
                </div>
            </div>

            <!-- فیلترهای گزارش -->
            <?php include 'includes/customers_filters.php'; ?>

            <!-- آمار کلی -->
            <?php include 'includes/customers_overview.php'; ?>

            <!-- مشتریان برتر -->
            <?php include 'includes/customers_top.php'; ?>

            <!-- آمار تفکیکی -->
            <div class="row mb-4">
                <!-- آمار بر اساس نوع مشتری -->
                <?php include 'includes/customers_by_type.php'; ?>
                
                <!-- آمار بر اساس استان -->
                <?php include 'includes/customers_by_province.php'; ?>
            </div>

            <!-- جدول تفصیلی مشتریان -->
            <?php include 'includes/customers_detailed_table.php'; ?>
        </main>
    </div>
</div>

<script>
// تنظیمات چاپ
window.addEventListener('beforeprint', function() {
    document.querySelectorAll('.btn-toolbar, .card-header').forEach(el => {
        el.style.display = 'none';
    });
});

window.addEventListener('afterprint', function() {
    document.querySelectorAll('.btn-toolbar, .card-header').forEach(el => {
        el.style.display = '';
    });
});
</script>

<?php include '../../includes/footer.php'; ?>