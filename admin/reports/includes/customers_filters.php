<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-filter me-2"></i>فیلترهای گزارش
        </h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label for="date_from" class="form-label">از تاریخ</label>
                <input type="date" class="form-control" id="date_from" name="date_from" 
                       value="<?php echo htmlspecialchars($date_from); ?>">
            </div>
            <div class="col-md-3">
                <label for="date_to" class="form-label">تا تاریخ</label>
                <input type="date" class="form-control" id="date_to" name="date_to" 
                       value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
            <div class="col-md-2">
                <label for="customer_type" class="form-label">نوع مشتری</label>
                <select class="form-select" id="customer_type" name="customer_type">
                    <option value="">همه انواع</option>
                    <option value="representative" <?php echo $customer_type_filter == 'representative' ? 'selected' : ''; ?>>
                        نماینده
                    </option>
                    <option value="partner" <?php echo $customer_type_filter == 'partner' ? 'selected' : ''; ?>>
                        همکار
                    </option>
                    <option value="expert" <?php echo $customer_type_filter == 'expert' ? 'selected' : ''; ?>>
                        کارشناس
                    </option>
                    <option value="consumer" <?php echo $customer_type_filter == 'consumer' ? 'selected' : ''; ?>>
                        مصرف کننده
                    </option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="province" class="form-label">استان</label>
                <select class="form-select" id="province" name="province">
                    <option value="">همه استان‌ها</option>
                    <?php foreach (get_provinces() as $province): ?>
                        <option value="<?php echo $province; ?>" 
                                <?php echo $province_filter == $province ? 'selected' : ''; ?>>
                            <?php echo $province; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label for="min_orders" class="form-label">حداقل سفارش</label>
                <input type="number" class="form-control" id="min_orders" name="min_orders" 
                       value="<?php echo $min_orders; ?>" min="0">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary me-2">
                    <i class="fas fa-search me-2"></i>اعمال فیلتر
                </button>
                <a href="customers.php" class="btn btn-outline-secondary">
                    <i class="fas fa-times me-2"></i>پاک کردن فیلترها
                </a>
            </div>
        </form>
    </div>
</div>