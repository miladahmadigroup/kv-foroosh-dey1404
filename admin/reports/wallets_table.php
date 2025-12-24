<!-- جدول جزئیات کیف پول‌ها -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-users me-2"></i>جزئیات کیف پول مشتریان
        </h5>
    </div>
    <div class="card-body">
        <?php if (!empty($stats['wallet_details'])): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>مشتری</th>
                            <th>نوع مشتری</th>
                            <th>موجودی فعلی</th>
                            <th>کل دریافتی</th>
                            <th>کل استفاده شده</th>
                            <th>تعداد تراکنش</th>
                            <th>آخرین فعالیت</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['wallet_details'] as $wallet): ?>
                            <tr>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($wallet['full_name']); ?></strong>
                                        <br><small class="text-muted">
                                            <?php echo htmlspecialchars($wallet['username']); ?>
                                        </small>
                                        <br><small class="text-muted">
                                            <i class="fas fa-phone me-1"></i>
                                            <?php echo htmlspecialchars($wallet['mobile']); ?>
                                        </small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">
                                        <?php echo translate_customer_type($wallet['customer_type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <strong class="<?php echo $wallet['wallet_balance'] > 0 ? 'text-success' : 'text-muted'; ?>">
                                        <?php echo number_format($wallet['wallet_balance']); ?>
                                    </strong>
                                    <small class="text-muted">ریال</small>
                                </td>
                                <td>
                                    <span class="text-success">
                                        <?php echo number_format($wallet['total_credit']); ?>
                                    </span>
                                    <small class="text-muted">ریال</small>
                                </td>
                                <td>
                                    <span class="text-info">
                                        <?php echo number_format($wallet['total_debit']); ?>
                                    </span>
                                    <small class="text-muted">ریال</small>
                                </td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo $wallet['transaction_count']; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($wallet['last_transaction']): ?>
                                        <small class="text-muted">
                                            <?php echo date('Y/m/d', strtotime($wallet['last_transaction'])); ?>
                                        </small>
                                    <?php else: ?>
                                        <small class="text-muted">-</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-info" 
                                                onclick="showWalletHistory(<?php echo $wallet['id']; ?>)" 
                                                title="تاریخچه تراکنش‌ها">
                                            <i class="fas fa-history"></i>
                                        </button>
                                        <a href="../users/edit.php?id=<?php echo $wallet['id']; ?>" 
                                           class="btn btn-outline-primary" title="ویرایش کاربر">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-light">
                            <th colspan="2">جمع کل:</th>
                            <th><?php echo number_format(array_sum(array_column($stats['wallet_details'], 'wallet_balance'))); ?></th>
                            <th><?php echo number_format(array_sum(array_column($stats['wallet_details'], 'total_credit'))); ?></th>
                            <th><?php echo number_format(array_sum(array_column($stats['wallet_details'], 'total_debit'))); ?></th>
                            <th><?php echo number_format(array_sum(array_column($stats['wallet_details'], 'transaction_count'))); ?></th>
                            <th colspan="2"></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-wallet fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">هیچ کیف پولی با این شرایط یافت نشد</h5>
                <p class="text-muted">فیلترهای مختلفی را امتحان کنید</p>
            </div>
        <?php endif; ?>
    </div>
</div>