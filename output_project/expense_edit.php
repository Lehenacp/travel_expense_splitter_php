<?php
$pageTitle = 'Edit Expense';
require_once __DIR__ . '/includes/header.php';
requireLogin();

$expenseId = (int)($_GET['id'] ?? 0);
$expense   = getExpenseById($expenseId);

if (!$expense) {
    redirectWithMessage('/dashboard.php', 'Expense not found.', 'error');
}

$groupId = (int)$expense['group_id'];
$isOwner = isGroupOwner($groupId, currentUserId());

// Only the expense creator or group owner can edit
if ((int)$expense['user_id'] !== currentUserId() && !$isOwner) {
    redirectWithMessage('/group_detail.php?id=' . $groupId, 'You cannot edit this expense.', 'error');
}

$categories = getAllCategories();
$members    = getGroupMembers($groupId);
$splits     = getSplitRules($expenseId);
$errors     = [];

// Map existing splits
$splitMap = [];
foreach ($splits as $sp) {
    $splitMap[$sp['member_id']] = $sp['share_amount'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title      = trim($_POST['title']  ?? '');
    $amount     = $_POST['amount']      ?? '';
    $categoryId = $_POST['category_id'] ?? '';
    $splitType  = $_POST['split_type']  ?? 'equal';

    if ($title === '')   $errors[] = 'Title is required.';
    if (!is_numeric($amount) || (float)$amount <= 0) $errors[] = 'Enter a valid amount.';

    if (empty($errors)) {
        $db = getDB();
        $catVal = $categoryId !== '' ? (int)$categoryId : null;
        $stmt = $db->prepare('UPDATE expenses SET title = ?, amount = ?, category_id = ? WHERE id = ?');
        $stmt->execute([$title, (float)$amount, $catVal, $expenseId]);

        // Recreate splits
        $db->prepare('DELETE FROM split_rules WHERE expense_id = ?')->execute([$expenseId]);

        if ($splitType === 'equal') {
            $share = round((float)$amount / count($members), 2);
            $ins = $db->prepare('INSERT INTO split_rules (expense_id, member_id, share_amount) VALUES (?, ?, ?)');
            foreach ($members as $m) {
                $ins->execute([$expenseId, $m['id'], $share]);
            }
        } else {
            $ins = $db->prepare('INSERT INTO split_rules (expense_id, member_id, share_amount) VALUES (?, ?, ?)');
            foreach ($members as $m) {
                $customAmount = (float)($_POST['split_' . $m['id']] ?? 0);
                $ins->execute([$expenseId, $m['id'], $customAmount]);
            }
        }

        redirectWithMessage('/expense_detail.php?id=' . $expenseId, 'Expense updated.');
    }
} else {
    $title      = $expense['title'];
    $amount     = $expense['amount'];
    $categoryId = $expense['category_id'];
}
?>

<div class="container container-sm">
    <h1 class="page-title">Edit Expense</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="form-group">
                    <label for="title">Title</label>
                    <input type="text" id="title" name="title" value="<?= sanitize($title) ?>"
                           class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group" style="flex:1">
                        <label for="amount">Amount</label>
                        <input type="number" id="amount" name="amount" value="<?= sanitize($amount) ?>"
                               class="form-control" required step="0.01" min="0.01">
                    </div>
                    <div class="form-group" style="flex:1">
                        <label for="category_id">Category</label>
                        <select id="category_id" name="category_id" class="form-control">
                            <option value="">— Select —</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= (int)$cat['id'] === (int)$categoryId ? 'selected' : '' ?>>
                                    <?= sanitize($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Split Type</label>
                    <div class="radio-group">
                        <label class="radio-label">
                            <input type="radio" name="split_type" value="equal" checked onchange="toggleCustomSplit()">
                            Equal Split
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="split_type" value="custom" onchange="toggleCustomSplit()">
                            Custom Split
                        </label>
                    </div>
                </div>

                <div id="customSplitSection" class="hidden">
                    <label>Custom Amounts per Member</label>
                    <?php foreach ($members as $m): ?>
                        <div class="form-group form-row" style="align-items: center;">
                            <span style="min-width: 120px;"><?= sanitize($m['name']) ?></span>
                            <input type="number" name="split_<?= $m['id'] ?>" step="0.01" min="0"
                                   class="form-control" placeholder="0.00"
                                   value="<?= isset($splitMap[$m['id']]) ? number_format((float)$splitMap[$m['id']], 2, '.', '') : '' ?>">
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="form-actions">
                    <a href="<?= BASE_URL ?>/expense_detail.php?id=<?= $expenseId ?>" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleCustomSplit() {
    var section = document.getElementById('customSplitSection');
    var isCustom = document.querySelector('input[name="split_type"][value="custom"]').checked;
    section.classList.toggle('hidden', !isCustom);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
