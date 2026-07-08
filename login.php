<?php
include 'includes/db.php';
include 'includes/auth.php';
include 'includes/lang.php';

// If already logged in, redirect to home
if (isLoggedIn()) {
    header("Location: " . getBaseURL() . "/");
    exit();
}

$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') == 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = __('csrf_error');
    } else {
        $identity = sanitize($_POST['email']); // Now accepts email or username
        $password = $_POST['password'];

        if (empty($identity) || empty($password)) {
        $error = __('all_fields_required');
    } else {
        $stmt = $conn->prepare("SELECT id, full_name, email, password, role, shop_id FROM users WHERE email = ? OR username = ?");
        $stmt->bind_param("ss", $identity, $identity);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();
            if (verifyPassword($password, $row['password'])) {
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);

                $_SESSION['user_id'] = $row['id'];
                $_SESSION['user_name'] = $row['full_name'];
                $_SESSION['email'] = $row['email'];
                $_SESSION['role'] = $row['role'];
                
                // For owners, look up shop_id from shops table since users.shop_id is NULL
                $shop_id = $row['shop_id'] ?? null;
                if ($row['role'] === 'owner' && !$shop_id) {
                    $stmt2 = $conn->prepare("SELECT id FROM shops WHERE owner_id = ? AND status = 'active' LIMIT 1");
                    $stmt2->bind_param("i", $row['id']);
                    $stmt2->execute();
                    $shop_result = $stmt2->get_result();
                    if ($shop_row = $shop_result->fetch_assoc()) {
                        $shop_id = $shop_row['id'];
                    }
                    $stmt2->close();
                }
                $_SESSION['shop_id'] = $shop_id;
                
                // Redirect based on role
                $redirect = "/";
                switch ($row['role']) {
                    case 'admin': $redirect = "/admin/dashboard.php"; break;
                    case 'owner': $redirect = "/owner/dashboard.php"; break;
                    case 'staff': $redirect = "/staff/dashboard.php"; break;
                    case 'customer': $redirect = "/customer/dashboard.php"; break;
                    case 'supplier': $redirect = "/supplier/dashboard.php"; break;
                }

                header("Location: " . getBaseURL() . $redirect);
                exit();
            } else {
                $error = __('invalid_password');
            }
        } else {
            $error = __('user_not_found');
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
    <title><?php echo __('login'); ?> - <?php echo __('brand_name'); ?></title>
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
                        <i class="fas fa-tools fa-4x mb-3"></i>
                        <h2 class="fw-bold"><?php echo __('brand_name'); ?></h2>
                        <p class="opacity-75 mb-0"><?php echo __('app_name'); ?></p>
                    </div>
                    <div class="card-body p-5">

                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <?php echo htmlspecialchars($error); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST" class="needs-validation">
                            <?php csrf_field(); ?>
                            <div class="mb-3">
                                <label for="email" class="form-label"><?php echo __('login_label'); ?></label>
                                <input type="text" class="form-control" id="email" name="email" required>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between">
                                    <label for="password" class="form-label"><?php echo __('password'); ?></label>
                                    <a href="forgot_password.php" class="text-decoration-none small"><?php echo __('forgot_password'); ?>?</a>
                                </div>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 mb-3">
                                <i class="fas fa-sign-in-alt"></i> <?php echo __('login'); ?>
                            </button>
                        </form>

                        <hr>

                        <p class="text-center">
                            <?php echo __('no_account'); ?>
                            <a href="register.php" class="text-decoration-none"><?php echo __('register_here'); ?></a>
                        </p>

                        <div class="alert alert-info mt-3">
                            <small>
                                <strong><?php echo __('demo_credentials'); ?>:</strong><br>
                                <?php echo __('admin'); ?>: admin@hardwarestore.com<br>
                                <?php echo __('owner'); ?>: owner@silvahardware.com<br>
                                <?php echo __('staff'); ?>: mary@silvahardware.com<br>
                                <?php echo __('customer'); ?>: kamal@gmail.com<br>
                                <?php echo __('supplier'); ?>: info@ceylontools.com<br>
                                <?php echo __('password'); ?>: password123
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
