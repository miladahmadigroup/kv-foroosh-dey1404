<?php
// admin/reports/wallets.php
require_once '../../config/config.php';
require_once __DIR__ . '/wallets_functions.php';

// بررسی دسترسی (فقط مدیر سیستم)
check_permission('system_admin');

// پردازش فیلترها
$filters = processWalletFilters($_GET);

// اگر درخواست اکسپورت باشد
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    exportWalletsToExcel($filters);
    exit;
}

// دریافت آمار
$stats = getWalletReportStats($filters);

$page_title = 'گزارش کیف پول‌ها';
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-wallet me-2"></i>گزارش کیف پول‌ها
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
            <?php include __DIR__ . '/wallets_filters.php'; ?>

            <!-- آمار کلی -->
            <?php include __DIR__ . '/wallets_stats.php'; ?>

            <!-- آمار قوانین -->
            <?php include __DIR__ . '/wallets_rules_stats.php'; ?>

            <!-- جدول کیف پول‌ها -->
            <?php include __DIR__ . '/wallets_table.php'; ?>

            <!-- تراکنش‌های اخیر -->
            <?php include __DIR__ . '/wallets_transactions.php'; ?>

        </main>
    </div>
</div>

<?php include __DIR__ . '/wallets_modal.php'; ?>
<?php include __DIR__ . '/wallets_scripts.php'; ?>
<?php include '../../includes/footer.php'; ?>