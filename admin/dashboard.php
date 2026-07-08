<?php
include '../includes/db.php';
include '../includes/header.php';

requireRole('admin');
include_once '../includes/shop.php';

$activeTab = $_GET['tab'] ?? 'dashboard';
$selected_shop = isset($_GET['shop_id']) ? (int)$_GET['shop_id'] : 0;
$shop_filter = $selected_shop > 0 ? " WHERE shop_id = $selected_shop " : "";
$shop_filter_and = $selected_shop > 0 ? " AND shop_id = $selected_shop " : "";

// Get dashboard statistics
$stats = array();

// Total Sales
$result = $conn->query("SELECT COUNT(*) as total_sales, SUM(total_amount) as total_amount FROM sales $shop_filter");
$row = $result->fetch_assoc();
$stats['total_sales'] = $row['total_sales'];
$stats['total_amount'] = $row['total_amount'] ?? 0;

// Total Products
$result = $conn->query("SELECT COUNT(*) as total_products FROM products $shop_filter");
$row = $result->fetch_assoc();
$stats['total_products'] = $row['total_products'];

// Low Stock Products
$result = $conn->query("SELECT COUNT(*) as low_stock FROM products " . ($selected_shop > 0 ? " WHERE shop_id = $selected_shop AND stock_quantity <= reorder_level " : " WHERE stock_quantity <= reorder_level "));
$row = $result->fetch_assoc();
$stats['low_stock'] = $row['low_stock'];

// Total Customers
// Customers are global, but we show those related to the shop's sales if filtered
$cust_filter = $selected_shop > 0 ? " WHERE id IN (SELECT DISTINCT customer_id FROM sales WHERE shop_id = $selected_shop)" : "";
$result = $conn->query("SELECT COUNT(*) as total_customers FROM customers $cust_filter");
$row = $result->fetch_assoc();
$stats['total_customers'] = $row['total_customers'];

// Total Suppliers
$sup_filter = $selected_shop > 0 ? " WHERE shop_id = $selected_shop " : "";
$result = $conn->query("SELECT COUNT(*) as total_suppliers FROM suppliers $sup_filter");
$row = $result->fetch_assoc();
$stats['total_suppliers'] = $row['total_suppliers'];

// Monthly Sales
$result = $conn->query("SELECT DATE_FORMAT(sale_date, '%Y-%m') as month, SUM(total_amount) as amount FROM sales $shop_filter GROUP BY DATE_FORMAT(sale_date, '%Y-%m') ORDER BY month DESC LIMIT 12");
$monthly_sales = [];
while ($row = $result->fetch_assoc()) {
    $monthly_sales[] = $row;
}

$all_shops = getActiveShops();
?>

