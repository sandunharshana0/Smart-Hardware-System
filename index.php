<?php
include 'includes/db.php';
include 'includes/header.php';

// Get dashboard statistics
if (isLoggedIn()) {
    $user_role = $_SESSION['role'];
    
    if ($user_role == 'admin') {
        // Admin dashboard stats
        $stats = array();
        
        // Total Sales
        $result = $conn->query("SELECT COUNT(*) as total_sales, SUM(total_amount) as total_amount FROM sales");
        $row = $result->fetch_assoc();
        $stats['total_sales'] = $row['total_sales'];
        $stats['total_amount'] = $row['total_amount'] ?? 0;
        
        // Total Products
        $result = $conn->query("SELECT COUNT(*) as total_products FROM products");
        $row = $result->fetch_assoc();
        $stats['total_products'] = $row['total_products'];
        
        // Low Stock Products
        $result = $conn->query("SELECT COUNT(*) as low_stock FROM products WHERE stock_quantity <= reorder_level");
        $row = $result->fetch_assoc();
        $stats['low_stock'] = $row['low_stock'];
        
        // Total Customers
        $result = $conn->query("SELECT COUNT(*) as total_customers FROM customers");
        $row = $result->fetch_assoc();
        $stats['total_customers'] = $row['total_customers'];
    }
}
?>

<div class="row mb-4">
    <div class="col-12">
        <?php if (isLoggedIn()): ?>
            <h1 class="h3 text-dark"><i class="fas fa-chart-line"></i> <?php echo __('dashboard'); ?></h1>
            <p class="text-muted"><?php echo __('welcome'); ?>, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! (<?php echo __($_SESSION['role']); ?>)</p>
        <?php else: ?>
            <h1 class="h3 text-dark"><i class="fas fa-tools"></i> <?php echo __('app_name'); ?></h1>
            <p class="text-muted"><?php echo __('footer_tagline'); ?></p>
        <?php endif; ?>
    </div>
</div>

<?php if (isLoggedIn() && $_SESSION['role'] == 'admin' && isset($stats)): ?>
    <!-- Admin Dashboard Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card shadow-sm border-left-primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2"><?php echo __('total_sales'); ?></h6>
                            <h3 class="mb-0"><?php echo $stats['total_sales']; ?></h3>
                        </div>
                        <i class="fas fa-shopping-cart fa-3x text-primary opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card shadow-sm border-left-success">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2"><?php echo __('revenue'); ?></h6>
                            <h3 class="mb-0">Rs. <?php echo number_format($stats['total_amount'], 2); ?></h3>
                        </div>
                        <i class="fas fa-money-bill-wave fa-3x text-success opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card shadow-sm border-left-warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2"><?php echo __('products'); ?></h6>
                            <h3 class="mb-0"><?php echo $stats['total_products']; ?></h3>
                        </div>
                        <i class="fas fa-box fa-3x text-warning opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card shadow-sm border-left-danger">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2"><?php echo __('low_stock'); ?></h6>
                            <h3 class="mb-0"><?php echo $stats['low_stock']; ?></h3>
                        </div>
                        <i class="fas fa-exclamation-triangle fa-3x text-danger opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card shadow-sm border-left-info">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2"><?php echo __('customers'); ?></h6>
                            <h3 class="mb-0"><?php echo $stats['total_customers']; ?></h3>
                        </div>
                        <i class="fas fa-users fa-3x text-info opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-bolt"></i> <?php echo __('quick_actions'); ?></h5>
                </div>
                <div class="card-body">
                    <a href="<?php echo getBaseURL(); ?>/admin/products.php" class="btn btn-primary me-2 mb-2">
                        <i class="fas fa-plus"></i> <?php echo __('add_product'); ?>
                    </a>
                    <a href="<?php echo getBaseURL(); ?>/admin/suppliers.php" class="btn btn-success me-2 mb-2">
                        <i class="fas fa-truck"></i> <?php echo __('manage_suppliers'); ?>
                    </a>
                    <a href="<?php echo getBaseURL(); ?>/admin/reports.php" class="btn btn-info me-2 mb-2">
                        <i class="fas fa-file-pdf"></i> <?php echo __('view_reports'); ?>
                    </a>
                    <a href="<?php echo getBaseURL(); ?>/admin/users.php" class="btn btn-warning mb-2">
                        <i class="fas fa-users"></i> <?php echo __('manage_users'); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>

<?php elseif (!isLoggedIn()): ?>
    <!-- Public Home Page -->
    <div class="row">
        <div class="col-12">
            <div class="jumbotron bg-light p-5 rounded">
                <h1 class="display-4"><i class="fas fa-tools"></i> <?php echo __('welcome'); ?></h1>
                <p class="lead"><?php echo __('app_name'); ?></p>
                <hr class="my-4">
                <p><?php echo __('online_purchase_msg'); ?></p>
                <a class="btn btn-primary btn-lg" href="login.php" role="button">
                    <i class="fas fa-sign-in-alt"></i> <?php echo __('login_now'); ?>
                </a>
                <a class="btn btn-success btn-lg ms-2" href="register.php" role="button">
                    <i class="fas fa-user-plus"></i> <?php echo __('register'); ?>
                </a>
            </div>
        </div>
    </div>

    <div class="row mt-5">
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-body text-center">
                    <i class="fas fa-box fa-3x text-primary mb-3"></i>
                    <h5 class="card-title"><?php echo __('inventory_management'); ?></h5>
                    <p class="card-text"><?php echo __('inventory_reports_desc'); ?></p>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-body text-center">
                    <i class="fas fa-receipt fa-3x text-success mb-3"></i>
                    <h5 class="card-title"><?php echo __('billing'); ?></h5>
                    <p class="card-text"><?php echo __('billing_system_msg'); ?></p>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-body text-center">
                    <i class="fas fa-file-pdf fa-3x text-danger mb-3"></i>
                    <h5 class="card-title"><?php echo __('reports'); ?></h5>
                    <p class="card-text"><?php echo __('advanced_reports_desc'); ?></p>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
