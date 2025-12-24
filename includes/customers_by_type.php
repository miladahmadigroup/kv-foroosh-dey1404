<div class="col-lg-6">
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">آمار بر اساس نوع مشتری</h6>
        </div>
        <div class="card-body">
            <?php if (!empty($customer_type_stats)): ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>نوع مشتری</th>
                                <th>تعداد</th>
                                <th>سفارش‌ها</th>
                                <th>فروش کل</th>
                                <th>فروش در بازه</th>
                                <th>میانگین</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customer_type_stats as $stat): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo translate_customer_type($stat['customer_type']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?php echo number_format($stat['customer_count']); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">
                                            <?php echo number_format($stat['total_orders']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong class="text-primary">
                                            <?php echo number_format($stat['total_revenue']); ?>
                                        </strong>
                                        <small class="text-muted d-block">ریال</small>
                                    </td>
                                    <td>
                                        <strong class="text-success">
                                            <?php echo number_format($stat['revenue_in_period']); ?>
                                        </strong>
                                        <small class="text-muted d-block">ریال</small>
                                    </td>
                                    <td>
                                        <?php echo number_format($stat['avg_order_value']); ?>
                                        <small class="text-muted d-block">ریال/سفارش</small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- نمودار دایره‌ای نوع مشتری -->
                <div class="mt-3">
                    <canvas id="customerTypeChart" width="400" height="200"></canvas>
                </div>
                
                <script>
                // نمودار نوع مشتری
                const customerTypeCtx = document.getElementById('customerTypeChart').getContext('2d');
                const customerTypeChart = new Chart(customerTypeCtx, {
                    type: 'doughnut',
                    data: {
                        labels: [
                            <?php foreach ($customer_type_stats as $stat): ?>
                                '<?php echo translate_customer_type($stat['customer_type']); ?>',
                            <?php endforeach; ?>
                        ],
                        datasets: [{
                            data: [
                                <?php foreach ($customer_type_stats as $stat): ?>
                                    <?php echo $stat['revenue_in_period']; ?>,
                                <?php endforeach; ?>
                            ],
                            backgroundColor: [
                                '#FF6384',
                                '#36A2EB', 
                                '#FFCE56',
                                '#4BC0C0'
                            ]
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            },
                            title: {
                                display: true,
                                text: 'توزیع فروش بر اساس نوع مشتری'
                            }
                        }
                    }
                });
                </script>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-users fa-2x text-muted mb-2"></i>
                    <p class="text-muted mb-0">آماری یافت نشد</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>