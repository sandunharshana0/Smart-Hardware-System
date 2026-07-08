<?php
// Include auth and get user info
include_once dirname(__FILE__) . '/auth.php';
include_once dirname(__FILE__) . '/shop.php';
include_once dirname(__FILE__) . '/lang.php';

$user = isLoggedIn() ? getUserInfo() : null;
$baseURL = getBaseURL();
$unreadNotifications = ($user && isset($conn)) ? getUnreadNotificationCount($user['id']) : 0;

// Handle Role-based redirection if accessing root when logged in
if (isLoggedIn() && basename($_SERVER['PHP_SELF']) == 'index.php' && !isset($_GET['noredirect'])) {
    $redirect = "/";
    switch ($_SESSION['role']) {
        case 'admin': $redirect = "/admin/dashboard.php"; break;
        case 'owner': $redirect = "/owner/dashboard.php"; break;
        case 'staff': $redirect = "/staff/dashboard.php"; break;
        case 'customer': $redirect = "/customer/dashboard.php"; break;
        case 'supplier': $redirect = "/supplier/dashboard.php"; break;
    }
    if ($redirect != "/") {
        header("Location: " . $baseURL . $redirect);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('app_name'); ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo $baseURL; ?>/assets/css/style.css">
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="<?php echo $baseURL; ?>/">
                <i class="fas fa-tools"></i> <?php echo __('brand_name'); ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <!-- Language Switcher -->
                    <li class="nav-item dropdown me-2">
                        <a class="nav-link dropdown-toggle btn btn-sm btn-outline-light py-0 px-2" href="#" id="langDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-globe me-1"></i> <?php echo strtoupper(getLang()); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="langDropdown">
                            <?php
                            $current_url = $_SERVER['PHP_SELF'];
                            $query_params = $_GET;

                            $query_params['lang'] = 'en';
                            $en_url = $current_url . '?' . http_build_query($query_params);

                            $query_params['lang'] = 'si';
                            $si_url = $current_url . '?' . http_build_query($query_params);
                            ?>
                            <li><a class="dropdown-item <?php echo getLang() == 'en' ? 'active' : ''; ?>" href="<?php echo $en_url; ?>">English</a></li>
                            <li><a class="dropdown-item <?php echo getLang() == 'si' ? 'active' : ''; ?>" href="<?php echo $si_url; ?>">සිංහල</a></li>
                        </ul>
                    </li>

                    <?php if ($user): ?>
                        <?php if ($user['role'] == 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $baseURL; ?>/admin/dashboard.php">
                                    <i class="fas fa-chart-line"></i> <?php echo __('dashboard'); ?>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $baseURL; ?>/admin/products.php">
                                    <i class="fas fa-box"></i> <?php echo __('products'); ?>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $baseURL; ?>/admin/suppliers.php">
                                    <i class="fas fa-truck"></i> <?php echo __('suppliers'); ?>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $baseURL; ?>/admin/reports.php">
                                    <i class="fas fa-file-pdf"></i> <?php echo __('reports'); ?>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $baseURL; ?>/admin/users.php">
                                    <i class="fas fa-users"></i> <?php echo __('users'); ?>
                                </a>
                            </li>
                        <?php elseif ($user['role'] == 'staff'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $baseURL; ?>/staff/billing.php">
                                    <i class="fas fa-receipt"></i> <?php echo __('billing'); ?>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $baseURL; ?>/staff/inventory.php">
                                    <i class="fas fa-warehouse"></i> <?php echo __('inventory'); ?>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $baseURL; ?>/staff/orders.php">
                                    <i class="fas fa-shopping-cart"></i> <?php echo __('orders'); ?>
                                </a>
                            </li>
                        <?php elseif ($user['role'] == 'owner'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $baseURL; ?>/owner/dashboard.php">
                                    <i class="fas fa-chart-line"></i> <?php echo __('dashboard'); ?>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $baseURL; ?>/staff/orders.php">
                                    <i class="fas fa-shopping-cart"></i> <?php echo __('orders'); ?>
                                </a>
                            </li>
                        <?php elseif ($user['role'] == 'customer'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $baseURL; ?>/customer/dashboard.php?tab=products">
                                    <i class="fas fa-tools"></i> <?php echo __('shop'); ?>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $baseURL; ?>/customer/dashboard.php?tab=orders">
                                    <i class="fas fa-shopping-cart"></i> <?php echo __('orders'); ?>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $baseURL; ?>/customer/dashboard.php?tab=feedback">
                                    <i class="fas fa-star"></i> <?php echo __('feedback'); ?>
                                </a>
                            </li>
                        <?php elseif ($user['role'] == 'supplier'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $baseURL; ?>/supplier/dashboard.php">
                                    <i class="fas fa-chart-line"></i> <?php echo __('dashboard'); ?>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $baseURL; ?>/supplier/orders.php">
                                    <i class="fas fa-shopping-cart"></i> <?php echo __('orders'); ?>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $baseURL; ?>/supplier/dashboard.php?tab=products">
                                    <i class="fas fa-box"></i> <?php echo __('products'); ?>
                                </a>
                            </li>
                        <?php endif; ?>

                        <li class="nav-item">
                            <a class="nav-link position-relative" href="<?php echo $baseURL; ?>/notifications.php">
                                <i class="fas fa-bell"></i> <?php echo __('notifications'); ?>
                                <?php if ($unreadNotifications > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                        <?php echo $unreadNotifications; ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>
                        
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($user['name']); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                                <li><a class="dropdown-item" href="<?php echo $baseURL; ?>/profile.php"><?php echo __('profile'); ?></a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?php echo $baseURL; ?>/logout.php">
                                    <i class="fas fa-sign-out-alt"></i> <?php echo __('logout'); ?>
                                </a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $baseURL; ?>/login.php">
                                <i class="fas fa-sign-in-alt"></i> <?php echo __('login'); ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $baseURL; ?>/register.php">
                                <i class="fas fa-user-plus"></i> <?php echo __('register'); ?>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="py-4">
        <div class="container-fluid">
            <?php if ($unreadNotifications > 0): ?>
                <div class="alert alert-warning alert-dismissible fade show shadow-sm" role="alert">
                    <i class="fas fa-bell me-2"></i> <?php echo __('unread_notif_prefix'); ?> <strong><?php echo $unreadNotifications; ?></strong> <?php echo __('unread_notif_suffix'); ?>
                    <a href="<?php echo $baseURL; ?>/notifications.php" class="alert-link"><?php echo __('view_all'); ?></a>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
