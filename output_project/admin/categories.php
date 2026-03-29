<?php
$pageTitle = 'Manage Categories';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$db = getDB();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        if (!empty($name)) {
            $stmt = $db->prepare('INSERT IGNORE INTO categories (name) VALUES (?)');
            $stmt->execute([$name]);
            redirectWithMessage('/admin/categories.php', 'Category added.');
        } else {
            redirectWithMessage('/admin/categories.php', 'Category name is required.', 'error');
        }
    }

    if ($action === 'edit') {
        $catId = (int)($_POST['cat_id'] ?? 0);
        $name  = trim($_POST['name'] ?? '');
        if ($catId > 0 && !empty($name)) {
            $stmt = $db->prepare('UPDATE categories SET name = ? WHERE id = ?');
            $stmt->execute([$name, $catId]);
            redirectWithMessage('/admin/categories.php', 'Category updated.');
        }
    }

    if ($action === 'delete') {
        $catId = (int)($_POST['cat_id'] ?? 0);
        if ($catId > 0) {
            $stmt = $db->prepare('DELETE FROM categories WHERE id = ?');
            $stmt->execute([$catId]);
            redirectWithMessage('/admin/categories.php', 'Category deleted.');
        }
    }
}

$categories = getAllCategories();

// Count usage per category
$usageCounts = [];
$countStmt = $db->query('SELECT category_id, COUNT(*) AS cnt FROM expenses WHERE category_id IS NOT NULL GROUP BY category_id');
foreach ($countStmt->fetchAll() as $row) {
    $usageCounts[(int)$row['category_id']] = (int)$row['cnt'];
}
?>

<div class="container">
    <div class="page-header">
        <h1 class="page-title">Manage Categories</h1>
        <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-outline">Back to Admin</a>
    </div>

    <!-- ─── Add Category ─── -->
    <div class="card" style="margin-bottom: 1.5rem;">
        <div class="card-body">
            <h3 class="card-title">Add Category</h3>
            <form method="POST" class="form-row">
                <input type="hidden" name="action" value="add">
                <div class="form-group form-group-grow">
                    <input type="text" name="name" class="form-control" placeholder="Category name" required>
                </div>
                <button type="submit" class="btn btn-primary">Add</button>
            </form>
        </div>
    </div>

    <!-- ─── Categories List ─── -->
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Used In</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td class="text-muted"><?= $cat['id'] ?></td>
                        <td>
                            <form method="POST" class="inline-form">
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="cat_id" value="<?= $cat['id'] ?>">
                                <input type="text" name="name" class="form-control form-control-sm form-inline-edit"
                                       value="<?= sanitize($cat['name']) ?>">
                                <button type="submit" class="btn btn-outline btn-sm">Save</button>
                            </form>
                        </td>
                        <td class="text-muted"><?= $usageCounts[$cat['id']] ?? 0 ?> expense(s)</td>
                        <td class="text-right">
                            <form method="POST" class="inline-form" onsubmit="return confirm('Delete this category?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="cat_id" value="<?= $cat['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
