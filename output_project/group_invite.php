<?php
$pageTitle = 'Invite Member';
require_once __DIR__ . '/includes/header.php';
requireLogin();

$groupId = (int)($_GET['id'] ?? 0);
$group   = getGroupById($groupId);

if (!$group || !isGroupOwner($groupId, currentUserId())) {
    redirectWithMessage('/groups.php', 'Access denied.', 'error');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if ($email === '') {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format.';
    }

    if (empty($errors)) {
        $invitee = getUserByEmail($email);
        if (!$invitee) {
            $errors[] = 'No user found with this email. They need to sign up first.';
        } elseif (isGroupMember($groupId, (int)$invitee['id'])) {
            $errors[] = 'This user is already a member of the group.';
        } else {
            // Add member
            $stmt = getDB()->prepare('INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, "member")');
            $stmt->execute([$groupId, $invitee['id']]);

            // Init balance
            $stmt = getDB()->prepare(
                'INSERT INTO balances (group_id, user_id, balance) VALUES (?, ?, 0)
                 ON DUPLICATE KEY UPDATE balance = balance'
            );
            $stmt->execute([$groupId, $invitee['id']]);

            // Notify
            createNotification(
                (int)$invitee['id'],
                'You were added to "' . $group['name'] . '" by ' . currentUserName() . '.'
            );

            redirectWithMessage(
                '/group_detail.php?id=' . $groupId,
                $invitee['name'] . ' has been added to the group.'
            );
        }
    }
}
?>

<div class="container container-sm">
    <h1 class="page-title">Invite Member to <?= sanitize($group['name']) ?></h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="form-group">
                    <label for="email">User Email</label>
                    <input type="email" id="email" name="email" class="form-control"
                           required placeholder="friend@example.com"
                           value="<?= sanitize($_POST['email'] ?? '') ?>">
                    <small class="text-muted">The user must already have a TripSplit account.</small>
                </div>
                <div class="form-actions">
                    <a href="<?= BASE_URL ?>/group_detail.php?id=<?= $groupId ?>" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">Send Invite</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
