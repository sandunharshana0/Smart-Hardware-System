<?php
include '../includes/db.php';
include '../includes/auth.php';
include_once '../includes/shop.php';

requireRole(['admin', 'owner']);

// Get selected shop
$userShopId = getCurrentUserShopId();
if ($_SESSION['role'] !== 'admin' && $userShopId) {
    $selected_shop = $userShopId;
} else {
    $selected_shop = isset($_GET['shop_id']) ? (int)$_GET['shop_id'] : 0;
}

$message = $_GET['message'] ?? '';
$error = '';

function productsRedirectUrl($message, $selectedShop) {
    $params = ['message' => $message];
    if ($selectedShop > 0) {
        $params['shop_id'] = $selectedShop;
    }
    return 'products.php?' . http_build_query($params);
}

// Handle form submissions
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') == 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "CSRF token validation failed";
    } elseif (isset($_POST['action'])) {
        if ($_POST['action'] == 'add') {
            $product_name = sanitize($_POST['product_name']);
            $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
            $supplier_id = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;

            // If owner, force their shop_id
            if ($_SESSION['role'] === 'owner') {
                $shop_id = $userShopId;
            } else {
                $shop_id = $_POST['shop_id'] ? (int)$_POST['shop_id'] : null;
            }
            $buying_price = (float)$_POST['buying_price'];
            $selling_price = (float)$_POST['selling_price'];
            $stock_quantity = !empty($_POST['stock_quantity']) ? (int)$_POST['stock_quantity'] : 0;
            $reorder_level = !empty($_POST['reorder_level']) ? (int)$_POST['reorder_level'] : 10;
            $description = sanitize($_POST['description']);
            $image = sanitize($_POST['image']);

            // Validate required fields
            if (empty($product_name) || empty($shop_id) || $buying_price <= 0 || $selling_price <= 0) {
                $error = "Product name, shop, buying price, and selling price are required.";
            } else {
                $stmt = $conn->prepare("INSERT INTO products (product_name, category_id, supplier_id, shop_id, buying_price, selling_price, stock_quantity, reorder_level, description, image)
                                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("siiiddiiss", $product_name, $category_id, $supplier_id, $shop_id, $buying_price, $selling_price, $stock_quantity, $reorder_level, $description, $image);

                if ($stmt->execute()) {
                    redirectTo(productsRedirectUrl("Product added successfully!", $selected_shop));
                    exit();
                } else {
                    $error = "Failed to add product: " . $stmt->error;
                }
                $stmt->close();
            }
        } elseif ($_POST['action'] == 'delete') {
            $product_id = (int)$_POST['product_id'];

            // Security check for owners
            if ($_SESSION['role'] === 'owner') {
                $check = $conn->query("SELECT id FROM products WHERE id = $product_id AND shop_id = $userShopId");
                if ($check->num_rows == 0) {
                    die("Unauthorized access");
                }
            }

            $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
            $stmt->bind_param("i", $product_id);

            if ($stmt->execute()) {
                redirectTo(productsRedirectUrl("Product deleted successfully!", $selected_shop));
                exit();
            } else {
                $error = "Failed to delete product.";
            }
            $stmt->close();
        }
    }
}

$all_shops = getActiveShops();

// Get all products with category, supplier and shop info
$where_clause = $selected_shop > 0 ? " WHERE p.shop_id = $selected_shop " : "";
$query = "SELECT p.*, c.category_name, s.supplier_name, sh.name as name
          FROM products p
          LEFT JOIN categories c ON p.category_id = c.id
          LEFT JOIN suppliers s ON p.supplier_id = s.id
          LEFT JOIN shops sh ON p.shop_id = sh.id
          $where_clause
          ORDER BY p.product_name";
$result = $conn->query($query);
$products = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

// Get categories
$categories = [];
$result = $conn->query("SELECT * FROM categories ORDER BY category_name");
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

// Get suppliers
$suppliers = [];
$result = $conn->query("SELECT * FROM suppliers ORDER BY supplier_name");
while ($row = $result->fetch_assoc()) {
    $suppliers[] = $row;
}

include '../includes/header.php';
?>

