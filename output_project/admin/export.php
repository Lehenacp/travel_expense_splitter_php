<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$type = $_GET['type'] ?? '';

if ($type === 'expenses') {
    $db = getDB();
    $rows = $db->query(
        'SELECT e.id, e.title, e.amount, e.status, e.created_at,
                u.name AS paid_by, g.name AS group_name, c.name AS category
         FROM expenses e
         JOIN users u ON u.id = e.user_id
         JOIN `groups` g ON g.id = e.group_id
         LEFT JOIN categories c ON c.id = e.category_id
         ORDER BY e.created_at DESC'
    )->fetchAll();

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="expenses_export_' . date('Y-m-d') . '.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Title', 'Amount', 'Status', 'Paid By', 'Group', 'Category', 'Date']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'], $r['title'], $r['amount'], $r['status'],
            $r['paid_by'], $r['group_name'], $r['category'] ?? 'N/A',
            $r['created_at']
        ]);
    }
    fclose($out);
    exit;
}

if ($type === 'groups') {
    $db = getDB();
    $rows = $db->query(
        'SELECT g.id, g.name, g.description, g.created_at,
                u.name AS owner_name,
                COUNT(gm.id) AS member_count
         FROM `groups` g
         JOIN users u ON u.id = g.owner_id
         JOIN group_members gm ON gm.group_id = g.id
         GROUP BY g.id
         ORDER BY g.created_at DESC'
    )->fetchAll();

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="groups_export_' . date('Y-m-d') . '.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Name', 'Description', 'Owner', 'Members', 'Created']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'], $r['name'], $r['description'] ?? '',
            $r['owner_name'], $r['member_count'], $r['created_at']
        ]);
    }
    fclose($out);
    exit;
}

// If no type specified, show the export page
$pageTitle = 'Export Reports';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1 class="page-title">Export Reports</h1>
        <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-outline">Back to Admin</a>
    </div>

    <div class="card-grid">
        <div class="card">
            <div class="card-body text-center">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                <h3>Expenses Report</h3>
                <p class="text-muted text-sm">Download all expenses as a CSV file.</p>
                <a href="<?= BASE_URL ?>/admin/export.php?type=expenses" class="btn btn-primary">Download CSV</a>
            </div>
        </div>
        <div class="card">
            <div class="card-body text-center">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <h3>Groups Report</h3>
                <p class="text-muted text-sm">Download all groups as a CSV file.</p>
                <a href="<?= BASE_URL ?>/admin/export.php?type=groups" class="btn btn-primary">Download CSV</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
