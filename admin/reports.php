<?php
include '../includes/db.php';
include '../includes/header.php';
include_once '../includes/shop.php';

requireRole(['admin', 'owner', 'staff']);

// If owner or staff, force their shop_id
$userShopId = getCurrentUserShopId();
$no_shop_scope = false;
if ($_SESSION['role'] !== 'admin') {
    $selected_shop = (int)($userShopId ?? 0);
    $no_shop_scope = $selected_shop <= 0;
} else {
    $selected_shop = isset($_GET['shop_id']) ? (int)$_GET['shop_id'] : 0;
}

$sales_where = $no_shop_scope ? " WHERE 1 = 0 " : ($selected_shop > 0 ? " WHERE shop_id = $selected_shop " : " ");
$products_where = $no_shop_scope ? " WHERE 1 = 0 " : ($selected_shop > 0 ? " WHERE shop_id = $selected_shop " : " ");
$low_stock_where = $no_shop_scope
    ? " WHERE 1 = 0 "
    : ($selected_shop > 0 ? " WHERE shop_id = $selected_shop AND stock_quantity <= reorder_level " : " WHERE stock_quantity <= reorder_level ");
$customer_where = $no_shop_scope ? " WHERE 1 = 0 " : ($selected_shop > 0 ? " WHERE s.shop_id = $selected_shop " : "");
$category_where = $no_shop_scope ? " WHERE 1 = 0 " : ($selected_shop > 0 ? " WHERE p.shop_id = $selected_shop " : "");

// 1. Sales Report Data
$monthly_query = "SELECT DATE_FORMAT(sale_date, '%Y-%m') as month, COUNT(*) as count, SUM(total_amount) as amount FROM sales $sales_where GROUP BY DATE_FORMAT(sale_date, '%Y-%m') ORDER BY month DESC";
$result = $conn->query($monthly_query);
$monthly_sales = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

// 2. Inventory Report Data
$low_stock_query = "SELECT product_name, stock_quantity, reorder_level, selling_price FROM products $low_stock_where ORDER BY stock_quantity ASC";
$result = $conn->query($low_stock_query);
$low_stock = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

$inventory_query = "SELECT SUM(stock_quantity) as total_stock, SUM(stock_quantity * buying_price) as total_value FROM products $products_where";
$inventory_result = $conn->query($inventory_query)->fetch_assoc();

// 3. Customer Report Data
$customer_query = "SELECT c.name, COUNT(s.id) as total_orders, SUM(s.total_amount) as total_spent, MAX(s.sale_date) as last_order FROM customers c JOIN sales s ON c.id = s.customer_id $customer_where GROUP BY c.id ORDER BY total_spent DESC LIMIT 10";
$top_customers = $conn->query($customer_query)->fetch_all(MYSQLI_ASSOC);

// Report Type 3 Data (Comprehensive)
$category_query = "SELECT c.category_name, COUNT(si.id) as total_items, SUM(si.quantity) as qty FROM sale_items si JOIN products p ON si.product_id = p.id JOIN categories c ON p.category_id = c.id $category_where GROUP BY c.id ORDER BY qty DESC";
$result = $conn->query($category_query);
$category_sales = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

$all_shops = getActiveShops();
$active_tab = $_GET['tab'] ?? 'sales';
?>

