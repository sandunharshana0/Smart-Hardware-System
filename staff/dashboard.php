<?php
include '../includes/db.php';
include '../includes/header.php';
include_once '../includes/shop.php';

requireRole('staff');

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

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') == 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_payment_status') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "CSRF token validation failed";
    } else {
        $sale_id = (int)$_POST['sale_id'];
        $payment_status = sanitize($_POST['payment_status']);
        $allowed_payment_statuses = ['pending', 'paid', 'not_paid'];

        if (!in_array($payment_status, $allowed_payment_statuses, true)) {
            $error = __('invalid_payment_status');
        } else {
            $stmt = $conn->prepare("SELECT customer_id FROM sales WHERE id = ? AND shop_id = ? LIMIT 1");
            $stmt->bind_param("ii", $sale_id, $shop_id);
            $stmt->execute();
            $sale = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($sale) {
                $stmt = $conn->prepare("UPDATE sales SET payment_status = ? WHERE id = ? AND shop_id = ?");
                $stmt->bind_param("sii", $payment_status, $sale_id, $shop_id);
                if ($stmt->execute()) {
                    notifyPaymentStatusChange($sale_id, $payment_status, $shop_id, $sale['customer_id']);
                    $message = __('payment_status_updated');
                } else {
                    $error = __('payment_status_update_failed');
                }
                $stmt->close();
            } else {
                $error = __('sale_not_found');
            }
        }
    }
}

// Get statistics
$stats = array();

