<?php
// admin/order_rules/add.php
require_once '../../config/config.php';

// بررسی دسترسی
check_permission('admin');

$orderRule = new OrderRule($db);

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
    
    if (empty($form_data['min_amount']) || !is_numeric($form_data['min_amount']) || $form_data['min_amount'] < 0) {
        $errors[] = 'حداقل مبلغ باید عدد مثبت باشد.';
    }
    
    if (empty($form_data['max_amount']) || !is_numeric($form_data['max_amount']) || $form_data['max_amount'] < 0) {
        $errors[] = 'حداکثر مبلغ باید عدد مثبت باشد.';
    }
    
    if (!empty($form_data['min_amount']) && !empty($form_data['max_amount']) && 
        $form_data['min_amount'] >= $form_data['max_amount']) {
        $errors[] = 'حداکثر مبلغ باید بزرگتر از حداقل مبلغ باشد.';
    }
    
    if (empty($form_data['benefit_type'])) {
        $errors[] = 'نوع امتیاز الزامی است.';
    }
    
    if (empty($form_data['benefit_value']) || !is_numeric($form_data['benefit_value']) || $form_data['benefit_value'] <= 0) {
        $errors[] = 'مقدار امتیاز باید عدد مثبت باشد.';
    }
    
    // بررسی تداخل محدوده
    if (!empty($form_data['min_amount']) && !empty($form_data['max_amount'])) {
        if ($orderRule->hasRangeConflict($form_data['min_amount'], $form_data['max_amount'])) {
            $errors[] = 'محدوده مبلغ با قانون موجود تداخل دارد.';
        }
    }
    
    // اگر خطایی نبود، قانون را ایجاد کن
    if (empty($errors)) {
        if ($orderRule->create($form_data)) {
            $message = 'قانون با موفقیت اضافه شد.';
            $form_data = []; // پاک کردن فرم
        } else {
            $error = 'خطا در ایجاد قانون. لطفاً مجدداً تلاش کنید.';
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

$page_title = 'افزودن قانون سفارش جدید';
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">افزودن قانون سفارش جدید</h1>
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
                                        <div class="form-text">نام توصیفی برای این قانون</div>
                                    </div>

                                    <!-- محدوده مبلغ -->
                                    <div class="col-md-6 mb-3">
                                        <label for="min_amount" class="form-label">
                                            حداقل مبلغ (ریال) <span class="text-danger">*</span>
                                        </label>
                                        <input type="number" class="form-control" id="min_amount" name="min_amount" 
                                               value="<?php echo $form_data['min_amount'] ?? ''; ?>" 
                                               min="0" step="1000" required>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label for="max_amount" class="form-label">
                                            حداکثر مبلغ (ریال) <span class="text-danger">*</span>
                                        </label>
                                        <input type="number" class="form-control" id="max_amount" name="max_amount" 
                                               value="<?php echo $form_data['max_amount'] ?? ''; ?>" 
                                               min="0" step="1000" required>
                                    </div>

                                    <!-- نوع امتیاز -->
                                    <div class="col-md-6 mb-3">
                                        <label for="benefit_type" class="form-label">
                                            نوع امتیاز <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="benefit_type" name="benefit_type" required>
                                            <option value="">انتخاب نوع امتیاز</option>
                                            <option value="discount" <?php echo (($form_data['benefit_type'] ?? '') == 'discount') ? 'selected' : ''; ?>>
                                                تخفیف نقدی
                                            </option>
                                            <option value="check" <?php echo (($form_data['benefit_type'] ?? '') == 'check') ? 'selected' : ''; ?>>
                                                خرید چکی
                                            </option>
                                            <option value="accessories" <?php echo (($form_data['benefit_type'] ?? '') == 'accessories') ? 'selected' : ''; ?>>
                                                اکسسوری رایگان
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
                                               min="0" step="0.01" required>
                                        <div class="form-text" id="benefit_value_help">
                                            نوع امتیاز را انتخاب کنید
                                        </div>
                                    </div>

                                    <!-- ترتیب -->
                                    <div class="col-md-6 mb-3">
                                        <label for="sort_order" class="form-label">ترتیب اولویت</label>
                                        <input type="number" class="form-control" id="sort_order" name="sort_order" 
                                               value="<?php echo $form_data['sort_order'] ?? '0'; ?>" 
                                               min="0">
                                        <div class="form-text">عدد بزرگتر = اولویت بیشتر</div>
                                    </div>

                                    <!-- توضیحات امتیاز -->
                                    <div class="col-md-12 mb-3">
                                        <label for="benefit_description" class="form-label">توضیحات امتیاز</label>
                                        <textarea class="form-control" id="benefit_description" name="benefit_description" rows="3" 
                                                  placeholder="توضیحی که به مشتری نمایش داده می‌شود"><?php echo htmlspecialchars($form_data['benefit_description'] ?? ''); ?></textarea>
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
                            <h6 class="mb-0">راهنمای قوانین</h6>
                        </div>
                        <div class="card-body">
                            <h6>انواع امتیازات:</h6>
                            
                            <div class="mb-3">
                                <strong class="text-success">تخفیف نقدی:</strong>
                                <p class="small text-muted">درصد تخفیف برای پرداخت نقدی (1-100)</p>
                            </div>
                            
                            <div class="mb-3">
                                <strong class="text-warning">خرید چکی:</strong>
                                <p class="small text-muted">تعداد روزهای تسویه چک (مثلاً 30، 60، 90)</p>
                            </div>
                            
                            <div class="mb-3">
                                <strong class="text-info">اکسسوری رایگان:</strong>
                                <p class="small text-muted">حداکثر ارزش اکسسوری به ریال</p>
                            </div>
                            
                            <hr>
                            
                            <h6>نکات مهم:</h6>
                            <ul class="small text-muted">
                                <li>محدوده‌های مبلغ نباید با یکدیگر تداخل داشته باشند</li>
                                <li>مشتری فقط یکی از امتیازات را می‌تواند انتخاب کند</li>
                                <li>برای اولین سفارش، تخفیف 10% اعمال می‌شود</li>
                                <li>ترتیب اولویت برای نمایش قوانین استفاده می‌شود</li>
                            </ul>
                        </div>
                    </div>

                    <!-- پیش‌نمایش قانون -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h6 class="mb-0">پیش‌نمایش قانون</h6>
                        </div>
                        <div class="card-body">
                            <div id="rule-preview">
                                <p class="text-muted">اطلاعات قانون را تکمیل کنید</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const benefitTypeSelect = document.getElementById('benefit_type');
    const benefitValueInput = document.getElementById('benefit_value');
    const benefitValueHelp = document.getElementById('benefit_value_help');
    const rulePreview = document.getElementById('rule-preview');

    function updateBenefitValueHelp() {
        const selectedType = benefitTypeSelect.value;
        
        switch (selectedType) {
            case 'discount':
                benefitValueHelp.textContent = 'درصد تخفیف (مثلاً 10 برای 10 درصد)';
                benefitValueInput.setAttribute('max', '100');
                benefitValueInput.setAttribute('step', '0.01');
                break;
            case 'check':
                benefitValueHelp.textContent = 'تعداد روزهای تسویه (مثلاً 30، 60، 90)';
                benefitValueInput.setAttribute('max', '365');
                benefitValueInput.setAttribute('step', '1');
                break;
            case 'accessories':
                benefitValueHelp.textContent = 'حداکثر ارزش اکسسوری به ریال';
                benefitValueInput.removeAttribute('max');
                benefitValueInput.setAttribute('step', '1000');
                break;
            default:
                benefitValueHelp.textContent = 'نوع امتیاز را انتخاب کنید';
                break;
        }
        
        updatePreview();
    }

    function updatePreview() {
        const name = document.getElementById('name').value;
        const minAmount = document.getElementById('min_amount').value;
        const maxAmount = document.getElementById('max_amount').value;
        const benefitType = benefitTypeSelect.value;
        const benefitValue = benefitValueInput.value;
        
        if (!name || !minAmount || !maxAmount || !benefitType || !benefitValue) {
            rulePreview.innerHTML = '<p class="text-muted">اطلاعات قانون را تکمیل کنید</p>';
            return;
        }
        
        let benefitText = '';
        switch (benefitType) {
            case 'discount':
                benefitText = `${benefitValue}% تخفیف برای پرداخت نقدی`;
                break;
            case 'check':
                benefitText = `امکان پرداخت چک ${benefitValue} روزه`;
                break;
            case 'accessories':
                benefitText = `اکسسوری رایگان تا ${new Intl.NumberFormat('fa-IR').format(benefitValue)} ریال`;
                break;
        }
        
        rulePreview.innerHTML = `
            <div class="border rounded p-3 bg-light">
                <h6 class="text-primary">${name}</h6>
                <p class="mb-2">
                    <strong>شرط:</strong> سفارش بین ${new Intl.NumberFormat('fa-IR').format(minAmount)} 
                    تا ${new Intl.NumberFormat('fa-IR').format(maxAmount)} ریال
                </p>
                <p class="mb-0">
                    <strong>امتیاز:</strong> ${benefitText}
                </p>
            </div>
        `;
    }

    benefitTypeSelect.addEventListener('change', updateBenefitValueHelp);
    
    // اضافه کردن event listener برای پیش‌نمایش
    ['name', 'min_amount', 'max_amount', 'benefit_value'].forEach(id => {
        document.getElementById(id).addEventListener('input', updatePreview);
    });

    // اعتبارسنجی فرم
    document.getElementById('ruleForm').addEventListener('submit', function(e) {
        if (!this.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        this.classList.add('was-validated');
    });

    // بررسی محدوده مبلغ
    document.getElementById('max_amount').addEventListener('input', function() {
        const minAmount = parseFloat(document.getElementById('min_amount').value);
        const maxAmount = parseFloat(this.value);
        
        if (minAmount && maxAmount && maxAmount <= minAmount) {
            this.setCustomValidity('حداکثر مبلغ باید بزرگتر از حداقل مبلغ باشد');
        } else {
            this.setCustomValidity('');
        }
    });
});
</script>

<?php include '../../includes/footer.php'; ?>