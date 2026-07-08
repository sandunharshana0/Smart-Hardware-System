<?php
include 'includes/db.php';
include 'includes/auth.php';
include_once 'includes/lang.php';
require_once 'includes/mailer.php';

$error = '';
$success = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') == 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = __('csrf_error');
    } else {
    $email = sanitize($_POST['email']);

    if (empty($email)) {
        $error = __('email_required');
    } elseif (!validateEmail($email)) {
        $error = __('invalid_email');
    } else {
        // Check if email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            // Generate a cryptographically secure 6-digit reset code
            $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            // Delete any existing codes for this email
            $stmt_delete = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
            $stmt_delete->bind_param("s", $email);
            $stmt_delete->execute();
            $stmt_delete->close();

            // Store the code in the database
            $stmt_insert = $conn->prepare("INSERT INTO password_resets (email, code) VALUES (?, ?)");
            $stmt_insert->bind_param("ss", $email, $code);

            if ($stmt_insert->execute()) {
                // Send reset code via email
                $subject = __('reset_email_subject');
                $message_body = str_replace('{code}', $code, __('reset_email_body'));

                if (sendEmail($email, $subject, $message_body)) {
                    // Redirect to reset page
                    header("Location: reset_password.php?email=" . urlencode($email) . "&sent=1");
                    exit();
                } else {
                    $error = __('failed_send_code');
                }
            } else {
                $error = __('generic_error');
            }
            $stmt_insert->close();
        } else {
            // To prevent user enumeration, we still redirect or show a success message
            header("Location: reset_password.php?email=" . urlencode($email) . "&sent=1");
            exit();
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
    <title><?php echo __('forgot_password'); ?> - <?php echo __('brand_name'); ?></title>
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
                        <i class="fas fa-key fa-4x mb-3"></i>
                        <h2 class="fw-bold"><?php echo __('forgot_password'); ?></h2>
                        <p class="opacity-75 mb-0"><?php echo __('forgot_password_desc'); ?></p>
                    </div>
                    <div class="card-body p-5">

                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <?php echo htmlspecialchars($error); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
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
                                <div class="mb-3">
                                    <label for="email" class="form-label"><?php echo __('email'); ?></label>
                                    <input type="email" class="form-control" id="email" name="email" required placeholder="name@example.com">
                                </div>

                                <button type="submit" class="btn btn-primary w-100 mb-3">
                                    <i class="fas fa-paper-plane"></i> <?php echo __('send_reset_code'); ?>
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
