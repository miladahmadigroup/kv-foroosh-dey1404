<!-- آمار کلی سفارشات -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-pie me-2"></i>آمار کلی 
                    (<?php echo date('Y/m/d', strtotime($filters['date_from'])); ?> تا <?php echo date('Y/m/d', strtotime($filters['date_to'])); ?>)
                </h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-sm-3">
                        <h4 class="text-primary"><?php echo number_format($stats['total']['total_orders']); ?></h4>
                        <small class="text-muted">کل سفارش‌ها</small>
                    </div>
                    <div class="col-sm-3">
                        <h4 class="text-success"><?php echo number_format($stats['total']['total_amount']); ?></h4>
                        <small class="text-muted">مجموع مبلغ (ریال)</small>
                    </div>
                    <div class="col-sm-3">
                        <h4 class="text-info"><?php echo number_format($stats['total']['avg_order_value']); ?></h4>
                        <small class="text-muted">میانگین ارزش سفارش (ریال)</small>
                    </div>
                    <div class="col-sm-3">
                        <h4 class="text-warning"><?php echo number_format($stats['total']['unique_customers']); ?></h4>
                        <small class="text-muted">مشتریان منحصر</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- خلاصه آماری -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">آمار بر اساس وضعیت</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>وضعیت</th>
                                <th>تعداد</th>
                                <th>مبلغ (ریال)</th>
                                <th>درصد</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($stats['by_status'])): ?>
                                <?php foreach ($stats['by_status'] as $stat): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <?php echo Order::translateStatus($stat['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo number_format($stat['order_count']); ?></td>
                                        <td><?php echo number_format($stat['total_amount']); ?></td>
                                        <td>
                                            <?php 
                                            $percentage = $stats['total']['total_orders'] > 0 ? 
                                                ($stat['order_count'] / $stats['total']['total_orders']) * 100 : 0;
                                            echo number_format($percentage, 1) . '%';
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">آمار بر اساس نوع مشتری</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>نوع مشتری</th>
                                <th>تعداد</th>
                                <th>مبلغ (ریال)</th>
                                <th>میانگین</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($stats['by_customer_type'])): ?>
                                <?php foreach ($stats['by_customer_type'] as $stat): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-info">
                                                <?php echo translate_customer_type($stat['customer_type']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo number_format($stat['order_count']); ?></td>
                                        <td><?php echo number_format($stat['total_amount']); ?></td>
                                        <td>
                                            <?php 
                                            $avg = $stat['order_count'] > 0 ? $stat['total_amount'] / $stat['order_count'] : 0;
                                            echo number_format($avg);
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>