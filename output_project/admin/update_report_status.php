<?php
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/admin_reports.php');
    exit;
}

$reportId = (int)($_POST['report_id'] ?? 0);
$status   = $_POST['status'] ?? '';

$allowed = ['pending', 'reviewed', 'resolved'];
if (!$reportId || !in_array($status, $allowed)) {
    header('Location: ' . BASE_URL . '/admin/admin_reports.php?error=invalid');
    exit;
}

$db = getDB();
$db->prepare("UPDATE reports SET status = ? WHERE id = ?")->execute([$status, $reportId]);

header('Location: ' . BASE_URL . '/admin/admin_reports.php?success=updated');
exit;