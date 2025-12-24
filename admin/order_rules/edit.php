<?php
// admin/order_rules/edit.php
require_once '../../config/config.php';

// بررسی دسترسی
check_permission('admin');

$orderRule = new OrderRule($db);

$message = '';
$error = '';
$form_data = [];

// دریافت ID قانون
$rule_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$rule_id) {
    redirect('index.php');
}

// دریافت اطلاعات قانون
$rule_data = $orderRule->getById($rule_id);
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
    
    if (!isset($form_data['min_amount']) || !is_numeric($form_data['min_amount']) || $form_data['min_amount'] < 0) {
        $errors[] = 'حداقل مبلغ باید عددی مثبت باشد.';
    }
    
    if (!isset($form_data['max_amount']) || !is_numeric($form_data['max_amount']) || $form_data['max_amount'] <= 0) {
        $errors[] = 'حداکثر مبلغ باید عددی مثبت باشد.';
    }
    
    if (isset($form_data['min_amount']) && isset($form_data['max_amount']) && 
        $form_data['min_amount'] >= $form_data['max_amount']) {
        $errors[] = 'حداکثر مبلغ باید بزرگتر از حداقل مبلغ باشد.';
    }
    
    if (empty($form_data['benefit_type'])) {
        $errors[] = 'نوع امتیاز الزامی است.';
    }
    
    if (!isset($form_data['benefit_value']) || !is_numeric($form_data['benefit_value']) || $form_data['benefit_value'] <= 0) {
        $errors[] = 'مقدار امتیاز باید عددی مثبت باشد.';
    }
    
    // بررسی تداخل محدوده با قوانین موجود (به جز خود این قانون)
    if (empty($errors)) {
        if ($orderRule->hasRangeConflict($form_data['min_amount'], $form_data['max_amount'], $rule_id)) {
            $errors[] = 'این محدوده قیمتی با قانون موجود دیگری تداخل دارد.';
        }
    }
    
    // اگر خطایی نبود، قانون را بروزرسانی کن
    if (empty($errors)) {
        if (!isset($form_data['sort_order']) || !is_numeric($form_data['sort_order'])) {
            $form_data['sort_order'] = 0;
        }
        
        if ($orderRule->update($rule_id, $form_data)) {
            $message = 'قانون سفارش با موفقیت بروزرسانی شد.';
            // بروزرسانی اطلاعات نمایش
            $rule_data = $orderRule->getById($rule_id);
            $form_data = $rule_data;
        } else {
            $error = 'خطا در بروزرسانی قانون سفارش. لطفاً مجدداً تلاش کنید.';
        }
    } else {
        $error = implode('<br>', $errors);
        // ترکیب داده‌های قدیمی با جدید
        $form_data = array_merge($rule_data, $form_data);
    }
}

