<!-- فیلترهای گزارش سفارشات -->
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
                       value="<?php echo htmlspecialchars($filters['date_from']); ?>">
            </div>
            <div class="col-md-3">
                <label for="date_to" class="form-label">تا تاریخ</label>
                <input type="date" class="form-control" id="date_to" name="date_to" 
                       value="<?php echo htmlspecialchars($filters['date_to']); ?>">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label">وضعیت</label>
                <select class="form-select" id="status" name="status">
                    <option value="">همه وضعیت‌ها</option>
                    <option value="pending" <?php echo $filters['status'] == 'pending' ? 'selected' : ''; ?>>
                        در انتظار تایید
                    </option>
                    <option value="approved" <?php echo $filters['status'] == 'approved' ? 'selected' : ''; ?>>
                        تایید شده
                    </option>
                    <option value="cancelled" <?php echo $filters['status'] == 'cancelled' ? 'selected' : ''; ?>>
                        لغو شده
                    </option>
                    <option value="delivered" <?php echo $filters['status'] == 'delivered' ? 'selected' : ''; ?>>
                        تحویل شده
                    </option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="customer_type" class="form-label">نوع مشتری</label>
                <select class="form-select" id="customer_type" name="customer_type">
                    <option value="">همه انواع</option>
                    <option value="representative" <?php echo $filters['customer_type'] == 'representative' ? 'selected' : ''; ?>>
                        نماینده
                    </option>
                    <option value="partner" <?php echo $filters['customer_type'] == 'partner' ? 'selected' : ''; ?>>
                        همکار
                    </option>
                    <option value="expert" <?php echo $filters['customer_type'] == 'expert' ? 'selected' : ''; ?>>
                        کارشناس
                    </option>
                    <option value="consumer" <?php echo $filters['customer_type'] == 'consumer' ? 'selected' : ''; ?>>
                        مصرف کننده
                    </option>
                </select>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary me-2">
                    <i class="fas fa-search me-2"></i>اعمال فیلتر
                </button>
                <a href="orders.php" class="btn btn-outline-secondary">
                    <i class="fas fa-times me-2"></i>پاک کردن فیلترها
                </a>
            </div>
        </form>
    </div>
</div>