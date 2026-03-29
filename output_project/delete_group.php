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

$groupId = (int)($_POST['group_id'] ?? 0);
$userId  = currentUserId();

// Vérifier groupe
$group = getGroupById($groupId);
if (!$group) {
    header("Location: " . BASE_URL . "/groups.php?error=notfound");
    exit;
}

// Vérifier owner
if (!isGroupOwner($groupId, $userId)) {
    header("Location: " . BASE_URL . "/groups.php?error=unauthorized");
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Supprimer les commentaires liés aux dépenses du groupe
    $pdo->prepare("DELETE c FROM comments c JOIN expenses e ON c.expense_id = e.id WHERE e.group_id = ?")->execute([$groupId]);

    // 2. Supprimer les split_rules liées aux dépenses du groupe
    $pdo->prepare("DELETE sr FROM split_rules sr JOIN expenses e ON sr.expense_id = e.id WHERE e.group_id = ?")->execute([$groupId]);

    // 3. Supprimer les dépenses
    $pdo->prepare("DELETE FROM expenses WHERE group_id = ?")->execute([$groupId]);

    // 4. Supprimer les balances
    $pdo->prepare("DELETE FROM balances WHERE group_id = ?")->execute([$groupId]);

    // 5. Supprimer les settlements
    $pdo->prepare("DELETE FROM settlements WHERE group_id = ?")->execute([$groupId]);

    // 6. Supprimer les signalements
    $pdo->prepare("DELETE FROM reports WHERE group_id = ?")->execute([$groupId]);

    // 7. Supprimer les membres
    $pdo->prepare("DELETE FROM group_members WHERE group_id = ?")->execute([$groupId]);

    // 8. Supprimer le groupe
    $pdo->prepare("DELETE FROM `groups` WHERE id = ?")->execute([$groupId]);

    $pdo->commit();

    header("Location: " . BASE_URL . "/groups.php?success=deleted");
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    header("Location: " . BASE_URL . "/groups.php?error=deletefailed");
    exit;
}