<div class="row mb-3">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../"><i class="fas fa-home"></i> <?php echo __('dashboard'); ?></a></li>
                <li class="breadcrumb-item active"><i class="fas fa-box"></i> <?php echo __('products'); ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-4">
        <h1 class="h3 text-dark"><i class="fas fa-box"></i> <?php echo __('products'); ?></h1>
    </div>
    <div class="col-md-5">
        <?php if ($_SESSION['role'] === 'admin'): ?>
        <form method="GET" class="d-flex gap-2">
            <select name="shop_id" class="form-select" onchange="this.form.submit()">
                <option value="0"><?php echo __('all_shops'); ?></option>
                <?php foreach ($all_shops as $shop): ?>
                    <option value="<?php echo $shop['id']; ?>" <?php echo $selected_shop == $shop['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($shop['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php else: ?>
            <span class="badge bg-info p-2">Shop: <?php echo htmlspecialchars(getShopName($selected_shop)); ?></span>
        <?php endif; ?>
    </div>
    <div class="col-md-3 text-end">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
            <i class="fas fa-plus"></i> <?php echo __('add_product'); ?>
        </button>
    </div>
</div>

<!-- Product Tabs -->
<ul class="nav nav-tabs mb-4" id="productTabs" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#allProducts"><?php echo __('all_shops'); ?> <?php echo __('products'); ?> (<?php echo count($products); ?>)</button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#lowStock"><?php echo __('low_stock'); ?></button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#pendingProducts"><?php echo __('pending_inactive'); ?></button>
    </li>
</ul>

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

<div class="tab-content">
    <!-- All Products Tab -->
    <div class="tab-pane fade show active" id="allProducts">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th><?php echo __('image'); ?></th>
                                <th><?php echo __('product'); ?> <?php echo __('name'); ?></th>
                                <th><?php echo __('shop'); ?></th>
                                <th><?php echo __('category'); ?></th>
                                <th><?php echo __('price'); ?></th>
                                <th><?php echo __('stock'); ?></th>
                                <th><?php echo __('status'); ?></th>
                                <th><?php echo __('actions'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($product['image'])): ?>
                                            <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="Product" class="rounded" style="width: 40px; height: 40px; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                <?php echo getProductIcon($product['category_name'] ?? '', $product['product_name'] ?? '', 'fa-lg'); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($product['name'] ?? 'N/A'); ?></span></td>
                                    <td><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></td>
                                    <td><?php echo __('rs'); ?> <?php echo number_format($product['selling_price'], 2); ?></td>
                                    <td><?php echo $product['stock_quantity']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $product['status'] == 'active' ? 'success' : 'warning'; ?>">
                                            <?php echo __($product['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" style="display:inline;">
                                            <?php csrf_field(); ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this product?');"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Low Stock Tab -->
    <div class="tab-pane fade" id="lowStock">
        <div class="card shadow-sm">
            <div class="card-header bg-danger text-white"><?php echo __('low_stock'); ?> <?php echo __('history'); ?></div>
            <div class="card-body">
                <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th><?php echo __('product'); ?></th><th><?php echo __('shop'); ?></th><th><?php echo __('stock'); ?></th><th><?php echo __('reorder_level'); ?></th></tr></thead>
                    <tbody>
                        <?php foreach($products as $p): if($p['stock_quantity'] <= $p['reorder_level']): ?>
                            <tr><td><?php echo htmlspecialchars($p['product_name']); ?></td><td><?php echo htmlspecialchars($p['name']); ?></td><td><?php echo $p['stock_quantity']; ?></td><td><?php echo $p['reorder_level']; ?></td></tr>
                        <?php endif; endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Pending/Inactive Tab -->
    <div class="tab-pane fade" id="pendingProducts">
        <div class="card shadow-sm">
            <div class="card-header bg-warning"><?php echo __('pending_inactive'); ?> <?php echo __('products'); ?></div>
            <div class="card-body">
                <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th><?php echo __('product'); ?></th><th><?php echo __('shop'); ?></th><th><?php echo __('status'); ?></th></tr></thead>
                    <tbody>
                        <?php foreach($products as $p): if($p['status'] != 'active'): ?>
                            <tr><td><?php echo htmlspecialchars($p['product_name']); ?></td><td><?php echo htmlspecialchars($p['name']); ?></td><td><span class="badge bg-warning text-dark"><?php echo ucfirst($p['status']); ?></span></td></tr>
                        <?php endif; endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus"></i> <?php echo __('add_new_product'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="product_name" class="form-label">Product Name *</label>
                            <input type="text" class="form-control" id="product_name" name="product_name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="shop_id" class="form-label"><?php echo __('shop'); ?> *</label>
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                                <select class="form-control" id="shop_id" name="shop_id" required>
                                    <option value=""><?php echo __('select_shop'); ?></option>
                                    <?php foreach ($all_shops as $shop): ?>
                                        <option value="<?php echo $shop['id']; ?>"><?php echo htmlspecialchars($shop['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars(getShopName($userShopId)); ?>" readonly>
                                <input type="hidden" name="shop_id" value="<?php echo $userShopId; ?>">
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                                <label for="category_id" class="form-label"><?php echo __('category'); ?></label>
                            <select class="form-control" id="category_id" name="category_id">
                                    <option value=""><?php echo __('select_category'); ?></option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['category_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                                <label for="supplier_id" class="form-label"><?php echo __('supplier'); ?></label>
                            <select class="form-control" id="supplier_id" name="supplier_id">
                                    <option value=""><?php echo __('select_supplier'); ?></option>
                                <?php foreach ($suppliers as $supp): ?>
                                    <option value="<?php echo $supp['id']; ?>"><?php echo htmlspecialchars($supp['supplier_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="buying_price" class="form-label">Buying Price *</label>
                            <input type="number" class="form-control" id="buying_price" name="buying_price" step="0.01" required>
                        </div>

                        <div class="col-md-6">
                            <label for="selling_price" class="form-label">Selling Price *</label>
                            <input type="number" class="form-control" id="selling_price" name="selling_price" step="0.01" required>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="stock_quantity" class="form-label">Stock Quantity *</label>
                            <input type="number" class="form-control" id="stock_quantity" name="stock_quantity" required>
                        </div>

                        <div class="col-md-6">
                                <label for="reorder_level" class="form-label"><?php echo __('reorder_level'); ?></label>
                            <input type="number" class="form-control" id="reorder_level" name="reorder_level" value="10">
                        </div>
                    </div>

                    <div class="mb-3">
                            <label for="image" class="form-label"><?php echo __('product_image_url'); ?></label>
                        <input type="url" class="form-control" id="image" name="image" placeholder="https://example.com/image.jpg">
                    </div>

                    <div class="mb-3">
                            <label for="description" class="form-label"><?php echo __('description'); ?></label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo __('cancel'); ?></button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?php echo __('add_product_btn'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
<!-- Breadcrumb nav enabled -->
