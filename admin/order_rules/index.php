<?php
// admin/order_rules/index.php
require_once '../../config/config.php';

// بررسی دسترسی
check_permission('admin');

$orderRule = new OrderRule($db);

$message = '';
$error = '';

// حذف قانون
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    
    if ($orderRule->delete($delete_id)) {
        $message = 'قانون سفارش با موفقیت حذف شد.';
    } else {
        $error = 'خطا در حذف قانون سفارش.';
    }
}

// تغییر وضعیت قانون
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $toggle_id = (int)$_GET['toggle'];
    
    if ($orderRule->toggleStatus($toggle_id)) {
        $message = 'وضعیت قانون تغییر کرد.';
    } else {
        $error = 'خطا در تغییر وضعیت قانون.';
    }
}

$rules = $orderRule->getAll();

$page_title = 'مدیریت قوانین سفارش';
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-gift me-2"></i>مدیریت قوانین سفارش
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
                        <i class="fas fa-info-circle me-2"></i>راهنمای قوانین سفارش
                    </h5>
                </div>
                <div class="card-body">
                    <p>
                        قوانین سفارش امتیازات خاصی را بر اساس مبلغ سفارش به مشتریان ارائه می‌دهد. 
                        هر قانون یک محدوده قیمتی دارد و نتایج مختلفی مانند پرداخت چکی، اکسسوری رایگان یا تخفیف نقدی ارائه می‌دهد.
                    </p>
                    <div class="row">
                        <div class="col-md-4">
                            <h6 class="text-primary">پرداخت چکی</h6>
                            <p class="small text-muted">مشتری می‌تواند با چک کار کند</p>
                        </div>
                        <div class="col-md-4">
                            <h6 class="text-success">اکسسوری رایگان</h6>
                            <p class="small text-muted">انتخاب اکسسوری تا مبلغ مشخص</p>
                        </div>
                        <div class="col-md-4">
                            <h6 class="text-warning">تخفیف نقدی</h6>
                            <p class="small text-muted">درصد تخفیف برای پرداخت نقدی</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- لیست قوانین -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">لیست قوانین سفارش</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($rules)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ترتیب</th>
                                        <th>نام قانون</th>
                                        <th>محدوده مبلغ</th>
                                        <th>نوع امتیاز</th>
                                        <th>مقدار</th>
                                        <th>وضعیت</th>
                                        <th>تاریخ ایجاد</th>
                                        <th>عملیات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rules as $rule): ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-info"><?php echo $rule['sort_order']; ?></span>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($rule['name']); ?></strong>
                                                <?php if (!empty($rule['benefit_description'])): ?>
                                                    <br><small class="text-muted">
                                                        <?php echo htmlspecialchars($rule['benefit_description']); ?>
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong>از:</strong> <?php echo number_format($rule['min_amount']); ?> ریال
                                                </div>
                                                <div>
                                                    <strong>تا:</strong> <?php echo number_format($rule['max_amount']); ?> ریال
                                                </div>
                                            </td>
                                            <td>
                                                <?php
                                                $type_badges = [
                                                    'check' => 'bg-primary',
                                                    'accessories' => 'bg-success', 
                                                    'discount' => 'bg-warning text-dark'
                                                ];
                                                $badge_class = $type_badges[$rule['benefit_type']] ?? 'bg-secondary';
                                                ?>
                                                <span class="badge <?php echo $badge_class; ?>">
                                                    <?php echo OrderRule::translateBenefitType($rule['benefit_type']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong>
                                                    <?php echo OrderRule::formatBenefitValue($rule['benefit_type'], $rule['benefit_value']); ?>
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
                            <i class="fas fa-gift fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">هیچ قانونی تعریف نشده است</h5>
                            <p class="text-muted">برای شروع، اولین قانون سفارش را اضافه کنید.</p>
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
                                    $min_amount = min(array_column($rules, 'min_amount'));
                                    echo "<h5 class='text-info'>" . number_format($min_amount) . "</h5>";
                                    echo "<small class='text-muted'>کمترین مبلغ (ریال)</small>";
                                    ?>
                                </div>
                                <div class="col-sm-3">
                                    <?php
                                    $max_amount = max(array_column($rules, 'max_amount'));
                                    echo "<h5 class='text-warning'>" . number_format($max_amount) . "</h5>";
                                    echo "<small class='text-muted'>بیشترین مبلغ (ریال)</small>";
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>