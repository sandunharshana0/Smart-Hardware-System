<?php
include '../includes/db.php';
include '../includes/auth.php';

requireRole('admin');

include_once '../includes/shop.php';
$selected_shop = isset($_GET['shop_id']) ? (int)$_GET['shop_id'] : 0;
$all_shops = getActiveShops();

$message = '';
$error = '';

// Handle form submissions
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') == 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = __('csrf_error');
    } else {
        $action = $_POST['action'] ?? '';

        if ($action == 'add_customer') {
            $full_name = sanitize($_POST['full_name']);
            $email = sanitize($_POST['email']);
            $password = hashPassword($_POST['password']);
            $phone = sanitize($_POST['phone']);
            $role = 'customer';
            $username = generateUniqueUsername($email, $full_name);

            $stmt = $conn->prepare("INSERT INTO users (username, full_name, email, password, role, phone, is_approved) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->bind_param("ssssss", $username, $full_name, $email, $password, $role, $phone);
            if ($stmt->execute()) {
                $uid = $stmt->insert_id;
                $stmt->close();
                $stmt = $conn->prepare("INSERT INTO customers (user_id, name, email, phone) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("isss", $uid, $full_name, $email, $phone);
                $stmt->execute();
                $message = __('customer_added_manually');
            } else {
                $error = __('failed_add_customer');
            }
            $stmt->close();
        } elseif ($action == 'send_promo') {
            $title = sanitize($_POST['title']);
            $msg = sanitize($_POST['message']);
            $sh_id = !empty($_POST['promo_shop_id']) ? (int)$_POST['promo_shop_id'] : null;

            $p_query = "SELECT id FROM users WHERE role = 'customer'";
            if ($sh_id) $p_query .= " AND shop_id = $sh_id";
            $p_res = $conn->query($p_query);
            while ($p_row = $p_res->fetch_assoc()) {
                createNotification($p_row['id'], 'promotion', $title, $msg, null, null, $sh_id);
            }
            $message = __('promotion_sent');
        } elseif ($action == 'delete') {
            $user_id = (int)$_POST['user_id'];
            
            // Prevent deleting own account
            if ($user_id == $_SESSION['user_id']) {
                $error = __('delete_own_account_error');
            } else {
                // Check if user has related records that would prevent deletion
                $check_stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
                $check_stmt->bind_param("i", $user_id);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                if ($check_result->num_rows == 0) {
                    $error = __('user_not_found');
                } else {
                    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->bind_param("i", $user_id);

                    if ($stmt->execute()) {
                        $message = __('user_deleted_success');
                    } else {
                        $error = __('failed_delete_user') . ': ' . $stmt->error;
                    }
                    $stmt->close();
                }
                $check_stmt->close();
            }
        } elseif ($action == 'approve') {
            $user_id = (int)$_POST['user_id'];
            $stmt = $conn->prepare("UPDATE users SET is_approved = 1 WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute()) {
                $message = __('user_approved_success');
            } else {
                $error = __('failed_approve_user') . ': ' . $stmt->error;
            }
            $stmt->close();
        } elseif ($action == 'assign_shop') {
            $user_id = (int)$_POST['user_id'];
            $shop_id = (int)$_POST['shop_id'];
            $stmt = $conn->prepare("UPDATE users SET shop_id = ? WHERE id = ?");
            $stmt->bind_param("ii", $shop_id, $user_id);
            if ($stmt->execute()) {
                $message = __('user_approved_success');
            } else {
                $error = __('failed_approve_user') . ': ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Get all users (FETCH AFTER POST ACTIONS TO AVOID STALE DATA)
$where_clause = $selected_shop > 0 ? " WHERE shop_id = $selected_shop " : "";
$query = "SELECT * FROM users $where_clause ORDER BY created_at DESC";
$result = $conn->query($query);
$users = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

include '../includes/header.php';
?>

<div class="row mb-3">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../"><i class="fas fa-home"></i> <?php echo __('dashboard'); ?></a></li>
                <li class="breadcrumb-item active"><i class="fas fa-users"></i> <?php echo __('manage_users'); ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-4">
        <h1 class="h3 text-dark"><i class="fas fa-users"></i> <?php echo __('manage_users'); ?></h1>
    </div>
    <div class="col-md-2 text-end">
        <div class="btn-group">
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCustomerModal"><i class="fas fa-plus"></i> <?php echo __('add'); ?></button>
            <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#promoModal"><i class="fas fa-bullhorn"></i> <?php echo __('promo'); ?></button>
        </div>
    </div>
    <div class="col-md-6">
        <form method="GET" class="d-flex gap-2 justify-content-end">
            <label class="form-label align-self-center mb-0"><?php echo __('select_shop'); ?>:</label>
            <select name="shop_id" class="form-select w-auto" onchange="this.form.submit()">
                <option value="0"><?php echo __('all_shops'); ?></option>
                <?php foreach ($all_shops as $shop): ?>
                    <option value="<?php echo $shop['id']; ?>" <?php echo $selected_shop == $shop['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($shop['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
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

<?php
$roles = ['owner', 'staff', 'customer', 'supplier'];
foreach ($roles as $role):
    $role_users = array_filter($users, function($u) use ($role) { return $u['role'] == $role; });
?>
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0 text-capitalize"><?php echo __($role); ?> <?php echo __('details'); ?></h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th><?php echo __('name'); ?></th>
                                <th><?php echo __('email'); ?></th>
                                <th><?php echo __('phone'); ?></th>
                                <th><?php echo __('status'); ?></th>
                                <th><?php echo __('joined_date'); ?></th>
                                <th><?php echo __('actions'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($role_users)): ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted"><?php echo __('no_users_found'); ?></td></tr>
                            <?php endif; ?>
                            <?php foreach ($role_users as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php if ($user['is_approved']): ?>
                                            <span class="badge bg-success"><?php echo __('approved'); ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark"><?php echo __('pending'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <?php if (!$user['is_approved']): ?>
                                            <form method="POST" style="display:inline;">
                                                <?php csrf_field(); ?>
                                                <input type="hidden" name="action" value="approve">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-success" title="<?php echo __('approve'); ?>">
                                                    <i class="fas fa-check"></i> <?php echo __('accept'); ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <form method="POST" style="display:inline;">
                                                <?php csrf_field(); ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger" title="<?php echo __('delete'); ?>" onclick="return confirm('<?php echo __('are_you_sure'); ?>');">
                                                    <i class="fas fa-trash"></i> <?php echo __('delete'); ?>
                                                </button>
                                            </form>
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
</div>
<?php endforeach; ?>

<!-- Promo Modal -->
<div class="modal fade" id="promoModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo __('send_promotion'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="send_promo">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('shop_target'); ?></label>
                        <select name="promo_shop_id" class="form-select">
                            <option value=""><?php echo __('all_shops'); ?></option>
                            <?php foreach($all_shops as $sh): ?>
                                <option value="<?php echo $sh['id']; ?>"><?php echo htmlspecialchars($sh['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('title'); ?></label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('message'); ?></label>
                        <textarea name="message" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo __('close'); ?></button>
                    <button type="submit" class="btn btn-info"><?php echo __('send_promotion'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Customer Modal -->
<div class="modal fade" id="addCustomerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo __('add_customer_manually'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="add_customer">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('full_name'); ?></label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('email'); ?></label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('phone'); ?></label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('password'); ?></label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo __('close'); ?></button>
                    <button type="submit" class="btn btn-primary"><?php echo __('add_customer'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
