<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
requireLogin();

$userId = currentUserId();
$groups = getUserGroups($userId);
$notifications = getUserNotifications($userId, 5);

// Recent expenses across all groups
$recentExpenses = getDB()->prepare(
    'SELECT e.*, g.name AS group_name, u.name AS paid_by
     FROM expenses e
     JOIN `groups` g ON g.id = e.group_id
     JOIN users u ON u.id = e.user_id
     WHERE e.group_id IN (SELECT group_id FROM group_members WHERE user_id = ?)
     ORDER BY e.created_at DESC
     LIMIT 8'
);
$recentExpenses->execute([$userId]);
$recentExpenses = $recentExpenses->fetchAll();
?>

<div class="container">
    <div class="page-header">
        <h1 class="page-title">Dashboard</h1>
        <a href="<?= BASE_URL ?>/group_create.php" class="btn btn-primary">New Group</a>
    </div>

    <!-- ─── Stats Row ─── -->
    <div class="stats-row">
        <div class="stat-card">
            <span class="stat-value"><?= count($groups) ?></span>
            <span class="stat-label">Groups</span>
        </div>
        <div class="stat-card">
            <span class="stat-value"><?= count($recentExpenses) ?></span>
            <span class="stat-label">Recent Expenses</span>
        </div>
        <div class="stat-card">
            <span class="stat-value"><?= count($notifications) ?></span>
            <span class="stat-label">Notifications</span>
        </div>
    </div>

    <div class="dashboard-grid">
        <!-- ─── My Groups ─── -->
        <section>
            <h2 class="section-subtitle">My Groups</h2>
            <?php if (empty($groups)): ?>
                <div class="empty-state">
                    <p>You haven't joined any groups yet.</p>
                    <a href="<?= BASE_URL ?>/group_create.php" class="btn btn-primary btn-sm">Create Your First Group</a>
                </div>
            <?php else: ?>
                <div class="card-stack">
                    <?php foreach ($groups as $g): ?>
                        <a href="<?= BASE_URL ?>/group_detail.php?id=<?= $g['id'] ?>" class="card card-link">
                            <div class="card-body">
                                <div class="card-row">
                                    <h3 class="card-title"><?= sanitize($g['name']) ?></h3>
                                    <span class="badge badge-<?= $g['member_role'] === 'owner' ? 'primary' : 'default' ?>">
                                        <?= ucfirst($g['member_role']) ?>
                                    </span>
                                </div>
                                <p class="card-text text-muted text-sm">
                                    <?= sanitize($g['description'] ?? 'No description') ?>
                                </p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- ─── Recent Expenses ─── -->
        <section>
            <h2 class="section-subtitle">Recent Expenses</h2>
            <?php if (empty($recentExpenses)): ?>
                <div class="empty-state">
                    <p>No expenses recorded yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Group</th>
                                <th>Paid By</th>
                                <th class="text-right">Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentExpenses as $exp): ?>
                                <tr>
                                    <td>
                                        <a href="<?= BASE_URL ?>/expense_detail.php?id=<?= $exp['id'] ?>">
                                            <?= sanitize($exp['title']) ?>
                                        </a>
                                    </td>
                                    <td><?= sanitize($exp['group_name']) ?></td>
                                    <td><?= sanitize($exp['paid_by']) ?></td>
                                    <td class="text-right font-mono"><?= number_format((float)$exp['amount'], 2) ?></td>
                                    <td>
                                        <span class="badge badge-<?= $exp['status'] === 'approved' ? 'success' : ($exp['status'] === 'rejected' ? 'danger' : 'warning') ?>">
                                            <?= ucfirst($exp['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
