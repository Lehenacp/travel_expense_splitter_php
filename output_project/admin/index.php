<?php
$pageTitle = 'Admin Panel';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$db = getDB();

$userCount    = (int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn();
$groupCount   = (int)$db->query('SELECT COUNT(*) FROM `groups`')->fetchColumn();
$expenseCount = (int)$db->query('SELECT COUNT(*) FROM expenses')->fetchColumn();
$catCount     = (int)$db->query('SELECT COUNT(*) FROM categories')->fetchColumn();
?>

<div class="container">
    <div class="page-header">
        <h1 class="page-title">Admin Panel</h1>
    </div>

    <!-- ─── Stats ─── -->
    <div class="stats-row">
        <div class="stat-card">
            <span class="stat-value"><?= $userCount ?></span>
            <span class="stat-label">Users</span>
        </div>
        <div class="stat-card">
            <span class="stat-value"><?= $groupCount ?></span>
            <span class="stat-label">Groups</span>
        </div>
        <div class="stat-card">
            <span class="stat-value"><?= $expenseCount ?></span>
            <span class="stat-label">Expenses</span>
        </div>
        <div class="stat-card">
            <span class="stat-value"><?= $catCount ?></span>
            <span class="stat-label">Categories</span>
        </div>
    </div>

    <!-- ─── Admin Nav ─── -->
    <div class="admin-nav card-grid">
        <a href="<?= BASE_URL ?>/admin/users.php" class="card card-link">
            <div class="card-body text-center">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <h3>Manage Users</h3>
                <p class="text-muted text-sm">View, edit roles, and remove users</p>
            </div>
        </a>
        <a href="<?= BASE_URL ?>/admin/categories.php" class="card card-link">
            <div class="card-body text-center">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                <h3>Manage Categories</h3>
                <p class="text-muted text-sm">Add, edit, and remove expense categories</p>
            </div>
        </a>
        <a href="<?= BASE_URL ?>/admin/export.php" class="card card-link">
            <div class="card-body text-center">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <h3>Export Reports</h3>
                <p class="text-muted text-sm">Download CSV reports of expenses and groups</p>
            </div>
        </a>
        <a href="<?= BASE_URL ?>/admin/admin_reports.php" class="card card-link">
            <div class="card-body text-center">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <h3>Manage Signalements</h3>
                <p class="text-muted text-sm">REPORTING</p>
            </div>
        </a>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
