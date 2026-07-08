<?php
include '../includes/db.php';
include '../includes/auth.php';
include_once '../includes/shop.php';
requireRole('staff');

$shop_id = getCurrentUserShopId();
$message = $_GET['message'] ?? '';
$error = '';

// Handle stock update
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') == 'POST' && isset($_POST['action'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = __('csrf_error');
    } elseif ($_POST['action'] == 'update_stock') {
        $product_id = (int)$_POST['product_id'];
        $new_quantity = (int)$_POST['new_quantity'];

        $stmt = $conn->prepare("UPDATE products SET stock_quantity = ? WHERE id = ? AND shop_id = ?");
        $stmt->bind_param("iii", $new_quantity, $product_id, $shop_id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            redirectTo("inventory.php?message=" . urlencode(__('stock_updated')));
            exit();
        } else {
            $error = __('failed_update_stock');
        }
        $stmt->close();
    }
}

// Get low stock products
$query = "SELECT p.*, c.category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.stock_quantity <= p.reorder_level AND p.shop_id = ? ORDER BY p.stock_quantity ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $shop_id);
$stmt->execute();
$low_stock_products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get total products count
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM products WHERE shop_id = ?");
$stmt->bind_param("i", $shop_id);
$stmt->execute();
$total_row = $stmt->get_result()->fetch_assoc();
$total_products = (int)($total_row['total'] ?? 0);
$stmt->close();

// Get average stock
$stmt = $conn->prepare("SELECT AVG(stock_quantity) as average FROM products WHERE shop_id = ?");
$stmt->bind_param("i", $shop_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$avg_stock = round($row['average'] ?? 0, 2);
$stmt->close();

include '../includes/header.php';
?>

<div class="row mb-3">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../"><i class="fas fa-home"></i> <?php echo __('dashboard'); ?></a></li>
                <li class="breadcrumb-item active"><i class="fas fa-warehouse"></i> <?php echo __('inventory_management'); ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 text-dark"><i class="fas fa-warehouse"></i> <?php echo __('inventory_management'); ?></h1>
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

<!-- Quick Stats -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="text-muted mb-2"><?php echo __('total_products'); ?></h6>
                <h3 class="mb-0"><?php echo $total_products; ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="text-muted mb-2"><?php echo __('low_stock_products'); ?></h6>
                <h3 class="mb-0"><?php echo count($low_stock_products); ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="text-muted mb-2"><?php echo __('avg_stock_level'); ?></h6>
                <h3 class="mb-0"><?php echo $avg_stock; ?></h3>
            </div>
        </div>
    </div>
</div>

<!-- Low Stock Alert -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm border-left-danger">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="fas fa-exclamation-triangle"></i> <?php echo __('low_stock_items'); ?></h5>
            </div>
            <div class="card-body">
                <?php if (!empty($low_stock_products)): ?>
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th><?php echo __('image'); ?></th>
                                    <th><?php echo __('product_name'); ?></th>
                                    <th><?php echo __('stock'); ?></th>
                                    <th><?php echo __('reorder_level'); ?></th>
                                    <th><?php echo __('status'); ?></th>
                                    <th><?php echo __('action'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($low_stock_products as $product): ?>
                                    <tr>
                                        <td>
                                            <?php if (!empty($product['image'])): ?>
                                                <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="Product" class="rounded" style="width: 30px; height: 30px; object-fit: cover;">
                                            <?php else: ?>
                                                <?php echo getProductIcon($product['category_name'] ?? '', $product['product_name'] ?? '', 'fa-sm'); ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                        <td><?php echo $product['stock_quantity']; ?></td>
                                        <td><?php echo $product['reorder_level']; ?></td>
                                        <td>
                                            <?php if ($product['stock_quantity'] == 0): ?>
                                                <span class="badge bg-danger"><?php echo __('out_of_stock'); ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-warning"><?php echo __('critical'); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#updateStockModal" onclick="setProductId(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['product_name']); ?>', <?php echo $product['stock_quantity']; ?>)">
                                                <i class="fas fa-edit"></i> <?php echo __('update'); ?>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-success mb-0">
                        <i class="fas fa-check-circle"></i> <?php echo __('all_stock_sufficient'); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Update Stock Modal -->
<div class="modal fade" id="updateStockModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit"></i> <?php echo __('update_stock'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="update_stock">
                <input type="hidden" name="product_id" id="modal_product_id" value="">
                <div class="modal-body">
                    <p class="mb-3"><?php echo __('product'); ?>: <strong id="modal_product_name"></strong></p>
                    <label for="modal_current_stock" class="form-label"><?php echo __('stock'); ?>: <strong id="modal_current_stock"></strong></label>

                    <label for="new_quantity" class="form-label mt-3"><?php echo __('new_quantity'); ?> *</label>
                    <input type="number" class="form-control" id="new_quantity" name="new_quantity" required>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo __('cancel'); ?></button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?php echo __('update_stock'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function setProductId(id, name, current) {
    document.getElementById('modal_product_id').value = id;
    document.getElementById('modal_product_name').textContent = name;
    document.getElementById('modal_current_stock').textContent = current;
    document.getElementById('new_quantity').value = current;
}
</script>

<?php include '../includes/footer.php'; ?>
