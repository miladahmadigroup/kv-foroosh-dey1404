<!-- آمار کلی کیف پول‌ها -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-pie me-2"></i>آمار کلی کیف پول‌ها
                </h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-sm-3">
                        <h4 class="text-primary"><?php echo number_format($stats['general']['total_customers']); ?></h4>
                        <small class="text-muted">کل مشتریان دارای کیف پول</small>
                    </div>
                    <div class="col-sm-3">
                        <h4 class="text-success"><?php echo number_format($stats['general']['total_balance']); ?></h4>
                        <small class="text-muted">کل موجودی (ریال)</small>
                    </div>
                    <div class="col-sm-3">
                        <h4 class="text-info"><?php echo number_format($stats['general']['total_transactions']); ?></h4>
                        <small class="text-muted">کل تراکنش‌ها در بازه</small>
                    </div>
                    <div class="col-sm-3">
                        <h4 class="text-warning"><?php echo number_format($stats['general']['total_credited']); ?></h4>
                        <small class="text-muted">کل شارژ در بازه (ریال)</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- آمار تفکیکی بر اساس نوع مشتری -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">آمار تفکیکی بر اساس نوع مشتری</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>نوع مشتری</th>
                                <th>تعداد کاربران</th>
                                <th>کل موجودی</th>
                                <th>میانگین موجودی</th>
                                <th>کل دریافتی</th>
                                <th>کل استفاده شده</th>
                                <th>درصد استفاده</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($stats['by_customer_type'] as $stat): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo translate_customer_type($stat['customer_type']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo number_format($stat['user_count']); ?></td>
                                    <td>
                                        <strong class="text-success">
                                            <?php echo number_format($stat['total_balance']); ?>
                                        </strong>
                                    </td>
                                    <td>
                                        <?php 
                                        $avg_balance = $stat['user_count'] > 0 ? $stat['total_balance'] / $stat['user_count'] : 0;
                                        echo number_format($avg_balance);
                                        ?>
                                    </td>
                                    <td>
                                        <span class="text-primary">
                                            <?php echo number_format($stat['total_credit']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="text-warning">
                                            <?php echo number_format($stat['total_debit']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        $usage_percent = $stat['total_credit'] > 0 ? ($stat['total_debit'] / $stat['total_credit']) * 100 : 0;
                                        $percent_class = $usage_percent >= 80 ? 'text-success' : ($usage_percent >= 50 ? 'text-warning' : 'text-danger');
                                        ?>
                                        <span class="<?php echo $percent_class; ?>">
                                            <?php echo number_format($usage_percent, 1); ?>%
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>