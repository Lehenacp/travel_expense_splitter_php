<?php
$pageTitle = 'Add Expense';
require_once __DIR__ . '/includes/header.php';
requireLogin();

$groupId = (int)($_GET['group_id'] ?? $_POST['group_id'] ?? 0);
$group   = getGroupById($groupId);

if (!$group || !isGroupMember($groupId, currentUserId())) {
    redirectWithMessage('/groups.php', 'Access denied.', 'error');
}

$members    = getGroupMembers($groupId);
$categories = getAllCategories();
$errors     = [];
$title = '';
$amount = '';
$categoryId = '';
$splitType = 'equal';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title      = trim($_POST['title']   ?? '');
    $amount     = $_POST['amount']       ?? '';
    $categoryId = $_POST['category_id']  ?? '';
    $splitType  = $_POST['split_type']   ?? 'equal';

    if ($title === '')   $errors[] = 'Title is required.';
    if (!is_numeric($amount) || (float)$amount <= 0) $errors[] = 'Enter a valid amount.';

    if (empty($errors)) {
        $db = getDB();
        $stmt = $db->prepare(
            'INSERT INTO expenses (group_id, user_id, title, amount, category_id, status)
             VALUES (?, ?, ?, ?, ?, "pending")'
        );
        $catVal = $categoryId !== '' ? (int)$categoryId : null;
        $stmt->execute([$groupId, currentUserId(), $title, (float)$amount, $catVal]);
        $expenseId = (int)$db->lastInsertId();

        // Create split rules
        if ($splitType === 'equal') {
            $share = round((float)$amount / count($members), 2);
            $insertSplit = $db->prepare('INSERT INTO split_rules (expense_id, member_id, share_amount) VALUES (?, ?, ?)');
            foreach ($members as $m) {
                $insertSplit->execute([$expenseId, $m['id'], $share]);
            }
        } else {
            // Custom split
            $insertSplit = $db->prepare('INSERT INTO split_rules (expense_id, member_id, share_amount) VALUES (?, ?, ?)');
            foreach ($members as $m) {
                $customAmount = (float)($_POST['split_' . $m['id']] ?? 0);
                $insertSplit->execute([$expenseId, $m['id'], $customAmount]);
            }
        }

        // Notify other members
        foreach ($members as $m) {
            if ((int)$m['id'] !== currentUserId()) {
                createNotification(
                    (int)$m['id'],
                    currentUserName() . ' added expense "' . $title . '" (' . number_format((float)$amount, 2) . ') in "' . $group['name'] . '".'
                );
            }
        }

        redirectWithMessage('/group_detail.php?id=' . $groupId, 'Expense added successfully.');
    }
}
?>

<div class="container container-sm">
    <h1 class="page-title">Add Expense to <?= sanitize($group['name']) ?></h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST" id="expenseForm">
                <input type="hidden" name="group_id" value="<?= $groupId ?>">

                <div class="form-group">
                    <label for="title">Expense Title</label>
                    <input type="text" id="title" name="title" value="<?= sanitize($title) ?>"
                           class="form-control" required placeholder="e.g. Hotel booking">
                </div>

                <div class="form-row">
                    <div class="form-group" style="flex:1">
                        <label for="amount">Amount</label>
                        <input type="number" id="amount" name="amount" value="<?= sanitize($amount) ?>"
                               class="form-control" required step="0.01" min="0.01" placeholder="0.00">
                    </div>
                    <div class="form-group" style="flex:1">
                        <label for="category_id">Category</label>
                        <select id="category_id" name="category_id" class="form-control">
                            <option value="">— Select —</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= (string)$cat['id'] === $categoryId ? 'selected' : '' ?>>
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
                            <input type="radio" name="split_type" value="equal"
                                   <?= $splitType === 'equal' ? 'checked' : '' ?> onchange="toggleCustomSplit()">
                            Equal Split
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="split_type" value="custom"
                                   <?= $splitType === 'custom' ? 'checked' : '' ?> onchange="toggleCustomSplit()">
                            Custom Split
                        </label>
                    </div>
                </div>

                <div id="customSplitSection" class="<?= $splitType === 'custom' ? '' : 'hidden' ?>">
                    <label>Custom Amounts per Member</label>
                    <?php foreach ($members as $m): ?>
                        <div class="form-group form-row" style="align-items: center;">
                            <span style="min-width: 120px;"><?= sanitize($m['name']) ?></span>
                            <input type="number" name="split_<?= $m['id'] ?>" step="0.01" min="0"
                                   class="form-control" placeholder="0.00"
                                   value="<?= sanitize($_POST['split_' . $m['id']] ?? '') ?>">
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="form-actions">
                    <a href="<?= BASE_URL ?>/group_detail.php?id=<?= $groupId ?>" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">Add Expense</button>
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
