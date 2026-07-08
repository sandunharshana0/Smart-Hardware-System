<?php
include '../includes/db.php';
include '../includes/header.php';
include_once '../includes/shop.php';

requireRole('supplier');

$user = getUserInfo();
$supplier_result = $conn->query("SELECT id FROM suppliers WHERE user_id = " . $_SESSION['user_id']);
$supplier = $supplier_result->fetch_assoc();

if (!$supplier) {
    die('Supplier profile not found');
}

$supplier_id = $supplier['id'];
$action = $_GET['action'] ?? '';
$order_id = $_GET['order_id'] ?? 0;

// Handle order actions
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') == 'POST' && isset($_POST['action'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = __('csrf_error');
    } else {
    $order_id = (int)$_POST['order_id'];
    $action = $_POST['action'];
    
    // Verify order belongs to this supplier
    $verify = $conn->query("SELECT id FROM orders WHERE id = $order_id AND supplier_id = $supplier_id");
    if ($verify->num_rows == 0) {
        $error = __('order_not_found');
    } else {
        $status_map = [
            'accept' => 'accepted',
            'reject' => 'rejected',
            'reserve' => 'reserved',
            'out_of_stock' => 'out_of_stock',
            'cancel' => 'cancelled'
        ];
        
        $new_status = $status_map[$action] ?? null;
        
        if ($new_status) {
            $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $new_status, $order_id);
            
            if ($stmt->execute()) {
                notifyShopUsersForOrder(
                    $order_id,
                    'order_' . $action,
                    __('order') . ' ' . __($new_status),
                    __('order') . ' #' . $order_id . ' ' . __('has_been') . ' ' . __($new_status) . '.'
                );
                
                $message = __('order_status_updated') . ": " . __($new_status);
                redirectTo("orders.php?message=" . urlencode($message));
                exit;
            }
            $stmt->close();
        }
    }
    }
}

$message = $_GET['message'] ?? '';
$filter_status = $_GET['status'] ?? '';

// Get supplier orders
$query = "SELECT o.*, COUNT(oi.id) as item_count, SUM(oi.total_price) as total 
          FROM orders o 
          LEFT JOIN order_items oi ON o.id = oi.order_id 
          WHERE o.supplier_id = $supplier_id";

if ($filter_status) {
    $filter_status = $conn->real_escape_string($filter_status);
    $query .= " AND o.status = '$filter_status'";
}

$query .= " GROUP BY o.id ORDER BY o.created_at DESC";
$result = $conn->query($query);
$orders = $result->fetch_all(MYSQLI_ASSOC);
?>

<div class="row mb-3">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../"><i class="fas fa-home"></i> Dashboard</a></li>
                <li class="breadcrumb-item active"><i class="fas fa-shopping-cart"></i> <?php echo __('orders'); ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 text-dark"><i class="fas fa-shopping-cart"></i> Incoming Orders</h1>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Filter Buttons -->
<div class="row mb-3">
    <div class="col-12">
        <a href="?status=" class="btn btn-outline-primary btn-sm"><?php echo __('all_orders'); ?></a>
        <a href="?status=pending" class="btn btn-outline-warning btn-sm"><?php echo __('pending'); ?></a>
        <a href="?status=accepted" class="btn btn-outline-success btn-sm"><?php echo __('accepted'); ?></a>
        <a href="?status=rejected" class="btn btn-outline-danger btn-sm"><?php echo __('rejected'); ?></a>
        <a href="?status=reserved" class="btn btn-outline-info btn-sm"><?php echo __('reserved'); ?></a>
        <a href="?status=out_of_stock" class="btn btn-outline-dark btn-sm"><?php echo __('out_of_stock'); ?></a>
        <a href="?status=cancelled" class="btn btn-outline-secondary btn-sm"><?php echo __('cancelled'); ?></a>
    </div>
</div>