<div class="row mb-3">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../"><i class="fas fa-home"></i> <?php echo __('dashboard'); ?></a></li>
                <li class="breadcrumb-item active"><i class="fas fa-chart-line"></i> Admin <?php echo __('dashboard'); ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <h1 class="h3 text-dark"><i class="fas fa-chart-line"></i> Admin <?php echo __('dashboard'); ?></h1>
    </div>
    <div class="col-md-6">
        <form method="GET" class="d-flex gap-2 justify-content-end">
            <input type="hidden" name="tab" value="<?php echo $activeTab; ?>">
            <label class="form-label align-self-center mb-0"><?php echo __('select_shop'); ?>:</label>
            <select name="shop_id" class="form-select w-auto" onchange="this.form.submit()">
                <option value="0"><?php echo __('global_view'); ?></option>
                <?php foreach ($all_shops as $shop): ?>
                    <option value="<?php echo $shop['id']; ?>" <?php echo $selected_shop == $shop['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($shop['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
</div>

<!-- Tab Navigation -->
<div class="row mb-3">
    <div class="col-12">
        <ul class="nav nav-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'dashboard' ? 'active' : ''; ?>" href="?tab=dashboard" role="tab">
                    <i class="fas fa-chart-line"></i> <?php echo __('dashboard'); ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'shop' ? 'active' : ''; ?>" href="?tab=shop" role="tab">
                    <i class="fas fa-store"></i> <?php echo __('shop_details'); ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'pending' ? 'active' : ''; ?>" href="?tab=pending" role="tab">
                    <i class="fas fa-hourglass-half"></i> <?php echo __('pending_approval'); ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'users' ? 'active' : ''; ?>" href="?tab=users" role="tab">
                    <i class="fas fa-users"></i> <?php echo __('users'); ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'sales' ? 'active' : ''; ?>" href="?tab=sales" role="tab">
                    <i class="fas fa-receipt"></i> <?php echo __('sales_bills'); ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'reports' ? 'active' : ''; ?>" href="?tab=reports" role="tab">
                    <i class="fas fa-file-pdf"></i> <?php echo __('reports'); ?>
                </a>
            </li>
        </ul>
    </div>
</div>

<?php if ($activeTab == 'dashboard'): ?>

<!-- Dashboard Cards -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card shadow-sm border-0 border-left-primary">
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
        <div class="card shadow-sm border-0 border-left-success">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2"><?php echo __('revenue'); ?></h6>
                        <h3 class="mb-0">Rs. <?php echo number_format($stats['total_amount'], 0); ?></h3>
                    </div>
                    <i class="fas fa-money-bill-wave fa-3x text-success opacity-50"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-3">
        <div class="card shadow-sm border-0 border-left-warning">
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
        <div class="card shadow-sm border-0 border-left-danger">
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
        <div class="card shadow-sm border-0 border-left-info">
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

    <div class="col-md-3 mb-3">
        <div class="card shadow-sm border-0 border-left-secondary">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2"><?php echo __('suppliers'); ?></h6>
                        <h3 class="mb-0"><?php echo $stats['total_suppliers']; ?></h3>
                    </div>
                    <i class="fas fa-truck fa-3x text-secondary opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Management Links -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-tools"></i> <?php echo __('quick_management_links'); ?></h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <a href="<?php echo getBaseURL(); ?>/admin/products.php" class="btn btn-outline-primary w-100 h-100 p-4">
                            <div class="text-center">
                                <i class="fas fa-box fa-2x mb-2"></i>
                                <h6><?php echo __('manage_products'); ?></h6>
                                <small><?php echo __('add_edit_delete'); ?> <?php echo __('products'); ?></small>
                            </div>
                        </a>
                    </div>

                    <div class="col-md-3 mb-3">
                        <a href="<?php echo getBaseURL(); ?>/admin/suppliers.php" class="btn btn-outline-success w-100 h-100 p-4">
                            <div class="text-center">
                                <i class="fas fa-truck fa-2x mb-2"></i>
                                <h6><?php echo __('manage_suppliers'); ?></h6>
                                <small><?php echo __('add_edit_delete'); ?> <?php echo __('suppliers'); ?></small>
                            </div>
                        </a>
                    </div>

                    <div class="col-md-3 mb-3">
                        <a href="<?php echo getBaseURL(); ?>/admin/reports.php" class="btn btn-outline-info w-100 h-100 p-4">
                            <div class="text-center">
                                <i class="fas fa-file-pdf fa-2x mb-2"></i>
                                <h6><?php echo __('view_reports'); ?></h6>
                                <small><?php echo __('sales_inventory'); ?> <?php echo __('reports'); ?></small>
                            </div>
                        </a>
                    </div>

                    <div class="col-md-3 mb-3">
                        <a href="<?php echo getBaseURL(); ?>/admin/users.php" class="btn btn-outline-warning w-100 h-100 p-4">
                            <div class="text-center">
                                <i class="fas fa-users fa-2x mb-2"></i>
                                <h6><?php echo __('manage_users'); ?></h6>
                                <small><?php echo __('manage_staff_accounts'); ?></small>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php if ($activeTab == 'shop'): ?>
<!-- Shop Details Tab -->
<div class="row">
    <?php
    $shops = $conn->query("SELECT s.*, 
        (SELECT COUNT(*) FROM products WHERE shop_id = s.id) as product_count,
        (SELECT SUM(total_amount) FROM sales WHERE shop_id = s.id) as total_sales,
        (SELECT COUNT(*) FROM users WHERE shop_id = s.id AND role = 'staff') as staff_count
        FROM shops s");
    while ($shop = $shops->fetch_assoc()): ?>
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm border-0 border-top border-primary border-4 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="mb-0 text-primary"><?php echo htmlspecialchars($shop['name']); ?></h4>
                        <span class="badge bg-<?php echo $shop['status'] == 'active' ? 'success' : 'danger'; ?>">
                            <?php echo ucfirst($shop['status'] ?? 'active'); ?>
                        </span>
                    </div>
                    <p class="text-muted"><i class="fas fa-map-marker-alt me-2"></i><?php echo htmlspecialchars($shop['address']); ?></p>
                    <div class="row text-center mt-4">
                        <div class="col-4 border-end">
                            <h5 class="mb-0"><?php echo $shop['product_count']; ?></h5>
                            <small class="text-muted"><?php echo __('products'); ?></small>
                        </div>
                        <div class="col-4 border-end">
                            <h5 class="mb-0"><?php echo $shop['staff_count']; ?></h5>
                            <small class="text-muted"><?php echo __('staff'); ?></small>
                        </div>
                        <div class="col-4">
                            <h5 class="mb-0"><?php echo __('rs'); ?> <?php echo number_format($shop['total_sales'] ?? 0, 0); ?></h5>
                            <small class="text-muted"><?php echo __('revenue'); ?></small>
                        </div>
                    </div>
                    <div class="mt-4 d-grid gap-2">
                        <a href="reports.php?shop_id=<?php echo $shop['id']; ?>" class="btn btn-outline-primary btn-sm"><?php echo __('view_shop_reports'); ?></a>
                        <a href="products.php?shop_id=<?php echo $shop['id']; ?>" class="btn btn-outline-info btn-sm"><?php echo __('manage_shop_products'); ?></a>
                        <a href="users.php?shop_id=<?php echo $shop['id']; ?>" class="btn btn-outline-warning btn-sm"><?php echo __('manage_shop_users'); ?></a>
                    </div>
                </div>
            </div>
        </div>
    <?php endwhile; ?>
</div>

<?php elseif ($activeTab == 'pending'): ?>
<!-- Pending Approval Tab -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="fas fa-hourglass-half"></i> <?php echo __('pending_shop_assignment'); ?></h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th><?php echo __('name'); ?></th>
                                <th><?php echo __('email'); ?></th>
                                <th><?php echo __('user_type'); ?></th>
                                <th><?php echo __('actions'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $pending = $conn->query("SELECT * FROM users WHERE shop_id IS NULL AND role IN ('owner', 'staff')");
                            if ($pending && $pending->num_rows > 0):
                                while ($p = $pending->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($p['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($p['email']); ?></td>
                                        <td><span class="badge bg-info"><?php echo __($p['role']); ?></span></td>
                                        <td>
                                            <a href="users.php?assign=<?php echo $p['id']; ?>" class="btn btn-sm btn-primary"><?php echo __('assign_shop'); ?></a>
                                        </td>
                                    </tr>
                                <?php endwhile;
                            else: ?>
                                <tr><td colspan="4" class="text-center py-4 text-muted"><?php echo __('no_pending_assignments'); ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php elseif ($activeTab == 'users'): ?>
<!-- Manage Users Tab -->
<div class="row">
    <div class="col-12 text-center py-5">
        <div class="card shadow-sm p-5 border-0">
            <i class="fas fa-users fa-3x text-muted mb-3 opacity-25"></i>
            <h5><?php echo __('user_mgmt_module'); ?></h5>
            <div class="mt-3">
                <a href="users.php" class="btn btn-primary"><?php echo __('go_to_user_mgmt'); ?></a>
            </div>
        </div>
    </div>
</div>

<?php elseif ($activeTab == 'sales'): ?>
<!-- Sales & Bills Tab -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><?php echo __('recent_transactions'); ?> <?php echo $selected_shop > 0 ? __('for') . ' ' . htmlspecialchars(getShopName($selected_shop)) : '(' . __('Global') . ')'; ?></h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th><?php echo __('date'); ?></th>
                                <th><?php echo __('invoice'); ?></th>
                                <th><?php echo __('shop'); ?></th>
                                <th><?php echo __('customer'); ?></th>
                                <th><?php echo __('amount'); ?></th>
                                <th><?php echo __('status'); ?></th>
                                <th><?php echo __('action'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $conn->prepare("SELECT s.*, sh.name as shop_name, c.name as customer_name FROM sales s LEFT JOIN shops sh ON s.shop_id = sh.id LEFT JOIN customers c ON s.customer_id = c.id $shop_filter ORDER BY s.sale_date DESC LIMIT 50");
                            $stmt->execute();
                            $res = $stmt->get_result();
                            while ($sale = $res->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($sale['sale_date'])); ?></td>
                                    <td>#<?php echo htmlspecialchars($sale['invoice_no'] ?? $sale['id']); ?></td>
                                    <td><?php echo htmlspecialchars($sale['shop_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($sale['customer_name'] ?? 'Guest'); ?></td>
                                    <td>Rs. <?php echo number_format($sale['total_amount'], 2); ?></td>
                                    <td><span class="badge bg-<?php echo $sale['payment_status'] == 'paid' ? 'success' : 'warning'; ?>"><?php echo ucfirst($sale['payment_status']); ?></span></td>
                                    <td>
                                        <a href="../staff/billing.php?print=<?php echo $sale['id']; ?>&shop_id=<?php echo $sale['shop_id']; ?>" target="_blank" class="btn btn-sm btn-outline-dark"><i class="fas fa-print"></i> Bill</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php elseif ($activeTab == 'reports'): ?>
<!-- Reports Tab -->
<div class="row">
    <div class="col-12 text-center py-5">
        <div class="card shadow-sm p-5 border-0">
            <i class="fas fa-file-pdf fa-3x text-muted mb-3 opacity-25"></i>
            <h5><?php echo __('advanced_reports'); ?></h5>
            <p class="text-muted"><?php echo __('advanced_reports_desc'); ?></p>
            <div class="mt-3">
                <a href="reports.php" class="btn btn-primary"><?php echo __('open_reports_module'); ?></a>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php include '../includes/footer.php'; ?>
