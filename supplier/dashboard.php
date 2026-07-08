<?php
include '../includes/db.php';
include '../includes/header.php';

requireRole('supplier');

$user = getUserInfo();
$activeTab = $_GET['tab'] ?? 'dashboard';

$message = '';
$error = '';

// Handle POST actions
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') == 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = __('csrf_error');
    } elseif ($activeTab == 'add' && isset($_POST['supplier_name'])) {
        $supplier_name = sanitize($_POST['supplier_name']);
        $phone = sanitize($_POST['phone']);
        $email = sanitize($_POST['email']);

        // Check if info already exists
        $stmt_check = $conn->prepare("SELECT id FROM suppliers WHERE user_id = ?");
        $stmt_check->bind_param("i", $_SESSION['user_id']);
        $stmt_check->execute();
        $check = $stmt_check->get_result();

        if ($check->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE suppliers SET supplier_name = ?, phone = ?, email = ? WHERE user_id = ?");
            $stmt->bind_param("sssi", $supplier_name, $phone, $email, $_SESSION['user_id']);
            $action_word = "updated";
        } else {
            $stmt = $conn->prepare("INSERT INTO suppliers (user_id, supplier_name, phone, email) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $_SESSION['user_id'], $supplier_name, $phone, $email);
            $action_word = "added";
        }
        $stmt_check->close();

        if ($stmt->execute()) {
            $message = __('supplier_info_success') . " ($action_word)";
        } else {
            $error = __('supplier_info_error') . " ($action_word)";
        }
        $stmt->close();
    } elseif ($activeTab == 'profile') {
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['supplier_phone']);

        if (empty($name) || empty($email)) {
            $error = __('all_fields_required');
        } elseif (!validateEmail($email)) {
            $error = __('invalid_email');
        } else {
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
                $stmt->bind_param("ssi", $name, $email, $_SESSION['user_id']);
                $stmt->execute();
                $stmt->close();

                // Update or Insert into suppliers table
                $stmt_check_prof = $conn->prepare("SELECT id FROM suppliers WHERE user_id = ?");
                $stmt_check_prof->bind_param("i", $_SESSION['user_id']);
                $stmt_check_prof->execute();
                $check = $stmt_check_prof->get_result();

                if ($check->num_rows > 0) {
                    $stmt = $conn->prepare("UPDATE suppliers SET supplier_name = ?, email = ?, phone = ? WHERE user_id = ?");
                    $stmt->bind_param("sssi", $name, $email, $phone, $_SESSION['user_id']);
                } else {
                    $stmt = $conn->prepare("INSERT INTO suppliers (user_id, supplier_name, email, phone) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("isss", $_SESSION['user_id'], $name, $email, $phone);
                }
                $stmt_check_prof->close();
                $stmt->execute();
                $stmt->close();

                $conn->commit();
                $_SESSION['user_name'] = $name;
                $_SESSION['email'] = $email;
                $message = __('profile_updated');
                $user = getUserInfo(); // Refresh user info
            } catch (Exception $e) {
                $conn->rollback();
                $error = __('profile_update_failed') . ": " . $e->getMessage();
            }
        }
    } elseif ($activeTab == 'reset_password' && isset($_POST['current_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        $user_id = $_SESSION['user_id'];

        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $hash = $stmt->get_result()->fetch_assoc()['password'];
        $stmt->close();

        if (!verifyPassword($current, $hash)) {
            $error = __('incorrect_password');
        } elseif ($new !== $confirm) {
            $error = __('password_mismatch');
        } elseif (strlen($new) < 6) {
            $error = __('password_too_short');
        } else {
            $new_hash = hashPassword($new);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $new_hash, $user_id);
            if ($stmt->execute()) {
                $message = __('password_changed');
            } else {
                $error = __('password_change_failed');
            }
            $stmt->close();
        }
    }
}

// Get supplier info
$stmt_sup = $conn->prepare("SELECT * FROM suppliers WHERE user_id = ?");
$stmt_sup->bind_param("i", $_SESSION['user_id']);
$stmt_sup->execute();
$supplier = $stmt_sup->get_result()->fetch_assoc() ?? array();
$stmt_sup->close();

// Get statistics
$stats = array();

// Total Products Supplied
$result = $conn->query("SELECT COUNT(*) as total_products FROM products WHERE supplier_id = " . ($supplier['id'] ?? 0));
$row = $result->fetch_assoc();
$stats['total_products'] = $row['total_products'];

// Total Stock
$result = $conn->query("SELECT SUM(stock_quantity) as total_stock FROM products WHERE supplier_id = " . ($supplier['id'] ?? 0));
$row = $result->fetch_assoc();
$stats['total_stock'] = $row['total_stock'] ?? 0;

// Total Sales from their products
$result = $conn->query("SELECT SUM(si.quantity) as total_sold FROM sale_items si JOIN products p ON si.product_id = p.id WHERE p.supplier_id = " . ($supplier['id'] ?? 0));
$row = $result->fetch_assoc();
$stats['total_sold'] = $row['total_sold'] ?? 0;
?>