<div class="row mb-3">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../"><i class="fas fa-home"></i> <?php echo __('dashboard'); ?></a></li>
                <li class="breadcrumb-item active"><i class="fas fa-file-pdf"></i> <?php echo __('reports'); ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <h1 class="h3 text-dark"><i class="fas fa-file-pdf"></i> <?php echo __('reports'); ?></h1>
    </div>
    <div class="col-md-6 text-end">
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <form method="GET" class="d-inline-block">
                <div class="input-group">
                    <label class="input-group-text" for="shop_id"><?php echo __('view_shop'); ?>:</label>
                    <select name="shop_id" id="shop_id" class="form-select" onchange="this.form.submit()">
                        <option value="0"><?php echo __('all_shops'); ?></option>
                        <?php foreach ($all_shops as $shop): ?>
                            <option value="<?php echo $shop['id']; ?>" <?php echo $selected_shop == $shop['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($shop['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        <?php else: ?>
            <span class="badge bg-info p-2"><?php echo __('shop'); ?>: <?php echo $no_shop_scope ? __('no_assigned_shop') : htmlspecialchars(getShopName($selected_shop)); ?></span>
        <?php endif; ?>
    </div>
</div>

<!-- Tabs for Report Types -->
<ul class="nav nav-pills mb-4 no-print" id="reportTabs" role="tablist">
    <li class="nav-item">
        <button class="nav-link <?php echo $active_tab == 'sales' ? 'active' : ''; ?>" data-bs-toggle="pill" data-bs-target="#salesReport"><?php echo __('sales_report'); ?></button>
    </li>
    <li class="nav-item">
        <button class="nav-link <?php echo $active_tab == 'customer' ? 'active' : ''; ?>" data-bs-toggle="pill" data-bs-target="#customerReport"><?php echo __('customer_report'); ?></button>
    </li>
    <li class="nav-item">
        <button class="nav-link <?php echo $active_tab == 'inventory' ? 'active' : ''; ?>" data-bs-toggle="pill" data-bs-target="#inventoryReport"><?php echo __('inventory_report'); ?></button>
    </li>
    <li class="nav-item">
        <button class="nav-link <?php echo $active_tab == 'comp' ? 'active' : ''; ?>" data-bs-toggle="pill" data-bs-target="#compReport"><?php echo __('comp_report'); ?></button>
    </li>
</ul>

<div class="tab-content">
    <!-- 1. Sales Report -->
    <div class="tab-pane fade <?php echo $active_tab == 'sales' ? 'show active' : ''; ?>" id="salesReport">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white d-flex justify-content-between">
                <h5 class="mb-0"><?php echo __('sales_report'); ?></h5>
                <button class="btn btn-sm btn-light no-print" onclick="window.print()"><i class="fas fa-download"></i> <?php echo __('download'); ?></button>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr><th><?php echo __('month'); ?></th><th><?php echo __('transactions'); ?></th><th><?php echo __('total_revenue'); ?></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($monthly_sales as $s): ?>
                            <tr><td><?php echo $s['month']; ?></td><td><?php echo $s['count']; ?></td><td>Rs. <?php echo number_format($s['amount'], 2); ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 2. Customer Report -->
    <div class="tab-pane fade <?php echo $active_tab == 'customer' ? 'show active' : ''; ?>" id="customerReport">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-success text-white d-flex justify-content-between">
                <h5 class="mb-0"><?php echo __('customer_report'); ?></h5>
                <button class="btn btn-sm btn-light no-print" onclick="window.print()"><i class="fas fa-download"></i> <?php echo __('download'); ?></button>
            </div>
            <div class="card-body">
                <table class="table table-hover">
                    <thead>
                        <tr><th><?php echo __('customer_name'); ?></th><th><?php echo __('orders'); ?></th><th><?php echo __('total_spent'); ?></th><th><?php echo __('last_order'); ?></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($top_customers as $c): ?>
                            <tr><td><?php echo htmlspecialchars($c['name']); ?></td><td><?php echo $c['total_orders']; ?></td><td>Rs. <?php echo number_format($c['total_spent'], 2); ?></td><td><?php echo $c['last_order']; ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 3. Inventory Report -->
    <div class="tab-pane fade <?php echo $active_tab == 'inventory' ? 'show active' : ''; ?>" id="inventoryReport">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-info text-white d-flex justify-content-between">
                <h5 class="mb-0"><?php echo __('inventory_report'); ?></h5>
                <button class="btn btn-sm btn-light no-print" onclick="window.print()"><i class="fas fa-download"></i> <?php echo __('download'); ?></button>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6"><p><strong><?php echo __('total_stock_units'); ?>:</strong> <?php echo $inventory_result['total_stock']; ?></p></div>
                    <div class="col-md-6"><p><strong><?php echo __('est_inventory_value'); ?>:</strong> <?php echo __('rs'); ?> <?php echo number_format($inventory_result['total_value'], 2); ?></p></div>
                </div>
                <h6><?php echo __('low_stock_alert'); ?></h6>
                <table class="table table-sm table-bordered">
                    <thead class="table-danger">
                        <tr><th><?php echo __('product'); ?></th><th><?php echo __('stock'); ?></th><th><?php echo __('reorder_level'); ?></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($low_stock as $l): ?>
                            <tr><td><?php echo htmlspecialchars($l['product_name']); ?></td><td><?php echo $l['stock_quantity']; ?></td><td><?php echo $l['reorder_level']; ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 4. Comprehensive Report (Type 3) -->
    <div class="tab-pane fade <?php echo $active_tab == 'comp' ? 'show active' : ''; ?>" id="compReport">
        <div class="card shadow-sm border-primary">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><?php echo __('comp_report_title'); ?></h5>
                <button class="btn btn-sm btn-primary no-print" onclick="window.print()"><i class="fas fa-print"></i> <?php echo __('download_pdf'); ?></button>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6><?php echo __('monthly_sales_trends'); ?></h6>
                        <table class="table table-sm border">
                            <thead><tr><th><?php echo __('month'); ?></th><th><?php echo __('revenue'); ?></th></tr></thead>
                            <tbody>
                                <?php foreach(array_slice($monthly_sales, 0, 5) as $s): ?>
                                    <tr><td><?php echo $s['month']; ?></td><td>Rs. <?php echo number_format($s['amount'], 2); ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6><?php echo __('category_distribution'); ?></h6>
                        <table class="table table-sm border">
                            <thead><tr><th><?php echo __('category'); ?></th><th><?php echo __('qty_sold'); ?></th></tr></thead>
                            <tbody>
                                <?php foreach($category_sales as $cat): ?>
                                    <tr><td><?php echo htmlspecialchars($cat['category_name']); ?></td><td><?php echo $cat['qty']; ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<?php include '../includes/footer.php'; ?>
