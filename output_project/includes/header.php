<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$flash = getFlashMessage();
$notifCount = isLoggedIn() ? getUnreadNotificationCount(currentUserId()) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' — ' : '' ?>Travel Expense Splitter</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<!-- ─── Navbar ─── -->
<nav class="navbar">
    <div class="container navbar-inner">
        <a href="<?= BASE_URL ?>" class="navbar-brand">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/>
                <path d="M2 12h20"/>
                <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
            </svg>
            <span>TripSplit</span>
        </a>

        <div class="navbar-links">
            <?php if (isLoggedIn()): ?>
                <a href="<?= BASE_URL ?>/dashboard.php">Dashboard</a>
                <a href="<?= BASE_URL ?>/groups.php">Groups</a>
                <a href="<?= BASE_URL ?>/search.php">Search</a>

                <!-- ✅ NOTIFICATIONS CORRIGÉES -->
                <a href="<?= BASE_URL ?>/notifications.php" class="nav-notif">
                    <span class="<?= $notifCount > 0 ? 'notification-alert' : '' ?>">
                        Notifications
                    </span>
                    <?php if ($notifCount > 0): ?>
                        <span class="badge"><?= $notifCount ?></span>
                    <?php endif; ?>
                </a>

                <?php if (currentUserRole() === 'admin'): ?>
                    <a href="<?= BASE_URL ?>/admin/index.php">Admin</a>
                <?php endif; ?>

                <div class="nav-user-menu">
                    <button class="nav-user-btn" id="userMenuBtn">
                        <span class="avatar-sm"><?= strtoupper(substr(currentUserName(), 0, 1)) ?></span>
                        <?= sanitize(currentUserName()) ?>
                    </button>
                    <div class="dropdown-menu" id="userDropdown">
                        <a href="<?= BASE_URL ?>/profile.php">Profile</a>
                        <a href="<?= BASE_URL ?>/logout.php">Log Out</a>
                    </div>
                </div>

            <?php else: ?>
                <a href="<?= BASE_URL ?>/search.php">Search</a>
                <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline btn-sm">Log In</a>
                <a href="<?= BASE_URL ?>/signup.php" class="btn btn-primary btn-sm">Sign Up</a>
            <?php endif; ?>
        </div>

        <button class="navbar-toggle" id="navToggle" aria-label="Toggle navigation">
            <span></span><span></span><span></span>
        </button>
    </div>
</nav>

<!-- ─── Flash messages ─── -->
<?php if ($flash): ?>
<div class="container">
    <div class="alert alert-<?= sanitize($flash['type']) ?>">
        <?= sanitize($flash['message']) ?>
        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
</div>
<?php endif; ?>

<!-- ─── Main Content ─── -->
<main class="main-content">