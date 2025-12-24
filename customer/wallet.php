<?php
// customer/wallet.php
require_once 'includes/config.php';

// بررسی لاگین
if (!isLoggedIn()) {
    redirect('login.php');
}

$userId = $_SESSION['user_id'];

// گرفتن اطلاعات کاربر
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// گرفتن تراکنش‌های کیف پول
$stmt = $pdo->prepare("
    SELECT wt.*, 
           o.order_number,
           wr.name as rule_name
    FROM wallet_transactions wt
    LEFT JOIN orders o ON wt.order_id = o.id
    LEFT JOIN wallet_rules wr ON wt.rule_id = wr.id
    WHERE wt.user_id = ?
    ORDER BY wt.created_at DESC
");
$stmt->execute([$userId]);
$transactions = $stmt->fetchAll();

// محاسبه آمار
$totalCredit = 0;
$totalDebit = 0;
foreach ($transactions as $t) {
    if ($t['transaction_type'] == 'credit') {
        $totalCredit += $t['amount'];
    } else {
        $totalDebit += $t['amount'];
    }
}

// گرفتن آخرین پاداش دریافتی (برای نمایش ویژه)
$stmt = $pdo->prepare("
    SELECT wt.*, wr.name as rule_name, wr.min_orders, wr.min_amount, wr.days_period
    FROM wallet_transactions wt
    LEFT JOIN wallet_rules wr ON wt.rule_id = wr.id
    WHERE wt.user_id = ? AND wt.transaction_type = 'credit' AND wt.rule_id IS NOT NULL
    ORDER BY wt.created_at DESC
    LIMIT 1
");
$stmt->execute([$userId]);
$lastReward = $stmt->fetch();

// گرفتن سفارشاتی که باعث پاداش شدن
$rewardOrders = [];
if ($lastReward) {
    $stmt = $pdo->prepare("
        SELECT order_number, final_amount, created_at 
        FROM orders 
        WHERE user_id = ? 
        AND status = 'approved' 
        AND wallet_rule_applied = 1
        AND created_at <= ?
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$userId, $lastReward['created_at']]);
    $rewardOrders = $stmt->fetchAll();
}

$page_title = 'کیف پول';
require_once 'includes/header.php';
?>

<div class="container py-4">
    
    <!-- هدر صفحه -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">
            <i class="bi bi-wallet2 text-primary me-2"></i>
            کیف پول من
        </h4>
        <a href="index.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-right me-1"></i>
            بازگشت
        </a>
    </div>

    <!-- کارت موجودی -->
    <div class="row mb-4">
        <div class="col-lg-4 col-md-6 mb-3">
            <div class="card text-white h-100" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="card-body text-center py-4">
                    <i class="bi bi-wallet2 display-4 mb-3"></i>
                    <h6 class="text-white-50 mb-2">موجودی فعلی</h6>
                    <h2 class="mb-0"><?= number_format($user['wallet_balance']) ?></h2>
                    <small class="text-white-50">ریال</small>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6 mb-3">
            <div class="card bg-success text-white h-100">
                <div class="card-body text-center py-4">
                    <i class="bi bi-arrow-down-circle display-4 mb-3"></i>
                    <h6 class="text-white-50 mb-2">مجموع دریافتی</h6>
                    <h2 class="mb-0"><?= number_format($totalCredit) ?></h2>
                    <small class="text-white-50">ریال</small>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6 mb-3">
            <div class="card bg-danger text-white h-100">
                <div class="card-body text-center py-4">
                    <i class="bi bi-arrow-up-circle display-4 mb-3"></i>
                    <h6 class="text-white-50 mb-2">مجموع مصرفی</h6>
                    <h2 class="mb-0"><?= number_format($totalDebit) ?></h2>
                    <small class="text-white-50">ریال</small>
                </div>
            </div>
        </div>
    </div>

    <?php if ($lastReward): ?>
    <!-- نمایش آخرین پاداش -->
    <div class="card border-success mb-4">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0">
                <i class="bi bi-gift me-2"></i>
                🎉 تبریک! آخرین پاداش شما
            </h5>
        </div>
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="alert alert-success bg-success bg-opacity-10 border-success mb-3">
                        <h5 class="alert-heading">
                            <i class="bi bi-check-circle-fill me-2"></i>
                            <?= htmlspecialchars($lastReward['rule_name'] ?? 'پاداش خرید') ?>
                        </h5>
                        <p class="mb-2">
                            به خاطر خریدهای موفق شما، مبلغ 
                            <strong class="text-success"><?= number_format($lastReward['amount']) ?> ریال</strong>
                            به کیف پول شما اضافه شد!
                        </p>
                        <hr>
                        <p class="mb-0 small text-muted">
                            <i class="bi bi-calendar me-1"></i>
                            تاریخ: <?= date('Y/m/d - H:i', strtotime($lastReward['created_at'])) ?>
                        </p>
                    </div>
                    
                    <?php if ($lastReward['min_orders'] || $lastReward['min_amount']): ?>
                    <div class="small text-muted">
                        <strong>شرایط این پاداش:</strong>
                        <?php if ($lastReward['min_orders']): ?>
                            حداقل <?= $lastReward['min_orders'] ?> سفارش
                        <?php endif; ?>
                        <?php if ($lastReward['min_amount']): ?>
                            با مجموع حداقل <?= number_format($lastReward['min_amount']) ?> ریال
                        <?php endif; ?>
                        <?php if ($lastReward['days_period']): ?>
                            در <?= $lastReward['days_period'] ?> روز
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-4 text-center">
                    <div class="display-1 text-success">
                        <i class="bi bi-trophy"></i>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($rewardOrders)): ?>
            <hr>
            <h6 class="mb-3"><i class="bi bi-receipt me-2"></i>فاکتورهای مرتبط با این پاداش:</h6>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>شماره فاکتور</th>
                            <th>مبلغ</th>
                            <th>تاریخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rewardOrders as $ro): ?>
                        <tr>
                            <td><strong>#<?= htmlspecialchars($ro['order_number']) ?></strong></td>
                            <td><?= number_format($ro['final_amount']) ?> ریال</td>
                            <td><?= date('Y/m/d', strtotime($ro['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- تاریخچه تراکنش‌ها -->
    <div class="card">
        <div class="card-header bg-light">
            <h5 class="mb-0">
                <i class="bi bi-clock-history me-2"></i>
                تاریخچه تراکنش‌ها
            </h5>
        </div>
        <div class="card-body p-0">
            <?php if (empty($transactions)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-inbox display-1"></i>
                    <p class="mt-3">هنوز تراکنشی ثبت نشده است</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;"></th>
                                <th>شرح</th>
                                <th>فاکتور</th>
                                <th class="text-end">مبلغ</th>
                                <th>تاریخ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td class="text-center">
                                    <?php if ($t['transaction_type'] == 'credit'): ?>
                                        <span class="badge bg-success rounded-pill">
                                            <i class="bi bi-arrow-down"></i>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-danger rounded-pill">
                                            <i class="bi bi-arrow-up"></i>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($t['transaction_type'] == 'credit'): ?>
                                        <?php if ($t['rule_name']): ?>
                                            <strong class="text-success">
                                                <i class="bi bi-gift me-1"></i>
                                                <?= htmlspecialchars($t['rule_name']) ?>
                                            </strong>
                                            <br>
                                            <small class="text-muted"><?= htmlspecialchars($t['description']) ?></small>
                                        <?php else: ?>
                                            <span class="text-success"><?= htmlspecialchars($t['description']) ?></span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-danger">
                                            <i class="bi bi-cart me-1"></i>
                                            <?= htmlspecialchars($t['description']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($t['order_number']): ?>
                                        <a href="orders/view_order.php?id=<?= $t['order_id'] ?>" class="text-decoration-none">
                                            #<?= htmlspecialchars($t['order_number']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($t['transaction_type'] == 'credit'): ?>
                                        <strong class="text-success">+<?= number_format($t['amount']) ?></strong>
                                    <?php else: ?>
                                        <strong class="text-danger">-<?= number_format($t['amount']) ?></strong>
                                    <?php endif; ?>
                                    <small class="text-muted">ریال</small>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?= date('Y/m/d', strtotime($t['created_at'])) ?>
                                        <br>
                                        <?= date('H:i', strtotime($t['created_at'])) ?>
                                    </small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- راهنمای کیف پول -->
    <div class="card mt-4 border-info">
        <div class="card-header bg-info text-white">
            <h6 class="mb-0">
                <i class="bi bi-info-circle me-2"></i>
                راهنمای کیف پول
            </h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h6><i class="bi bi-plus-circle text-success me-2"></i>چگونه کیف پول شارژ می‌شود؟</h6>
                    <ul class="small text-muted">
                        <li>با ثبت سفارشات متعدد در بازه زمانی مشخص</li>
                        <li>رسیدن به حداقل مبلغ خرید تعیین شده</li>
                        <li>تایید کامل سفارشات توسط مدیران</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6><i class="bi bi-dash-circle text-danger me-2"></i>چگونه از کیف پول استفاده کنم؟</h6>
                    <ul class="small text-muted">
                        <li>هنگام ثبت سفارش جدید، موجودی کیف پول نمایش داده می‌شود</li>
                        <li>می‌توانید از موجودی برای کاهش مبلغ پرداختی استفاده کنید</li>
                        <li>استفاده از کیف پول اختیاری است</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
