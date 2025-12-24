<?php
requireLogin();
$currentUser = getCurrentUser($pdo);
$walletBalance = getWalletBalance($pdo, $_SESSION['user_id']);
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'پنل مشتری' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= SITE_URL ?>/assets/css/customer.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2563eb;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
        }
        body {
            font-family: 'Vazirmatn', 'Tahoma', sans-serif;
            background-color: #f8fafc;
        }
        .navbar-custom {
            background: linear-gradient(135deg, var(--primary-color), #1d4ed8);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .wallet-badge {
            background: rgba(255,255,255,0.2);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
        }
        .nav-link-custom {
            color: rgba(255,255,255,0.9) !important;
            transition: all 0.3s;
        }
        .nav-link-custom:hover, .nav-link-custom.active {
            color: #fff !important;
            background: rgba(255,255,255,0.1);
            border-radius: 5px;
        }
        .main-content {
            min-height: calc(100vh - 150px);
            padding: 20px 0;
        }
        .card-custom {
            border: none;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        }
        .btn-primary-custom {
            background: var(--primary-color);
            border: none;
            border-radius: 10px;
            padding: 10px 25px;
        }
        .btn-primary-custom:hover {
            background: #1d4ed8;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container">
            <a class="navbar-brand text-white fw-bold" href="<?= SITE_URL ?>/index.php">
                <i class="bi bi-shop"></i> پنل مشتری
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom <?= $currentPage == 'index' ? 'active' : '' ?>" href="<?= SITE_URL ?>/index.php">
                            <i class="bi bi-house"></i> داشبورد
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom <?= $currentPage == 'new_order' ? 'active' : '' ?>" href="<?= SITE_URL ?>/orders/new_order.php">
                            <i class="bi bi-cart-plus"></i> ثبت سفارش
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom <?= $currentPage == 'my_orders' ? 'active' : '' ?>" href="<?= SITE_URL ?>/orders/my_orders.php">
                            <i class="bi bi-list-check"></i> سفارشات من
                        </a>
                    </li>
                </ul>
                <div class="d-flex align-items-center gap-3">
                    <a href="<?= SITE_URL ?>/wallet.php" class="wallet-badge text-white text-decoration-none" style="cursor: pointer;">
                        <i class="bi bi-wallet2"></i>
                        کیف پول: <?= formatPrice($walletBalance) ?>
                    </a>
                    <div class="dropdown">
                        <button class="btn btn-link text-white text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i>
                            <?= htmlspecialchars($currentUser['full_name']) ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><span class="dropdown-item-text text-muted small"><?= htmlspecialchars($currentUser['customer_type_label'] ?? $currentUser['customer_type']) ?></span></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= SITE_URL ?>/logout.php"><i class="bi bi-box-arrow-right"></i> خروج</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>
    
    <div class="main-content">
        <div class="container">
            <?php if ($flash = getFlash()): ?>
                <div class="alert alert-<?= $flash['type'] == 'success' ? 'success' : ($flash['type'] == 'error' ? 'danger' : 'warning') ?> alert-dismissible fade show">
                    <?= $flash['message'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
