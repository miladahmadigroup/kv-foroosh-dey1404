<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-crown me-2"></i>مشتریان برتر در بازه زمانی
                </h5>
            </div>
            <div class="card-body">
                <?php if (!empty($top_customers)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>رتبه</th>
                                    <th>نام مشتری</th>
                                    <th>نوع مشتری</th>
                                    <th>استان</th>
                                    <th>خرید در بازه</th>
                                    <th>کل خریدها</th>
                                    <th>تعداد سفارش</th>
                                    <th>میانگین سفارش</th>
                                    <th>آخرین خرید</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_customers as $index => $customer): ?>
                                    <tr>
                                        <td>
                                            <?php
                                            $rank_badges = [
                                                0 => 'bg-warning text-dark', // طلا
                                                1 => 'bg-secondary', // نقره
                                                2 => 'bg-warning text-dark' // برنز
                                            ];
                                            $badge_class = $rank_badges[$index] ?? 'bg-info';
                                            $rank_icons = [
                                                0 => 'fas fa-crown',
                                                1 => 'fas fa-medal',
                                                2 => 'fas fa-award'
                                            ];
                                            $rank_icon = $rank_icons[$index] ?? 'fas fa-star';
                                            ?>
                                            <span class="badge <?php echo $badge_class; ?>">
                                                <i class="<?php echo $rank_icon; ?> me-1"></i>
                                                <?php echo $index + 1; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($customer['full_name']); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <?php echo translate_customer_type($customer['customer_type']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($customer['province']); ?></td>
                                        <td>
                                            <strong class="text-success">
                                                <?php echo number_format($customer['spent_in_period']); ?>
                                            </strong>
                                            <small class="text-muted">ریال</small>
                                        </td>
                                        <td>
                                            <strong class="text-primary">
                                                <?php echo number_format($customer['total_spent']); ?>
                                            </strong>
                                            <small class="text-muted">ریال</small>
                                        </td>
                                        <td>
                                            <span class="badge bg-info">
                                                <?php echo $customer['order_count']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo number_format($customer['avg_order_value']); ?>
                                            <small class="text-muted">ریال</small>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <?php echo date('Y/m/d', strtotime($customer['last_order_date'])); ?>
                                            </small>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- نمودار مشتریان برتر -->
                    <div class="mt-4">
                        <canvas id="topCustomersChart" width="400" height="150"></canvas>
                    </div>
                    
                    <script>
                    // نمودار مشتریان برتر
                    const topCustomersCtx = document.getElementById('topCustomersChart').getContext('2d');
                    const topCustomersChart = new Chart(topCustomersCtx, {
                        type: 'bar',
                        data: {
                            labels: [
                                <?php foreach ($top_customers as $customer): ?>
                                    '<?php echo htmlspecialchars($customer['full_name']); ?>',
                                <?php endforeach; ?>
                            ],
                            datasets: [{
                                label: 'خرید در بازه (میلیون ریال)',
                                data: [
                                    <?php foreach ($top_customers as $customer): ?>
                                        <?php echo round($customer['spent_in_period'] / 1000000, 2); ?>,
                                    <?php endforeach; ?>
                                ],
                                backgroundColor: 'rgba(54, 162, 235, 0.8)',
                                borderColor: 'rgba(54, 162, 235, 1)',
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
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
                                    text: 'مقایسه خرید مشتریان برتر در بازه زمانی'
                                }
                            }
                        }
                    });
                    </script>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-crown fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">هیچ مشتری برتری در این بازه یافت نشد</h5>
                        <p class="text-muted">بازه زمانی یا فیلترهای دیگری را امتحان کنید</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>