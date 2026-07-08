<?php
include '../includes/db.php';
include '../includes/auth.php';
include '../includes/shop.php';
include '../includes/lang.php';

requireRole('owner');

include '../includes/header.php';

$user = getUserInfo();
$shop_id = getCurrentUserShopId();
$shop = $shop_id ? getShopById($shop_id) : null;
$activeTab = $_GET['tab'] ?? 'dashboard';

$message = '';
$error = '';

// Handle Profile Update
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') == 'POST' && $activeTab == 'profile') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "CSRF token validation failed";
    } else {
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);

        if (empty($name) || empty($email)) {
            $error = __('all_fields_required');
        } elseif (!validateEmail($email)) {
            $error = __('invalid_email');
        } else {
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
            $stmt->bind_param("ssi", $name, $email, $_SESSION['user_id']);
            if ($stmt->execute()) {
                $_SESSION['user_name'] = $name;
                $_SESSION['email'] = $email;
                $message = __('profile_updated');
                $user = getUserInfo(); // Refresh user info
            } else {
                $error = __('profile_update_failed');
            }
            $stmt->close();
        }
    }
}

// Get statistics
$stats = array();
$shopFilter = getShopFilterSql();

// Total Sales Revenue
$result = $conn->query("SELECT SUM(total_amount) as total_revenue FROM sales WHERE $shopFilter");
$row = $result->fetch_assoc();
$stats['total_revenue'] = $row['total_revenue'] ?? 0;

// Total Customers (Note: Customers are global but we might want to filter by those who shopped in this shop)
$result = $conn->query("SELECT COUNT(DISTINCT customer_id) as total_customers FROM sales WHERE $shopFilter");
$row = $result->fetch_assoc();
$stats['total_customers'] = $row['total_customers'];

// Total Products
$result = $conn->query("SELECT COUNT(*) as total_products FROM products WHERE $shopFilter");
$row = $result->fetch_assoc();
$stats['total_products'] = $row['total_products'];

// Total Suppliers
$result = $conn->query("SELECT COUNT(*) as total_suppliers FROM suppliers");
$row = $result->fetch_assoc();
$stats['total_suppliers'] = $row['total_suppliers'];

// Get sales data for last 7 days
$sales_data = array();
$result = $conn->query("SELECT DATE(sale_date) as date, SUM(total_amount) as daily_total FROM sales WHERE sale_date >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND $shopFilter GROUP BY DATE(sale_date) ORDER BY date");
while ($row = $result->fetch_assoc()) {
    $sales_data[] = $row;
}
?>

<div class="row mb-3">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../"><i class="fas fa-home"></i> <?php echo __('dashboard'); ?></a></li>
                <li class="breadcrumb-item active"><i class="fas fa-chart-line"></i> Owner <?php echo __('dashboard'); ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 text-dark"><i class="fas fa-chart-line"></i> Owner <?php echo __('dashboard'); ?></h1>
        <p class="text-muted mb-1"><?php echo __('welcome'); ?>, <?php echo htmlspecialchars($user['name']); ?>!</p>
        <?php if ($shop): ?>
            <p class="text-primary fw-bold mb-0"><i class="fas fa-store"></i> <?php echo __('hardware_shop'); ?>: <?php echo htmlspecialchars($shop['name']); ?></p>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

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
                <a class="nav-link <?php echo $activeTab == 'suppliers' ? 'active' : ''; ?>" href="?tab=suppliers" role="tab">
                    <i class="fas fa-search"></i> <?php echo __('suppliers'); ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'customers' ? 'active' : ''; ?>" href="?tab=customers" role="tab">
                    <i class="fas fa-users"></i> <?php echo __('customers'); ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'reports' ? 'active' : ''; ?>" href="?tab=reports" role="tab">
                    <i class="fas fa-file-pdf"></i> <?php echo __('reports'); ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'profile' ? 'active' : ''; ?>" href="?tab=profile" role="tab">
                    <i class="fas fa-user"></i> <?php echo __('profile'); ?>
                </a>
            </li>
        </ul>
    </div>
</div>

