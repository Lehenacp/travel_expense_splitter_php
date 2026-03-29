<?php
$pageTitle = 'Notifications';
require_once __DIR__ . '/includes/header.php';
requireLogin();

$userId = currentUserId();

// Mark all as read when the page is visited
markNotificationsRead($userId);

$notifications = getUserNotifications($userId, 50);
?>

<div class="container">
    <div class="page-header">
        <h1 class="page-title">Notifications</h1>
    </div>

    <?php if (empty($notifications)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            </div>
            <p>No notifications yet.</p>
            <p class="text-muted text-sm">You'll be notified when something happens in your groups.</p>
        </div>
    <?php else: ?>
        <div class="card-stack">
            <?php foreach ($notifications as $n): ?>
                <div class="card notification-card <?= $n['is_read'] ? '' : 'notification-unread' ?>">
                    <div class="card-body">
                        <div class="notification-row">
                            <div class="notification-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                            </div>
                            <div class="notification-content">
                                <p class="notification-message"><?= sanitize($n['message']) ?></p>
                                <span class="text-muted text-sm"><?= date('M j, Y g:i A', strtotime($n['created_at'])) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