// Today's Sales
$stmt = $conn->prepare("SELECT COUNT(*) as sales_today, SUM(total_amount) as revenue_today FROM sales WHERE DATE(sale_date) = CURDATE() AND shop_id = ?");
$stmt->bind_param("i", $shop_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stats['sales_today'] = $row['sales_today'];
$stats['revenue_today'] = $row['revenue_today'] ?? 0;
$stmt->close();

// Total Products
$stmt = $conn->prepare("SELECT COUNT(*) as total_products FROM products WHERE shop_id = ?");
$stmt->bind_param("i", $shop_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stats['total_products'] = $row['total_products'];
$stmt->close();

// Low Stock Items
$stmt = $conn->prepare("SELECT COUNT(*) as low_stock FROM products WHERE stock_quantity <= reorder_level AND shop_id = ?");
$stmt->bind_param("i", $shop_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stats['low_stock'] = $row['low_stock'];
$stmt->close();
?>

<div class="row mb-3">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../"><i class="fas fa-home"></i> <?php echo __('dashboard'); ?></a></li>
                <li class="breadcrumb-item active"><i class="fas fa-tasks"></i> Staff <?php echo __('dashboard'); ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 text-dark"><i class="fas fa-tasks"></i> Staff <?php echo __('dashboard'); ?></h1>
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
                <a class="nav-link <?php echo $activeTab == 'billing' ? 'active' : ''; ?>" href="?tab=billing" role="tab">
                    <i class="fas fa-receipt"></i> <?php echo __('billing'); ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'products' ? 'active' : ''; ?>" href="?tab=products" role="tab">
                    <i class="fas fa-box"></i> <?php echo __('products'); ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'transactions' ? 'active' : ''; ?>" href="?tab=transactions" role="tab">
                    <i class="fas fa-exchange-alt"></i> <?php echo __('transactions'); ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'feedback' ? 'active' : ''; ?>" href="?tab=feedback" role="tab">
                    <i class="fas fa-comments"></i> <?php echo __('feedback'); ?>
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
                <div class="text-primary font-weight-bold text-uppercase mb-1"><?php echo __('todays_sales'); ?></div>
                <div class="h3 mb-0"><?php echo $stats['sales_today']; ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card border-left-success shadow-sm">
            <div class="card-body">
                <div class="text-success font-weight-bold text-uppercase mb-1"><?php echo __('todays_revenue'); ?></div>
                <div class="h3 mb-0"><?php echo __('rs'); ?> <?php echo number_format($stats['revenue_today'], 2); ?></div>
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
                <div class="text-warning font-weight-bold text-uppercase mb-1"><?php echo __('low_stock_items'); ?></div>
                <div class="h3 mb-0"><?php echo $stats['low_stock']; ?></div>
            </div>
        </div>
    </div>
</div>

<?php elseif ($activeTab == 'billing'): ?>
<!-- Billing System Tab -->
<div class="row">
    <div class="col-12">
        <div class="alert alert-info" role="alert">
            <i class="fas fa-info-circle"></i> <?php echo __('billing_system_msg'); ?> <a href="../staff/billing.php"><?php echo __('sales_bills'); ?></a>
        </div>
    </div>
</div>

<?php elseif ($activeTab == 'products'): ?>
<!-- Products Tab -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0"><?php echo __('inventory'); ?></h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th><?php echo __('product_name'); ?></th>
                                <th><?php echo __('category'); ?></th>
                                <th><?php echo __('stock'); ?></th>
                                <th><?php echo __('status'); ?></th>
                                <th><?php echo __('selling_price'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $conn->prepare("SELECT p.*, c.category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.shop_id = ? ORDER BY p.product_name");
                            $stmt->bind_param("i", $shop_id);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            while ($product = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                    <td><?php echo htmlspecialchars($product['category_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo $product['stock_quantity']; ?></td>
                                    <td>
                                        <?php if ($product['stock_quantity'] <= $product['reorder_level']): ?>
                                            <span class="badge bg-danger"><?php echo __('low_stock'); ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><?php echo __('in_stock'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>Rs. <?php echo number_format($product['selling_price'], 2); ?></td>
                                </tr>
                            <?php endwhile; ?>
                                <?php $stmt->close(); ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php elseif ($activeTab == 'transactions'): ?>
<!-- Transactions & Returns Tab -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0"><?php echo __('recent_transactions'); ?></h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th><?php echo __('date'); ?></th>
                                <th><?php echo __('invoice'); ?></th>
                                <th><?php echo __('customer'); ?></th>
                                <th><?php echo __('amount'); ?></th>
                                <th><?php echo __('payment'); ?></th>
                                <th><?php echo __('status'); ?></th>
                                <th><?php echo __('action'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $cust_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;
                            $cust_where = $cust_id > 0 ? " AND s.customer_id = $cust_id " : "";
                            $stmt = $conn->prepare("SELECT s.*, c.name FROM sales s LEFT JOIN customers c ON s.customer_id = c.id WHERE s.shop_id = ? $cust_where ORDER BY s.sale_date DESC LIMIT 50");
                            $stmt->bind_param("i", $shop_id);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            while ($sale = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($sale['sale_date'])); ?></td>
                                    <td>#<?php echo htmlspecialchars($sale['invoice_no'] ?? $sale['id']); ?></td>
                                    <td><?php echo htmlspecialchars($sale['name'] ?? 'Guest'); ?></td>
                                    <td class="fw-bold">Rs. <?php echo number_format($sale['total_amount'], 2); ?></td>
                                    <td><span class="badge bg-info"><?php echo htmlspecialchars($sale['payment_method']); ?></span></td>
                                    <td>
                                        <span class="badge bg-<?php echo $sale['payment_status'] == 'paid' ? 'success' : ($sale['payment_status'] == 'pending' ? 'warning' : 'danger'); ?>">
                                            <?php echo ucfirst($sale['payment_status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="billing.php?print=<?php echo $sale['id']; ?>" target="_blank" class="btn btn-sm btn-outline-dark"><i class="fas fa-print"></i> <?php echo __('print'); ?></a>
                                        <form method="POST" class="d-inline-flex gap-1 mt-1">
                                            <?php csrf_field(); ?>
                                            <input type="hidden" name="action" value="update_payment_status">
                                            <input type="hidden" name="sale_id" value="<?php echo $sale['id']; ?>">
                                            <select name="payment_status" class="form-select form-select-sm w-auto">
                                                <option value="pending" <?php echo $sale['payment_status'] == 'pending' ? 'selected' : ''; ?>><?php echo __('pending'); ?></option>
                                                <option value="paid" <?php echo $sale['payment_status'] == 'paid' ? 'selected' : ''; ?>><?php echo __('paid'); ?></option>
                                                <option value="not_paid" <?php echo $sale['payment_status'] == 'not_paid' ? 'selected' : ''; ?>><?php echo __('not_paid'); ?></option>
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-outline-primary"><?php echo __('update'); ?></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            <?php $stmt->close(); ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php elseif ($activeTab == 'feedback'): ?>
<!-- Customer Feedback Tab -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0"><?php echo __('customer_feedback'); ?></h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th><?php echo __('date'); ?></th>
                                <th><?php echo __('customer'); ?></th>
                                <th><?php echo __('rating'); ?></th>
                                <th><?php echo __('message'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $conn->prepare("SELECT f.*, c.name FROM feedback f LEFT JOIN customers c ON f.customer_id = c.id WHERE f.shop_id = ? ORDER BY f.created_at DESC LIMIT 10");
                            $stmt->bind_param("i", $shop_id);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            if ($result->num_rows > 0):
                                while ($feedback = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($feedback['created_at'])); ?></td>
                                        <td><?php echo htmlspecialchars($feedback['name'] ?? 'Anonymous'); ?></td>
                                        <td>
                                            <div class="text-warning">
                                                <?php for ($i = 0; $i < $feedback['rating']; $i++): ?>
                                                    <i class="fas fa-star"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars(substr($feedback['message'], 0, 50) . '...'); ?></td>
                                    </tr>
                                <?php endwhile;
                                $stmt->close();
                            else: ?>
                                <tr><td colspan="4" class="text-center text-muted"><?php echo __('no_feedback'); ?></td></tr>
                            <?php endif; ?>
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
                <h5 class="mb-0"><?php echo __('customer_transaction_history'); ?></h5>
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
                            $stmt->bind_param("i", $shop_id);
                            $stmt->execute();
                            $res = $stmt->get_result();
                            while ($c = $res->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($c['name']); ?></td>
                                    <td><?php echo htmlspecialchars($c['email']); ?></td>
                                    <td><?php echo $c['order_count']; ?></td>
                                    <td><?php echo __('rs'); ?> <?php echo number_format($c['total_spent'], 2); ?></td>
                                    <td><a href="?tab=transactions&customer_id=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-primary"><?php echo __('view_orders'); ?></a></td>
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
                <p class="text-muted small"><?php echo __('sales_reports_desc'); ?></p>
                <a href="../admin/reports.php?tab=sales" class="btn btn-sm btn-primary"><?php echo __('generate_report'); ?></a>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card shadow-sm border-0 border-top border-success border-4 h-100">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-users text-success"></i> <?php echo __('customer_report'); ?></h5>
                <p class="text-muted small"><?php echo __('customer_reports_desc'); ?></p>
                <a href="../admin/reports.php?tab=customer" class="btn btn-sm btn-success"><?php echo __('generate_report'); ?></a>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card shadow-sm border-0 border-top border-info border-4 h-100">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-box text-info"></i> <?php echo __('inventory_report'); ?></h5>
                <p class="text-muted small"><?php echo __('inventory_reports_desc'); ?></p>
                <a href="../admin/reports.php?tab=inventory" class="btn btn-sm btn-info"><?php echo __('generate_report'); ?></a>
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
