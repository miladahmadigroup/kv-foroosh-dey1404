<?php require_once 'functions-for-pagebuilder.php'; ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generated Page</title>
    <?php if (true) : ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <?php endif; ?>
    <link rel="stylesheet" href="<?php echo constant("SITE_URL"); ?>includes/pagebuilder.css">
</head>
<body class="d-flex flex-column">
<header class="flex-shrink-0">
    <nav id="header-main" class="navbar navbar-expand-md px-3 py-2" style="background-color: #FFFFFF; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05); border-radius: 0px;">
      <div class="container-fluid">
        <a class="navbar-brand" href="index.php" style="color: #0056b3; font-weight: bold;">لوگو</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#header-main-collapse" aria-controls="header-main-collapse" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="header-main-collapse">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0"></ul>
            <div class="d-flex align-items-center header-widgets-container">
                
      <div class="d-flex align-items-center gap-3">
        <div class="header-widget d-flex align-items-center gap-1"><i class="bi bi-calendar3"></i><span id="date-widget"><?php echo date("Y-m-d"); ?></span></div>
        <div class="header-widget d-flex align-items-center gap-1"><i class="bi bi-clock"></i><span id="clock-widget"></span></div>
        
        <!-- نام کاربر و خروج -->
        <div class="header-widget d-flex align-items-center gap-2">
            <i class="bi bi-person-circle"></i>
            <span><?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'کاربر'); ?></span>
        </div>
        <a href="<?php echo SITE_URL; ?>logout.php" class="btn btn-outline-danger btn-sm d-flex align-items-center gap-1">
            <i class="bi bi-box-arrow-right"></i>
            <span>خروج</span>
        </a>
      </div>
            </div>
        </div>
      </div>
    </nav>
</header>
<?php $sidebar_collapsed = false; ?>
<div class="page-layout-wrapper d-flex align-items-stretch flex-grow-1 ">

    <aside class="page-sidebar d-flex flex-column flex-shrink-0 <?php echo isset($sidebar_collapsed) && $sidebar_collapsed ? 'collapsed' : ''; ?>">
        <div class="sidebar-content-wrapper flex-grow-1" dir="ltr">
            <div dir="rtl" class="w-100">
                <div id="sidebar-accordion"><ul class="nav flex-column sidebar-menu"><li class="nav-item sidebar-item-id-side-1763873114887">
            <a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active_parent('#', array('<?php echo SITE_URL; ?>admin/users/','<?php echo SITE_URL; ?>admin/users/add.php')); ?>" href="#sidebar-submenu-side-1763873114887" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebar-submenu-side-1763873114887">
                <span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-person me-2 sidebar-icon"></i><span class="sidebar-text">مدیریت کاربران</span></span>
                <i class="bi bi-chevron-down toggle-arrow"></i>
            </a>
            <div class="collapse" id="sidebar-submenu-side-1763873114887" data-bs-parent="#sidebar-accordion"><ul class="nav flex-column ps-3"><li class="nav-item sidebar-item-id-side-1763873136455"><a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active('<?php echo SITE_URL; ?>admin/users/'); ?>" href="<?php echo SITE_URL; ?>admin/users/"><span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-app me-2 sidebar-icon"></i><span class="sidebar-text">لیست کاربران</span></span></a></li>
<li class="nav-item sidebar-item-id-side-1763873203983"><a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active('<?php echo SITE_URL; ?>admin/users/add.php'); ?>" href="<?php echo SITE_URL; ?>admin/users/add.php"><span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-app me-2 sidebar-icon"></i><span class="sidebar-text">افزودن کاربر</span></span></a></li></ul></div>
        </li>
