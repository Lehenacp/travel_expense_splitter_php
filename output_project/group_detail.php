<?php
require_once __DIR__ . '/includes/header.php';
requireLogin();

$groupId = (int)($_GET['id'] ?? 0);
$group   = getGroupById($groupId);

if (!$group) {
    redirectWithMessage('/groups.php', 'Group not found.', 'error');
}

if (!isGroupMember($groupId, currentUserId()) && currentUserRole() !== 'admin') {
    redirectWithMessage('/groups.php', 'You are not a member of this group.', 'error');
}

$pageTitle = $group['name'];
$members   = getGroupMembers($groupId);
$expenses  = getGroupExpenses($groupId);

$isOwner  = isGroupOwner($groupId, currentUserId());
$isMember = isGroupMember($groupId, currentUserId()); // ✅ FIX

// Recalculate balances
recalculateBalances($groupId);
$balances    = getGroupBalances($groupId);
$settlements = getGroupSettlements($groupId);
$suggestions = suggestSettlements($groupId);

$totalExpenses = array_reduce($expenses, fn($carry, $e) => $carry + (float)$e['amount'], 0.0);
?>

<div class="container">
    <!-- ─── Group Header ─── -->
    <div class="page-header">
        <div>
            <h1 class="page-title"><?= sanitize($group['name']) ?></h1>
            <p class="text-muted"><?= sanitize($group['description'] ?? '') ?></p>
        </div>

        <div class="page-header-actions">
            <a href="<?= BASE_URL ?>/expense_create.php?group_id=<?= $groupId ?>" class="btn btn-primary">Add Expense</a>

            <?php if ($isOwner): ?>
                <a href="<?= BASE_URL ?>/group_invite.php?id=<?= $groupId ?>" class="btn btn-outline">Invite Member</a>
            <?php endif; ?>

            <?php if ($isOwner): ?>
                <form method="POST" action="<?= BASE_URL ?>/delete_group.php"
                      onsubmit="return confirm('Are you sure you want to delete this group?');"
                      style="display:inline;">
                    <input type="hidden" name="group_id" value="<?= $groupId ?>">
                    <button type="submit" class="btn btn-danger">Delete Group</button>
                </form>
            <?php endif; ?>

            <!-- 🚨 SIGNALER -->
            <?php if ($isMember): ?>
                <button onclick="document.getElementById('reportBox').style.display='block'"
                        class="btn btn-warning">
                    🚨 Signaler
                </button>

                <div id="reportBox" style="display:none; margin-top:10px;">
                    <form method="POST" action="<?= BASE_URL ?>/report_group.php">
                        <input type="hidden" name="group_id" value="<?= $groupId ?>">

                        <textarea name="reason"
                                  placeholder="Pourquoi signalez-vous ce groupe ?"
                                  required
                                  style="width:100%; margin-bottom:10px;"></textarea>

                        <button type="submit" class="btn btn-warning">Envoyer</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ─── Stats ─── -->
    <div class="stats-row">
        <div class="stat-card">
            <span class="stat-value"><?= count($members) ?></span>
            <span class="stat-label">Members</span>
        </div>
        <div class="stat-card">
            <span class="stat-value"><?= count($expenses) ?></span>
            <span class="stat-label">Expenses</span>
        </div>
        <div class="stat-card">
            <span class="stat-value"><?= number_format($totalExpenses, 2) ?></span>
            <span class="stat-label">Total Spent</span>
        </div>
    </div>

    <div class="dashboard-grid">

        <!-- ─── Members ─── -->
        <section>
            <h2 class="section-subtitle">Members</h2>
            <div class="member-list">
                <?php foreach ($members as $m): ?>
                    <div class="member-item">
                        <span class="avatar-sm"><?= strtoupper(substr($m['name'], 0, 1)) ?></span>
                        <div>
                            <strong><?= sanitize($m['name']) ?></strong>
                            <span class="badge badge-<?= $m['role'] === 'owner' ? 'primary' : 'default' ?> badge-sm">
                                <?= ucfirst($m['role']) ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- ─── Balances ─── -->
        <section>
            <h2 class="section-subtitle">Balances</h2>

            <?php if (empty($balances)): ?>
                <p class="text-muted">No balances yet.</p>
            <?php else: ?>
                <div class="balance-list">
                    <?php foreach ($balances as $b): ?>
                        <?php $bal = (float)$b['balance']; ?>
                        <div class="balance-item">
                            <span><?= sanitize($b['name']) ?></span>
                            <span class="font-mono <?= $bal >= 0 ? 'text-success' : 'text-danger' ?>">
                                <?= $bal >= 0 ? '+' : '' ?><?= number_format($bal, 2) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($suggestions)): ?>
                <h3 class="section-subtitle" style="margin-top: 1.5rem;">Suggested Settlements</h3>

                <?php foreach ($suggestions as $s): ?>
                    <div class="settlement-suggestion">
                        <span>
                            <strong><?= sanitize($s['from_name']) ?></strong>
                            pays
                            <strong><?= sanitize($s['to_name']) ?></strong>
                        </span>

                        <span class="font-mono"><?= number_format($s['amount'], 2) ?></span>

                        <?php if ($isOwner || (int)$s['from_id'] === currentUserId()): ?>
                            <form method="POST" action="<?= BASE_URL ?>/settlement_create.php" class="inline-form">
                                <input type="hidden" name="group_id" value="<?= $groupId ?>">
                                <input type="hidden" name="from_user" value="<?= $s['from_id'] ?>">
                                <input type="hidden" name="to_user" value="<?= $s['to_id'] ?>">
                                <input type="hidden" name="amount" value="<?= $s['amount'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline">Create Settlement</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </div>

    <!-- ─── Expenses Table ─── -->
    <section style="margin-top: 2rem;">
        <h2 class="section-subtitle">Expenses</h2>

        <?php if (empty($expenses)): ?>
            <div class="empty-state">
                <p>No expenses recorded yet.</p>
                <a href="<?= BASE_URL ?>/expense_create.php?group_id=<?= $groupId ?>" class="btn btn-primary btn-sm">
                    Add First Expense
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Paid By</th>
                            <th>Category</th>
                            <th class="text-right">Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($expenses as $exp): ?>
                            <tr>
                                <td>
                                    <a href="<?= BASE_URL ?>/expense_detail.php?id=<?= $exp['id'] ?>">
                                        <?= sanitize($exp['title']) ?>
                                    </a>
                                </td>
                                <td><?= sanitize($exp['paid_by']) ?></td>
                                <td><?= sanitize($exp['category_name'] ?? '—') ?></td>
                                <td class="text-right font-mono"><?= number_format((float)$exp['amount'], 2) ?></td>
                                <td>
                                    <span class="badge badge-<?= $exp['status'] === 'approved' ? 'success' : ($exp['status'] === 'rejected' ? 'danger' : 'warning') ?>">
                                        <?= ucfirst($exp['status']) ?>
                                    </span>
                                </td>
                                <td class="text-muted text-sm"><?= date('M d', strtotime($exp['created_at'])) ?></td>
                                <td>
                                    <?php if ((int)$exp['user_id'] === currentUserId() || $isOwner): ?>
                                        <a href="<?= BASE_URL ?>/expense_edit.php?id=<?= $exp['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                                        <a href="<?= BASE_URL ?>/expense_delete.php?id=<?= $exp['id'] ?>"
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Are you sure you want to delete this expense?')">
                                            Delete
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- ─── Leave Group ─── -->
    <form method="POST" action="<?= BASE_URL ?>/leave_group.php"
          onsubmit="return confirm('Leave this group?');"
          style="margin-top:20px;">
        <input type="hidden" name="group_id" value="<?= $group['id']; ?>">
        <button type="submit" class="btn btn-outline">Leave Group</button>
    </form>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>