$page_title = 'ویرایش قانون سفارش';
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">ویرایش قانون سفارش</h1>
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
                            <form method="POST" id="ruleForm" novalidate>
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

                                    <!-- محدوده مبلغ -->
                                    <div class="col-md-6 mb-3">
                                        <label for="min_amount" class="form-label">
                                            حداقل مبلغ (ریال) <span class="text-danger">*</span>
                                        </label>
                                        <input type="number" class="form-control" id="min_amount" name="min_amount" 
                                               value="<?php echo $form_data['min_amount'] ?? ''; ?>" 
                                               required min="0" step="1000">
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label for="max_amount" class="form-label">
                                            حداکثر مبلغ (ریال) <span class="text-danger">*</span>
                                        </label>
                                        <input type="number" class="form-control" id="max_amount" name="max_amount" 
                                               value="<?php echo $form_data['max_amount'] ?? ''; ?>" 
                                               required min="1" step="1000">
                                    </div>

                                    <!-- نوع امتیاز -->
                                    <div class="col-md-6 mb-3">
                                        <label for="benefit_type" class="form-label">
                                            نوع امتیاز <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="benefit_type" name="benefit_type" required>
                                            <option value="">انتخاب کنید</option>
                                            <option value="check" <?php echo (($form_data['benefit_type'] ?? '') == 'check') ? 'selected' : ''; ?>>
                                                پرداخت چکی
                                            </option>
                                            <option value="accessories" <?php echo (($form_data['benefit_type'] ?? '') == 'accessories') ? 'selected' : ''; ?>>
                                                اکسسوری رایگان
                                            </option>
                                            <option value="discount" <?php echo (($form_data['benefit_type'] ?? '') == 'discount') ? 'selected' : ''; ?>>
                                                تخفیف نقدی
                                            </option>
                                        </select>
                                    </div>

                                    <!-- مقدار امتیاز -->
                                    <div class="col-md-6 mb-3">
                                        <label for="benefit_value" class="form-label">
                                            مقدار امتیاز <span class="text-danger">*</span>
                                        </label>
                                        <input type="number" class="form-control" id="benefit_value" name="benefit_value" 
                                               value="<?php echo $form_data['benefit_value'] ?? ''; ?>" 
                                               required min="1" step="0.01">
                                        <div class="form-text" id="benefit_value_help">
                                            مقدار بر اساس نوع امتیاز انتخاب شده تفسیر می‌شود
                                        </div>
                                    </div>

                                    <!-- ترتیب -->
                                    <div class="col-md-6 mb-3">
                                        <label for="sort_order" class="form-label">ترتیب نمایش</label>
                                        <input type="number" class="form-control" id="sort_order" name="sort_order" 
                                               value="<?php echo $form_data['sort_order'] ?? '0'; ?>" 
                                               min="0">
                                        <div class="form-text">
                                            عدد بزرگتر = اولویت بیشتر
                                        </div>
                                    </div>

                                    <!-- توضیحات -->
                                    <div class="col-md-12 mb-3">
                                        <label for="benefit_description" class="form-label">توضیحات امتیاز</label>
                                        <textarea class="form-control" id="benefit_description" name="benefit_description" 
                                                  rows="3"><?php echo htmlspecialchars($form_data['benefit_description'] ?? ''); ?></textarea>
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

                    <!-- پیش‌نمایش امتیاز -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h6 class="mb-0">پیش‌نمایش امتیاز</h6>
                        </div>
                        <div class="card-body">
                            <div class="bg-light p-3 rounded" id="benefit_preview">
                                <strong><?php echo htmlspecialchars($rule_data['name']); ?></strong><br>
                                <span class="text-muted">محدوده:</span> 
                                <?php echo number_format($rule_data['min_amount']); ?> - 
                                <?php echo number_format($rule_data['max_amount']); ?> ریال<br>
                                <span class="text-muted">امتیاز:</span> 
                                <?php echo OrderRule::translateBenefitType($rule_data['benefit_type']); ?> - 
                                <?php echo OrderRule::formatBenefitValue($rule_data['benefit_type'], $rule_data['benefit_value']); ?>
                                <?php if (!empty($rule_data['benefit_description'])): ?>
                                    <br><span class="text-muted">توضیحات:</span> 
                                    <?php echo htmlspecialchars($rule_data['benefit_description']); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- راهنما -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h6 class="mb-0">نکات مهم</h6>
                        </div>
                        <div class="card-body">
                            <ul class="small text-muted">
                                <li>تغییر محدوده قیمتی بر روی سفارش‌های جدید تأثیر می‌گذارد</li>
                                <li>سفارش‌های قبلی تحت تأثیر تغییرات قرار نمی‌گیرند</li>
                                <li>غیرفعال کردن قانون باعث عدم نمایش آن برای سفارش‌های جدید می‌شود</li>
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
    const benefitType = document.getElementById('benefit_type');
    const benefitValue = document.getElementById('benefit_value');
    const benefitValueHelp = document.getElementById('benefit_value_help');
    
    function updateBenefitValueHelp() {
        const type = benefitType.value;
        let helpText = '';
        let placeholder = '';
        let step = '0.01';
        
        switch(type) {
            case 'check':
                helpText = 'تعداد روز تسویه چک (مثال: 30 روز)';
                placeholder = '30';
                step = '1';
                break;
            case 'accessories':
                helpText = 'حداکثر مبلغ اکسسوری به ریال (مثال: 200000)';
                placeholder = '200000';
                step = '1000';
                break;
            case 'discount':
                helpText = 'درصد تخفیف (مثال: 5 برای 5%)';
                placeholder = '5';
                step = '0.1';
                break;
            default:
                helpText = 'مقدار بر اساس نوع امتیاز انتخاب شده تفسیر می‌شود';
        }
        
        benefitValueHelp.textContent = helpText;
        benefitValue.placeholder = placeholder;
        benefitValue.step = step;
    }
    
    benefitType.addEventListener('change', updateBenefitValueHelp);
    updateBenefitValueHelp(); // اجرای اولیه
    
    // اعتبارسنجی محدوده مبلغ
    const minAmount = document.getElementById('min_amount');
    const maxAmount = document.getElementById('max_amount');
    
    function validateAmountRange() {
        const min = parseFloat(minAmount.value) || 0;
        const max = parseFloat(maxAmount.value) || 0;
        
        if (min >= max && max > 0) {
            maxAmount.setCustomValidity('حداکثر مبلغ باید بزرگتر از حداقل مبلغ باشد');
        } else {
            maxAmount.setCustomValidity('');
        }
    }
    
    minAmount.addEventListener('input', validateAmountRange);
    maxAmount.addEventListener('input', validateAmountRange);
    
    // اعتبارسنجی فرم
    document.getElementById('ruleForm').addEventListener('submit', function(e) {
        if (!this.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        this.classList.add('was-validated');
    });
});
</script>

<?php include '../../includes/footer.php'; ?>