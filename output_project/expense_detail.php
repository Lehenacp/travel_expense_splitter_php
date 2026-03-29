<?php
require_once __DIR__ . '/includes/header.php';
requireLogin();

$expenseId = (int)($_GET['id'] ?? 0);
$expense   = getExpenseById($expenseId);

if (!$expense) {
    redirectWithMessage('/dashboard.php', 'Expense not found.', 'error');
}

$groupId = (int)$expense['group_id'];
if (!isGroupMember($groupId, currentUserId()) && currentUserRole() !== 'admin') {
    redirectWithMessage('/dashboard.php', 'Access denied.', 'error');
}

$pageTitle = $expense['title'];
$splits    = getSplitRules($expenseId);
$comments  = getExpenseComments($expenseId);
$group     = getGroupById($groupId);
$isOwner   = isGroupOwner($groupId, currentUserId());

// Handle new comment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment'])) {
    $msg = trim($_POST['comment']);
    if ($msg !== '') {
        $stmt = getDB()->prepare('INSERT INTO comments (user_id, expense_id, message) VALUES (?, ?, ?)');
        $stmt->execute([currentUserId(), $expenseId, $msg]);
        redirectWithMessage('/expense_detail.php?id=' . $expenseId, 'Comment added.');
    }
}

// Handle status change (owner only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_status']) && $isOwner) {
    $newStatus = $_POST['new_status'];
    if (in_array($newStatus, ['pending', 'approved', 'rejected'])) {
        $stmt = getDB()->prepare('UPDATE expenses SET status = ? WHERE id = ?');
        $stmt->execute([$newStatus, $expenseId]);
        createNotification(
            (int)$expense['user_id'],
            'Your expense "' . $expense['title'] . '" was ' . $newStatus . '.'
        );
        redirectWithMessage('/expense_detail.php?id=' . $expenseId, 'Status updated to ' . $newStatus . '.');
    }
}
?>

<div class="container container-sm">
    <a href="<?= BASE_URL ?>/group_detail.php?id=<?= $groupId ?>" class="breadcrumb-link">&larr; Back to <?= sanitize($group['name']) ?></a>

    <div class="card" style="margin-top: 1rem;">
        <div class="card-body">
            <div class="card-row">
                <h1 class="page-title" style="margin:0"><?= sanitize($expense['title']) ?></h1>
                <span class="badge badge-<?= $expense['status'] === 'approved' ? 'success' : ($expense['status'] === 'rejected' ? 'danger' : 'warning') ?>">
                    <?= ucfirst($expense['status']) ?>
                </span>
            </div>

            <div class="detail-grid">
                <div class="detail-item">
                    <span class="detail-label">Amount</span>
                    <span class="detail-value font-mono"><?= number_format((float)$expense['amount'], 2) ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Paid By</span>
                    <span class="detail-value"><?= sanitize($expense['paid_by']) ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Category</span>
                    <span class="detail-value"><?= sanitize($expense['category_name'] ?? 'None') ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Date</span>
                    <span class="detail-value"><?= date('M d, Y H:i', strtotime($expense['created_at'])) ?></span>
                </div>
            </div>

            <?php if ($isOwner && $expense['status'] !== 'approved'): ?>
                <div class="form-actions" style="margin-top: 1rem;">
                    <form method="POST" class="inline-form">
                        <input type="hidden" name="new_status" value="approved">
                        <button type="submit" class="btn btn-sm btn-primary">Approve</button>
                    </form>
                    <form method="POST" class="inline-form">
                        <input type="hidden" name="new_status" value="rejected">
                        <button type="submit" class="btn btn-sm btn-danger">Reject</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ─── Split Breakdown ─── -->
    <h2 class="section-subtitle">Split Breakdown</h2>
    <div class="card">
        <div class="card-body">
            <?php foreach ($splits as $sp): ?>
                <div class="balance-item">
                    <span><?= sanitize($sp['member_name']) ?></span>
                    <span class="font-mono"><?= number_format((float)$sp['share_amount'], 2) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ─── Comments ─── -->
    <h2 class="section-subtitle">Comments</h2>
    <div class="card">
        <div class="card-body">
            <?php if (empty($comments)): ?>
                <p class="text-muted">No comments yet.</p>
            <?php else: ?>
                <div class="comment-list">
                    <?php foreach ($comments as $c): ?>
                        <div class="comment-item">
                            <div class="comment-header">
                                <span class="avatar-sm"><?= strtoupper(substr($c['author_name'], 0, 1)) ?></span>
                                <strong><?= sanitize($c['author_name']) ?></strong>
                                <span class="text-muted text-sm"><?= date('M d, H:i', strtotime($c['created_at'])) ?></span>
                            </div>
                            <p class="comment-text"><?= nl2br(sanitize($c['message'])) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" style="margin-top: 1rem;">
                <div class="form-group">
                    <textarea name="comment" class="form-control" rows="2" placeholder="Add a comment..." required></textarea>
                </div>
                <button type="submit" class="btn btn-sm btn-primary">Post Comment</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
