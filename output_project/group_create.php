<?php
$pageTitle = 'Create Group';
require_once __DIR__ . '/includes/header.php';
requireLogin();

$errors = [];
$name = $description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($name === '') $errors[] = 'Group name is required.';

    if (empty($errors)) {
        $db = getDB();
        $stmt = $db->prepare('INSERT INTO `groups` (name, description, owner_id) VALUES (?, ?, ?)');
        $stmt->execute([$name, $description, currentUserId()]);
        $groupId = (int)$db->lastInsertId();

        // Add owner as member
        $stmt = $db->prepare('INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, "owner")');
        $stmt->execute([$groupId, currentUserId()]);

        // Init balance
        $stmt = $db->prepare('INSERT INTO balances (group_id, user_id, balance) VALUES (?, ?, 0)');
        $stmt->execute([$groupId, currentUserId()]);

        redirectWithMessage('/group_detail.php?id=' . $groupId, 'Group created! Now invite some friends.');
    }
}
?>

<div class="container container-sm">
    <h1 class="page-title">Create a New Group</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="form-group">
                    <label for="name">Group Name</label>
                    <input type="text" id="name" name="name" value="<?= sanitize($name) ?>"
                           class="form-control" required placeholder="e.g. Paris Trip 2026">
                </div>
                <div class="form-group">
                    <label for="description">Description <span class="text-muted">(optional)</span></label>
                    <textarea id="description" name="description" class="form-control" rows="3"
                              placeholder="A short description of the trip"><?= sanitize($description) ?></textarea>
                </div>
                <div class="form-actions">
                    <a href="<?= BASE_URL ?>/groups.php" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">Create Group</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
