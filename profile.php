<?php
include 'includes/db.php';
include 'includes/header.php';

requireLogin();

$user_id = $_SESSION['user_id'];

$message = '';
$error = '';

// Handle Profile Update
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') == 'POST' && isset($_POST['action'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "CSRF token validation failed";
    } elseif ($_POST['action'] == 'update_profile') {
        $full_name = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        $address = sanitize($_POST['address']);

        $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, address = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $full_name, $email, $phone, $address, $user_id);
        if ($stmt->execute()) {
            $message = __('profile_updated');
            $_SESSION['user_name'] = $full_name;
            $_SESSION['email'] = $email;
        } else {
            $error = __('profile_update_failed');
        }
        $stmt->close();
    } elseif ($_POST['action'] == 'change_password') {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];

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

$query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();
?>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 text-dark"><i class="fas fa-user-circle"></i> <?php echo __('profile'); ?></h1>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success alert-dismissible fade show"><?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show"><?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> <?php echo __('user_information'); ?></h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label text-muted"><?php echo __('full_name'); ?></label>
                        <p class="fs-6"><?php echo htmlspecialchars($user['full_name']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted"><?php echo __('email'); ?></label>
                        <p class="fs-6"><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label text-muted"><?php echo __('phone'); ?></label>
                        <p class="fs-6"><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></p>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted"><?php echo __('role'); ?></label>
                        <p class="fs-6">
                            <span class="badge bg-info"><?php echo __($user['role']); ?></span>
                        </p>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-12">
                        <label class="form-label text-muted"><?php echo __('address'); ?></label>
                        <p class="fs-6"><?php echo htmlspecialchars($user['address'] ?? 'N/A'); ?></p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <label class="form-label text-muted"><?php echo __('member_since'); ?></label>
                        <p class="fs-6"><?php echo date('F d, Y', strtotime($user['created_at'])); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-edit"></i> <?php echo __('edit_profile'); ?></h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="action" value="update_profile">
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('full_name'); ?></label>
                        <input type="text" name="full_name" class="form-control form-control-sm" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('email'); ?></label>
                        <input type="email" name="email" class="form-control form-control-sm" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('phone'); ?></label>
                        <input type="text" name="phone" class="form-control form-control-sm" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('address'); ?></label>
                        <textarea name="address" class="form-control form-control-sm" rows="2"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100"><?php echo __('update_profile'); ?></button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="fas fa-key"></i> <?php echo __('change_password'); ?></h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="action" value="change_password">
                    <div class="mb-2">
                        <input type="password" name="current_password" class="form-control form-control-sm" placeholder="<?php echo __('current_password'); ?>" required>
                    </div>
                    <div class="mb-2">
                        <input type="password" name="new_password" class="form-control form-control-sm" placeholder="<?php echo __('new_password'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <input type="password" name="confirm_password" class="form-control form-control-sm" placeholder="<?php echo __('confirm_new_password'); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-warning btn-sm w-100"><?php echo __('update_password'); ?></button>
                </form>
            </div>
        </div>

        <a href="<?php echo getBaseURL(); ?>/logout.php" class="btn btn-outline-danger w-100">
            <i class="fas fa-sign-out-alt"></i> <?php echo __('logout'); ?>
        </a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
