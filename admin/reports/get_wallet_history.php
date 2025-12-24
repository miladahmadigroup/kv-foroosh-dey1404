<?php
// admin/reports/get_wallet_history.php
require_once '../../config/config.php';

// بررسی دسترسی
check_permission('system_admin');

$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

if (!$user_id) {
    echo '<div class="alert alert-danger">شناسه کاربر نامعتبر است.</div>';
    exit;
}

// دریافت اطلاعات کاربر
$user_query = "SELECT full_name, username, wallet_balance FROM users WHERE id = :user_id";
$user_stmt = $db->prepare($user_query);
$user_stmt->bindParam(':user_id', $user_id);
$user_stmt->execute();
$user_data = $user_stmt->fetch(PDO::FETCH_ASSOC);

if (!$user_data) {
    echo '<div class="alert alert-danger">کاربر یافت نشد.</div>';
    exit;
}

// دریافت تاریخچه تراکنش‌های کیف پول
$transactions_query = "
    SELECT 
        wt.*,
        wr.name as rule_name,
        o.order_number
    FROM wallet_transactions wt
    LEFT JOIN wallet_rules wr ON wt.rule_id = wr.id
    LEFT JOIN orders o ON wt.order_id = o.id
    WHERE wt.user_id = :user_id
    ORDER BY wt.created_at DESC
    LIMIT 100
";
$transactions_stmt = $db->prepare($transactions_query);
$transactions_stmt->bindParam(':user_id', $user_id);
$transactions_stmt->execute();
$transactions = $transactions_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- اطلاعات کاربر -->
<div class="mb-4">
    <div class="card bg-light">
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <h6 class="mb-1"><?php echo htmlspecialchars($user_data['full_name']); ?></h6>
                    <small class="text-muted">نام کاربری: <?php echo htmlspecialchars($user_data['username']); ?></small>
                </div>
                <div class="col-md-4 text-end">
                    <h5 class="text-success mb-1"><?php echo number_format($user_data['wallet_balance']); ?> ریال</h5>
                    <small class="text-muted">موجودی فعلی</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- تاریخچه تراکنش‌ها -->
<?php if (!empty($transactions)): ?>
    <div class="table-responsive">
        <table class="table table-hover table-sm">
            <thead>
                <tr>
                    <th>تاریخ</th>
                    <th>نوع</th>
                    <th>مبلغ</th>
                    <th>توضیحات</th>
                    <th>منبع</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $running_balance = $user_data['wallet_balance'];
                foreach ($transactions as $transaction): 
                ?>
                    <tr>
                        <td>
                            <small><?php echo date('Y/m/d H:i', strtotime($transaction['created_at'])); ?></small>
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
                        </td>
                        <td>
                            <small><?php echo htmlspecialchars($transaction['description']); ?></small>
                        </td>
                        <td>
                            <?php if ($transaction['rule_name']): ?>
                                <span class="badge bg-info badge-sm">
                                    <i class="fas fa-star me-1"></i>
                                    <?php echo htmlspecialchars($transaction['rule_name']); ?>
                                </span>
                            <?php endif; ?>
                            
                            <?php if ($transaction['order_number']): ?>
                                <br><span class="badge bg-secondary badge-sm">
                                    <i class="fas fa-shopping-cart me-1"></i>
                                    <?php echo htmlspecialchars($transaction['order_number']); ?>
                                </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php
                    // محاسبه موجودی قبلی (برای نمایش روند)
                    if ($transaction['transaction_type'] == 'credit') {
                        $running_balance -= $transaction['amount'];
                    } else {
                        $running_balance += $transaction['amount'];
                    }
                    ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- آمار خلاصه -->
    <?php
    $total_credit = array_sum(array_column(array_filter($transactions, function($t) { 
        return $t['transaction_type'] == 'credit'; 
    }), 'amount'));
    
    $total_debit = array_sum(array_column(array_filter($transactions, function($t) { 
        return $t['transaction_type'] == 'debit'; 
    }), 'amount'));
    
    $credit_count = count(array_filter($transactions, function($t) { 
        return $t['transaction_type'] == 'credit'; 
    }));
    
    $debit_count = count(array_filter($transactions, function($t) { 
        return $t['transaction_type'] == 'debit'; 
    }));
    ?>
    
    <div class="mt-4">
        <div class="card bg-light">
            <div class="card-body">
                <h6 class="card-title">خلاصه آماری (100 تراکنش اخیر)</h6>
                <div class="row text-center">
                    <div class="col-sm-3">
                        <h6 class="text-success"><?php echo number_format($total_credit); ?></h6>
                        <small class="text-muted">کل شارژ (ریال)</small>
                        <br><small class="text-muted"><?php echo $credit_count; ?> تراکنش</small>
                    </div>
                    <div class="col-sm-3">
                        <h6 class="text-warning"><?php echo number_format($total_debit); ?></h6>
                        <small class="text-muted">کل برداشت (ریال)</small>
                        <br><small class="text-muted"><?php echo $debit_count; ?> تراکنش</small>
                    </div>
                    <div class="col-sm-3">
                        <h6 class="text-info"><?php echo number_format($total_credit - $total_debit); ?></h6>
                        <small class="text-muted">خالص (ریال)</small>
                    </div>
                    <div class="col-sm-3">
                        <h6 class="text-primary"><?php echo count($transactions); ?></h6>
                        <small class="text-muted">کل تراکنش‌ها</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (count($transactions) >= 100): ?>
        <div class="alert alert-info mt-3">
            <i class="fas fa-info-circle me-2"></i>
            نمایش 100 تراکنش اخیر. برای مشاهده کامل تاریخچه از گزارش کیف پول‌ها استفاده کنید.
        </div>
    <?php endif; ?>

<?php else: ?>
    <div class="text-center py-4">
        <i class="fas fa-history fa-3x text-muted mb-3"></i>
        <h6 class="text-muted">هیچ تراکنشی یافت نشد</h6>
        <p class="text-muted mb-0">این کاربر هنوز هیچ تراکنش کیف پولی نداشته است.</p>
    </div>
<?php endif; ?>