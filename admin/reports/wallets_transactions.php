<!-- تراکنش‌های اخیر -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-exchange-alt me-2"></i>تراکنش‌های کیف پول در بازه زمانی
        </h5>
    </div>
    <div class="card-body">
        <?php if (!empty($stats['transactions'])): ?>
            <div class="table-responsive">
                <table class="table table-hover table-sm">
                    <thead>
                        <tr>
                            <th>تاریخ</th>
                            <th>مشتری</th>
                            <th>نوع تراکنش</th>
                            <th>مبلغ</th>
                            <th>توضیحات</th>
                            <th>قانون/سفارش</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['transactions'] as $transaction): ?>
                            <tr>
                                <td>
                                    <small><?php echo date('Y/m/d H:i', strtotime($transaction['created_at'])); ?></small>
                                </td>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($transaction['customer_name']); ?></strong>
                                        <br><small class="text-muted">
                                            <?php echo translate_customer_type($transaction['customer_type']); ?>
                                        </small>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($transaction['transaction_type'] == 'credit'): ?>
                                        <span class="badge bg-success">
                                            <i class="fas fa-plus me-1"></i>شارژ
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">
                                            <i class="fas fa-minus me-1"></i>برداشت
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong class="<?php echo $transaction['transaction_type'] == 'credit' ? 'text-success' : 'text-warning'; ?>">
                                        <?php echo $transaction['transaction_type'] == 'credit' ? '+' : '-'; ?>
                                        <?php echo number_format($transaction['amount']); ?>
                                    </strong>
                                    <small class="text-muted">ریال</small>
                                </td>
                                <td>
                                    <small><?php echo htmlspecialchars($transaction['description']); ?></small>
                                </td>
                                <td>
                                    <?php if ($transaction['rule_name']): ?>
                                        <span class="badge bg-info" title="قانون کیف پول">
                                            <i class="fas fa-star me-1"></i>
                                            <?php echo htmlspecialchars($transaction['rule_name']); ?>
                                        </span>
                                    <?php endif; ?>
                                    
                                    <?php if ($transaction['order_number']): ?>
                                        <br><a href="../orders/view.php?id=<?php echo $transaction['order_id']; ?>" 
                                               class="badge bg-secondary text-decoration-none" 
                                               title="مشاهده سفارش">
                                            <i class="fas fa-shopping-cart me-1"></i>
                                            <?php echo htmlspecialchars($transaction['order_number']); ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- صفحه‌بندی برای تراکنش‌ها -->
            <?php if (count($stats['transactions']) >= 50): ?>
                <div class="text-center mt-3">
                    <small class="text-muted">
                        نمایش 50 تراکنش اخیر. برای مشاهده بیشتر از فیلتر تاریخ استفاده کنید.
                    </small>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-exchange-alt fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">هیچ تراکنشی در این بازه زمانی یافت نشد</h5>
                <p class="text-muted">بازه زمانی دیگری را انتخاب کنید</p>
            </div>
        <?php endif; ?>
    </div>
</div>