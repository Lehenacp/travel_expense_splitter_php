<?php
$pageTitle = 'My Groups';
require_once __DIR__ . '/includes/header.php';
requireLogin();

$groups = getUserGroups(currentUserId());
?>

<div class="container">
    <div class="page-header">
        <h1 class="page-title">My Groups</h1>
        <a href="<?= BASE_URL ?>/group_create.php" class="btn btn-primary">Create Group</a>
    </div>

    <?php if (empty($groups)): ?>
        <div class="empty-state">
            <h3>No Groups Yet</h3>
            <p>Create a group to start tracking expenses with your travel companions.</p>
            <a href="<?= BASE_URL ?>/group_create.php" class="btn btn-primary">Create Your First Group</a>
        </div>
    <?php else: ?>
        <div class="card-grid">
            <?php foreach ($groups as $g): ?>
                <a href="<?= BASE_URL ?>/group_detail.php?id=<?= $g['id'] ?>" class="card card-link">
                    <div class="card-body">
                        <div class="card-row">
                            <h3 class="card-title"><?= sanitize($g['name']) ?></h3>
                            <span class="badge badge-<?= $g['member_role'] === 'owner' ? 'primary' : 'default' ?>">
                                <?= ucfirst($g['member_role']) ?>
                            </span>
                        </div>
                        <p class="card-text text-muted"><?= sanitize($g['description'] ?? 'No description') ?></p>
                        <p class="text-sm text-muted">Created <?= date('M d, Y', strtotime($g['created_at'])) ?></p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
