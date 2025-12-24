<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-table me-2"></i>جزئیات مشتریان
        </h5>
    </div>
    <div class="card-body">
        <?php if (!empty($customer_details)): ?>
            <div class="table-responsive">
                <table class="table table-hover table-sm">
                    <thead>
                        <tr>
                            <th>مشتری</th>
                            <th>نوع مشتری</th>
                            <th>استان</th>
                            <th>تاریخ عضویت</th>
                            <th>کل سفارش‌ها</th>
                            <th>سفارش در بازه</th>
                            <th>کل خریدها</th>
                            <th>خرید در بازه</th>
                            <th>میانگین سفارش</th>
                            <th>موجودی کیف پول</th>
                            <th>آخرین خرید</th>
                            <th>وضعیت</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customer_details as $customer): ?>
                            <tr>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($customer['full_name']); ?></strong>
                                        <br><small class="text-muted">
                                            <?php echo htmlspecialchars($customer['username']); ?>
                                        </small>
                                        <br><small class="text-muted">
                                            <i class="fas fa-phone me-1"></i>
                                            <?php echo htmlspecialchars($customer['mobile']); ?>
                                        </small>
                                        <?php if ($customer['email']): ?>
                                            <br><small class="text-muted">
                                                <i class="fas fa-envelope me-1"></i>
                                                <?php echo htmlspecialchars($customer['email']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">
                                        <?php echo translate_customer_type($customer['customer_type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($customer['province']); ?>
                                </td>
                                <td>
                                    <small><?php echo date('Y/m/d', strtotime($customer['registration_date'])); ?></small>
                                    <?php
                                    $days_since_registration = (time() - strtotime($customer['registration_date'])) / (60 * 60 * 24);
                                    if ($days_since_registration <= 30) {
                                        echo '<br><span class="badge bg-success badge-sm">جدید</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo $customer['order_count']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-primary">
                                        <?php echo $customer['orders_in_period']; ?>
                                    </span>
                                </td>
                                <td>
                                    <strong class="text-primary">
                                        <?php echo number_format($customer['total_spent']); ?>
                                    </strong>
                                    <small class="text-muted d-block">ریال</small>
                                </td>
                                <td>
                                    <strong class="text-success">
                                        <?php echo number_format($customer['spent_in_period']); ?>
                                    </strong>
                                    <small class="text-muted d-block">ریال</small>
                                </td>
                                <td>
                                    <?php echo number_format($customer['avg_order_value']); ?>
                                    <small class="text-muted d-block">ریال</small>
                                </td>
                                <td>
                                    <?php if ($customer['wallet_balance'] > 0): ?>
                                        <strong class="text-success">
                                            <?php echo number_format($customer['wallet_balance']); ?>
                                        </strong>
                                        <small class="text-muted d-block">ریال</small>
                                    <?php else: ?>
                                        <small class="text-muted">-</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($customer['last_order_date']): ?>
                                        <small><?php echo date('Y/m/d', strtotime($customer['last_order_date'])); ?></small>
                                        <?php
                                        $days_since_last_order = (time() - strtotime($customer['last_order_date'])) / (60 * 60 * 24);
                                        if ($days_since_last_order <= 7) {
                                            echo '<br><span class="badge bg-success badge-sm">اخیر</span>';
                                        } elseif ($days_since_last_order <= 30) {
                                            echo '<br><span class="badge bg-warning badge-sm">متوسط</span>';
                                        } elseif ($days_since_last_order > 90) {
                                            echo '<br><span class="badge bg-danger badge-sm">قدیمی</span>';
                                        }
                                        ?>
                                    <?php else: ?>
                                        <small class="text-muted">هیچ خریدی ندارد</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    // تعیین وضعیت مشتری بر اساس فعالیت
                                    if ($customer['orders_in_period'] > 0) {
                                        echo '<span class="badge bg-success">فعال</span>';
                                    } elseif ($customer['order_count'] > 0) {
                                        $days_since_last = $customer['last_order_date'] ? 
                                            (time() - strtotime($customer['last_order_date'])) / (60 * 60 * 24) : 9999;
                                        if ($days_since_last <= 90) {
                                            echo '<span class="badge bg-warning">کم‌فعال</span>';
                                        } else {
                                            echo '<span class="badge bg-danger">غیرفعال</span>';
                                        }
                                    } else {
                                        echo '<span class="badge bg-secondary">بدون خرید</span>';
                                    }
                                    ?>
                                    
                                    <!-- شاخص وفاداری مشتری -->
                                    <?php if ($customer['order_count'] >= 10): ?>
                                        <br><span class="badge bg-warning text-dark badge-sm">
                                            <i class="fas fa-star me-1"></i>وفادار
                                        </span>
                                    <?php elseif ($customer['order_count'] >= 5): ?>
                                        <br><span class="badge bg-info badge-sm">
                                            <i class="fas fa-heart me-1"></i>منظم
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-light">
                            <th colspan="4">جمع کل:</th>
                            <th><?php echo number_format(array_sum(array_column($customer_details, 'order_count'))); ?></th>
                            <th><?php echo number_format(array_sum(array_column($customer_details, 'orders_in_period'))); ?></th>
                            <th><?php echo number_format(array_sum(array_column($customer_details, 'total_spent'))); ?></th>
                            <th><?php echo number_format(array_sum(array_column($customer_details, 'spent_in_period'))); ?></th>
                            <th colspan="4"></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <!-- نمایش تعداد محدود -->
            <?php if (count($customer_details) >= 500): ?>
                <div class="alert alert-info mt-3">
                    <i class="fas fa-info-circle me-2"></i>
                    نمایش 500 مشتری اول. برای مشاهده کامل از فیلترها استفاده کنید یا فایل اکسل دریافت کنید.
                </div>
            <?php endif; ?>
            
            <!-- آمار خلاصه -->
            <div class="row mt-4">
                <div class="col-md-12">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h6 class="card-title">خلاصه آماری مشتریان نمایش داده شده:</h6>
                            <div class="row text-center">
                                <div class="col-sm-3">
                                    <?php
                                    $active_customers = count(array_filter($customer_details, function($c) {
                                        return $c['orders_in_period'] > 0;
                                    }));
                                    ?>
                                    <h5 class="text-success"><?php echo $active_customers; ?></h5>
                                    <small class="text-muted">مشتری فعال در بازه</small>
                                </div>
                                <div class="col-sm-3">
                                    <?php
                                    $loyal_customers = count(array_filter($customer_details, function($c) {
                                        return $c['order_count'] >= 10;
                                    }));
                                    ?>
                                    <h5 class="text-warning"><?php echo $loyal_customers; ?></h5>
                                    <small class="text-muted">مشتری وفادار</small>
                                </div>
                                <div class="col-sm-3">
                                    <?php
                                    $new_customers = count(array_filter($customer_details, function($c) {
                                        return (time() - strtotime($c['registration_date'])) / (60 * 60 * 24) <= 30;
                                    }));
                                    ?>
                                    <h5 class="text-info"><?php echo $new_customers; ?></h5>
                                    <small class="text-muted">مشتری جدید (30 روز)</small>
                                </div>
                                <div class="col-sm-3">
                                    <?php
                                    $with_wallet = count(array_filter($customer_details, function($c) {
                                        return $c['wallet_balance'] > 0;
                                    }));
                                    ?>
                                    <h5 class="text-primary"><?php echo $with_wallet; ?></h5>
                                    <small class="text-muted">دارای موجودی کیف پول</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">هیچ مشتری با این شرایط یافت نشد</h5>
                <p class="text-muted">فیلترهای مختلفی را امتحان کنید</p>
            </div>
        <?php endif; ?>
    </div>
</div>