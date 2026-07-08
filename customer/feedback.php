<?php
include '../includes/db.php';
include '../includes/auth.php';
include_once '../includes/shop.php';
requireRole('customer');

$user_id = $_SESSION['user_id'];
$message = $_GET['message'] ?? '';
$error = '';

// Get actual customer ID
$stmt = $conn->prepare("SELECT id FROM customers WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
$customer_row = $res->fetch_assoc();
$customer_id = $customer_row['id'] ?? null;
$stmt->close();

if (!$customer_id) {
    die("Customer record not found. Please contact support.");
}

// Handle feedback submission
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_feedback') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = __('csrf_error');
    } else {
    $rating = (int)$_POST['rating'];
    $message_text = sanitize($_POST['message']);
    $shop_id = !empty($_POST['shop_id']) ? (int)$_POST['shop_id'] : null;

    if ($rating < 1 || $rating > 5 || empty($message_text)) {
        $error = __('all_fields_required');
    } else {
        $stmt = $conn->prepare("INSERT INTO feedback (customer_id, shop_id, rating, message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiis", $customer_id, $shop_id, $rating, $message_text);

        if ($stmt->execute()) {
            $feedback_id = $conn->insert_id;
            // Notify owner and staff
            createRoleNotification(
                ['owner', 'staff'],
                'feedback_submitted',
                __('new_customer_feedback'),
                __('customer_feedback_msg') . " ($rating " . __('stars') . ")",
                $shop_id,
                'feedback',
                $feedback_id
            );
            redirectTo("feedback.php?message=" . urlencode(__('feedback_success')));
            exit();
        } else {
            $error = __('failed_submit_feedback');
        }
        $stmt->close();
    }
    }
}

include '../includes/header.php';

// Get customer's feedback
$stmt = $conn->prepare("SELECT * FROM feedback WHERE customer_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();
$feedbacks = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get feedback stats
$stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total FROM feedback WHERE customer_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();
$avg_rating = round($row['avg_rating'], 1);
$total_feedback = $row['total'];
?>

<div class="row mb-3">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../"><i class="fas fa-home"></i> <?php echo __('dashboard'); ?></a></li>
                <li class="breadcrumb-item active"><i class="fas fa-star"></i> <?php echo __('feedback_reviews'); ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 text-dark"><i class="fas fa-star"></i> <?php echo __('feedback_reviews'); ?></h1>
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

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <h6 class="text-muted mb-2"><?php echo __('avg_rating'); ?></h6>
                <h2 class="mb-2">
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <?php if ($i < round($avg_rating)): ?>
                            <i class="fas fa-star text-warning"></i>
                        <?php else: ?>
                            <i class="far fa-star text-warning"></i>
                        <?php endif; ?>
                    <?php endfor; ?>
                </h2>
                <p class="mb-0"><?php echo $avg_rating; ?>/5.0 • <?php echo $total_feedback; ?> <?php echo __('feedback'); ?></p>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <a href="#" class="btn btn-primary h-100 w-100" data-bs-toggle="modal" data-bs-target="#addFeedbackModal">
            <i class="fas fa-plus-circle fa-2x"></i><br>
            <span class="mt-2"><?php echo __('add_new_feedback'); ?></span>
        </a>
    </div>
</div>

<!-- Feedback List -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-comments"></i> <?php echo __('my_feedback'); ?></h5>
            </div>
            <div class="card-body">
                <?php if (empty($feedbacks)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> <?php echo __('no_feedback'); ?>
                    </div>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach ($feedbacks as $fb): ?>
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between">
                                    <div>
                                        <div class="mb-2">
                                            <?php for ($i = 0; $i < 5; $i++): ?>
                                                <?php if ($i < $fb['rating']): ?>
                                                    <i class="fas fa-star text-warning"></i>
                                                <?php else: ?>
                                                    <i class="far fa-star text-warning"></i>
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                            <span class="ms-2 badge bg-info"><?php echo $fb['rating']; ?>/5</span>
                                        </div>
                                        <p class="mb-2"><?php echo htmlspecialchars($fb['message']); ?></p>
                                    </div>
                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($fb['created_at'])); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add Feedback Modal -->
<div class="modal fade" id="addFeedbackModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-star"></i> <?php echo __('add_feedback'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="add_feedback">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="shop_id" class="form-label"><?php echo __('shop'); ?> (<?php echo __('optional'); ?>)</label>
                        <select class="form-control" id="shop_id" name="shop_id">
                            <option value=""><?php echo __('select_shop'); ?></option>
                            <?php
                            $all_shops = getActiveShops();
                            foreach ($all_shops as $s): ?>
                                <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="rating" class="form-label"><?php echo __('rating'); ?> *</label>
                        <select class="form-control" id="rating" name="rating" required>
                            <option value=""><?php echo __('select_rating'); ?></option>
                            <option value="1">1 <?php echo __('star'); ?> - <?php echo __('poor'); ?></option>
                            <option value="2">2 <?php echo __('stars'); ?> - <?php echo __('fair'); ?></option>
                            <option value="3">3 <?php echo __('stars'); ?> - <?php echo __('good'); ?></option>
                            <option value="4">4 <?php echo __('stars'); ?> - <?php echo __('very_good'); ?></option>
                            <option value="5">5 <?php echo __('stars'); ?> - <?php echo __('excellent'); ?></option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="message" class="form-label"><?php echo __('your_feedback'); ?> *</label>
                        <textarea class="form-control" id="message" name="message" rows="4" placeholder="<?php echo __('share_experience'); ?>..." required></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo __('cancel'); ?></button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> <?php echo __('submit_feedback'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
