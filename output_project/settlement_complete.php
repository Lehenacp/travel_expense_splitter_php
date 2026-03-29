<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$settlementId = (int)($_POST['id']       ?? 0);
$groupId      = (int)($_POST['group_id'] ?? 0);

$group = getGroupById($groupId);
if (!$group) {
    redirectWithMessage('/dashboard.php', 'Group not found.', 'error');
}

$isOwner = isGroupOwner($groupId, currentUserId());

// Get the settlement
$stmt = getDB()->prepare('SELECT * FROM settlements WHERE id = ? AND group_id = ?');
$stmt->execute([$settlementId, $groupId]);
$settlement = $stmt->fetch();

if (!$settlement) {
    redirectWithMessage('/group_detail.php?id=' . $groupId, 'Settlement not found.', 'error');
}

// Only group owner or the payee can mark as complete
if (!$isOwner && (int)$settlement['to_user'] !== currentUserId()) {
    redirectWithMessage('/group_detail.php?id=' . $groupId, 'Permission denied.', 'error');
}

$stmt = getDB()->prepare('UPDATE settlements SET status = "completed" WHERE id = ?');
$stmt->execute([$settlementId]);

// Notify
createNotification(
    (int)$settlement['from_user'],
    'Your settlement of ' . number_format((float)$settlement['amount'], 2) . ' has been marked as completed.'
);

redirectWithMessage('/group_detail.php?id=' . $groupId, 'Settlement marked as completed.');
