<?php
$pageTitle = 'Manage Users';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$db = getDB();

// Handle role update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $targetId = (int)($_POST['user_id'] ?? 0);

    if ($_POST['action'] === 'update_role') {
        $newRole = $_POST['new_role'] ?? 'user';
        if (in_array($newRole, ['user', 'admin', 'visitor'])) {
            $stmt = $db->prepare('UPDATE users SET role = ? WHERE id = ?');
            $stmt->execute([$newRole, $targetId]);
            redirectWithMessage('/admin/users.php', 'User role updated.');
        }
    }

    if ($_POST['action'] === 'delete' && $targetId !== currentUserId()) {
        $stmt = $db->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$targetId]);
        redirectWithMessage('/admin/users.php', 'User deleted.');
    }
}

$users = $db->query('SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC')->fetchAll();
?>

<div class="container">
    <div class="page-header">
        <h1 class="page-title">Manage Users</h1>
        <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-outline">Back to Admin</a>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Joined</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="text-muted"><?= $u['id'] ?></td>
                        <td><strong><?= sanitize($u['name']) ?></strong></td>
                        <td class="text-muted"><?= sanitize($u['email']) ?></td>
                        <td>
                            <form method="POST" class="inline-form">
                                <input type="hidden" name="action" value="update_role">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <select name="new_role" class="form-control form-control-sm" onchange="this.form.submit()">
                                    <option value="visitor" <?= $u['role'] === 'visitor' ? 'selected' : '' ?>>Visitor</option>
                                    <option value="user"    <?= $u['role'] === 'user'    ? 'selected' : '' ?>>User</option>
                                    <option value="admin"   <?= $u['role'] === 'admin'   ? 'selected' : '' ?>>Admin</option>
                                </select>
                            </form>
                        </td>
                        <td class="text-muted"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                        <td class="text-right">
                            <?php if ($u['id'] !== currentUserId()): ?>
                                <form method="POST" class="inline-form" onsubmit="return confirm('Delete this user? This cannot be undone.')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted text-sm">You</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
