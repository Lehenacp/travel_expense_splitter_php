<?php
$pageTitle = 'My Profile';
require_once __DIR__ . '/includes/header.php';
requireLogin();

$user = getUserById(currentUserId());
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name']  ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($name === '')  $errors[] = 'Name is required.';
    if ($email === '') $errors[] = 'Email is required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email.';

    // Check duplicate email (not own)
    if (empty($errors)) {
        $existing = getUserByEmail($email);
        if ($existing && (int)$existing['id'] !== currentUserId()) {
            $errors[] = 'This email is already taken.';
        }
    }

    // Optional password change
    $newPass = $_POST['new_password'] ?? '';
    if ($newPass !== '' && strlen($newPass) < 6) {
        $errors[] = 'New password must be at least 6 characters.';
    }

    if (empty($errors)) {
        if ($newPass !== '') {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $stmt = getDB()->prepare('UPDATE users SET name = ?, email = ?, password_hash = ? WHERE id = ?');
            $stmt->execute([$name, $email, $hash, currentUserId()]);
        } else {
            $stmt = getDB()->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
            $stmt->execute([$name, $email, currentUserId()]);
        }

        $_SESSION['user_name']  = $name;
        $_SESSION['user_email'] = $email;
        redirectWithMessage('/profile.php', 'Profile updated successfully.');
    }
}
?>

<div class="container container-sm">
    <h1 class="page-title">My Profile</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name"
                           value="<?= sanitize($user['name']) ?>" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email"
                           value="<?= sanitize($user['email']) ?>" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="new_password">New Password <span class="text-muted">(leave blank to keep current)</span></label>
                    <input type="password" id="new_password" name="new_password"
                           class="form-control" placeholder="At least 6 characters">
                </div>

                <div class="card-meta" style="margin-bottom: 1rem;">
                    <span>Role: <strong><?= sanitize($user['role']) ?></strong></span>
                    <span>Member since: <?= date('M d, Y', strtotime($user['created_at'])) ?></span>
                </div>

                <button type="submit" class="btn btn-primary">Save Changes</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
