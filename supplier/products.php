<?php
include '../includes/db.php';
include '../includes/header.php';

requireRole('supplier');

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT id FROM suppliers WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$supplier_result = $stmt->get_result();
$supplier = $supplier_result->fetch_assoc();
$stmt->close();
$supplier_id = $supplier ? $supplier['id'] : 0;

// Get supplier's products
$query = "SELECT p.*, c.category_name, s.supplier_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          LEFT JOIN suppliers s ON p.supplier_id = s.id 
          WHERE p.supplier_id = ? 
          ORDER BY p.product_name";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $supplier_id);
$stmt->execute();
$result = $stmt->get_result();
$products = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get total products and stock
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM products WHERE supplier_id = ?");
$stmt->bind_param("i", $supplier_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();
$total_products = $row['total'];

$stmt = $conn->prepare("SELECT SUM(stock_quantity) as total_stock FROM products WHERE supplier_id = ?");
$stmt->bind_param("i", $supplier_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();
$total_stock = $row['total_stock'] ?? 0;
?>

<div class="row mb-3">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../"><i class="fas fa-home"></i> <?php echo __('dashboard'); ?></a></li>
                <li class="breadcrumb-item active"><i class="fas fa-box"></i> <?php echo __('my_products'); ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 text-dark"><i class="fas fa-box"></i> <?php echo __('my_products'); ?></h1>
    </div>
</div>

<!-- Stats -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="text-muted mb-2"><?php echo __('total_products'); ?></h6>
                <h3 class="mb-0"><?php echo $total_products; ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="text-muted mb-2"><?php echo __('total_stock'); ?></h6>
                <h3 class="mb-0"><?php echo $total_stock; ?></h3>
            </div>
        </div>
    </div>
</div>

<!-- Products Table -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-list"></i> <?php echo __('products_list'); ?></h5>
            </div>
            <div class="card-body">
                <?php if (empty($products)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> <?php echo __('no_products_supplied'); ?>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th><?php echo __('product_name'); ?></th>
                                    <th><?php echo __('category'); ?></th>
                                    <th><?php echo __('buying_price'); ?></th>
                                    <th><?php echo __('selling_price'); ?></th>
                                    <th><?php echo __('stock'); ?></th>
                                    <th><?php echo __('status'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                        <td><?php echo htmlspecialchars($product['category_name'] ?? 'N/A'); ?></td>
                                        <td>Rs. <?php echo number_format($product['buying_price'], 2); ?></td>
                                        <td>Rs. <?php echo number_format($product['selling_price'], 2); ?></td>
                                        <td><?php echo $product['stock_quantity']; ?></td>
                                        <td>
                                            <?php if ($product['stock_quantity'] <= $product['reorder_level']): ?>
                                                <span class="badge bg-danger"><?php echo __('low_stock'); ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-success"><?php echo __('in_stock'); ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