<!-- Dashboard Tab -->
<?php if ($activeTab == 'dashboard'): ?>
<div class="row">
    <div class="col-md-3 mb-3">
        <div class="card border-left-primary shadow-sm">
            <div class="card-body">
                <div class="text-primary font-weight-bold text-uppercase mb-1"><?php echo __('revenue'); ?></div>
                <div class="h3 mb-0"><i class="fas fa-dollar-sign"></i> <?php echo __('rs'); ?> <?php echo number_format($stats['total_revenue'], 2); ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card border-left-success shadow-sm">
            <div class="card-body">
                <div class="text-success font-weight-bold text-uppercase mb-1"><?php echo __('total_customers'); ?></div>
                <div class="h3 mb-0"><?php echo $stats['total_customers']; ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card border-left-info shadow-sm">
            <div class="card-body">
                <div class="text-info font-weight-bold text-uppercase mb-1"><?php echo __('total_products'); ?></div>
                <div class="h3 mb-0"><?php echo $stats['total_products']; ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card border-left-warning shadow-sm">
            <div class="card-body">
                <div class="text-warning font-weight-bold text-uppercase mb-1"><?php echo __('total_suppliers'); ?></div>
                <div class="h3 mb-0"><?php echo $stats['total_suppliers']; ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-8">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><?php echo __('newly_registered_suppliers'); ?></h5>
                <a href="?tab=suppliers" class="btn btn-sm btn-outline-primary"><?php echo __('view_all'); ?></a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th><?php echo __('name'); ?></th>
                                <th><?php echo __('company'); ?></th>
                                <th><?php echo __('email'); ?></th>
                                <th><?php echo __('joined'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Joining with users to get registration date
                            $new_suppliers = $conn->query("SELECT s.*, u.created_at as joined_at FROM suppliers s JOIN users u ON s.user_id = u.id ORDER BY u.created_at DESC LIMIT 5");
                            if ($new_suppliers && $new_suppliers->num_rows > 0):
                                while ($s = $new_suppliers->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($s['supplier_name']); ?></td>
                                        <td><?php echo htmlspecialchars($s['contact_person'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($s['email']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($s['joined_at'])); ?></td>
                                    </tr>
                                <?php endwhile;
                            else: ?>
                                <tr><td colspan="4" class="text-center py-4 text-muted"><?php echo __('no_suppliers_registered'); ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0"><?php echo __('quick_actions'); ?></h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="../admin/suppliers.php" class="btn btn-primary">
                        <i class="fas fa-truck"></i> <?php echo __('manage_suppliers'); ?>
                    </a>
                    <a href="../admin/products.php" class="btn btn-success">
                        <i class="fas fa-box"></i> <?php echo __('manage_products'); ?>
                    </a>
                    <a href="../admin/reports.php" class="btn btn-info">
                        <i class="fas fa-file-pdf"></i> <?php echo __('view_reports'); ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- Notifications Widget -->
        <div class="card shadow-sm">
            <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><?php echo __('recent_alerts'); ?></h5>
                <a href="../notifications.php" class="small text-dark"><?php echo __('view_all'); ?></a>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php
                    $notifs = getUserNotifications($_SESSION['user_id'], 5);
                    if (empty($notifs)): ?>
                        <div class="p-3 text-center text-muted small"><?php echo __('no_new_notifications'); ?></div>
                    <?php else:
                        foreach ($notifs as $n): ?>
                        <div class="list-group-item p-2 <?php echo !$n['is_read'] ? 'bg-light' : ''; ?>">
                            <div class="small fw-bold"><?php echo htmlspecialchars($n['title']); ?></div>
                            <div class="text-muted" style="font-size: 0.8rem;"><?php echo htmlspecialchars(substr($n['message'], 0, 50)); ?>...</div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php elseif ($activeTab == 'suppliers'): ?>
<!-- Search Suppliers Tab -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0"><?php echo __('search_suppliers'); ?></h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <input type="text" id="supplierSearch" class="form-control" placeholder="<?php echo __('search_suppliers_placeholder'); ?>">
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="suppliersTable">
                        <thead class="table-light">
                            <tr>
                                <th><?php echo __('supplier_name'); ?></th>
                                <th><?php echo __('contact_person'); ?></th>
                                <th><?php echo __('phone'); ?></th>
                                <th><?php echo __('email'); ?></th>
                                <th><?php echo __('address'); ?></th>
                                <th><?php echo __('action'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Owners can see ALL suppliers to find new partners
                            $result = $conn->query("SELECT * FROM suppliers ORDER BY supplier_name");
                            while ($supplier = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($supplier['supplier_name']); ?></td>
                                    <td><?php echo htmlspecialchars($supplier['contact_person'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($supplier['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($supplier['email']); ?></td>
                                    <td><?php echo htmlspecialchars($supplier['address']); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewSupplierHistory(<?php echo $supplier['id']; ?>, '<?php echo addslashes($supplier['supplier_name']); ?>')">
                                            <i class="fas fa-history"></i> <?php echo __('history'); ?>
                                        </button>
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

<?php elseif ($activeTab == 'customers'): ?>
<!-- Customers Tab -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><?php echo __('customer_payment_history'); ?></h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th><?php echo __('customer'); ?></th>
                                <th><?php echo __('email'); ?></th>
                                <th><?php echo __('total_orders'); ?></th>
                                <th><?php echo __('total_spent'); ?></th>
                                <th><?php echo __('action'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $conn->prepare("SELECT c.*, COUNT(s.id) as order_count, SUM(s.total_amount) as total_spent FROM customers c JOIN sales s ON c.id = s.customer_id WHERE s.shop_id = ? GROUP BY c.id ORDER BY total_spent DESC");
                            $shop_id = $_SESSION['shop_id'];
                            $stmt->bind_param("i", $shop_id);
                            $stmt->execute();
                            $res = $stmt->get_result();
                            while ($c = $res->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($c['name']); ?></td>
                                    <td><?php echo htmlspecialchars($c['email']); ?></td>
                                    <td><?php echo $c['order_count']; ?></td>
                                    <td><?php echo __('rs'); ?> <?php echo number_format($c['total_spent'], 2); ?></td>
                                    <td><a href="../staff/dashboard.php?tab=transactions&customer_id=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-primary"><?php echo __('view_orders'); ?></a></td>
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
    <div class="col-md-4 mb-3">
        <div class="card shadow-sm border-0 border-top border-primary border-4 h-100">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-chart-line text-primary"></i> <?php echo __('sales_report'); ?></h5>
                <p class="text-muted mb-3"><?php echo __('sales_reports_desc'); ?></p>
                <a href="../admin/reports.php?tab=sales" class="btn btn-primary btn-sm"><?php echo __('generate_report'); ?></a>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card shadow-sm border-0 border-top border-success border-4 h-100">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-users text-success"></i> <?php echo __('customer_report'); ?></h5>
                <p class="text-muted mb-3"><?php echo __('customer_reports_desc'); ?></p>
                <a href="../admin/reports.php?tab=customer" class="btn btn-success btn-sm"><?php echo __('generate_report'); ?></a>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card shadow-sm border-0 border-top border-info border-4 h-100">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-box text-info"></i> <?php echo __('inventory_report'); ?></h5>
                <p class="text-muted mb-3"><?php echo __('inventory_reports_desc'); ?></p>
                <a href="../admin/reports.php?tab=inventory" class="btn btn-info btn-sm"><?php echo __('generate_report'); ?></a>
            </div>
        </div>
    </div>
</div>

<?php elseif ($activeTab == 'profile'): ?>
<!-- Update Profile Tab -->
<div class="row">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0"><?php echo __('update_profile'); ?></h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?php csrf_field(); ?>
                    <div class="mb-3">
                        <label for="name" class="form-label"><?php echo __('full_name'); ?></label>
                        <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label"><?php echo __('email_address'); ?></label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> <?php echo __('update_profile'); ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Search functionality for suppliers table
    const searchInput = document.getElementById('supplierSearch');
    window.viewSupplierHistory = function(id, name) {
        // Simple redirection or modal logic for supplier history
        alert('Viewing supply history for: ' + name);
        // window.location.href = 'supplier_history.php?id=' + id;
    };

    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const tableRows = document.querySelectorAll('#suppliersTable tbody tr');
            
            tableRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    }
});
</script>
