<?php
session_start();
require 'config/database.php';
require 'includes/auth.php';
require 'includes/functions.php';

requireLogin();

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "/groups.php");
    exit;
}

$userId = currentUserId();
$groupId = (int)($_POST['group_id'] ?? 0);
$reason = trim($_POST['reason'] ?? '');

// Vérifications
if (!$groupId || empty($reason)) {
    header("Location: " . BASE_URL . "/groups.php?error=missingdata");
    exit;
}

// Vérifier que le groupe existe
$group = getGroupById($groupId);
if (!$group) {
    header("Location: " . BASE_URL . "/groups.php?error=notfound");
    exit;
}

// Option : éviter spam (1 report par user / groupe)
$stmt = $pdo->prepare("SELECT id FROM reports WHERE user_id=? AND group_id=?");
$stmt->execute([$userId, $groupId]);

if ($stmt->fetch()) {
    header("Location: " . BASE_URL . "/group_detail.php?id=$groupId&error=alreadyreported");
    exit;
}

// Enregistrement
$stmt = $pdo->prepare("
    INSERT INTO reports (group_id, user_id, reason)
    VALUES (?, ?, ?)
");

$stmt->execute([$groupId, $userId, $reason]);

header("Location: " . BASE_URL . "/group_detail.php?id=$groupId&success=reported");
exit;