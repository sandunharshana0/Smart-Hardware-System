<?php
include '../includes/db.php';
include '../includes/header.php';

requireRole('customer');

$customer_id = $_SESSION['user_id'];

// Get customer's purchase orders
$query = "SELECT s.id, s.total_amount, s.sale_date, s.payment_method, s.payment_status, COUNT(si.id) as items_count 
          FROM sales s 
          LEFT JOIN sale_items si ON s.id = si.sale_id 
          WHERE s.customer_id = ? 
          GROUP BY s.id 
          ORDER BY s.sale_date DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();
$orders = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get total spending
$stmt = $conn->prepare("SELECT COUNT(*) as total_orders, SUM(total_amount) as total_spent FROM sales WHERE customer_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();
$total_orders = $row['total_orders'];
$total_spent = $row['total_spent'] ?? 0;
?>

<div class="row mb-3">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../"><i class="fas fa-home"></i> <?php echo __('dashboard'); ?></a></li>
                <li class="breadcrumb-item active"><i class="fas fa-shopping-cart"></i> <?php echo __('my_orders'); ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 text-dark"><i class="fas fa-shopping-cart"></i> <?php echo __('my_orders'); ?></h1>
    </div>
</div>

<!-- Stats -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="text-muted mb-2"><?php echo __('total_orders'); ?></h6>
                <h3 class="mb-0"><?php echo $total_orders; ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="text-muted mb-2"><?php echo __('total_spent'); ?></h6>
                <h3 class="mb-0"><?php echo __('rs'); ?> <?php echo number_format($total_spent, 2); ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <p class="text-muted mb-0">
                    <i class="fas fa-info-circle"></i> <?php echo __('track_purchases_msg'); ?>
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Orders Table -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-history"></i> <?php echo __('order_history'); ?></h5>
            </div>
            <div class="card-body">
                <?php if (empty($orders)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> <?php echo __('no_orders_yet'); ?>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th><?php echo __('order_id'); ?></th>
                                    <th><?php echo __('date'); ?></th>
                                    <th><?php echo __('items'); ?></th>
                                    <th><?php echo __('amount'); ?></th>
                                    <th><?php echo __('payment_method'); ?></th>
                                    <th><?php echo __('status'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td>#<?php echo $order['id']; ?></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($order['sale_date'])); ?></td>
                                        <td><?php echo $order['items_count']; ?> <?php echo __('items'); ?></td>
                                        <td><?php echo __('rs'); ?> <?php echo number_format($order['total_amount'], 2); ?></td>
                                        <td><?php echo htmlspecialchars($order['payment_method']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $order['payment_status'] == 'pending' ? 'warning' : 
                                                     ($order['payment_status'] == 'paid' ? 'success' : 'danger');
                                            ?>">
                                                <?php echo ucfirst($order['payment_status']); ?>
                                            </span>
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
