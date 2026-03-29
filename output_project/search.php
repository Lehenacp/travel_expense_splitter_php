<?php
$pageTitle = 'Search';
require_once __DIR__ . '/includes/header.php';

$query       = trim($_GET['q']    ?? '');
$searchType  = in_array($_GET['type'] ?? '', ['groups', 'expenses']) ? $_GET['type'] : 'groups';
$hasSearched = !empty($query);

$groupResults   = [];
$expenseResults = [];

if ($hasSearched) {
    if ($searchType === 'groups') {
        $groupResults = searchGroups($query);
    } else {
        $expenseResults = searchExpenses($query, isLoggedIn() ? currentUserId() : null);
    }
}
?>

<div class="container">
    <div class="page-header">
        <h1 class="page-title">Search</h1>
    </div>

    <!-- ─── Search Form ─── -->
    <form method="GET" action="<?= BASE_URL ?>/search.php" class="search-form card">
        <div class="card-body">
            <div class="form-row">
                <div class="form-group form-group-grow">
                    <input type="text"
                           name="q"
                           class="form-control form-control-lg"
                           placeholder="Search groups or expenses..."
                           value="<?= sanitize($query) ?>"
                           required>
                </div>
                <div class="form-group">
                    <select name="type" class="form-control form-control-lg">
                        <option value="groups"   <?= $searchType === 'groups'   ? 'selected' : '' ?>>Groups</option>
                        <option value="expenses" <?= $searchType === 'expenses' ? 'selected' : '' ?>>Expenses</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-lg">Search</button>
            </div>
        </div>
    </form>

    <!-- ─── Results ─── -->
    <?php if ($hasSearched): ?>
        <div class="search-results">
            <?php if ($searchType === 'groups'): ?>
                <h2 class="section-subtitle"><?= count($groupResults) ?> group(s) found</h2>
                <?php if (empty($groupResults)): ?>
                    <div class="empty-state">
                        <p>No groups match your search.</p>
                    </div>
                <?php else: ?>
                    <div class="card-grid">
                        <?php foreach ($groupResults as $g): ?>
                            <div class="card">
                                <div class="card-body">
                                    <h3 class="card-title">
                                        <?php if (isLoggedIn()): ?>
                                            <a href="<?= BASE_URL ?>/group_detail.php?id=<?= $g['id'] ?>"><?= sanitize($g['name']) ?></a>
                                        <?php else: ?>
                                            <?= sanitize($g['name']) ?>
                                        <?php endif; ?>
                                    </h3>
                                    <p class="card-text text-muted"><?= sanitize($g['description'] ?? 'No description') ?></p>
                                    <div class="card-meta">
                                        <span>By <?= sanitize($g['owner_name']) ?></span>
                                        <span><?= date('M j, Y', strtotime($g['created_at'])) ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <h2 class="section-subtitle"><?= count($expenseResults) ?> expense(s) found</h2>
                <?php if (empty($expenseResults)): ?>
                    <div class="empty-state">
                        <p>No expenses match your search.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Group</th>
                                    <th>Paid By</th>
                                    <th class="text-right">Amount</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($expenseResults as $e): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= BASE_URL ?>/expense_detail.php?id=<?= $e['id'] ?>">
                                                <?= sanitize($e['title']) ?>
                                            </a>
                                        </td>
                                        <td><?= sanitize($e['group_name']) ?></td>
                                        <td><?= sanitize($e['paid_by']) ?></td>
                                        <td class="text-right font-mono"><?= number_format((float)$e['amount'], 2) ?></td>
                                        <td class="text-muted"><?= date('M j, Y', strtotime($e['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
