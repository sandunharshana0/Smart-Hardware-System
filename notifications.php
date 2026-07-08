<?php
include 'includes/db.php';
include 'includes/header.php';
include_once 'includes/shop.php';

requireLogin();

$user_id = $_SESSION['user_id'];

if (isset($_GET['action']) && $_GET['action'] === 'mark_all_read') {
    markAllNotificationsRead($user_id);
    redirectTo("notifications.php");
    exit();
}

$notifications = getUserNotifications($user_id, 50);
?>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 text-dark"><i class="fas fa-bell"></i> <?php echo __('notifications'); ?></h1>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><?php echo __('recent_notifications'); ?></h5>
                <a href="?action=mark_all_read" class="btn btn-sm btn-outline-danger"><?php echo __('mark_all_read'); ?></a>
            </div>
            <div class="card-body">
                <?php if (empty($notifications)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> <?php echo __('no_notifications'); ?>
                    </div>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach ($notifications as $notif): ?>
                            <div class="list-group-item list-group-item-action border-start border-4 border-<?php echo $notif['is_read'] ? 'secondary' : 'warning'; ?>">
                                <div class="d-flex w-100 justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($notif['title']); ?></h6>
                                        <p class="mb-1 text-muted"><?php echo htmlspecialchars($notif['message']); ?></p>
                                        <small class="text-muted">
                                            <i class="fas fa-clock"></i> <?php echo date('M d, Y H:i', strtotime($notif['created_at'])); ?>
                                        </small>
                                    </div>
                                    <?php if (!$notif['is_read']): ?>
                                        <span class="badge bg-warning text-dark"><?php echo __('new'); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
