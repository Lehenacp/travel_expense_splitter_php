<?php
$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';
?>

<!-- ─── Hero Section ─── -->
<section class="hero">
    <div class="container hero-inner">
        <h1 class="hero-title">Split Travel Expenses<br>Without the Headache</h1>
        <p class="hero-subtitle">
            Track shared costs, calculate balances automatically,
            and settle up with friends after every trip.
        </p>
        <div class="hero-actions">
            <?php if (isLoggedIn()): ?>
                <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-primary btn-lg">Go to Dashboard</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/signup.php" class="btn btn-primary btn-lg">Get Started Free</a>
                <a href="<?= BASE_URL ?>/login.php"  class="btn btn-outline btn-lg">Log In</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ─── Features ─── -->
<section class="section">
    <div class="container">
        <h2 class="section-title">How It Works</h2>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                <h3>Create a Group</h3>
                <p>Invite your travel companions and start tracking expenses together in one place.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                </div>
                <h3>Log Expenses</h3>
                <p>Add expenses as they happen. Categorize them and split equally or with custom amounts.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                </div>
                <h3>Auto Balances</h3>
                <p>The system calculates who owes whom automatically. No more spreadsheet gymnastics.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                </div>
                <h3>Settle Up</h3>
                <p>Get optimized settlement suggestions to minimize the number of transactions needed.</p>
            </div>
        </div>
    </div>
</section>

<!-- ─── Public Groups Preview ─── -->
<section class="section section-alt">
    <div class="container">
        <h2 class="section-title">Recent Public Groups</h2>
        <?php
        $publicGroups = getDB()->query(
            'SELECT g.*, u.name AS owner_name, COUNT(gm.id) AS member_count
             FROM `groups` g
             JOIN users u ON u.id = g.owner_id
             JOIN group_members gm ON gm.group_id = g.id
             GROUP BY g.id
             ORDER BY g.created_at DESC
             LIMIT 6'
        )->fetchAll();
        ?>
        <?php if (empty($publicGroups)): ?>
            <p class="text-muted text-center">No groups yet. Be the first to create one!</p>
        <?php else: ?>
            <div class="card-grid">
                <?php foreach ($publicGroups as $g): ?>
                    <div class="card">
                        <div class="card-body">
                            <h3 class="card-title"><?= sanitize($g['name']) ?></h3>
                            <p class="card-text text-muted"><?= sanitize($g['description'] ?? 'No description') ?></p>
                            <div class="card-meta">
                                <span>By <?= sanitize($g['owner_name']) ?></span>
                                <span><?= (int)$g['member_count'] ?> members</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
