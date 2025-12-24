<?php
// admin/wallet_rules/add.php
require_once '../../config/config.php';

// بررسی دسترسی
check_permission('admin');

$walletRule = new WalletRule($db);

$message = '';
$error = '';
$form_data = [];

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
    
    // اگر خطایی نبود، قانون را ایجاد کن
    if (empty($errors)) {
        if (!isset($form_data['priority']) || !is_numeric($form_data['priority'])) {
            $form_data['priority'] = 0;
        }
        
        if ($walletRule->create($form_data)) {
            $message = 'قانون کیف پول با موفقیت اضافه شد.';
            $form_data = []; // پاک کردن فرم
        } else {
            $error = 'خطا در ایجاد قانون کیف پول. لطفاً مجدداً تلاش کنید.';
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

$page_title = 'افزودن قانون کیف پول جدید';
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">افزودن قانون کیف پول جدید</h1>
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

            <!-- فرم افزودن قانون -->
            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">اطلاعات قانون جدید</h5>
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
                                               required placeholder="مثال: قانون وفاداری طلایی">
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
                                            عدد بزرگتر = اولویت بیشتر (قانون با بالاترین پاداش اعمال می‌شود)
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
                                                <p class="mb-0 text-muted">
                                                    اطلاعات قانون را کامل کنید تا پیش‌نمایش نمایش داده شود.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- دکمه‌های عملیات -->
                                <div class="row mt-4">
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary me-2">
                                            <i class="fas fa-save me-2"></i>ذخیره قانون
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

                <!-- راهنما -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">راهنمای تعریف قانون</h6>
                        </div>
                        <div class="card-body">
                            <h6>نحوه کارکرد:</h6>
                            <p class="small text-muted">
                                پس از تایید هر سفارش توسط همه مدیران، سیستم شرایط این قانون را بررسی می‌کند. 
                                اگر مشتری در بازه زمانی مشخص، تعداد و مبلغ مورد نیاز را رسانده باشد، پاداش به کیف پولش اضافه می‌شود.
                            </p>
                            
                            <h6>ترتیب اعمال:</h6>
                            <p class="small text-muted">
                                در صورت واجد شرایط بودن چند قانون، قانونی با بالاترین اولویت (و در صورت برابری، بالاترین پاداش) اعمال می‌شود.
                            </p>
                            
                            <h6>نکات مهم:</h6>
                            <ul class="small text-muted">
                                <li>فقط سفارش‌های تایید شده محاسبه می‌شوند</li>
                                <li>هر قانون در هر بازه زمانی فقط یکبار اعمال می‌شود</li>
                                <li>محاسبه بر اساس تاریخ نهایی شدن سفارش است</li>
                            </ul>
                        </div>
                    </div>

                    <!-- نمونه قانون -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h6 class="mb-0">نمونه قانون</h6>
                        </div>
                        <div class="card-body">
                            <div class="bg-light p-3 rounded">
                                <strong>قانون وفاداری ماهانه</strong><br>
                                <span class="text-muted">شرایط:</span> حداقل 3 سفارش و 10 میلیون ریال در 30 روز گذشته<br>
                                <span class="text-muted">پاداش:</span> 500,000 ریال<br>
                                <span class="text-muted">اولویت:</span> 5
                            </div>
                        </div>
                    </div>

                    <!-- محاسبگر سریع -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h6 class="mb-0">محاسبگر درصد پاداش</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-2">
                                <label class="form-label small">مبلغ پاداش:</label>
                                <input type="number" class="form-control form-control-sm" id="calc_reward" 
                                       placeholder="500000" min="0">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small">حداقل مبلغ خرید:</label>
                                <input type="number" class="form-control form-control-sm" id="calc_min_amount" 
                                       placeholder="10000000" min="0">
                            </div>
                            <div class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-info" onclick="calculateRewardPercent()">
                                    محاسبه درصد
                                </button>
                            </div>
                            <div id="calc_result" class="mt-2 text-center"></div>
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
            const preview = `
                <strong>${name}</strong><br>
                <span class="text-muted">شرایط:</span> حداقل ${minOrders} سفارش و ${minAmount.toLocaleString()} ریال در ${daysPeriod} روز گذشته<br>
                <span class="text-muted">پاداش:</span> ${rewardAmount.toLocaleString()} ریال<br>
                <span class="text-muted">اولویت:</span> ${priority}<br>
                <small class="text-success">درصد پاداش: ${((rewardAmount / minAmount) * 100).toFixed(2)}%</small>
            `;
            previewDiv.innerHTML = preview;
        } else {
            previewDiv.innerHTML = '<p class="mb-0 text-muted">اطلاعات قانون را کامل کنید تا پیش‌نمایش نمایش داده شود.</p>';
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
    
    // فوکوس روی فیلد نام
    nameField.focus();
});

// محاسبگر درصد پاداش
function calculateRewardPercent() {
    const reward = parseFloat(document.getElementById('calc_reward').value) || 0;
    const minAmount = parseFloat(document.getElementById('calc_min_amount').value) || 0;
    const resultDiv = document.getElementById('calc_result');
    
    if (reward && minAmount) {
        const percent = ((reward / minAmount) * 100).toFixed(2);
        resultDiv.innerHTML = `<strong class="text-success">${percent}%</strong>`;
    } else {
        resultDiv.innerHTML = '<small class="text-muted">مقادیر را وارد کنید</small>';
    }
}
</script>

<?php include '../../includes/footer.php'; ?>