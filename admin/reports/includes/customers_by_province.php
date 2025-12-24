<div class="col-lg-6">
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">آمار بر اساس استان (برترین‌ها)</h6>
        </div>
        <div class="card-body">
            <?php if (!empty($province_stats)): ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>استان</th>
                                <th>تعداد مشتری</th>
                                <th>سفارش‌ها</th>
                                <th>فروش در بازه</th>
                                <th>سهم بازار</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_revenue_all_provinces = array_sum(array_column($province_stats, 'revenue_in_period'));
                            foreach (array_slice($province_stats, 0, 10) as $stat): 
                            ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($stat['province']); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo number_format($stat['customer_count']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">
                                            <?php echo number_format($stat['orders_in_period']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong class="text-success">
                                            <?php echo number_format($stat['revenue_in_period']); ?>
                                        </strong>
                                        <small class="text-muted d-block">ریال</small>
                                    </td>
                                    <td>
                                        <?php 
                                        $market_share = $total_revenue_all_provinces > 0 ? 
                                            ($stat['revenue_in_period'] / $total_revenue_all_provinces) * 100 : 0;
                                        $share_class = $market_share >= 20 ? 'text-success' : 
                                                      ($market_share >= 10 ? 'text-warning' : 'text-muted');
                                        ?>
                                        <span class="<?php echo $share_class; ?>">
                                            <?php echo number_format($market_share, 1); ?>%
                                        </span>
                                        <div class="progress mt-1" style="height: 4px;">
                                            <div class="progress-bar <?php echo str_replace('text-', 'bg-', $share_class); ?>" 
                                                 style="width: <?php echo min($market_share, 100); ?>%"></div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- نمودار میله‌ای استان‌ها -->
                <div class="mt-3">
                    <canvas id="provinceChart" width="400" height="200"></canvas>
                </div>
                
                <script>
                // نمودار استان‌ها
                const provinceCtx = document.getElementById('provinceChart').getContext('2d');
                const provinceChart = new Chart(provinceCtx, {
                    type: 'bar',
                    data: {
                        labels: [
                            <?php foreach (array_slice($province_stats, 0, 8) as $stat): ?>
                                '<?php echo htmlspecialchars($stat['province']); ?>',
                            <?php endforeach; ?>
                        ],
                        datasets: [{
                            label: 'فروش (میلیون ریال)',
                            data: [
                                <?php foreach (array_slice($province_stats, 0, 8) as $stat): ?>
                                    <?php echo round($stat['revenue_in_period'] / 1000000, 2); ?>,
                                <?php endforeach; ?>
                            ],
                            backgroundColor: 'rgba(75, 192, 192, 0.8)',
                            borderColor: 'rgba(75, 192, 192, 1)',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'مبلغ (میلیون ریال)'
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            title: {
                                display: true,
                                text: 'فروش برترین استان‌ها'
                            }
                        }
                    }
                });
                </script>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-map fa-2x text-muted mb-2"></i>
                    <p class="text-muted mb-0">آماری یافت نشد</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>