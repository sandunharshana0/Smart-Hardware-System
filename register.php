<?php
include 'includes/db.php';
include 'includes/auth.php';
include 'includes/lang.php';
include_once 'includes/shop.php';

// If already logged in, redirect to home
if (isLoggedIn()) {
    header("Location: " . getBaseURL() . "/");
    exit();
}

$error = '';
$success = '';
$shops = getActiveShops();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') == 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "CSRF token validation failed";
    } else {
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = sanitize($_POST['phone']);
    $role = $_POST['role'];
    $address = sanitize($_POST['address']);
    $shop_id = !empty($_POST['shop_id']) ? (int)$_POST['shop_id'] : null;
    $contact_person = sanitize($_POST['contact_person'] ?? '');

    if (empty($full_name) || empty($email) || empty($password) || empty($confirm_password) || empty($role)) {
        $error = __('all_required_fields');
    } elseif (!validateEmail($email)) {
        $error = __('invalid_email');
    } elseif ($password != $confirm_password) {
        $error = __('password_mismatch');
    } elseif (strlen($password) < 6) {
        $error = __('password_too_short');
    } elseif (in_array($role, array('owner', 'staff', 'supplier')) && empty($shop_id)) {
        $error = __('select_shop_error');
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = __('email_registered');
        } else {
            $username = generateUniqueUsername($email, $full_name);
            $hashed_password = hashPassword($password);
            $stmt = $conn->prepare("INSERT INTO users (username, full_name, email, password, role, shop_id, phone, address) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssiss", $username, $full_name, $email, $hashed_password, $role, $shop_id, $phone, $address);

            if ($stmt->execute()) {
                $new_user_id = $conn->insert_id;
                
                // If customer, insert into customers table
                if ($role == 'customer') {
                    $c_stmt = $conn->prepare("INSERT INTO customers (user_id, name, email, phone, address) VALUES (?, ?, ?, ?, ?)");
                    $c_stmt->bind_param("issss", $new_user_id, $full_name, $email, $phone, $address);
                    $c_stmt->execute();
                    $c_stmt->close();
                }
                
                // If owner, insert into owners table
                if ($role == 'owner') {
                    $o_stmt = $conn->prepare("INSERT INTO owners (user_id, store_name, store_address) VALUES (?, (SELECT name FROM shops WHERE id = ?), ?)");
                    $o_stmt->bind_param("iis", $new_user_id, $shop_id, $address);
                    $o_stmt->execute();
                    $o_stmt->close();
                }

                // If staff, insert into staff table
                if ($role == 'staff') {
                    $st_stmt = $conn->prepare("INSERT INTO staff (user_id, hired_date) VALUES (?, CURDATE())");
                    $st_stmt->bind_param("i", $new_user_id);
                    $st_stmt->execute();
                    $st_stmt->close();
                }

                // If supplier, insert into suppliers table
                if ($role == 'supplier') {
                    $s_stmt = $conn->prepare("INSERT INTO suppliers (user_id, shop_id, supplier_name, contact_person, email, phone, address) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $s_stmt->bind_param("iisssss", $new_user_id, $shop_id, $full_name, $contact_person, $email, $phone, $address);
                    $s_stmt->execute();
                    $s_stmt->close();
                }

                $success = __('registration_success');
            } else {
                $error = __('registration_failed');
            }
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
    <title><?php echo __('register'); ?> - <?php echo __('brand_name'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center py-5">
            <div class="col-md-6">
                <div class="card shadow-lg border-0">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <i class="fas fa-user-plus fa-3x text-primary mb-3"></i>
                                <h2 class="card-title"><?php echo __('register'); ?></h2>
                            <p class="text-muted"><?php echo __('app_name'); ?></p>
                        </div>

                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <?php echo htmlspecialchars($error); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($success)): ?>
                            <div class="alert alert-success alert-dismissible fade show text-center" role="alert">
                                <i class="fas fa-check-circle fa-2x mb-2"></i>
                                <h4 class="alert-heading"><?php echo __('registration_success'); ?></h4>
                                <p><?php echo htmlspecialchars($success); ?></p>
                                <hr>
                                <a href="login.php" class="btn btn-success px-4 fw-bold shadow-sm">
                                    <i class="fas fa-sign-in-alt"></i> <?php echo __('login'); ?>
                                </a>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST" class="needs-validation">
                            <?php csrf_field(); ?>
                            <div class="mb-3">
                                <label for="full_name" class="form-label"><?php echo __('full_name'); ?> *</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" required>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label"><?php echo __('email_address'); ?> *</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>

                            <div class="mb-3">
                                <label for="phone" class="form-label"><?php echo __('phone_number'); ?></label>
                                <input type="tel" class="form-control" id="phone" name="phone">
                            </div>

                            <div id="supplier_fields" class="d-none">
                                <div class="mb-3">
                                    <label for="contact_person" class="form-label"><?php echo __('contact_person'); ?></label>
                                    <input type="text" class="form-control" id="contact_person" name="contact_person">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="role" class="form-label"><?php echo __('user_type'); ?> *</label>
                                <select class="form-control" id="role" name="role" required>
                                    <option value=""><?php echo __('select_type'); ?></option>
                                    <option value="owner"><?php echo __('owner'); ?></option>
                                    <option value="staff"><?php echo __('staff'); ?></option>
                                    <option value="customer"><?php echo __('customer'); ?></option>
                                    <option value="supplier"><?php echo __('supplier'); ?></option>
                                </select>
                            </div>

                            <div class="mb-3" id="shop_selection_group">
                                <label for="shop_id" class="form-label"><?php echo __('shop'); ?> *</label>
                                <select class="form-control" id="shop_id" name="shop_id" required>
                                    <option value=""><?php echo __('select_shop'); ?></option>
                                    <?php foreach ($shops as $shop): ?>
                                        <option value="<?php echo $shop['id']; ?>"><?php echo htmlspecialchars($shop['name']); ?> - <?php echo htmlspecialchars($shop['address']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted"><?php echo __('customer_shop_msg'); ?></small>
                            </div>

                            <div class="mb-3">
                                <label for="address" class="form-label"><?php echo __('address'); ?></label>
                                <textarea class="form-control" id="address" name="address" rows="2"></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label"><?php echo __('password'); ?> *</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>

                            <div class="mb-3">
                                <label for="confirm_password" class="form-label"><?php echo __('confirm_password'); ?> *</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 mb-3">
                                <i class="fas fa-user-plus"></i> <?php echo __('register'); ?>
                            </button>
                        </form>

                        <hr>

                        <p class="text-center">
                            <?php echo __('already_have_account'); ?>
                            <a href="login.php" class="text-decoration-none"><?php echo __('login_here'); ?></a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('role').addEventListener('change', function() {
            const role = this.value;
            const supplierFields = document.getElementById('supplier_fields');
            const shopGroup = document.getElementById('shop_selection_group');
            const shopSelect = document.getElementById('shop_id');
            const shopLabel = shopGroup.querySelector('label');

            if (role === 'supplier') {
                supplierFields.classList.remove('d-none');
            } else {
                supplierFields.classList.add('d-none');
            }

            if (role === 'customer' || role === '') {
                shopGroup.classList.add('d-none');
                shopSelect.required = false;
            } else {
                shopGroup.classList.remove('d-none');
                shopSelect.required = true;
                shopLabel.innerHTML = 'Shop *';
            }
        });

        // Trigger on load
        document.getElementById('role').dispatchEvent(new Event('change'));
    </script>
</body>
</html>
