<?php
// admin/orders/index.php
require_once '../../config/config.php';

check_permission('admin');

$order = new Order($db);

// پیغام‌ها
$message = $_SESSION['success_message'] ?? '';
$error = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// فیلترها
$status_filter = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

// دریافت سفارشات
$orders = $order->getAllOrders($per_page, $offset, $status_filter ?: null);
$total_orders = $order->count($status_filter ?: null);
$total_pages = ceil($total_orders / $per_page);

// نقش کاربر فعلی
$user_role = get_user_role();

$page_title = 'مدیریت سفارش‌ها';
include '../../includes/header.php';
?>

<div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="fas fa-shopping-cart me-2"></i>مدیریت سفارش‌ها</h1>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- فیلتر وضعیت -->
            <div class="card mb-4">
                <div class="card-body py-2">
                    <div class="btn-group flex-wrap" role="group">
                        <a href="?" class="btn btn-sm <?= !$status_filter ? 'btn-primary' : 'btn-outline-primary' ?>">همه</a>
                        <a href="?status=pending" class="btn btn-sm <?= $status_filter == 'pending' ? 'btn-warning' : 'btn-outline-warning' ?>">در انتظار (<?= $order->count('pending') ?>)</a>
                        <a href="?status=approved" class="btn btn-sm <?= $status_filter == 'approved' ? 'btn-success' : 'btn-outline-success' ?>">تایید شده (<?= $order->count('approved') ?>)</a>
                        <a href="?status=preparing" class="btn btn-sm <?= $status_filter == 'preparing' ? 'btn-info' : 'btn-outline-info' ?>">آماده‌سازی</a>
                        <a href="?status=ready" class="btn btn-sm <?= $status_filter == 'ready' ? 'btn-secondary' : 'btn-outline-secondary' ?>">آماده ارسال</a>
                        <a href="?status=shipped" class="btn btn-sm <?= $status_filter == 'shipped' ? 'btn-dark' : 'btn-outline-dark' ?>">ارسال شده</a>
                        <a href="?status=delivered" class="btn btn-sm <?= $status_filter == 'delivered' ? 'btn-success' : 'btn-outline-success' ?>">تحویل شده</a>
                        <a href="?status=cancelled" class="btn btn-sm <?= $status_filter == 'cancelled' ? 'btn-danger' : 'btn-outline-danger' ?>">لغو شده</a>
                    </div>
                </div>
            </div>

            <!-- لیست سفارشات -->
            <div class="card">
                <div class="card-body p-0">
                    <?php if (empty($orders)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <p class="text-muted">سفارشی یافت نشد</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>شماره سفارش</th>
                                        <th>مشتری</th>
                                        <th>مبلغ نهایی</th>
                                        <th>وضعیت</th>
                                        <th>تاییدات</th>
                                        <th>تاریخ</th>
                                        <th>عملیات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $o): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($o['order_number']) ?></strong>
                                                <?php if (!empty($o['is_first_order'])): ?>
                                                    <br><span class="badge bg-info">اولین سفارش</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div><?= htmlspecialchars($o['full_name']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($o['mobile']) ?></small>
                                            </td>
                                            <td>
                                                <strong><?= number_format($o['final_amount']) ?></strong>
                                                <small class="text-muted">ریال</small>
                                            </td>
                                            <td>
                                                <?php
                                                $badges = [
                                                    'pending' => 'bg-warning text-dark',
                                                    'approved' => 'bg-success',
                                                    'preparing' => 'bg-info',
                                                    'ready' => 'bg-secondary',
                                                    'shipped' => 'bg-dark',
                                                    'delivered' => 'bg-success',
                                                    'cancelled' => 'bg-danger'
                                                ];
                                                ?>
                                                <span class="badge <?= $badges[$o['status']] ?? 'bg-secondary' ?>">
                                                    <?= Order::translateStatus($o['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex gap-1">
                                                    <i class="fas fa-warehouse <?= ((int)$o['warehouse_approved'] === 1) ? 'text-success' : 'text-muted' ?>" title="انبار"></i>
                                                    <i class="fas fa-chart-line <?= ((int)$o['sales_approved'] === 1) ? 'text-success' : 'text-muted' ?>" title="فروش"></i>
                                                    <i class="fas fa-dollar-sign <?= ((int)$o['financial_approved'] === 1) ? 'text-success' : 'text-muted' ?>" title="مالی"></i>
                                                </div>
                                            </td>
                                            <td>
                                                <small><?= date('Y/m/d H:i', strtotime($o['created_at'])) ?></small>
                                            </td>
                                            <td>
                                                <a href="view.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- صفحه‌بندی -->
                        <?php if ($total_pages > 1): ?>
                            <nav class="p-3">
                                <ul class="pagination justify-content-center mb-0">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?= $page-1 ?><?= $status_filter ? "&status=$status_filter" : '' ?>">قبلی</a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
                                        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                            <a class="page-link" href="?page=<?= $i ?><?= $status_filter ? "&status=$status_filter" : '' ?>"><?= $i ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?= $page+1 ?><?= $status_filter ? "&status=$status_filter" : '' ?>">بعدی</a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

<?php include '../../includes/footer.php'; ?>
