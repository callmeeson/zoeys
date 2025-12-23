<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/middleware/auth.php';

if ($_SESSION['role'] !== 'super_admin') {
    http_response_code(403);
    exit('Super Admins only');
}

$pdo = require __DIR__ . '/../../src/config/database.php';

// FILTERS
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate   = $_GET['end_date'] ?? date('Y-m-d');

// Fetch Voided Walk-ins
$walkinQuery = "
    SELECT ws.*, 
           COALESCE(ws.table_name_snapshot, t.name) as table_name, 
           u.username as voided_by_user
    FROM walkin_sessions ws
    LEFT JOIN tables t ON t.table_id = ws.table_id
    LEFT JOIN users u ON u.user_id = ws.voided_by
    WHERE ws.status = 'void' 
    AND date(ws.created_at) BETWEEN :start AND :end
    ORDER BY ws.created_at DESC
";
$stmt = $pdo->prepare($walkinQuery);
$stmt->execute(['start' => $startDate, 'end' => $endDate]);
$walkins = $stmt->fetchAll();

// Fetch Voided Reservations
$resQuery = "
    SELECT r.*, 
           COALESCE(r.table_name_snapshot, t.name) as table_name, 
           u.username as voided_by_user
    FROM reservations r
    LEFT JOIN tables t ON t.table_id = r.table_id
    LEFT JOIN users u ON u.user_id = r.voided_by
    WHERE r.status = 'void'
    AND date(r.created_at) BETWEEN :start AND :end
    ORDER BY r.created_at DESC
";
$stmt = $pdo->prepare($resQuery);
$stmt->execute(['start' => $startDate, 'end' => $endDate]);
$reservations = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Voided Transactions</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="<?= base_url('public/assets/js/tailwind.js') ?>"></script>
</head>
<body class="min-h-screen bg-[#0f3d1e] text-white">

<header class="px-6 py-4 border-b border-white/10 flex justify-between items-center">
    <h1 class="text-2xl font-bold flex items-center gap-2">🚫 Voided Reports</h1>
    <a href="<?= base_url('public/admin/dashboard.php') ?>" class="text-sm text-green-300 hover:underline">
        ← Back to Dashboard
    </a>
</header>

