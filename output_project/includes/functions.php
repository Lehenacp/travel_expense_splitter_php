<?php
/**
 * Shared utility functions used across the application.
 */

require_once __DIR__ . '/../config/database.php';

/* ───────────────── Sanitisation / Validation ───────────────── */

function sanitize(string $value): string
{
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function redirectWithMessage(string $url, string $message, string $type = 'success'): void
{
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type']    = $type;   // success | error | info
    // Prepend BASE_URL for root-relative paths so the app works in subdirectories.
    if (str_starts_with($url, '/')) {
        $url = BASE_URL . $url;
    }
    header('Location: ' . $url);
    exit;
}

function getFlashMessage(): ?array
{
    if (isset($_SESSION['flash_message'])) {
        $msg = [
            'message' => $_SESSION['flash_message'],
            'type'    => $_SESSION['flash_type'] ?? 'info',
        ];
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);
        return $msg;
    }
    return null;
}

/* ───────────────── User helpers ───────────────── */

function getUserById(int $id): ?array
{
    $stmt = getDB()->prepare('SELECT id, name, email, role, created_at FROM users WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getUserByEmail(string $email): ?array
{
    $stmt = getDB()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    return $stmt->fetch() ?: null;
}

/* ───────────────── Group helpers ───────────────── */

function getGroupById(int $id): ?array
{
    $stmt = getDB()->prepare('SELECT * FROM `groups` WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getGroupMembers(int $groupId): array
{
    $stmt = getDB()->prepare(
        'SELECT u.id, u.name, u.email, gm.role
         FROM group_members gm
         JOIN users u ON u.id = gm.user_id
         WHERE gm.group_id = ?
         ORDER BY gm.role DESC, u.name'
    );
    $stmt->execute([$groupId]);
    return $stmt->fetchAll();
}

function isGroupMember(int $groupId, int $userId): bool
{
    $stmt = getDB()->prepare('SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?');
    $stmt->execute([$groupId, $userId]);
    return (bool)$stmt->fetch();
}

function isGroupOwner(int $groupId, int $userId): bool
{
    $stmt = getDB()->prepare('SELECT 1 FROM `groups` WHERE id = ? AND owner_id = ?');
    $stmt->execute([$groupId, $userId]);
    return (bool)$stmt->fetch();
}

function getUserGroups(int $userId): array
{
    $stmt = getDB()->prepare(
        'SELECT g.*, gm.role AS member_role
         FROM `groups` g
         JOIN group_members gm ON gm.group_id = g.id
         WHERE gm.user_id = ?
         ORDER BY g.created_at DESC'
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/* ───────────────── Expense helpers ───────────────── */

function getGroupExpenses(int $groupId): array
{
    $stmt = getDB()->prepare(
        'SELECT e.*, u.name AS paid_by, c.name AS category_name
         FROM expenses e
         JOIN users u ON u.id = e.user_id
         LEFT JOIN categories c ON c.id = e.category_id
         WHERE e.group_id = ?
         ORDER BY e.created_at DESC'
    );
    $stmt->execute([$groupId]);
    return $stmt->fetchAll();
}

function getExpenseById(int $id): ?array
{
    $stmt = getDB()->prepare(
        'SELECT e.*, u.name AS paid_by, c.name AS category_name
         FROM expenses e
         JOIN users u ON u.id = e.user_id
         LEFT JOIN categories c ON c.id = e.category_id
         WHERE e.id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getSplitRules(int $expenseId): array
{
    $stmt = getDB()->prepare(
        'SELECT sr.*, u.name AS member_name
         FROM split_rules sr
         JOIN users u ON u.id = sr.member_id
         WHERE sr.expense_id = ?'
    );
    $stmt->execute([$expenseId]);
    return $stmt->fetchAll();
}

/* ───────────────── Balance helpers ───────────────── */

function recalculateBalances(int $groupId): void
{
    $db = getDB();

    // Get all members
    $members = getGroupMembers($groupId);
    $balanceMap = [];
    foreach ($members as $m) {
        $balanceMap[$m['id']] = 0.0;
    }

    // Get all approved expenses with their splits
    $expenses = $db->prepare(
        'SELECT e.id, e.user_id, e.amount
         FROM expenses e
         WHERE e.group_id = ? AND e.status = "approved"'
    );
    $expenses->execute([$groupId]);

    foreach ($expenses->fetchAll() as $exp) {
        $payerId = (int)$exp['user_id'];

        // The payer is credited
        if (isset($balanceMap[$payerId])) {
            $balanceMap[$payerId] += (float)$exp['amount'];
        }

        // Each member who owes a share is debited
        $splits = getSplitRules((int)$exp['id']);
        foreach ($splits as $sp) {
            $mid = (int)$sp['member_id'];
            if (isset($balanceMap[$mid])) {
                $balanceMap[$mid] -= (float)$sp['share_amount'];
            }
        }
    }

    // Subtract completed settlements
    $sStmt = $db->prepare(
        'SELECT from_user, to_user, amount FROM settlements
         WHERE group_id = ? AND status = "completed"'
    );
    $sStmt->execute([$groupId]);
    foreach ($sStmt->fetchAll() as $s) {
        $from = (int)$s['from_user'];
        $to   = (int)$s['to_user'];
        $amt  = (float)$s['amount'];
        if (isset($balanceMap[$from])) $balanceMap[$from] += $amt;
        if (isset($balanceMap[$to]))   $balanceMap[$to]   -= $amt;
    }

    // Upsert balances
    $upsert = $db->prepare(
        'INSERT INTO balances (group_id, user_id, balance)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE balance = VALUES(balance)'
    );
    foreach ($balanceMap as $uid => $bal) {
        $upsert->execute([$groupId, $uid, round($bal, 2)]);
    }
}

function getGroupBalances(int $groupId): array
{
    $stmt = getDB()->prepare(
        'SELECT b.*, u.name
         FROM balances b
         JOIN users u ON u.id = b.user_id
         WHERE b.group_id = ?
         ORDER BY b.balance DESC'
    );
    $stmt->execute([$groupId]);
    return $stmt->fetchAll();
}

/**
 * Suggest minimal settlements for a group.
 * Returns array of ['from' => ..., 'to' => ..., 'amount' => ...].
 */
function suggestSettlements(int $groupId): array
{
    $balances = getGroupBalances($groupId);
    $debtors  = [];
    $creditors = [];

    foreach ($balances as $b) {
        $bal = (float)$b['balance'];
        if ($bal < -0.01) {
            $debtors[] = ['id' => $b['user_id'], 'name' => $b['name'], 'amount' => abs($bal)];
        } elseif ($bal > 0.01) {
            $creditors[] = ['id' => $b['user_id'], 'name' => $b['name'], 'amount' => $bal];
        }
    }

    // Sort descending by amount
    usort($debtors,   fn($a, $b) => $b['amount'] <=> $a['amount']);
    usort($creditors, fn($a, $b) => $b['amount'] <=> $a['amount']);

    $suggestions = [];
    $i = 0;
    $j = 0;

    while ($i < count($debtors) && $j < count($creditors)) {
        $pay = min($debtors[$i]['amount'], $creditors[$j]['amount']);
        if ($pay > 0.01) {
            $suggestions[] = [
                'from_id'   => $debtors[$i]['id'],
                'from_name' => $debtors[$i]['name'],
                'to_id'     => $creditors[$j]['id'],
                'to_name'   => $creditors[$j]['name'],
                'amount'    => round($pay, 2),
            ];
        }
        $debtors[$i]['amount']   -= $pay;
        $creditors[$j]['amount'] -= $pay;

        if ($debtors[$i]['amount']   < 0.01) $i++;
        if ($creditors[$j]['amount'] < 0.01) $j++;
    }

    return $suggestions;
}

/* ───────────────── Settlement helpers ───────────────── */

function getGroupSettlements(int $groupId): array
{
    $stmt = getDB()->prepare(
        'SELECT s.*, fu.name AS from_name, tu.name AS to_name
         FROM settlements s
         JOIN users fu ON fu.id = s.from_user
         JOIN users tu ON tu.id = s.to_user
         WHERE s.group_id = ?
         ORDER BY s.created_at DESC'
    );
    $stmt->execute([$groupId]);
    return $stmt->fetchAll();
}

/* ───────────────── Notification helpers ───────────────── */

function createNotification(int $userId, string $message): void
{
    $stmt = getDB()->prepare('INSERT INTO notifications (user_id, message) VALUES (?, ?)');
    $stmt->execute([$userId, $message]);
}

function getUserNotifications(int $userId, int $limit = 20): array
{
    $stmt = getDB()->prepare(
        'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?'
    );
    $stmt->execute([$userId, $limit]);
    return $stmt->fetchAll();
}

function getUnreadNotificationCount(int $userId): int
{
    $stmt = getDB()->prepare(
        'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0'
    );
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function markNotificationsRead(int $userId): void
{
    $stmt = getDB()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
    $stmt->execute([$userId]);
}

/* ───────────────── Comment helpers ───────────────── */

function getExpenseComments(int $expenseId): array
{
    $stmt = getDB()->prepare(
        'SELECT c.*, u.name AS author_name
         FROM comments c
         JOIN users u ON u.id = c.user_id
         WHERE c.expense_id = ?
         ORDER BY c.created_at ASC'
    );
    $stmt->execute([$expenseId]);
    return $stmt->fetchAll();
}

/* ───────────────── Category helpers ───────────────── */

function getAllCategories(): array
{
    return getDB()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
}

/* ───────────────── Search helpers ───────────────── */

function searchGroups(string $term): array
{
    $stmt = getDB()->prepare(
        'SELECT g.*, u.name AS owner_name
         FROM `groups` g
         JOIN users u ON u.id = g.owner_id
         WHERE g.name LIKE ? OR g.description LIKE ?
         ORDER BY g.created_at DESC LIMIT 50'
    );
    $like = '%' . $term . '%';
    $stmt->execute([$like, $like]);
    return $stmt->fetchAll();
}

function searchExpenses(string $term, ?int $userId = null): array
{
    $sql = 'SELECT e.*, u.name AS paid_by, g.name AS group_name
            FROM expenses e
            JOIN users u ON u.id = e.user_id
            JOIN `groups` g ON g.id = e.group_id
            WHERE (e.title LIKE ?)';
    $params = ['%' . $term . '%'];

    if ($userId !== null) {
        $sql .= ' AND e.group_id IN (SELECT group_id FROM group_members WHERE user_id = ?)';
        $params[] = $userId;
    }

    $sql .= ' ORDER BY e.created_at DESC LIMIT 50';
    $stmt = getDB()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