<li class="nav-item sidebar-item-id-side-1763873223535">
            <a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active_parent('#', array('<?php echo SITE_URL; ?>admin/products/','<?php echo SITE_URL; ?>admin/products/add.php','<?php echo SITE_URL; ?>admin/categories/','#')); ?>" href="#sidebar-submenu-side-1763873223535" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebar-submenu-side-1763873223535">
                <span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-basket3 me-2 sidebar-icon"></i><span class="sidebar-text">محصولات و دسته‌بندی</span></span>
                <i class="bi bi-chevron-down toggle-arrow"></i>
            </a>
            <div class="collapse" id="sidebar-submenu-side-1763873223535" data-bs-parent="#sidebar-accordion"><ul class="nav flex-column ps-3"><li class="nav-item sidebar-item-id-side-1763873237823"><a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active('<?php echo SITE_URL; ?>admin/products/'); ?>" href="<?php echo SITE_URL; ?>admin/products/"><span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-app me-2 sidebar-icon"></i><span class="sidebar-text">لیست محصولات</span></span></a></li>
<li class="nav-item sidebar-item-id-side-1763873260655"><a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active('<?php echo SITE_URL; ?>admin/products/add.php'); ?>" href="<?php echo SITE_URL; ?>admin/products/add.php"><span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-app me-2 sidebar-icon"></i><span class="sidebar-text">افزودن محصول</span></span></a></li>
<li class="nav-item sidebar-item-id-side-1763873286055"><a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active('<?php echo SITE_URL; ?>admin/categories/'); ?>" href="<?php echo SITE_URL; ?>admin/categories/"><span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-app me-2 sidebar-icon"></i><span class="sidebar-text">دسته‌بندی‌ها</span></span></a></li>
<li class="nav-item sidebar-item-id-side-1763873308703"><a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active('#'); ?>" href="<?php echo SITE_URL; ?>admin/categories/add.php"><span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-app me-2 sidebar-icon"></i><span class="sidebar-text">افزودن دسته‌بندی</span></span></a></li></ul></div>
        </li>
<li class="nav-item sidebar-item-id-side-1763873319167">
            <a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active_parent('#', array('<?php echo SITE_URL; ?>admin/orders/','<?php echo SITE_URL; ?>admin/orders/?status=pending','<?php echo SITE_URL; ?>admin/orders/?status=approved')); ?>" href="#sidebar-submenu-side-1763873319167" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebar-submenu-side-1763873319167">
                <span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-list-check me-2 sidebar-icon"></i><span class="sidebar-text">مدیریت سفارشات</span></span>
                <i class="bi bi-chevron-down toggle-arrow"></i>
            </a>
            <div class="collapse" id="sidebar-submenu-side-1763873319167" data-bs-parent="#sidebar-accordion"><ul class="nav flex-column ps-3"><li class="nav-item sidebar-item-id-side-1763873331687"><a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active('<?php echo SITE_URL; ?>admin/orders/'); ?>" href="<?php echo SITE_URL; ?>admin/orders/"><span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-app me-2 sidebar-icon"></i><span class="sidebar-text">لیست سفارشات</span></span></a></li>
<li class="nav-item sidebar-item-id-side-1763876589745"><a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active('<?php echo SITE_URL; ?>admin/orders/?status=pending'); ?>" href="<?php echo SITE_URL; ?>admin/orders/?status=pending"><span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-app me-2 sidebar-icon"></i><span class="sidebar-text">در انتظار تایید</span></span></a></li>
<li class="nav-item sidebar-item-id-side-1763876623969"><a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active('<?php echo SITE_URL; ?>admin/orders/?status=approved'); ?>" href="<?php echo SITE_URL; ?>admin/orders/?status=approved"><span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-app me-2 sidebar-icon"></i><span class="sidebar-text">تایید شده</span></span></a></li></ul></div>
        </li>