<main class="p-6 max-w-7xl mx-auto space-y-10">

    <!-- FILTER -->
    <form class="bg-white/5 border border-white/10 p-4 rounded-xl flex gap-4 items-end" method="GET">
        <div>
            <label class="block text-xs text-white/50 mb-1">Start Date</label>
            <input type="date" name="start_date" value="<?= $startDate ?>" 
                   class="bg-black/20 border border-white/10 rounded px-3 py-2 text-sm focus:outline-none focus:border-green-500">
        </div>
        <div>
            <label class="block text-xs text-white/50 mb-1">End Date</label>
            <input type="date" name="end_date" value="<?= $endDate ?>" 
                   class="bg-black/20 border border-white/10 rounded px-3 py-2 text-sm focus:outline-none focus:border-green-500">
        </div>
        <button type="submit" class="bg-green-600 hover:bg-green-500 text-white px-4 py-2 rounded text-sm font-bold transition">
            Apply Filters
        </button>
        <a href="?" class="text-xs text-white/40 hover:text-white underline pb-2">Reset</a>
        
        <a href="<?= base_url('public/api/admin/export-void-reports.php?start_date=' . $startDate . '&end_date=' . $endDate) ?>" 
           class="ml-auto px-4 py-2 bg-yellow-500 hover:bg-yellow-400 text-white rounded text-sm font-bold transition flex items-center gap-2">
            📊 Export CSV
        </a>
    </form>

    <!-- VOIDED WALK-INS -->
    <section>
        <h2 class="text-xl font-bold text-red-300 mb-4 flex items-center gap-2">
            🚶 Voided Walk-ins
            <span class="text-sm font-normal text-white/50 bg-white/10 px-2 py-0.5 rounded-full"><?= count($walkins) ?></span>
        </h2>
        
        <div class="bg-white/5 border border-white/10 rounded-xl overflow-hidden">
            <table class="min-w-full text-sm text-left">
                <thead class="bg-black/30 text-red-300">
                    <tr>
                        <th class="px-4 py-3">Session ID</th>
                        <th class="px-4 py-3">Table</th>
                        <th class="px-4 py-3">Voided By</th>
                        <th class="px-4 py-3">Voided Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/10">
                    <?php if (empty($walkins)): ?>
                        <tr><td colspan="4" class="px-6 py-8 text-center text-white/50">No voided walk-ins found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($walkins as $w): ?>
                        <tr class="hover:bg-white/5">
                            <td class="px-4 py-3 font-mono">W-<?= $w['session_id'] ?></td>
                            <td class="px-4 py-3"><?= htmlspecialchars($w['table_name'] ?? 'Unknown') ?></td>
                            <td class="px-4 py-3 font-semibold text-yellow-200/80"><?= htmlspecialchars($w['voided_by_user'] ?? 'Unknown/System') ?></td>
                            <td class="px-4 py-3 opacity-70"><?= date('M d, Y h:i A', strtotime($w['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- VOIDED RESERVATIONS -->
    <section>
        <h2 class="text-xl font-bold text-red-300 mb-4 flex items-center gap-2">
            📅 Voided Reservations
            <span class="text-sm font-normal text-white/50 bg-white/10 px-2 py-0.5 rounded-full"><?= count($reservations) ?></span>
        </h2>

        <div class="bg-white/5 border border-white/10 rounded-xl overflow-hidden">
            <table class="min-w-full text-sm text-left">
                <thead class="bg-black/30 text-red-300">
                    <tr>
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Table</th>
                        <th class="px-4 py-3">Voided By</th>
                        <th class="px-4 py-3">Voided Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/10">
                    <?php if (empty($reservations)): ?>
                        <tr><td colspan="5" class="px-6 py-8 text-center text-white/50">No voided reservations found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($reservations as $r): ?>
                        <tr class="hover:bg-white/5">
                            <td class="px-4 py-3 font-mono">R-<?= $r['reservation_id'] ?></td>
                            <td class="px-4 py-3">
                                <?= htmlspecialchars($r['player_1']) ?>
                                <!-- Contact number not available in current schema -->
                            </td>
                            <td class="px-4 py-3"><?= htmlspecialchars($r['table_name'] ?? 'Unknown') ?></td>
                            <td class="px-4 py-3 font-semibold text-yellow-200/80"><?= htmlspecialchars($r['voided_by_user'] ?? 'Unknown/System') ?></td>
                            <td class="px-4 py-3 opacity-70"><?= date('M d, Y h:i A', strtotime($r['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

<!-- TOAST NOTIFICATIONS -->
<script>
document.addEventListener("DOMContentLoaded", () => {
  const params = new URLSearchParams(window.location.search);
  if (!params.has("success") && !params.has("error")) return;

  const container = document.createElement("div");
  Object.assign(container.style, {
    position: "fixed",
    top: "20px",
    right: "20px",
    zIndex: "9999"
  });
  document.body.appendChild(container);

  const showToast = (message, type = "info") => {
    const colors = {
      success: "#4CAF50",
      error: "#f44336",
      info: "#2196F3",
      warning: "#ff9800"
    };
    const toast = document.createElement("div");
    toast.textContent = message;
    Object.assign(toast.style, {
      background: colors[type],
      color: "#fff",
      padding: "10px 20px",
      marginTop: "10px",
      borderRadius: "4px",
      boxShadow: "0 2px 6px rgba(0,0,0,0.2)",
      opacity: "1",
      transition: "opacity 0.5s ease-out"
    });
    container.appendChild(toast);
    setTimeout(() => {
      toast.style.opacity = "0";
      setTimeout(() => toast.remove(), 500);
    }, 3000);
  };

  if (params.has("success")) showToast(params.get("success"), "success");
  if (params.has("error")) showToast(params.get("error"), "error");
});
</script>

</body>
</html>