<?php if (!empty($orders)): ?>
<div class="row">
    <div class="col-12">
        <?php foreach ($orders as $order): ?>
        <div class="card shadow-sm mb-3">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="mb-0"><?php echo __('order'); ?> #<?php echo htmlspecialchars($order['order_number']); ?></h6>
                    <small class="text-muted"><?php echo __('placed_on'); ?> <?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></small>
                </div>
                <span class="badge bg-<?php 
                    echo $order['status'] == 'pending' ? 'warning' : 
                         ($order['status'] == 'accepted' ? 'success' : 
                          ($order['status'] == 'rejected' ? 'danger' :
                           ($order['status'] == 'out_of_stock' ? 'dark' :
                           ($order['status'] == 'cancelled' ? 'secondary' : 'info'))));
                ?>">
                    <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                </span>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-8">
                        <h6><?php echo __('order_items'); ?> (<?php echo $order['item_count']; ?> <?php echo __('items'); ?>)</h6>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th><?php echo __('product'); ?></th>
                                        <th><?php echo __('quantity'); ?></th>
                                        <th><?php echo __('price'); ?></th>
                                        <th><?php echo __('total'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $items_result = $conn->query("SELECT oi.*, p.product_name, p.image, c.category_name FROM order_items oi JOIN products p ON oi.product_id = p.id LEFT JOIN categories c ON p.category_id = c.id WHERE oi.order_id = " . $order['id']);
                                    while ($item = $items_result->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="me-2">
                                                    <?php if (!empty($item['image'])): ?>
                                                        <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="Product" class="rounded" style="width: 25px; height: 25px; object-fit: cover;">
                                                    <?php else: ?>
                                                        <?php echo getProductIcon($item['category_name'] ?? '', $item['product_name'] ?? '', 'fa-xs'); ?>
                                                    <?php endif; ?>
                                                </div>
                                                <?php echo htmlspecialchars($item['product_name']); ?>
                                            </div>
                                        </td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td><?php echo __('rs'); ?> <?php echo number_format($item['price'], 2); ?></td>
                                        <td><?php echo __('rs'); ?> <?php echo number_format($item['total_price'], 2); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-light">
                            <div class="card-body">
                                <p><strong><?php echo __('total_amount'); ?>:</strong> <?php echo __('rs'); ?> <?php echo number_format($order['total'], 2); ?></p>
                                <p><strong><?php echo __('status'); ?>:</strong> <?php echo __($order['status']); ?></p>
                                <p><strong><?php echo __('shop'); ?>:</strong> <?php echo htmlspecialchars(getShopName($order['shop_id'])); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($order['status'] == 'pending'): ?>
                <div class="mt-3">
                    <h6><?php echo __('actions'); ?>:</h6>
                    <form method="POST" class="d-flex gap-2">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                        <button type="submit" name="action" value="accept" class="btn btn-success btn-sm">
                            <i class="fas fa-check"></i> <?php echo __('accept_order'); ?>
                        </button>
                        <button type="submit" name="action" value="reserve" class="btn btn-info btn-sm">
                            <i class="fas fa-hourglass-half"></i> <?php echo __('reserve'); ?>
                        </button>
                        <button type="submit" name="action" value="out_of_stock" class="btn btn-warning btn-sm">
                            <i class="fas fa-exclamation-triangle"></i> <?php echo __('out_of_stock'); ?>
                        </button>
                        <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm" onclick="return confirm('<?php echo __('are_you_sure'); ?>');">
                            <i class="fas fa-times"></i> <?php echo __('reject_order'); ?>
                        </button>
                    </form>
                </div>
                <?php elseif (in_array($order['status'], ['accepted', 'reserved'])): ?>
                <div class="mt-3">
                    <h6><?php echo __('actions'); ?>:</h6>
                    <form method="POST" class="d-flex gap-2">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                        <button type="submit" name="action" value="cancel" class="btn btn-danger btn-sm" onclick="return confirm('<?php echo __('cancel_accepted_order_confirm'); ?>');">
                            <i class="fas fa-times-circle"></i> <?php echo __('cancel_order'); ?>
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php else: ?>
<div class="row">
    <div class="col-12">
        <div class="alert alert-info text-center" role="alert">
            <i class="fas fa-inbox"></i>
            <br>
            <strong><?php echo __('no_orders_found'); ?></strong>
            <p class="mb-0"><?php echo __('no_matching_orders'); ?></p>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
