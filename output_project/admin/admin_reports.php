<?php
$pageTitle = 'Manage Signalements';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$db = getDB();

$reports = $db->query("
    SELECT r.*, g.name AS group_name, u.name AS user_name
    FROM reports r
    JOIN `groups` g ON r.group_id = g.id
    JOIN users u ON r.user_id = u.id
    ORDER BY r.created_at DESC
")->fetchAll();
?>

<div class="container">
    <div class="page-header">
        <h1 class="page-title">📋 Signalements</h1>
        <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-outline">← Retour</a>
    </div>

    <?php if (empty($reports)): ?>
        <div class="empty-state">
            <p>Aucun signalement pour l'instant.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Groupe</th>
                        <th>Utilisateur</th>
                        <th>Raison</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reports as $report): ?>
                        <tr>
                            <td><?= sanitize($report['group_name']) ?></td>
                            <td><?= sanitize($report['user_name']) ?></td>
                            <td><?= nl2br(sanitize($report['reason'])) ?></td>
                            <td class="text-muted text-sm"><?= date('d/m/Y H:i', strtotime($report['created_at'])) ?></td>
                            <td>
                                <span class="badge badge-<?= $report['status'] === 'resolved' ? 'success' : ($report['status'] === 'reviewed' ? 'warning' : 'default') ?>">
                                    <?= ucfirst($report['status']) ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="<?= BASE_URL ?>/admin/update_report_status.php" style="display:flex; gap:0.5rem; align-items:center;">
                                    <input type="hidden" name="report_id" value="<?= $report['id'] ?>">
                                    <select name="status" class="form-control" style="width:auto;">
                                        <option value="pending"  <?= $report['status'] === 'pending'  ? 'selected' : '' ?>>Pending</option>
                                        <option value="reviewed" <?= $report['status'] === 'reviewed' ? 'selected' : '' ?>>Reviewed</option>
                                        <option value="resolved" <?= $report['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary">Mettre à jour</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>