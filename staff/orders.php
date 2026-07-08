<?php
include '../includes/db.php';
include '../includes/header.php';
include_once '../includes/shop.php';

requireRole(['staff', 'owner']);

$shop_id = getCurrentUserShopId();
$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle actions
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') == 'POST' && isset($_POST['action'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = __('csrf_error');
    } elseif ($_POST['action'] == 'cancel_order') {
        $order_id = (int)$_POST['order_id'];
        // Check if order belongs to shop and is pending
        $stmt = $conn->prepare("SELECT id FROM orders WHERE id = ? AND shop_id = ? AND status IN ('pending', 'accepted', 'reserved')");
        $stmt->bind_param("ii", $order_id, $shop_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $update = $conn->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
            $update->bind_param("i", $order_id);
            if ($update->execute()) {
                $message = __('order_cancelled_success');
                notifySupplierForOrder($order_id, 'order_cancelled', __('order_cancelled'), __('order_cancelled_msg'));
            }
            $update->close();
        } else {
            $error = __('order_cancel_error');
        }
        $stmt->close();
    } elseif ($_POST['action'] == 'receive_order') {
        $order_id = (int)$_POST['order_id'];
        // Check if order belongs to shop
        $stmt = $conn->prepare("SELECT id FROM orders WHERE id = ? AND shop_id = ?");
        $stmt->bind_param("ii", $order_id, $shop_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $update = $conn->prepare("UPDATE orders SET status = 'received' WHERE id = ?");
            $update->bind_param("i", $order_id);
            if ($update->execute()) {
                $message = __('order_received_success');
                notifySupplierForOrder($order_id, 'order_received', __('order_received'), __('shop_received_order_msg'));
            }
            $update->close();
        }
        $stmt->close();
    } elseif ($_POST['action'] == 'place_order') {
        $supplier_id = (int)$_POST['supplier_id'];
        $product_id = (int)$_POST['product_id'];
        $quantity = (int)$_POST['quantity'];

        if ($supplier_id && $product_id && $quantity > 0) {
            $order_number = 'ORD-' . time();
            $stmt = $conn->prepare("INSERT INTO orders (shop_id, supplier_id, order_number, created_by) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iisi", $shop_id, $supplier_id, $order_number, $user_id);
            if ($stmt->execute()) {
                $order_id = $conn->insert_id;
                
                // Get product price (using buying price or selling price)
                $prod = $conn->query("SELECT buying_price FROM products WHERE id = $product_id")->fetch_assoc();
                $price = $prod['buying_price'] ?? 0;
                
                $item_stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                $item_stmt->bind_param("iiid", $order_id, $product_id, $quantity, $price);
                $item_stmt->execute();
                
                // Update total amount
                $stmt = $conn->prepare("UPDATE orders SET total_amount = (SELECT SUM(total_price) FROM order_items WHERE order_id = ?) WHERE id = ?");
                $stmt->bind_param("ii", $order_id, $order_id);
                $stmt->execute();
                $stmt->close();
                
                notifySupplierForOrder($order_id, 'order_placed', __('new_order_received'), __('you_received_order_msg'));
                
                $message = __('order_placed_success');
            } else {
                $error = __('failed_place_order');
            }
        } else {
            $error = __('all_fields_required');
        }
    }
}

// Fetch orders
$query = "SELECT o.*, s.supplier_name FROM orders o JOIN suppliers s ON o.supplier_id = s.id WHERE o.shop_id = ? ORDER BY o.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $shop_id);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch suppliers
$suppliers = $conn->query("SELECT * FROM suppliers WHERE status = 'active' OR status IS NULL")->fetch_all(MYSQLI_ASSOC);

// Fetch products
$stmt = $conn->prepare("SELECT * FROM products WHERE shop_id = ?");
$stmt->bind_param("i", $shop_id);
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<div class="row mb-3">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../"><i class="fas fa-home"></i> <?php echo __('dashboard'); ?></a></li>
                <li class="breadcrumb-item active"><i class="fas fa-shopping-cart"></i> <?php echo __('manage_orders'); ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <h1 class="h3 text-dark"><i class="fas fa-shopping-cart"></i> <?php echo __('manage_orders'); ?></h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#placeOrderModal"><i class="fas fa-plus"></i> <?php echo __('place_new_order'); ?></button>
    </div>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th><?php echo __('order_number'); ?></th>
                                <th><?php echo __('supplier'); ?></th>
                                <th><?php echo __('date'); ?></th>
                                <th><?php echo __('total_amount'); ?></th>
                                <th><?php echo __('status'); ?></th>
                                <th><?php echo __('action'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                    <td><?php echo htmlspecialchars($order['supplier_name']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                    <td>Rs. <?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $order['status'] == 'pending' ? 'warning' : 
                                                 ($order['status'] == 'accepted' ? 'success' : 
                                                  ($order['status'] == 'out_of_stock' ? 'dark' :
                                                  ($order['status'] == 'cancelled' ? 'secondary' : 'danger')));
                                        ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (in_array($order['status'], ['pending', 'accepted', 'reserved'])): ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Cancel this order?');">
                                                <?php csrf_field(); ?>
                                                <input type="hidden" name="action" value="cancel_order">
                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><?php echo __('cancel'); ?></button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($order['status'] == 'accepted'): ?>
                                            <form method="POST" class="d-inline">
                                                <?php csrf_field(); ?>
                                                <input type="hidden" name="action" value="receive_order">
                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-success"><?php echo __('mark_received'); ?></button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if(empty($orders)): ?>
                                <tr><td colspan="6" class="text-center"><?php echo __('no_orders_found'); ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Place Order Modal -->
<div class="modal fade" id="placeOrderModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus"></i> <?php echo __('place_order'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="place_order">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('supplier'); ?> *</label>
                        <select name="supplier_id" class="form-control" required>
                            <option value=""><?php echo __('select_supplier'); ?></option>
                            <?php foreach ($suppliers as $sup): ?>
                                <option value="<?php echo $sup['id']; ?>"><?php echo htmlspecialchars($sup['supplier_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('product'); ?> *</label>
                        <select name="product_id" class="form-control" required>
                            <option value=""><?php echo __('select_product'); ?></option>
                            <?php foreach ($products as $prod): ?>
                                <option value="<?php echo $prod['id']; ?>"><?php echo htmlspecialchars($prod['product_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('quantity'); ?> *</label>
                        <input type="number" name="quantity" class="form-control" min="1" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo __('close'); ?></button>
                    <button type="submit" class="btn btn-primary"><?php echo __('place_order'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
