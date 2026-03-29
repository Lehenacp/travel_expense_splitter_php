<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$expenseId = (int)($_POST['expense_id'] ?? 0);
$message   = trim($_POST['message'] ?? '');

$expense = getExpenseById($expenseId);
if (!$expense) {
    redirectWithMessage('/dashboard.php', 'Expense not found.', 'error');
}

if (!isGroupMember((int)$expense['group_id'], currentUserId())) {
    redirectWithMessage('/dashboard.php', 'Access denied.', 'error');
}

if (empty($message)) {
    redirectWithMessage('/expense_detail.php?id=' . $expenseId, 'Comment cannot be empty.', 'error');
}

$stmt = getDB()->prepare('INSERT INTO comments (user_id, expense_id, message) VALUES (?, ?, ?)');
$stmt->execute([currentUserId(), $expenseId, $message]);

// Notify the expense owner (if not commenting on own expense)
if ((int)$expense['user_id'] !== currentUserId()) {
    createNotification(
        (int)$expense['user_id'],
        currentUserName() . ' commented on your expense "' . $expense['title'] . '".'
    );
}

redirectWithMessage('/expense_detail.php?id=' . $expenseId, 'Comment added.');
