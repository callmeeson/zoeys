<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/middleware/auth.php';

if ($_SESSION['role'] !== 'super_admin') {
    http_response_code(403);
    exit('Super Admins only');
}

$pdo = require __DIR__ . '/../../src/config/database.php';

// Pagination
$page  = max(1, (int)($_GET['page'] ?? 1));
$limit = 50;
$offset = ($page - 1) * $limit;

// Filters
$filterUser   = $_GET['user_id'] ?? '';
$filterAction = $_GET['action'] ?? '';
$filterDate   = $_GET['date'] ?? '';

// Build Query
$where = [];
$params = [];

if ($filterUser) {
    // Handle '0' for system/unknown if needed, but usually users exist
    $where[] = "a.user_id = :uid";
    $params[':uid'] = $filterUser;
}
if ($filterAction) {
    $where[] = "a.action = :action";
    $params[':action'] = $filterAction;
}
if ($filterDate) {
    $where[] = "DATE(a.created_at) = :date";
    $params[':date'] = $filterDate;
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Count total
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM audit_logs a $whereClause");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $limit);

// Fetch logs
$sql = "
    SELECT a.*, u.username, u.role
    FROM audit_logs a
    LEFT JOIN users u ON u.user_id = a.user_id
    $whereClause
    ORDER BY a.created_at DESC
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll();

// Fetch filter options
$allUsers = $pdo->query("SELECT user_id, username FROM users ORDER BY username")->fetchAll();
$allActions = $pdo->query("SELECT DISTINCT action FROM audit_logs ORDER BY action")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>System Audit Logs</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="<?= base_url('public/assets/js/tailwind.js') ?>"></script>
</head>
<body class="min-h-screen bg-[#0f3d1e] text-white">

<header class="px-6 py-4 border-b border-white/10 flex justify-between items-center">
    <h1 class="text-2xl font-bold">System Audit Logs</h1>
    <a href="<?= base_url('public/admin/dashboard.php') ?>" class="text-sm text-green-300 hover:underline">
        ← Back to Dashboard
    </a>
</header>

<main class="p-6 max-w-7xl mx-auto space-y-6">

    <!-- INFO BANNER -->
    <div class="bg-blue-900/30 border border-blue-500/30 p-4 rounded-xl flex items-start gap-3">
        <span class="text-2xl">🛡️</span>
        <div>
            <h3 class="font-bold text-blue-300">Security Audit Trail</h3>
            <p class="text-sm text-blue-200/70">Recording sensitive actions performed by staff and admins.</p>
        </div>
    </div>

    <!-- FILTERS -->
    <form class="bg-white/5 border border-white/10 p-4 rounded-xl flex flex-wrap gap-4 items-end" method="GET">
        
        <!-- User -->
        <div>
            <label class="block text-xs text-white/50 mb-1">User</label>
            <select name="user_id" class="bg-black/20 border border-white/10 rounded px-3 py-2 text-sm focus:outline-none focus:border-green-500 text-white">
                <option value="">All Users</option>
                <?php foreach ($allUsers as $u): ?>
                    <option value="<?= $u['user_id'] ?>" <?= $filterUser == $u['user_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($u['username']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Action -->
        <div>
            <label class="block text-xs text-white/50 mb-1">Action</label>
            <select name="action" class="bg-black/20 border border-white/10 rounded px-3 py-2 text-sm focus:outline-none focus:border-green-500 text-white">
                <option value="">All Actions</option>
                <?php foreach ($allActions as $a): ?>
                    <option value="<?= $a['action'] ?>" <?= $filterAction === $a['action'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($a['action']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Date -->
        <div>
            <label class="block text-xs text-white/50 mb-1">Date</label>
            <input type="date" name="date" value="<?= $filterDate ?>" 
                   class="bg-black/20 border border-white/10 rounded px-3 py-2 text-sm focus:outline-none focus:border-green-500 text-white">
        </div>

        <button type="submit" class="bg-green-600 hover:bg-green-500 text-white px-4 py-2 rounded text-sm font-bold transition">
            Filter
        </button>
        
        <?php if($filterUser || $filterAction || $filterDate): ?>
            <a href="?" class="text-xs text-white/40 hover:text-white underline pb-2">Reset</a>
        <?php endif; ?>
        
        <a href="<?= base_url('public/api/admin/export-audit-logs.php?' . http_build_query(['user_id' => $filterUser, 'action' => $filterAction, 'date' => $filterDate])) ?>" 
           class="ml-auto px-4 py-2 bg-yellow-500 hover:bg-yellow-400 text-white rounded text-sm font-bold transition flex items-center gap-2">
            📊 Export CSV
        </a>
    </form>

    <!-- LOGS TABLE -->
    <div class="bg-white/5 border border-white/10 rounded-xl overflow-hidden">
        <table class="min-w-full text-sm text-left">
            <thead class="bg-black/30 text-green-300">
                <tr>
                    <th class="px-4 py-3">User</th>
                    <th class="px-4 py-3">Action</th>
                    <th class="px-4 py-3">Details</th>
                    <th class="px-4 py-3">Date & Time</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/10">
                <?php if (empty($logs)): ?>
                    <tr><td colspan="4" class="px-6 py-8 text-center text-white/50">No logs found.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                    <tr class="hover:bg-white/5">
                        <td class="px-4 py-3 font-semibold">
                            <?= htmlspecialchars($log['username'] ?? 'Unknown') ?>
                            <span class="text-xs opacity-50 block"><?= htmlspecialchars($log['role'] ?? '') ?></span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded bg-white/10 text-xs font-mono">
                                <?= htmlspecialchars($log['action']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 opacity-80 max-w-md truncate" title="<?= htmlspecialchars($log['details']) ?>">
                            <?= htmlspecialchars($log['details']) ?>
                        </td>
                        <td class="px-4 py-3 text-white/70 whitespace-nowrap font-mono text-xs">
                            <?= date('M d, Y h:i A', strtotime($log['created_at'])) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- PAGINATION -->
    <div class="flex justify-center gap-2">
        <?php 
        $queryParams = $_GET; // Copy current params (filters)
        ?>
        
        <?php if ($page > 1): ?>
            <?php $queryParams['page'] = $page - 1; ?>
            <a href="?<?= http_build_query($queryParams) ?>" class="px-4 py-2 bg-white/10 rounded hover:bg-white/20">Previous</a>
        <?php endif; ?>
        
        <span class="px-4 py-2 text-white/30 text-sm flex items-center">
            Page <?= $page ?> of <?= $totalPages ?>
        </span>

        <?php if ($page < $totalPages): ?>
            <?php $queryParams['page'] = $page + 1; ?>
            <a href="?<?= http_build_query($queryParams) ?>" class="px-4 py-2 bg-white/10 rounded hover:bg-white/20">Next</a>
        <?php endif; ?>
    </div>

</main>
</body>
</html>
