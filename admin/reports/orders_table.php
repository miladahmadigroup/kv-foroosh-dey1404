<!-- جدول تفصیلی سفارشات -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-table me-2"></i>جزئیات سفارش‌ها
        </h5>
    </div>
    <div class="card-body">
        <?php if (!empty($stats['detailed_orders'])): ?>
            <div class="table-responsive">
                <table class="table table-hover table-sm">
                    <thead>
                        <tr>
                            <th>شماره سفارش</th>
                            <th>تاریخ</th>
                            <th>مشتری</th>
                            <th>نوع مشتری</th>
                            <th>تعداد آیتم</th>
                            <th>مبلغ کل</th>
                            <th>مبلغ نهایی</th>
                            <th>وضعیت</th>
                            <th>روش پرداخت</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['detailed_orders'] as $order_item): ?>
                            <tr>
                                <td>
                                    <a href="../orders/view.php?id=<?php echo $order_item['id']; ?>" 
                                       class="text-decoration-none">
                                        <?php echo htmlspecialchars($order_item['order_number']); ?>
                                    </a>
                                    <?php if ($order_item['is_first_order']): ?>
                                        <span class="badge bg-info badge-sm ms-1">اولین</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small><?php echo date('Y/m/d', strtotime($order_item['created_at'])); ?></small>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($order_item['customer_name']); ?>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($order_item['mobile']); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-secondary badge-sm">
                                        <?php echo translate_customer_type($order_item['customer_type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo $order_item['items_count']; ?></span>
                                </td>
                                <td>
                                    <?php echo number_format($order_item['total_amount']); ?>
                                    <?php if ($order_item['discount_amount'] > 0): ?>
                                        <br><small class="text-success">
                                            تخفیف: <?php echo number_format($order_item['discount_amount']); ?>
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo number_format($order_item['final_amount']); ?></strong>
                                </td>
                                <td>
                                    <?php
                                    $status_classes = [
                                        'pending' => 'bg-warning text-dark',
                                        'approved' => 'bg-success',
                                        'cancelled' => 'bg-danger',
                                        'delivered' => 'bg-success'
                                    ];
                                    $status_class = $status_classes[$order_item['status']] ?? 'bg-secondary';
                                    ?>
                                    <span class="badge <?php echo $status_class; ?> badge-sm">
                                        <?php echo Order::translateStatus($order_item['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <small>
                                        <?php echo Order::translatePaymentMethod($order_item['payment_method']); ?>
                                        <?php if ($order_item['payment_method'] == 'check' && $order_item['check_days']): ?>
                                            <br>(<?php echo $order_item['check_days']; ?> روزه)
                                        <?php endif; ?>
                                    </small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-light">
                            <th colspan="5">جمع کل:</th>
                            <th><?php echo number_format(array_sum(array_column($stats['detailed_orders'], 'total_amount'))); ?></th>
                            <th><?php echo number_format(array_sum(array_column($stats['detailed_orders'], 'final_amount'))); ?></th>
                            <th colspan="2"></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">هیچ سفارشی در این بازه زمانی یافت نشد</h5>
                <p class="text-muted">فیلترهای مختلفی را امتحان کنید</p>
            </div>
        <?php endif; ?>
    </div>
</div>