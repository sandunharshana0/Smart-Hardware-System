<?php
include 'includes/db.php';
include 'includes/auth.php';
include_once 'includes/lang.php';

$error = '';
$success = '';
$email = sanitize($_GET['email'] ?? '');
$sent = $_GET['sent'] ?? '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') == 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = __('csrf_error');
    } else {
        $email = sanitize($_POST['email']);
        $code = sanitize($_POST['code']);
        $new_password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($email) || empty($code) || empty($new_password)) {
            $error = __('all_fields_required');
        } elseif ($new_password !== $confirm_password) {
            $error = __('password_mismatch');
        } elseif (strlen($new_password) < 6) {
            $error = __('password_too_short');
        } else {
            // Verify code
            $stmt = $conn->prepare("SELECT id FROM password_resets WHERE email = ? AND code = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
            $stmt->bind_param("ss", $email, $code);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows == 1) {
                // Code is valid, update password
                $hashed_password = hashPassword($new_password);
                $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
                $update_stmt->bind_param("ss", $hashed_password, $email);

                if ($update_stmt->execute()) {
                    // Delete reset code
                    $delete_stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
                    $delete_stmt->bind_param("s", $email);
                    $delete_stmt->execute();
                    $delete_stmt->close();

                    $success = __('password_reset_success');
                } else {
                    $error = __('generic_error');
                }
                $update_stmt->close();
            } else {
                $error = __('invalid_reset_code');
            }
            $stmt->close();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - <?php echo __('brand_name'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-5">
                <div class="card shadow-lg border-0 auth-card">
                    <div class="auth-header">
                        <i class="fas fa-lock-open fa-4x mb-3"></i>
                        <h2 class="fw-bold"><?php echo __('reset_password'); ?></h2>
                        <p class="opacity-75 mb-0"><?php echo __('reset_password_desc'); ?></p>
                    </div>
                    <div class="card-body p-5">

                        <?php if ($sent): ?>
                            <div class="alert alert-info alert-dismissible fade show" role="alert">
                                <i class="fas fa-info-circle me-2"></i>
                                <?php echo __('reset_code_sent'); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <?php echo htmlspecialchars($error); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($_SESSION['last_email_message'])): ?>
                            <div class="alert alert-info">
                                <strong><?php echo __('debug'); ?>:</strong> <?php echo nl2br(htmlspecialchars($_SESSION['last_email_message'])); ?>
                                <br><small class="text-muted">(<?php echo __('dev_mode_msg'); ?>)</small>
                            </div>
                            <?php unset($_SESSION['last_email_message']); ?>
                        <?php endif; ?>

                        <?php if (!empty($success)): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <?php echo htmlspecialchars($success); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <div class="text-center">
                                <a href="login.php" class="btn btn-primary mt-3"><?php echo __('return_to_login'); ?></a>
                            </div>
                        <?php else: ?>
                            <form method="POST" class="needs-validation">
                            <?php csrf_field(); ?>
                                <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">

                                <div class="mb-3">
                                    <label for="code" class="form-label"><?php echo __('reset_code'); ?></label>
                                    <input type="text" class="form-control text-center fs-4 fw-bold" id="code" name="code" required placeholder="000000" maxlength="6">
                                </div>

                                <div class="mb-3">
                                    <label for="password" class="form-label"><?php echo __('new_password'); ?></label>
                                    <input type="password" class="form-control" id="password" name="password" required placeholder="Enter new password">
                                </div>

                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label"><?php echo __('confirm_new_password'); ?></label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required placeholder="Confirm new password">
                                </div>

                                <button type="submit" class="btn btn-primary w-100 mb-3">
                                    <i class="fas fa-save"></i> <?php echo __('update_password'); ?>
                                </button>
                            </form>
                            <div class="text-center">
                                <a href="login.php" class="text-decoration-none"><?php echo __('back_to_login'); ?></a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