<li class="nav-item sidebar-item-id-side-1763873509039">
            <a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active_parent('#', array('<?php echo SITE_URL; ?>admin/order_rules/','<?php echo SITE_URL; ?>admin/wallet_rules/')); ?>" href="#sidebar-submenu-side-1763873509039" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebar-submenu-side-1763873509039">
                <span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-pen me-2 sidebar-icon"></i><span class="sidebar-text">قوانین و تنظیمات</span></span>
                <i class="bi bi-chevron-down toggle-arrow"></i>
            </a>
            <div class="collapse" id="sidebar-submenu-side-1763873509039" data-bs-parent="#sidebar-accordion"><ul class="nav flex-column ps-3"><li class="nav-item sidebar-item-id-side-1763873526359"><a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active('<?php echo SITE_URL; ?>admin/order_rules/'); ?>" href="<?php echo SITE_URL; ?>admin/order_rules/"><span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-app me-2 sidebar-icon"></i><span class="sidebar-text">قوانین سفارش</span></span></a></li>
<li class="nav-item sidebar-item-id-side-1763873541215"><a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active('<?php echo SITE_URL; ?>admin/wallet_rules/'); ?>" href="<?php echo SITE_URL; ?>admin/wallet_rules/"><span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-app me-2 sidebar-icon"></i><span class="sidebar-text">قوانین کیف پول</span></span></a></li></ul></div>
        </li>
<li class="nav-item sidebar-item-id-side-1763874298308">
            <a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active_parent('#', array('<?php echo SITE_URL; ?>admin/reports/orders.php','<?php echo SITE_URL; ?>admin/reports/wallets.php')); ?>" href="#sidebar-submenu-side-1763874298308" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebar-submenu-side-1763874298308">
                <span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-book me-2 sidebar-icon"></i><span class="sidebar-text">گزارش‌گیری</span></span>
                <i class="bi bi-chevron-down toggle-arrow"></i>
            </a>
            <div class="collapse" id="sidebar-submenu-side-1763874298308" data-bs-parent="#sidebar-accordion"><ul class="nav flex-column ps-3"><li class="nav-item sidebar-item-id-side-1763874305147"><a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active('<?php echo SITE_URL; ?>admin/reports/orders.php'); ?>" href="<?php echo SITE_URL; ?>admin/reports/orders.php"><span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-app me-2 sidebar-icon"></i><span class="sidebar-text">گزارش سفارشات</span></span></a></li>
<li class="nav-item sidebar-item-id-side-1763874336374"><a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active('<?php echo SITE_URL; ?>admin/reports/wallets.php'); ?>" href="<?php echo SITE_URL; ?>admin/reports/wallets.php"><span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-app me-2 sidebar-icon"></i><span class="sidebar-text">گزارش کیف پول‌ها</span></span></a></li></ul></div>
        </li>
<li class="nav-item sidebar-item-id-side-1763874351211">
            <a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active_parent('#', array('<?php echo SITE_URL; ?>admin/settings/')); ?>" href="#sidebar-submenu-side-1763874351211" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebar-submenu-side-1763874351211">
                <span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-gear me-2 sidebar-icon"></i><span class="sidebar-text">تنظیمات سیستم</span></span>
                <i class="bi bi-chevron-down toggle-arrow"></i>
            </a>
            <div class="collapse" id="sidebar-submenu-side-1763874351211" data-bs-parent="#sidebar-accordion"><ul class="nav flex-column ps-3"><li class="nav-item sidebar-item-id-side-1763874357683"><a class="nav-link d-flex justify-content-between align-items-center <?php echo is_active('<?php echo SITE_URL; ?>admin/settings/'); ?>" href="<?php echo SITE_URL; ?>admin/settings/"><span class="d-flex align-items-center sidebar-link-text"><i class="bi bi-app me-2 sidebar-icon"></i><span class="sidebar-text">تنظیمات عمومی</span></span></a></li></ul></div>
        </li></ul></div>
            </div>
        </div>
        <div class="sidebar-footer"><button id="sidebar-toggler" class="sidebar-toggler-btn"><i class="bi bi-chevron-double-left"></i><span class="sidebar-text">بستن منو</span></button></div>
    </aside>
<div class="page-main-container d-flex flex-column flex-grow-1" dir="ltr">
<div dir="rtl" class="d-flex flex-column flex-grow-1 w-100">
<main class="page-main-content flex-grow-1 p-4">
