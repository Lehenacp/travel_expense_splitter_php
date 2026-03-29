<?php
$pageTitle = 'Log In';
require_once __DIR__ . '/includes/header.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password']   ?? '';

    if ($email === '')    $errors[] = 'Email is required.';
    if ($password === '') $errors[] = 'Password is required.';

    if (empty($errors)) {
        $user = getUserByEmail($email);
        if ($user && password_verify($password, $user['password_hash'])) {
            loginUser($user);
            redirectWithMessage('/dashboard.php', 'Welcome back, ' . $user['name'] . '!');
        } else {
            $errors[] = 'Invalid email or password.';
        }
    }
}
?>

<div class="container container-sm">
    <div class="auth-card">
        <h1 class="auth-title">Welcome Back</h1>
        <p class="text-muted text-center">Log in to manage your trips and expenses.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= sanitize($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_URL ?>/login.php" novalidate>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?= sanitize($email) ?>"
                       class="form-control" required placeholder="john@example.com">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       class="form-control" required placeholder="Your password">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Log In</button>
        </form>

        <p class="auth-footer">
            Don't have an account? <a href="<?= BASE_URL ?>/signup.php">Sign up</a>
        </p>

        <div class="auth-demo">
            <p class="text-muted text-center"><strong>Demo Accounts</strong></p>
            <p class="text-muted text-center text-sm">
                Admin: admin@demo.com &middot; User: alice@demo.com<br>
                Password for all: <code>password</code>
            </p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
