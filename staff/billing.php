<?php
include '../includes/db.php';
include '../includes/header.php';
include_once '../includes/shop.php';
include_once '../includes/lang.php';

requireRole('staff');

$shop_id = getCurrentUserShopId();

if (isset($_GET['print'])) {
    $sale_id = (int)$_GET['print'];
    $print_shop_id = ($_SESSION['role'] === 'admin' && isset($_GET['shop_id'])) ? (int)$_GET['shop_id'] : $shop_id;
    $sale = $conn->query("SELECT s.*, sh.name as shop_name, c.name as customer_name FROM sales s LEFT JOIN shops sh ON s.shop_id = sh.id LEFT JOIN customers c ON s.customer_id = c.id WHERE s.id = $sale_id AND s.shop_id = $print_shop_id")->fetch_assoc();
    if ($sale) {
        $items = $conn->query("SELECT si.*, p.product_name FROM sale_items si JOIN products p ON si.product_id = p.id WHERE si.sale_id = $sale_id");
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Invoice #<?php echo $sale_id; ?></title>
            <style>
                body { font-family: sans-serif; padding: 20px; }
                .bill-head { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
                table { width: 100%; border-collapse: collapse; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                .total { text-align: right; font-weight: bold; margin-top: 20px; }
                @media print { .no-print { display: none; } }
            </style>
        </head>
        <body onload="window.print()">
            <div class="no-print"><button onclick="window.close()"><?php echo __('close'); ?></button></div>
            <div class="bill-head">
                <h2><?php echo htmlspecialchars($sale['shop_name']); ?></h2>
                <p><?php echo __('invoice'); ?> #<?php echo htmlspecialchars($sale['invoice_no'] ?? $sale['id']); ?></p>
                <p><?php echo __('date'); ?>: <?php echo date('M d, Y', strtotime($sale['sale_date'])); ?></p>
            </div>
            <p><strong><?php echo __('customer'); ?>:</strong> <?php echo htmlspecialchars($sale['customer_name'] ?? 'Guest'); ?></p>
            <table>
                <thead><tr><th><?php echo __('product'); ?></th><th><?php echo __('quantity'); ?></th><th><?php echo __('price'); ?></th><th><?php echo __('total'); ?></th></tr></thead>
                <tbody>
                    <?php while ($item = $items->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td><?php echo number_format($item['price'], 2); ?></td>
                            <td><?php echo number_format($item['quantity'] * $item['price'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <div class="total">
                <p><?php echo __('total_paid'); ?>: <?php echo __('rs'); ?> <?php echo number_format($sale['total_amount'], 2); ?></p>
                <p><?php echo __('status'); ?>: <?php echo __($sale['payment_status']); ?></p>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}
$shop = $shop_id ? getShopById($shop_id) : null;

// Get all products for billing
$query = "SELECT p.*, c.category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.shop_id = ? ORDER BY p.product_name";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $shop_id);
$stmt->execute();
$result = $stmt->get_result();
$products = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$message = '';
$error = '';

// Handle sale submission
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') == 'POST' && isset($_POST['action']) && $_POST['action'] == 'process_sale') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "CSRF token validation failed";
    } else {
    $customer_id = (int)$_POST['customer_id'];
    $payment_status = sanitize($_POST['payment_status']);
    $allowed_payment_statuses = ['pending', 'paid', 'not_paid'];
    $items = json_decode($_POST['items'], true);

    if (!in_array($payment_status, $allowed_payment_statuses, true)) {
        $error = __('invalid_payment_status');
    } elseif (empty($items)) {
        $error = __('cart_empty');
    } else {
        $total_amount = 0;
        foreach ($items as $item) {
            $total_amount += $item['price'] * $item['qty'];
        }

        // Start transaction
        $conn->begin_transaction();

        try {
            // Insert sale
            $payment_method = 'manual';
            $invoice_no = 'INV-' . date('Ymd') . '-' . rand(100, 999);
            $stmt = $conn->prepare("INSERT INTO sales (invoice_no, customer_id, shop_id, total_amount, payment_method, payment_status, subtotal) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("siidssd", $invoice_no, $customer_id, $shop_id, $total_amount, $payment_method, $payment_status, $total_amount);

            if (!$stmt->execute()) {
                throw new Exception(__('failed_insert_sale'));
            }

            $sale_id = $stmt->insert_id;
            $stmt->close();

            // Insert sale items and update stock
            foreach ($items as $item) {
                $product_id = (int)$item['id'];
                $qty = (int)$item['qty'];
                $price = (float)$item['price'];

                // Check stock and negative stock validation
                $stmt = $conn->prepare("SELECT stock_quantity FROM products WHERE id = ? AND shop_id = ? FOR UPDATE");
                $stmt->bind_param("ii", $product_id, $shop_id);
                $stmt->execute();
                $stock_res = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$stock_res || $stock_res['stock_quantity'] < $qty) {
                    throw new Exception(__('insufficient_stock') . ": " . $product_id);
                }

                $stmt = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("iiid", $sale_id, $product_id, $qty, $price);
                if (!$stmt->execute()) {
                    throw new Exception(__('failed_insert_sale_item'));
                }
                $stmt->close();

                // Update product stock
                $stmt = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ? AND shop_id = ?");
                $stmt->bind_param("iii", $qty, $product_id, $shop_id);
                if (!$stmt->execute()) {
                    throw new Exception(__('failed_update_stock'));
                }
                $stmt->close();
            }

            // Commit transaction
            $conn->commit();

            // Generate notification for low stock
            $stmt = $conn->prepare("SELECT id FROM products WHERE stock_quantity <= reorder_level AND shop_id = ? LIMIT 1");
            $stmt->bind_param("i", $shop_id);
            $stmt->execute();
            $low_stock = $stmt->get_result();
            $stmt->close();

            if ($low_stock && $low_stock->num_rows > 0) {
                createRoleNotification(array('admin', 'owner', 'staff'), 'stock_alert', __('low_stock_alert'), __('low_stock_msg'), $shop_id, 'sales', $sale_id);
            }

            notifyPaymentStatusChange($sale_id, $payment_status, $shop_id, $customer_id);

            $message = __('sale_processed') . " ID: " . $sale_id . ' <a href="billing.php?print=' . $sale_id . '" target="_blank" class="btn btn-sm btn-dark ms-2"><i class="fas fa-print"></i> ' . __('generate_bill') . '</a>';
        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
    }
}
?>

<div class="row mb-3">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../"><i class="fas fa-home"></i> <?php echo __('dashboard'); ?></a></li>
                <li class="breadcrumb-item active"><i class="fas fa-receipt"></i> <?php echo __('billing'); ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 text-dark"><i class="fas fa-receipt"></i> <?php echo __('billing'); ?></h1>
        <?php if ($shop): ?><p class="text-muted mb-0"><?php echo __('shop'); ?>: <?php echo htmlspecialchars($shop['name']); ?></p><?php endif; ?>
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

<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-shopping-cart"></i> <?php echo __('products'); ?></h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th><?php echo __('image'); ?></th>
                                <th><?php echo __('product_name'); ?></th>
                                <th><?php echo __('category'); ?></th>
                                <th><?php echo __('price'); ?></th>
                                <th><?php echo __('stock'); ?></th>
                                <th><?php echo __('action'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($product['image'])): ?>
                                            <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="Product" class="rounded" style="width: 30px; height: 30px; object-fit: cover;">
                                        <?php else: ?>
                                            <?php echo getProductIcon($product['category_name'] ?? '', $product['product_name'] ?? '', 'fa-sm'); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                    <td><?php echo htmlspecialchars($product['category_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo __('rs'); ?> <?php echo number_format($product['selling_price'], 2); ?></td>
                                    <td>
                                        <?php if ($product['stock_quantity'] > 0): ?>
                                            <span class="badge bg-success"><?php echo $product['stock_quantity']; ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-danger"><?php echo __('out_of_stock'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($product['stock_quantity'] > 0): ?>
                                            <button type="button" class="btn btn-sm btn-primary" onclick="addToCart(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['product_name']); ?>', <?php echo $product['selling_price']; ?>)">
                                                <i class="fas fa-plus"></i>
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-sm btn-secondary" disabled>
                                                <i class="fas fa-ban"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm sticky-top">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-shopping-bag"></i> <?php echo __('your_cart'); ?></h5>
            </div>
            <div class="card-body">
                <div id="cart-items" class="mb-3" style="max-height: 300px; overflow-y: auto;">
                    <p class="text-muted"><?php echo __('cart_empty'); ?></p>
                </div>
                <hr>
                <div class="mb-3">
                    <label class="form-label"><?php echo __('total'); ?>: <strong id="total-amount"><?php echo __('rs'); ?> 0.00</strong></label>
                </div>

                <form method="POST" onsubmit="validateCart(event)">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="action" value="process_sale">
                    <input type="hidden" name="items" id="items-input" value="[]">

                    <div class="mb-3">
                        <label for="customer_id" class="form-label"><?php echo __('customer_id'); ?></label>
                        <input type="number" class="form-control" id="customer_id" name="customer_id">
                    </div>

                    <div class="mb-3">
                        <label for="payment_status" class="form-label"><?php echo __('payment_status'); ?></label>
                        <select class="form-control" id="payment_status" name="payment_status" required>
                            <option value="pending"><?php echo __('pending'); ?></option>
                            <option value="paid"><?php echo __('paid'); ?></option>
                            <option value="not_paid"><?php echo __('not_paid'); ?></option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-success w-100">
                        <i class="fas fa-check-circle"></i> <?php echo __('process_sale'); ?>
                    </button>
                    <button type="button" class="btn btn-outline-danger w-100 mt-2" onclick="clearCart()">
                        <i class="fas fa-trash"></i> <?php echo __('clear_cart'); ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
let cart = [];

function addToCart(id, name, price) {
    let existing = cart.find(item => item.id == id);
    if (existing) {
        existing.qty++;
    } else {
        cart.push({id, name, price, qty: 1});
    }
    updateCart();
}

function updateCart() {
    let html = '';
    let total = 0;

    if (cart.length === 0) {
        html = '<p class="text-muted"><?php echo __('cart_empty'); ?></p>';
    } else {
        cart.forEach((item, index) => {
            let subtotal = item.price * item.qty;
            total += subtotal;
            html += `
                <div class="card mb-2">
                    <div class="card-body p-2">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="mb-0">${item.name}</h6>
                                <small><?php echo __('rs'); ?> ${item.price.toFixed(2)} x ${item.qty}</small>
                            </div>
                            <div>
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeFromCart(${index})">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                        <small class="text-muted"><?php echo __('subtotal'); ?>: <?php echo __('rs'); ?> ${subtotal.toFixed(2)}</small>
                    </div>
                </div>
            `;
        });
    }

    document.getElementById('cart-items').innerHTML = html;
    document.getElementById('total-amount').textContent = '<?php echo __('rs'); ?> ' + total.toFixed(2);
    document.getElementById('items-input').value = JSON.stringify(cart);
}

function removeFromCart(index) {
    cart.splice(index, 1);
    updateCart();
}

function clearCart() {
    cart = [];
    updateCart();
}

function validateCart(e) {
    if (cart.length === 0) {
        e.preventDefault();
        alert('<?php echo __('add_items_alert'); ?>');
        return false;
    }
    return true;
}
</script>

<?php include '../includes/footer.php'; ?>
