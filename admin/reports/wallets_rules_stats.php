<!-- آمار قوانین کیف پول -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-star me-2"></i>آمار قوانین کیف پول در بازه زمانی
                </h5>
            </div>
            <div class="card-body">
                <?php if (!empty($stats['rules_stats'])): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>نام قانون</th>
                                    <th>تعداد اعمال</th>
                                    <th>کاربران منحصر</th>
                                    <th>کل پرداختی</th>
                                    <th>میانگین پاداش</th>
                                    <th>بازده قانون</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stats['rules_stats'] as $rule_stat): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($rule_stat['rule_name']); ?></strong>
                                            <br><small class="text-muted">
                                                شرایط: <?php echo $rule_stat['min_orders']; ?> سفارش + 
                                                <?php echo number_format($rule_stat['min_amount']); ?> ریال
                                            </small>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary">
                                                <?php echo number_format($rule_stat['applications_count']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-info">
                                                <?php echo number_format($rule_stat['unique_users']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong class="text-success">
                                                <?php echo number_format($rule_stat['total_rewarded']); ?>
                                            </strong>
                                            <small class="text-muted">ریال</small>
                                        </td>
                                        <td>
                                            <?php 
                                            $avg_reward = $rule_stat['applications_count'] > 0 ? 
                                                $rule_stat['total_rewarded'] / $rule_stat['applications_count'] : 0;
                                            echo number_format($avg_reward);
                                            ?>
                                            <small class="text-muted">ریال</small>
                                        </td>
                                        <td>
                                            <?php
                                            $efficiency = $rule_stat['unique_users'] > 0 ? 
                                                $rule_stat['applications_count'] / $rule_stat['unique_users'] : 0;
                                            if ($efficiency >= 2) {
                                                echo '<span class="badge bg-success">عالی</span>';
                                            } elseif ($efficiency >= 1.5) {
                                                echo '<span class="badge bg-warning">خوب</span>';
                                            } else {
                                                echo '<span class="badge bg-secondary">متوسط</span>';
                                            }
                                            ?>
                                            <br><small class="text-muted">
                                                <?php echo number_format($efficiency, 2); ?> اعمال/کاربر
                                            </small>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-star fa-3x text-muted mb-3"></i>
                        <p class="text-muted">هیچ قانونی در این بازه زمانی اعمال نشده است</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>