<?php
// admin/wallet_rules/edit.php
require_once '../../config/config.php';

// بررسی دسترسی
check_permission('admin');

$walletRule = new WalletRule($db);

$message = '';
$error = '';
$form_data = [];

// دریافت ID قانون
$rule_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$rule_id) {
    redirect('index.php');
}

// دریافت اطلاعات قانون
$rule_data = $walletRule->getById($rule_id);
if (!$rule_data) {
    redirect('index.php');
}

$form_data = $rule_data;

// پردازش فرم
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $form_data = sanitize_input($_POST);
    
    // اعتبارسنجی
    $errors = [];
    
    if (empty($form_data['name'])) {
        $errors[] = 'نام قانون الزامی است.';
    }
    
    if (!isset($form_data['min_orders']) || !is_numeric($form_data['min_orders']) || $form_data['min_orders'] < 1) {
        $errors[] = 'حداقل تعداد سفارش باید عددی مثبت باشد.';
    }
    
    if (!isset($form_data['min_amount']) || !is_numeric($form_data['min_amount']) || $form_data['min_amount'] < 0) {
        $errors[] = 'حداقل مبلغ باید عددی غیرمنفی باشد.';
    }
    
    if (!isset($form_data['days_period']) || !is_numeric($form_data['days_period']) || $form_data['days_period'] < 1) {
        $errors[] = 'بازه زمانی باید عددی مثبت باشد.';
    }
    
    if (!isset($form_data['reward_amount']) || !is_numeric($form_data['reward_amount']) || $form_data['reward_amount'] <= 0) {
        $errors[] = 'مبلغ پاداش باید عددی مثبت باشد.';
    }
    
    // اگر خطایی نبود، قانون را بروزرسانی کن
    if (empty($errors)) {
        if (!isset($form_data['priority']) || !is_numeric($form_data['priority'])) {
            $form_data['priority'] = 0;
        }
        
        if ($walletRule->update($rule_id, $form_data)) {
            $message = 'قانون کیف پول با موفقیت بروزرسانی شد.';
            // بروزرسانی اطلاعات نمایش
            $rule_data = $walletRule->getById($rule_id);
            $form_data = $rule_data;
        } else {
            $error = 'خطا در بروزرسانی قانون کیف پول. لطفاً مجدداً تلاش کنید.';
        }
    } else {
        $error = implode('<br>', $errors);
        // ترکیب داده‌های قدیمی با جدید
        $form_data = array_merge($rule_data, $form_data);
    }
}

