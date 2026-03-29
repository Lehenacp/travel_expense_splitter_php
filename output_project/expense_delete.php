<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$expenseId = (int)($_GET['id'] ?? 0);
$expense   = getExpenseById($expenseId);

if (!$expense) {
    redirectWithMessage('/dashboard.php', 'Expense not found.', 'error');
}

$groupId = (int)$expense['group_id'];
$isOwner = isGroupOwner($groupId, currentUserId());

if ((int)$expense['user_id'] !== currentUserId() && !$isOwner) {
    redirectWithMessage('/group_detail.php?id=' . $groupId, 'You cannot delete this expense.', 'error');
}

// Delete (cascading will handle split_rules and comments)
$stmt = getDB()->prepare('DELETE FROM expenses WHERE id = ?');
$stmt->execute([$expenseId]);

redirectWithMessage('/group_detail.php?id=' . $groupId, 'Expense deleted.');
