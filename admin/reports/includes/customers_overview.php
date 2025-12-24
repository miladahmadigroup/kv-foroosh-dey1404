<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-pie me-2"></i>آمار کلی مشتریان 
                    (<?php echo date('Y/m/d', strtotime($date_from)); ?> تا <?php echo date('Y/m/d', strtotime($date_to)); ?>)
                </h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-sm-2">
                        <h4 class="text-primary"><?php echo number_format($customer_stats['total_customers']); ?></h4>
                        <small class="text-muted">کل مشتریان</small>
                    </div>
                    <div class="col-sm-2">
                        <h4 class="text-success"><?php echo number_format($customer_stats['customers_with_orders']); ?></h4>
                        <small class="text-muted">مشتریان فعال</small>
                    </div>
                    <div class="col-sm-2">
                        <h4 class="text-info"><?php echo number_format($customer_stats['total_orders']); ?></h4>
                        <small class="text-muted">کل سفارش‌ها</small>
                    </div>
                    <div class="col-sm-2">
                        <h4 class="text-warning"><?php echo number_format($customer_stats['total_revenue']); ?></h4>
                        <small class="text-muted">کل فروش (ریال)</small>
                    </div>
                    <div class="col-sm-2">
                        <h4 class="text-secondary"><?php echo number_format($customer_stats['avg_order_value']); ?></h4>
                        <small class="text-muted">میانگین سفارش (ریال)</small>
                    </div>
                    <div class="col-sm-2">
                        <h4 class="text-dark"><?php echo number_format($customer_stats['new_customers']); ?></h4>
                        <small class="text-muted">مشتریان جدید</small>
                    </div>
                </div>
                
                <!-- محاسبه نرخ تبدیل -->
                <?php if ($customer_stats['total_customers'] > 0): ?>
                    <hr class="my-3">
                    <div class="row text-center">
                        <div class="col-sm-4">
                            <?php 
                            $conversion_rate = ($customer_stats['customers_with_orders'] / $customer_stats['total_customers']) * 100;
                            $rate_class = $conversion_rate >= 80 ? 'text-success' : ($conversion_rate >= 50 ? 'text-warning' : 'text-danger');
                            ?>
                            <h5 class="<?php echo $rate_class; ?>"><?php echo number_format($conversion_rate, 1); ?>%</h5>
                            <small class="text-muted">نرخ تبدیل مشتری</small>
                        </div>
                        <div class="col-sm-4">
                            <?php 
                            $avg_orders_per_customer = $customer_stats['customers_with_orders'] > 0 ? 
                                $customer_stats['total_orders'] / $customer_stats['customers_with_orders'] : 0;
                            ?>
                            <h5 class="text-info"><?php echo number_format($avg_orders_per_customer, 1); ?></h5>
                            <small class="text-muted">میانگین سفارش/مشتری</small>
                        </div>
                        <div class="col-sm-4">
                            <?php 
                            $avg_revenue_per_customer = $customer_stats['customers_with_orders'] > 0 ? 
                                $customer_stats['total_revenue'] / $customer_stats['customers_with_orders'] : 0;
                            ?>
                            <h5 class="text-success"><?php echo number_format($avg_revenue_per_customer); ?></h5>
                            <small class="text-muted">میانگین فروش/مشتری (ریال)</small>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>