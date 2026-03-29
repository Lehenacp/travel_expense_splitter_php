<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$groupId  = (int)($_POST['group_id']  ?? 0);
$fromUser = (int)($_POST['from_user'] ?? 0);
$toUser   = (int)($_POST['to_user']   ?? 0);
$amount   = (float)($_POST['amount']  ?? 0);

$group = getGroupById($groupId);
if (!$group || !isGroupMember($groupId, currentUserId())) {
    redirectWithMessage('/dashboard.php', 'Access denied.', 'error');
}

if ($amount <= 0 || $fromUser === 0 || $toUser === 0) {
    redirectWithMessage('/group_detail.php?id=' . $groupId, 'Invalid settlement data.', 'error');
}

$stmt = getDB()->prepare(
    'INSERT INTO settlements (group_id, from_user, to_user, amount, status) VALUES (?, ?, ?, ?, "pending")'
);
$stmt->execute([$groupId, $fromUser, $toUser, $amount]);

// Notify involved users
$fromName = getUserById($fromUser)['name'] ?? 'Someone';
$toName   = getUserById($toUser)['name']   ?? 'Someone';

createNotification($fromUser, 'A settlement of ' . number_format($amount, 2) . ' to ' . $toName . ' was created in "' . $group['name'] . '".');
createNotification($toUser,   $fromName . ' owes you ' . number_format($amount, 2) . ' in "' . $group['name'] . '".');

redirectWithMessage('/group_detail.php?id=' . $groupId, 'Settlement created.');