$page_title = 'ویرایش قانون کیف پول';
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">ویرایش قانون کیف پول</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-right me-2"></i>بازگشت به لیست
                    </a>
                </div>
            </div>

            <!-- نمایش پیغام‌ها -->
            <?php if (!empty($message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- فرم ویرایش قانون -->
            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">ویرایش اطلاعات قانون</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" id="walletRuleForm" novalidate>
                                <div class="row">
                                    <!-- نام قانون -->
                                    <div class="col-md-12 mb-3">
                                        <label for="name" class="form-label">
                                            نام قانون <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="name" name="name" 
                                               value="<?php echo htmlspecialchars($form_data['name'] ?? ''); ?>" 
                                               required>
                                    </div>

                                    <!-- شرایط -->
                                    <div class="col-md-6 mb-3">
                                        <label for="min_orders" class="form-label">
                                            حداقل تعداد سفارش <span class="text-danger">*</span>
                                        </label>
                                        <input type="number" class="form-control" id="min_orders" name="min_orders" 
                                               value="<?php echo $form_data['min_orders'] ?? ''; ?>" 
                                               required min="1" step="1">
                                        <div class="form-text">تعداد سفارش مورد نیاز در بازه زمانی</div>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label for="min_amount" class="form-label">
                                            حداقل مجموع مبلغ (ریال) <span class="text-danger">*</span>
                                        </label>
                                        <input type="number" class="form-control" id="min_amount" name="min_amount" 
                                               value="<?php echo $form_data['min_amount'] ?? ''; ?>" 
                                               required min="0" step="1000">
                                        <div class="form-text">مجموع مبلغ سفارش‌ها در بازه زمانی</div>
                                    </div>

                                    <!-- بازه زمانی -->
                                    <div class="col-md-6 mb-3">
                                        <label for="days_period" class="form-label">
                                            بازه زمانی (روز) <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="days_period" name="days_period" required>
                                            <option value="">انتخاب کنید</option>
                                            <option value="7" <?php echo (($form_data['days_period'] ?? '') == '7') ? 'selected' : ''; ?>>
                                                7 روز (هفتگی)
                                            </option>
                                            <option value="30" <?php echo (($form_data['days_period'] ?? '') == '30') ? 'selected' : ''; ?>>
                                                30 روز (ماهانه)
                                            </option>
                                            <option value="90" <?php echo (($form_data['days_period'] ?? '') == '90') ? 'selected' : ''; ?>>
                                                90 روز (فصلی)
                                            </option>
                                            <option value="180" <?php echo (($form_data['days_period'] ?? '') == '180') ? 'selected' : ''; ?>>
                                                180 روز (نیم‌سالانه)
                                            </option>
                                            <option value="365" <?php echo (($form_data['days_period'] ?? '') == '365') ? 'selected' : ''; ?>>
                                                365 روز (سالانه)
                                            </option>
                                        </select>
                                        <div class="form-text">محاسبه بر اساس روزهای گذشته</div>
                                    </div>

                                    <!-- مبلغ پاداش -->
                                    <div class="col-md-6 mb-3">
                                        <label for="reward_amount" class="form-label">
                                            مبلغ پاداش (ریال) <span class="text-danger">*</span>
                                        </label>
                                        <input type="number" class="form-control" id="reward_amount" name="reward_amount" 
                                               value="<?php echo $form_data['reward_amount'] ?? ''; ?>" 
                                               required min="1" step="1000">
                                        <div class="form-text">مبلغی که به کیف پول اضافه می‌شود</div>
                                    </div>

                                    <!-- اولویت -->
                                    <div class="col-md-6 mb-3">
                                        <label for="priority" class="form-label">اولویت اجرا</label>
                                        <input type="number" class="form-control" id="priority" name="priority" 
                                               value="<?php echo $form_data['priority'] ?? '0'; ?>" 
                                               min="0" step="1">
                                        <div class="form-text">
                                            عدد بزرگتر = اولویت بیشتر
                                        </div>
                                    </div>
                                </div>

                                <!-- پیش‌نمایش قانون -->
                                <div class="row mt-4">
                                    <div class="col-12">
                                        <div class="card bg-light">
                                            <div class="card-header">
                                                <h6 class="mb-0">پیش‌نمایش قانون</h6>
                                            </div>
                                            <div class="card-body" id="rule_preview">
                                                <!-- پیش‌نمایش اولیه -->
                                                <?php
                                                $name = $rule_data['name'];
                                                $minOrders = $rule_data['min_orders'];
                                                $minAmount = $rule_data['min_amount'];
                                                $daysPeriod = $rule_data['days_period'];
                                                $rewardAmount = $rule_data['reward_amount'];
                                                $priority = $rule_data['priority'];
                                                $rewardPercent = $minAmount > 0 ? (($rewardAmount / $minAmount) * 100) : 0;
                                                ?>
                                                <strong><?php echo htmlspecialchars($name); ?></strong><br>
                                                <span class="text-muted">شرایط:</span> حداقل <?php echo $minOrders; ?> سفارش و <?php echo number_format($minAmount); ?> ریال در <?php echo $daysPeriod; ?> روز گذشته<br>
                                                <span class="text-muted">پاداش:</span> <?php echo number_format($rewardAmount); ?> ریال<br>
                                                <span class="text-muted">اولویت:</span> <?php echo $priority; ?><br>
                                                <small class="text-success">درصد پاداش: <?php echo number_format($rewardPercent, 2); ?>%</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- دکمه‌های عملیات -->
                                <div class="row mt-4">
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary me-2">
                                            <i class="fas fa-save me-2"></i>ذخیره تغییرات
                                        </button>
                                        <a href="index.php" class="btn btn-secondary">
                                            <i class="fas fa-times me-2"></i>انصراف
                                        </a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- اطلاعات تکمیلی -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">اطلاعات قانون</h6>
                        </div>
                        <div class="card-body">
                            <div class="list-group list-group-flush">
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span>شناسه:</span>
                                    <strong><?php echo $rule_data['id']; ?></strong>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span>وضعیت:</span>
                                    <span class="badge <?php echo $rule_data['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                        <?php echo $rule_data['is_active'] ? 'فعال' : 'غیرفعال'; ?>
                                    </span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span>تاریخ ایجاد:</span>
                                    <small class="text-muted">
                                        <?php echo date('Y/m/d H:i', strtotime($rule_data['created_at'])); ?>
                                    </small>
                                </div>
                                <?php if ($rule_data['updated_at'] != $rule_data['created_at']): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span>آخرین بروزرسانی:</span>
                                    <small class="text-muted">
                                        <?php echo date('Y/m/d H:i', strtotime($rule_data['updated_at'])); ?>
                                    </small>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- آمار اعمال قانون -->
                    <?php
                    $stats = $walletRule->getRuleApplicationStats($rule_id);
                    if (!empty($stats)):
                        $stat = $stats[0];
                    ?>
                    <div class="card mt-4">
                        <div class="card-header">
                            <h6 class="mb-0">آمار اعمال قانون</h6>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-6">
                                    <h5 class="text-primary"><?php echo $stat['applications_count']; ?></h5>
                                    <small class="text-muted">تعداد اعمال</small>
                                </div>
                                <div class="col-6">
                                    <h5 class="text-success"><?php echo $stat['unique_users']; ?></h5>
                                    <small class="text-muted">کاربران منحصر</small>
                                </div>
                                <div class="col-12 mt-3">
                                    <h5 class="text-info"><?php echo number_format($stat['total_rewarded']); ?></h5>
                                    <small class="text-muted">کل پرداختی (ریال)</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- راهنما -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h6 class="mb-0">نکات مهم</h6>
                        </div>
                        <div class="card-body">
                            <ul class="small text-muted">
                                <li>تغییر شرایط قانون بر روی اعمال‌های آینده تأثیر می‌گذارد</li>
                                <li>پاداش‌های قبلی تحت تأثیر تغییرات قرار نمی‌گیرند</li>
                                <li>غیرفعال کردن قانون باعث توقف اعمال آن می‌شود</li>
                                <li>تغییر اولویت بر ترتیب اعمال قوانین تأثیر می‌گذارد</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('walletRuleForm');
    const nameField = document.getElementById('name');
    const minOrdersField = document.getElementById('min_orders');
    const minAmountField = document.getElementById('min_amount');
    const daysPeriodField = document.getElementById('days_period');
    const rewardAmountField = document.getElementById('reward_amount');
    const priorityField = document.getElementById('priority');
    const previewDiv = document.getElementById('rule_preview');
    
    function updatePreview() {
        const name = nameField.value.trim();
        const minOrders = parseInt(minOrdersField.value) || 0;
        const minAmount = parseInt(minAmountField.value) || 0;
        const daysPeriod = parseInt(daysPeriodField.value) || 0;
        const rewardAmount = parseInt(rewardAmountField.value) || 0;
        const priority = parseInt(priorityField.value) || 0;
        
        if (name && minOrders && minAmount && daysPeriod && rewardAmount) {
            const rewardPercent = minAmount > 0 ? ((rewardAmount / minAmount) * 100).toFixed(2) : 0;
            const preview = `
                <strong>${name}</strong><br>
                <span class="text-muted">شرایط:</span> حداقل ${minOrders} سفارش و ${minAmount.toLocaleString()} ریال در ${daysPeriod} روز گذشته<br>
                <span class="text-muted">پاداش:</span> ${rewardAmount.toLocaleString()} ریال<br>
                <span class="text-muted">اولویت:</span> ${priority}<br>
                <small class="text-success">درصد پاداش: ${rewardPercent}%</small>
            `;
            previewDiv.innerHTML = preview;
        }
    }
    
    // به‌روزرسانی پیش‌نمایش
    [nameField, minOrdersField, minAmountField, daysPeriodField, rewardAmountField, priorityField].forEach(field => {
        field.addEventListener('input', updatePreview);
        field.addEventListener('change', updatePreview);
    });
    
    // اعتبارسنجی فرم
    form.addEventListener('submit', function(e) {
        if (!this.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        this.classList.add('was-validated');
    });
});
</script>

<?php include '../../includes/footer.php'; ?>