<div class="row mb-3">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../"><i class="fas fa-home"></i> <?php echo __('dashboard'); ?></a></li>
                <li class="breadcrumb-item active"><i class="fas fa-truck"></i> Supplier <?php echo __('dashboard'); ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 text-dark"><i class="fas fa-truck"></i> Supplier <?php echo __('dashboard'); ?></h1>
        <p class="text-muted"><?php echo __('welcome'); ?>, <?php echo htmlspecialchars($user['name']); ?>!</p>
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
                <a class="nav-link <?php echo $activeTab == 'add' ? 'active' : ''; ?>" href="?tab=add" role="tab">
                    <i class="fas fa-plus"></i> <?php echo __('add'); ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'history' ? 'active' : ''; ?>" href="?tab=history" role="tab">
                    <i class="fas fa-history"></i> <?php echo __('history'); ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'profile' ? 'active' : ''; ?>" href="?tab=profile" role="tab">
                    <i class="fas fa-user"></i> <?php echo __('profile'); ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'reset_password' ? 'active' : ''; ?>" href="?tab=reset_password" role="tab">
                    <i class="fas fa-key"></i> <?php echo __('reset_password'); ?>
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
                <div class="text-primary font-weight-bold text-uppercase mb-1"><?php echo __('total_products'); ?></div>
                <div class="h3 mb-0"><?php echo $stats['total_products']; ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card border-left-success shadow-sm">
            <div class="card-body">
                <div class="text-success font-weight-bold text-uppercase mb-1"><?php echo __('total_stock'); ?></div>
                <div class="h3 mb-0"><?php echo $stats['total_stock']; ?> <?php echo __('units'); ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card border-left-info shadow-sm">
            <div class="card-body">
                <div class="text-info font-weight-bold text-uppercase mb-1"><?php echo __('total_sold'); ?></div>
                <div class="h3 mb-0"><?php echo $stats['total_sold']; ?> <?php echo __('units'); ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card border-left-warning shadow-sm">
            <div class="card-body">
                <div class="text-warning font-weight-bold text-uppercase mb-1"><?php echo __('pending_orders'); ?></div>
                <?php
                $res = $conn->query("SELECT COUNT(*) as pending_count FROM orders WHERE supplier_id = " . ($supplier['id'] ?? 0) . " AND status = 'pending'");
                $pending_orders = $res ? $res->fetch_assoc()['pending_count'] : 0;
                ?>
                <div class="h3 mb-0"><?php echo $pending_orders; ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-12">
        <div class="card shadow-sm mb-4 border-left-primary">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-shopping-cart"></i> <?php echo __('recent_orders'); ?></h5>
                <a href="orders.php" class="btn btn-sm btn-light"><?php echo __('view_all'); ?></a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th><?php echo __('order_number'); ?></th>
                                <th><?php echo __('date'); ?></th>
                                <th><?php echo __('total_amount'); ?></th>
                                <th><?php echo __('status'); ?></th>
                                <th><?php echo __('action'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $orders_query = "SELECT * FROM orders WHERE supplier_id = " . ($supplier['id'] ?? 0) . " ORDER BY created_at DESC LIMIT 5";
                            $orders_result = $conn->query($orders_query);
                            if ($orders_result && $orders_result->num_rows > 0):
                                while ($order = $orders_result->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo htmlspecialchars($order['order_number'] ?? $order['id']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                        <td>Rs. <?php echo number_format($order['total_amount'], 2); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $order['status'] == 'pending' ? 'warning' : 
                                                     ($order['status'] == 'accepted' ? 'success' :
                                                      ($order['status'] == 'rejected' ? 'danger' :
                                                       ($order['status'] == 'out_of_stock' ? 'dark' :
                                                        ($order['status'] == 'cancelled' ? 'secondary' : 'info'))));
                                            ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($order['status'] == 'pending'): ?>
                                                <form method="POST" action="orders.php" class="d-flex flex-wrap gap-1">
                                                    <?php csrf_field(); ?>
                                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                    <button type="submit" name="action" value="accept" class="btn btn-sm btn-success"><?php echo __('accept'); ?></button>
                                                    <button type="submit" name="action" value="reserve" class="btn btn-sm btn-info"><?php echo __('reserve'); ?></button>
                                                    <button type="submit" name="action" value="out_of_stock" class="btn btn-sm btn-warning"><?php echo __('out_of_stock'); ?></button>
                                                    <button type="submit" name="action" value="reject" class="btn btn-sm btn-danger" onclick="return confirm('<?php echo __('are_you_sure'); ?>');"><?php echo __('reject'); ?></button>
                                                </form>
                                            <?php else: ?>
                                                <a href="orders.php" class="btn btn-sm btn-outline-primary"><?php echo __('view'); ?></a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile;
                            else: ?>
                                <tr><td colspan="5" class="text-center text-muted"><?php echo __('no_recent_orders'); ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="fas fa-bell"></i> <?php echo __('new_alerts'); ?></h5>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php
                    $notifs = getUserNotifications($_SESSION['user_id'], 5);
                    if (empty($notifs)): ?>
                        <div class="p-3 text-center text-muted"><?php echo __('no_new_alerts'); ?></div>
                    <?php else:
                        foreach ($notifs as $n): ?>
                        <div class="list-group-item list-group-item-action <?php echo !$n['is_read'] ? 'bg-light border-start border-4 border-warning' : ''; ?>">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($n['title']); ?></h6>
                                <small class="text-muted"><?php echo date('M d', strtotime($n['created_at'])); ?></small>
                            </div>
                            <p class="mb-1 small text-muted"><?php echo htmlspecialchars($n['message']); ?></p>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0"><?php echo __('my_products'); ?></h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th><?php echo __('product_name'); ?></th>
                                <th><?php echo __('category'); ?></th>
                                <th><?php echo __('stock'); ?></th>
                                <th><?php echo __('price'); ?></th>
                                <th><?php echo __('status'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $result = $conn->query("SELECT p.*, c.category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.supplier_id = " . ($supplier['id'] ?? 0) . " ORDER BY p.product_name");
                            if ($result && $result->num_rows > 0):
                                while ($product = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                        <td><?php echo htmlspecialchars($product['category_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo $product['stock_quantity']; ?></td>
                                    <td><?php echo __('rs'); ?> <?php echo number_format($product['selling_price'], 2); ?></td>
                                        <td>
                                            <?php if ($product['stock_quantity'] <= $product['reorder_level']): ?>
                                            <span class="badge bg-danger"><?php echo __('low_stock'); ?></span>
                                            <?php else: ?>
                                            <span class="badge bg-success"><?php echo __('in_stock'); ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile;
                            else: ?>
                            <tr><td colspan="5" class="text-center text-muted"><?php echo __('no_products_supplied'); ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php elseif ($activeTab == 'add'): ?>
<!-- Add Supplier Tab -->
<div class="row">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0"><?php echo __('add_new_supplier'); ?></h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info" role="alert">
                    <i class="fas fa-info-circle"></i> <?php echo __('supplier_profile_msg'); ?>
                </div>
                <form method="POST" action="">
                    <?php csrf_field(); ?>
                    <div class="mb-3">
                        <label for="supplier_name" class="form-label"><?php echo __('supplier_name'); ?> *</label>
                        <input type="text" class="form-control" id="supplier_name" name="supplier_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" id="phone" name="phone">
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i> <?php echo __('add_supplier'); ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php elseif ($activeTab == 'history'): ?>
<!-- Supplier History Tab -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0"><?php echo __('supplier_history_perf'); ?></h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6><?php echo __('supply_performance'); ?></h6>
                        <p><strong><?php echo __('on_time_delivery'); ?>:</strong> 98%</p>
                        <p><strong><?php echo __('quality_rating'); ?>:</strong> 4.8/5.0</p>
                        <p><strong><?php echo __('member_since'); ?>:</strong> January 2025</p>
                        <p><strong><?php echo __('total_transactions'); ?>:</strong> 24</p>
                    </div>
                    <div class="col-md-6">
                        <h6><?php echo __('recent_activities'); ?></h6>
                        <p><strong><?php echo __('last_order'); ?>:</strong> 2 days ago</p>
                        <p><strong><?php echo __('last_product_added'); ?>:</strong> 1 week ago</p>
                        <p><strong><?php echo __('account_status'); ?>:</strong> <span class="badge bg-success"><?php echo __('active'); ?></span></p>
                    </div>
                </div>
                
                <hr>
                
                <h6><?php echo __('transaction_history'); ?></h6>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $result = $conn->query("SELECT si.*, p.product_name, s.sale_date FROM sale_items si JOIN products p ON si.product_id = p.id JOIN sales s ON si.sale_id = s.id WHERE p.supplier_id = " . ($supplier['id'] ?? 0) . " ORDER BY s.sale_date DESC LIMIT 10");
                            if ($result->num_rows > 0):
                                while ($transaction = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($transaction['sale_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($transaction['product_name']); ?></td>
                                        <td><?php echo $transaction['quantity']; ?></td>
                                        <td>Rs. <?php echo number_format($transaction['price'], 2); ?></td>
                                    </tr>
                                <?php endwhile;
                            else: ?>
                                <tr><td colspan="4" class="text-center text-muted"><?php echo __('no_transactions_found'); ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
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
                    <div class="mb-3">
                        <label for="phone" class="form-label"><?php echo __('phone'); ?></label>
                        <input type="tel" class="form-control" name="supplier_phone" value="<?php echo htmlspecialchars($supplier['phone'] ?? ''); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> <?php echo __('update_profile'); ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php elseif ($activeTab == 'reset_password'): ?>
<!-- Reset Password Tab -->
<div class="row">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0"><?php echo __('reset_password'); ?></h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?php csrf_field(); ?>
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('current_password'); ?></label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('new_password'); ?></label>
                        <input type="password" name="new_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('confirm_new_password'); ?></label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-key"></i> <?php echo __('update_password'); ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
