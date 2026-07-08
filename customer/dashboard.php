<?php
include '../includes/db.php';
include '../includes/header.php';
include_once '../includes/shop.php';

requireRole('customer');

$user = getUserInfo();
$activeTab = $_GET['tab'] ?? 'dashboard';

// Get customer info
$stmt = $conn->prepare("SELECT * FROM customers WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$customer = $result->fetch_assoc();
$stmt->close();

if (!$customer) {
    // If customer record missing, create one
    $insert_stmt = $conn->prepare("INSERT INTO customers (user_id, name, email) VALUES (?, ?, ?)");
    $insert_stmt->bind_param("iss", $user['id'], $user['name'], $user['email']);
    $insert_stmt->execute();
    $insert_stmt->close();
    
    $stmt = $conn->prepare("SELECT * FROM customers WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $customer = $result->fetch_assoc();
    $stmt->close();
}

$message = '';
$error = '';

// Handle Checkout
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') == 'POST' && isset($_POST['action']) && $_POST['action'] == 'checkout') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = __('csrf_error');
    } else {
    $cart_data = json_decode($_POST['cart_data'], true);
    $shop_id = (int)$_POST['shop_id'];
    $payment_status = sanitize($_POST['payment_status'] ?? 'pending');
    $allowed_payment_statuses = ['pending', 'paid', 'not_paid'];
    
    if (!in_array($payment_status, $allowed_payment_statuses, true)) {
        $error = __('invalid_payment_status');
    } elseif (empty($cart_data)) {
        $error = __('cart_empty');
    } else {
        $subtotal = 0;
        foreach ($cart_data as $item) {
            $subtotal += $item['price'] * $item['qty'];
        }
        
        // 10% Discount logic
        $subtotal = 0;
        foreach ($cart_data as $item) {
            $subtotal += $item['price'] * $item['qty'];
        }
        $discount_percent = 10;
        $discount_amount = ($subtotal * $discount_percent) / 100;
        $total_amount = $subtotal - $discount_amount;
        
        $conn->begin_transaction();
        try {
            // Insert into sales
            $payment_method = 'manual';
            $invoice_no = 'ORD-' . date('Ymd') . '-' . rand(100, 999);
            $stmt = $conn->prepare("INSERT INTO sales (invoice_no, customer_id, shop_id, total_amount, payment_method, payment_status, subtotal, discount_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("siidssdd", $invoice_no, $customer['id'], $shop_id, $total_amount, $payment_method, $payment_status, $subtotal, $discount_amount);
            $stmt->execute();
            $sale_id = $conn->insert_id;
            
            // Insert sale items and update stock
            foreach ($cart_data as $item) {
                $item_stmt = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                $item_stmt->bind_param("iiid", $sale_id, $item['id'], $item['qty'], $item['price']);
                $item_stmt->execute();
                
                $stock_stmt = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");
                $stock_stmt->bind_param("ii", $item['qty'], $item['id']);
                $stock_stmt->execute();
            }
            
            $conn->commit();

            createRoleNotification(['owner', 'staff'], 'new_order', __('new_online_order'), __('customer_placed_order') . ' ' . __('rs') . ' ' . number_format($total_amount, 2), $shop_id, 'sales', $sale_id);
            notifyPaymentStatusChange($sale_id, $payment_status, $shop_id, $customer['id']);

            $message = __('order_success') . ' ' . __('rs') . ' ' . number_format($discount_amount, 2) . " (" . $discount_percent . "% " . __('discount_msg') . ").";
            echo "<script>localStorage.removeItem('hardware_cart');</script>";
        } catch (Exception $e) {
            $conn->rollback();
            $error = __('failed_process_order') . ": " . $e->getMessage();
        }
    }
    }
}

// Get statistics
$stats = array();

$customer_id = $customer['id'] ?? 0;

$stmt = $conn->prepare("SELECT COUNT(*) as total_orders FROM sales WHERE customer_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();
$stats['total_orders'] = $row['total_orders'];

$stmt = $conn->prepare("SELECT SUM(total_amount) as total_spent FROM sales WHERE customer_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();
$stats['total_spent'] = $row['total_spent'] ?? 0;

$stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_feedback FROM feedback WHERE customer_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();
$stats['avg_rating'] = $row['avg_rating'] ?? 0;
$stats['total_feedback'] = $row['total_feedback'];
?>

<div class="row mb-3">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../"><i class="fas fa-home"></i> <?php echo __('dashboard'); ?></a></li>
                <li class="breadcrumb-item active"><i class="fas fa-shopping-bag"></i> Customer <?php echo __('dashboard'); ?></li>
            </ol>
        </nav>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <div>
            <h1 class="h3 text-dark mb-1"><i class="fas fa-shopping-bag"></i> Customer <?php echo __('dashboard'); ?></h1>
            <p class="text-muted mb-0"><?php echo __('welcome'); ?>, <?php echo htmlspecialchars($user['name']); ?>!</p>
        </div>
        <button class="btn btn-primary position-relative" data-bs-toggle="offcanvas" data-bs-target="#cartOffcanvas">
            <i class="fas fa-shopping-cart"></i> <?php echo __('my_cart'); ?>
            <span id="cartBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none">0</span>
        </button>
    </div>
</div>

<!-- Tab Navigation -->
<div class="row mb-3">
    <div class="col-12">
        <ul class="nav nav-pills bg-white p-2 rounded shadow-sm mb-3" role="tablist">
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'dashboard' ? 'active' : ''; ?>" href="?tab=dashboard">
                    <i class="fas fa-chart-line me-1"></i> <?php echo __('summary'); ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'products' ? 'active' : ''; ?>" href="?tab=products">
                    <i class="fas fa-box me-1"></i> <?php echo __('products'); ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'orders' ? 'active' : ''; ?>" href="?tab=orders">
                    <i class="fas fa-history me-1"></i> <?php echo __('history'); ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'shop' ? 'active' : ''; ?>" href="?tab=shop">
                    <i class="fas fa-store me-1"></i> <?php echo __('store'); ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $activeTab == 'feedback' ? 'active' : ''; ?>" href="?tab=feedback">
                    <i class="fas fa-star me-1"></i> <?php echo __('feedback'); ?>
                </a>
            </li>
        </ul>
    </div>
</div>

<!-- Tab Content -->
<div class="tab-content">
    <?php if ($activeTab == 'dashboard'): ?>
        <div class="row">
            <div class="col-md-3 mb-3">
                <div class="card border-0 shadow-sm overflow-hidden h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                            <div class="flex-shrink-0 bg-primary-subtle text-primary rounded-circle p-3">
                                <i class="fas fa-shopping-cart fa-lg"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="text-muted mb-0"><?php echo __('total_orders'); ?></h6>
                                <h3 class="mb-0"><?php echo $stats['total_orders']; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card border-0 shadow-sm overflow-hidden h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                            <div class="flex-shrink-0 bg-success-subtle text-success rounded-circle p-3">
                                <i class="fas fa-wallet fa-lg"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="text-muted mb-0"><?php echo __('total_spent'); ?></h6>
                                <h3 class="mb-0"><?php echo __('rs'); ?> <?php echo number_format($stats['total_spent'], 2); ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card border-0 shadow-sm overflow-hidden h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                            <div class="flex-shrink-0 bg-warning-subtle text-warning rounded-circle p-3">
                                <i class="fas fa-star fa-lg"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="text-muted mb-0"><?php echo __('avg_rating'); ?></h6>
                                <h3 class="mb-0"><?php echo number_format($stats['avg_rating'], 1); ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card border-0 shadow-sm overflow-hidden h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                            <div class="flex-shrink-0 bg-info-subtle text-info rounded-circle p-3">
                                <i class="fas fa-comment-alt fa-lg"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="text-muted mb-0"><?php echo __('feedback_left'); ?></h6>
                                <h3 class="mb-0"><?php echo $stats['total_feedback']; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0"><?php echo __('recent_purchases'); ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th><?php echo __('date'); ?></th>
                                        <th><?php echo __('amount'); ?></th>
                                        <th><?php echo __('status'); ?></th>
                                        <th><?php echo __('action'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $limit = 5;
                                    $stmt = $conn->prepare("SELECT * FROM sales WHERE customer_id = ? ORDER BY sale_date DESC LIMIT ?");
                                    $stmt->bind_param("ii", $customer['id'], $limit);
                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                    $stmt->close();
                                    if ($result->num_rows > 0):
                                        while ($order = $result->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo date('M d, Y', strtotime($order['sale_date'])); ?></td>
                                                <td><?php echo __('rs'); ?> <?php echo number_format($order['total_amount'], 2); ?></td>
                                                <td><span class="badge bg-success-subtle text-success"><?php echo __('paid'); ?></span></td>
                                                <td><a href="?tab=orders" class="btn btn-sm btn-outline-primary"><?php echo __('view'); ?></a></td>
                                            </tr>
                                        <?php endwhile;
                                    else: ?>
                                        <tr><td colspan="4" class="text-center py-4 text-muted"><?php echo __('no_purchases'); ?></td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm bg-primary text-white">
                    <div class="card-body p-4 text-center">
                        <i class="fas fa-percentage fa-3x mb-3 opacity-50"></i>
                        <h4><?php echo __('special_discount'); ?>!</h4>
                        <p><?php echo __('online_purchase_msg'); ?></p>
                        <a href="?tab=products" class="btn btn-light"><?php echo __('shop_now'); ?></a>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($activeTab == 'products'): ?>
        <div class="mb-4 d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><?php echo __('shop_by_store'); ?></h5>
            <div class="input-group" style="max-width: 300px;">
                <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                <input type="text" id="productSearch" class="form-control border-start-0" placeholder="Search products...">
            </div>
        </div>

        <?php
        $shops = getActiveShops();
        foreach ($shops as $shop): ?>
            <div class="shop-section mb-5" data-shop-name="<?php echo htmlspecialchars($shop['name']); ?>">
                <div class="d-flex align-items-center mb-3 pb-2 border-bottom">
                    <div class="bg-primary text-white rounded-circle p-2 me-3" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-store"></i>
                    </div>
                    <div>
                        <h5 class="mb-0 fw-bold"><?php echo htmlspecialchars($shop['name']); ?></h5>
                        <small class="text-muted"><i class="fas fa-map-marker-alt me-1"></i> <?php echo htmlspecialchars($shop['address'] ?? 'Main Street, Matale'); ?></small>
                    </div>
                </div>

                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
                    <?php
                    $p_stmt = $conn->prepare("SELECT p.*, c.category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.shop_id = ? AND p.stock_quantity > 0 ORDER BY p.product_name");
                    $p_stmt->bind_param("i", $shop['id']);
                    $p_stmt->execute();
                    $p_result = $p_stmt->get_result();
                    $p_stmt->close();

                    if ($p_result->num_rows > 0):
                        while ($product = $p_result->fetch_assoc()): ?>
                            <div class="col product-card">
                                <div class="card h-100 border-0 shadow-sm hover-up overflow-hidden">
                                    <div class="product-img-placeholder bg-light d-flex align-items-center justify-content-center py-0 position-relative" style="height: 180px;">
                                        <?php if (!empty($product['image'])): ?>
                                            <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                        <?php else: ?>
                                            <?php echo getProductIcon($product['category_name'] ?? '', $product['product_name'] ?? ''); ?>
                                        <?php endif; ?>
                                        <span class="position-absolute top-0 end-0 m-2 badge bg-dark opacity-75 small"><?php echo htmlspecialchars($product['category_name'] ?? 'General'); ?></span>
                                    </div>
                                    <div class="card-body">
                                        <h6 class="card-title text-truncate" title="<?php echo htmlspecialchars($product['product_name']); ?>"><?php echo htmlspecialchars($product['product_name']); ?></h6>
                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <div>
                                                <small class="text-muted d-block text-decoration-line-through"><?php echo __('rs'); ?> <?php echo number_format($product['selling_price'] * 1.111, 2); ?></small>
                                                <div class="d-flex align-items-center">
                                                    <h5 class="text-primary mb-0 fw-bold"><?php echo __('rs'); ?> <?php echo number_format($product['selling_price'], 2); ?></h5>
                                                    <span class="badge bg-success ms-2 small">10% <?php echo __('discount'); ?></span>
                                                </div>
                                            </div>
                                            <button class="btn btn-primary btn-sm rounded-circle shadow-sm" onclick="addToCart(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['product_name']); ?>', <?php echo $product['selling_price']; ?>, <?php echo $shop['id']; ?>, '<?php echo htmlspecialchars($shop['name']); ?>')">
                                                <i class="fas fa-cart-plus"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile;
                    else: ?>
                        <div class="col-12">
                            <div class="alert alert-light border text-center py-4">
                                <i class="fas fa-info-circle mb-2"></i>
                                <p class="mb-0"><?php echo __('no_products_shop'); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>

    <?php elseif ($activeTab == 'orders'): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><?php echo __('payment_history'); ?></h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th><?php echo __('transaction_id'); ?></th>
                                <th><?php echo __('date'); ?></th>
                                <th><?php echo __('items'); ?></th>
                                <th><?php echo __('total_paid'); ?></th>
                                <th><?php echo __('method'); ?></th>
                                <th><?php echo __('status'); ?></th>
                                <th><?php echo __('details'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $customer_id_val = ($customer['id'] ?? 0);
                            $stmt = $conn->prepare("SELECT s.*, sh.name as name FROM sales s LEFT JOIN shops sh ON s.shop_id = sh.id WHERE s.customer_id = ? ORDER BY s.sale_date DESC");
                            $stmt->bind_param("i", $customer_id_val);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            $stmt->close();
                            if ($result->num_rows > 0):
                                while ($order = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($order['sale_date'])); ?></td>
                                        <td>
                                            <?php
                                            $itemResult = $conn->query("SELECT COUNT(*) as item_count FROM sale_items WHERE sale_id = " . $order['id']);
                                            $itemRow = $itemResult->fetch_assoc();
                                            echo $itemRow['item_count'];
                                    ?> <?php echo __('items'); ?>
                                        </td>
                                        <td class="fw-bold"><?php echo __('rs'); ?> <?php echo number_format($order['total_amount'], 2); ?></td>
                                        <td><span class="text-capitalize"><?php echo htmlspecialchars($order['payment_method']); ?></span></td>
                                        <td><span class="badge bg-success-subtle text-success"><?php echo __($order['payment_status']); ?></span></td>
                                        <td><button class="btn btn-sm btn-light border" onclick="showOrderDetails(<?php echo $order['id']; ?>)"><?php echo __('view_receipt'); ?></button></td>
                                    </tr>
                                <?php endwhile;
                            else: ?>
                                <tr><td colspan="7" class="text-center py-5 text-muted"><?php echo __('no_transactions_found'); ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <?php elseif ($activeTab == 'shop'): ?>
        <div class="row">
            <?php
            $shops = $conn->query("SELECT * FROM shops WHERE status = 'active' OR status IS NULL");
            while ($shop = $shops->fetch_assoc()): ?>
                <div class="col-md-6 mb-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center mb-3">
                                <div class="bg-primary text-white rounded p-3 me-3">
                                    <i class="fas fa-store fa-2x"></i>
                                </div>
                                <div>
                                    <h4 class="mb-1"><?php echo htmlspecialchars($shop['name']); ?></h4>
                                    <p class="text-muted mb-0"><i class="fas fa-map-marker-alt me-1"></i> <?php echo htmlspecialchars($shop['address']); ?></p>
                                </div>
                            </div>
                            <hr>
                            <div class="row g-3">
                                <div class="col-6">
                                    <small class="text-muted d-block"><?php echo __('contact'); ?></small>
                                    <span><?php echo htmlspecialchars($shop['phone'] ?? '+94 11 222 3333'); ?></span>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted d-block"><?php echo __('operating_hours'); ?></small>
                                    <span>8:00 AM - 8:00 PM</span>
                                </div>
                            </div>
                            <div class="mt-4">
                                <a href="?tab=products&shop=<?php echo $shop['id']; ?>" class="btn btn-outline-primary w-100"><?php echo __('browse_shop'); ?></a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

    <?php elseif ($activeTab == 'feedback'): ?>
        <div class="row">
            <div class="col-md-5">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0"><?php echo __('share_experience'); ?></h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="feedback.php">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="action" value="add_feedback">
                            <div class="mb-3">
                                <label class="form-label"><?php echo __('shop'); ?> (<?php echo __('optional'); ?>)</label>
                                <select class="form-control" name="shop_id">
                                    <option value=""><?php echo __('select_shop'); ?></option>
                                    <?php
                                    $all_shops = getActiveShops();
                                    foreach ($all_shops as $s): ?>
                                        <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label"><?php echo __('rating'); ?></label>
                                <div class="rating-input h3 text-warning">
                                    <i class="far fa-star" data-value="1" onclick="setRating(1)"></i>
                                    <i class="far fa-star" data-value="2" onclick="setRating(2)"></i>
                                    <i class="far fa-star" data-value="3" onclick="setRating(3)"></i>
                                    <i class="far fa-star" data-value="4" onclick="setRating(4)"></i>
                                    <i class="far fa-star" data-value="5" onclick="setRating(5)"></i>
                                    <input type="hidden" name="rating" id="ratingValue" value="0" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="message" class="form-label"><?php echo __('feedback_details'); ?></label>
                                <textarea class="form-control bg-light border-0" id="message" name="message" rows="4" placeholder="<?php echo __('feedback_placeholder'); ?>" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100"><?php echo __('submit_feedback'); ?></button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0"><?php echo __('my_recent_feedbacks'); ?></h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $customer_id_val = ($customer['id'] ?? 0);
                        $stmt = $conn->prepare("SELECT * FROM feedback WHERE customer_id = ? ORDER BY created_at DESC");
                        $stmt->bind_param("i", $customer_id_val);
                        $stmt->execute();
                        $fbResult = $stmt->get_result();
                        $stmt->close();
                        if ($fbResult->num_rows > 0):
                            while ($fb = $fbResult->fetch_assoc()): ?>
                                <div class="mb-4 pb-3 border-bottom last-child-border-0">
                                    <div class="d-flex justify-content-between mb-2">
                                        <div class="text-warning">
                                            <?php for ($i = 0; $i < 5; $i++): ?>
                                                <i class="<?php echo ($i < $fb['rating']) ? 'fas' : 'far'; ?> fa-star"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <small class="text-muted"><?php echo date('M d, Y', strtotime($fb['created_at'])); ?></small>
                                    </div>
                                    <p class="mb-0"><?php echo htmlspecialchars($fb['message']); ?></p>
                                </div>
                            <?php endwhile;
                        else: ?>
                            <div class="text-center py-4 text-muted">
                                <p><?php echo __('no_feedback'); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Cart Offcanvas -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="cartOffcanvas">
    <div class="offcanvas-header bg-primary text-white">
        <h5 class="offcanvas-title"><i class="fas fa-shopping-cart me-2"></i> <?php echo __('your_cart'); ?></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <div id="cartItems">
            <!-- Cart items will be loaded here via JS -->
        </div>
        
        <div id="cartSummary" class="mt-4 border-top pt-3 d-none">
            <div class="d-flex justify-content-between mb-2">
                <span><?php echo __('subtotal'); ?></span>
                <span id="cartSubtotal"><?php echo __('rs'); ?> 0.00</span>
            </div>
            <div class="d-flex justify-content-between mb-2 text-success fw-bold">
                <span><?php echo __('discount'); ?></span>
                <span id="cartDiscount">- <?php echo __('rs'); ?> 0.00</span>
            </div>
            <hr>
            <div class="d-flex justify-content-between mb-4 h5 fw-bold text-primary">
                <span><?php echo __('total'); ?></span>
                <span id="cartTotal"><?php echo __('rs'); ?> 0.00</span>
            </div>
            
            <form method="POST">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="checkout">
                <input type="hidden" name="cart_data" id="cartDataInput">
                <input type="hidden" name="shop_id" id="cartShopId">

                <div class="mb-3">
                    <label class="form-label small fw-bold"><?php echo __('payment_status'); ?></label>
                    <select name="payment_status" class="form-select form-select-sm" required>
                        <option value="pending"><?php echo __('pending'); ?></option>
                        <option value="paid"><?php echo __('paid'); ?></option>
                        <option value="not_paid"><?php echo __('not_paid'); ?></option>
                    </select>
                </div>

                <button type="submit" class="btn btn-success w-100 py-2 fw-bold mb-2">
                    <i class="fas fa-check-circle me-2"></i> <?php echo __('confirm'); ?> <?php echo __('orders'); ?>
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm w-100" data-bs-dismiss="offcanvas">
                    <?php echo __('continue_shopping'); ?>
                </button>
            </form>
        </div>
        
        <div id="cartEmpty" class="text-center py-5">
            <i class="fas fa-shopping-basket fa-3x text-muted mb-3 opacity-25"></i>
            <p class="text-muted"><?php echo __('cart_empty'); ?></p>
            <button class="btn btn-outline-primary btn-sm" data-bs-dismiss="offcanvas"><?php echo __('start_shopping'); ?></button>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
let cart = JSON.parse(localStorage.getItem('hardware_cart')) || [];

function saveCart() {
    localStorage.setItem('hardware_cart', JSON.stringify(cart));
    updateCartUI();
}

function addToCart(id, name, price, shopId, shopName) {
    // For simplicity in this multi-shop system, we restrict cart to one shop at a time
    if (cart.length > 0 && cart[0].shopId !== shopId) {
        if (!confirm('<?php echo __('clear_cart_confirm'); ?>')) {
            return;
        }
        cart = [];
    }
    
    let existingItem = cart.find(item => item.id === id);
    if (existingItem) {
        existingItem.qty++;
    } else {
        cart.push({ id, name, price, shopId, shopName, qty: 1 });
    }
    saveCart();
    
    // Show toast or feedback
    const toast = document.createElement('div');
    toast.className = 'position-fixed bottom-0 end-0 m-3 alert alert-primary animate__animated animate__fadeInUp';
    toast.innerHTML = `<i class="fas fa-check-circle me-2"></i> ${name} <?php echo __('added_to_cart'); ?>`;
    document.body.appendChild(toast);
    setTimeout(() => {
        toast.classList.replace('animate__fadeInUp', 'animate__fadeOutDown');
        setTimeout(() => toast.remove(), 1000);
    }, 2000);
}

function removeFromCart(id) {
    cart = cart.filter(item => item.id !== id);
    saveCart();
}

function updateQty(id, delta) {
    let item = cart.find(item => item.id === id);
    if (item) {
        item.qty += delta;
        if (item.qty <= 0) {
            removeFromCart(id);
        } else {
            saveCart();
        }
    }
}

function updateCartUI() {
    const cartItems = document.getElementById('cartItems');
    const cartBadge = document.getElementById('cartBadge');
    const cartSummary = document.getElementById('cartSummary');
    const cartEmpty = document.getElementById('cartEmpty');
    
    // Update badge
    const totalItems = cart.reduce((sum, item) => sum + item.qty, 0);
    if (totalItems > 0) {
        cartBadge.textContent = totalItems;
        cartBadge.classList.remove('d-none');
        cartSummary.classList.remove('d-none');
        cartEmpty.classList.add('d-none');
    } else {
        cartBadge.classList.add('d-none');
        cartSummary.classList.add('d-none');
        cartEmpty.classList.remove('d-none');
    }
    
    // Update list
    let html = '';
    let subtotal = 0;
    cart.forEach(item => {
        const itemTotal = item.price * item.qty;
        subtotal += itemTotal;
        html += `
            <div class="card mb-3 border-0 bg-light">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="mb-0 text-truncate" style="max-width: 150px;">${item.name}</h6>
                        <button class="btn btn-link text-danger p-0 ms-2" onclick="removeFromCart(${item.id})"><i class="fas fa-times"></i></button>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="btn-group btn-group-sm bg-white shadow-sm rounded">
                            <button class="btn btn-link text-dark px-2" onclick="updateQty(${item.id}, -1)"><i class="fas fa-minus small"></i></button>
                            <span class="px-2 align-self-center fw-bold">${item.qty}</span>
                            <button class="btn btn-link text-dark px-2" onclick="updateQty(${item.id}, 1)"><i class="fas fa-plus small"></i></button>
                        </div>
                        <span class="fw-bold"><?php echo __('rs'); ?> ${itemTotal.toLocaleString(undefined, {minimumFractionDigits: 2})}</span>
                    </div>
                </div>
            </div>
        `;
    });
    cartItems.innerHTML = html;
    
    // Update summary
    const discount = subtotal * 0.10; // 10% Discount
    const total = subtotal - discount;
    
    document.getElementById('cartSubtotal').textContent = `<?php echo __('rs'); ?> ${subtotal.toLocaleString(undefined, {minimumFractionDigits: 2})}`;
    document.getElementById('cartDiscount').textContent = `- <?php echo __('rs'); ?> ${discount.toLocaleString(undefined, {minimumFractionDigits: 2})}`;
    document.getElementById('cartTotal').textContent = `<?php echo __('rs'); ?> ${total.toLocaleString(undefined, {minimumFractionDigits: 2})}`;
    
    // Update hidden inputs
    document.getElementById('cartDataInput').value = JSON.stringify(cart);
    if (cart.length > 0) {
        document.getElementById('cartShopId').value = cart[0].shopId;
    }
}

function setRating(val) {
    document.getElementById('ratingValue').value = val;
    document.querySelectorAll('.rating-input i').forEach((star, index) => {
        if (index < val) {
            star.classList.replace('far', 'fas');
        } else {
            star.classList.replace('fas', 'far');
        }
    });
}

// Initial UI Update
document.addEventListener('DOMContentLoaded', updateCartUI);

// Search and Filter functionality
const searchInput = document.getElementById('productSearch');

function filterProducts() {
    const term = searchInput ? searchInput.value.toLowerCase() : '';
    
    document.querySelectorAll('.shop-section').forEach(section => {
        let hasVisibleProducts = false;
        const products = section.querySelectorAll('.product-card');
        
        products.forEach(card => {
            const title = card.querySelector('.card-title').textContent.toLowerCase();
            const match = title.includes(term);
            card.style.display = match ? '' : 'none';
            if (match) hasVisibleProducts = true;
        });
        
        section.style.display = hasVisibleProducts ? '' : 'none';
    });
}

if (searchInput) searchInput.addEventListener('keyup', filterProducts);

function showOrderDetails(saleId) {
    // Placeholder for actual receipt view
    alert('Displaying receipt for Transaction #' + saleId.toString().padStart(5, '0'));
}
</script>

<style>
.hover-up:hover {
    transform: translateY(-5px);
    transition: transform 0.3s ease;
}
.bg-primary-subtle { background-color: #cfe2ff; }
.bg-success-subtle { background-color: #d1e7dd; }
.bg-warning-subtle { background-color: #fff3cd; }
.bg-info-subtle { background-color: #cff4fc; }
.last-child-border-0:last-child { border-bottom: 0 !important; }
</style>
