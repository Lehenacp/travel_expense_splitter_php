<?php
$pageTitle = 'Sign Up';
require_once __DIR__ . '/includes/header.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$errors = [];
$name = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']  ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password']   ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';

    // Validation
    if ($name === '')    $errors[] = 'Name is required.';
    if ($email === '')   $errors[] = 'Email is required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    // Check duplicate email
    if (empty($errors) && getUserByEmail($email)) {
        $errors[] = 'An account with this email already exists.';
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = getDB()->prepare(
            'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, "user")'
        );
        $stmt->execute([$name, $email, $hash]);

        $userId = (int)getDB()->lastInsertId();
        createNotification($userId, 'Welcome to Travel Expense Splitter!');

        // Auto-login
        $user = getUserById($userId);
        loginUser($user);
        redirectWithMessage('/dashboard.php', 'Account created successfully! Welcome aboard.');
    }
}
?>

<div class="container container-sm">
    <div class="auth-card">
        <h1 class="auth-title">Create Your Account</h1>
        <p class="text-muted text-center">Join TripSplit and start splitting expenses with friends.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= sanitize($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_URL ?>/signup.php" novalidate>
            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" value="<?= sanitize($name) ?>"
                       class="form-control" required placeholder="John Doe">
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?= sanitize($email) ?>"
                       class="form-control" required placeholder="john@example.com">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       class="form-control" required placeholder="At least 6 characters">
            </div>
            <div class="form-group">
                <label for="password_confirm">Confirm Password</label>
                <input type="password" id="password_confirm" name="password_confirm"
                       class="form-control" required placeholder="Repeat your password">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Create Account</button>
        </form>

        <p class="auth-footer">
            Already have an account? <a href="<?= BASE_URL ?>/login.php">Log in</a>
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
