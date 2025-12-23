<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/middleware/auth.php';

if (!in_array($_SESSION['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    exit('Admins only');
}

$pdo = require __DIR__ . '/../../src/config/database.php';

/* =============== DATE FILTER =============== */
$from = $_GET['from'] ?? null;
$to   = $_GET['to'] ?? null;

$where  = '';
$params = [];
$error  = null;

try {
    if ($from && $to) {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            throw new Exception('Invalid date format.');
        }
        if ($from > $to) {
            throw new Exception('"From" date cannot be later than "To" date.');
        }
        $where = "WHERE rt.created_at BETWEEN :from AND :to";
        $params = [
            'from' => $from . ' 00:00:00',
            'to'   => $to . ' 23:59:59'
        ];
    }

    /* =============== LOAD TRANSACTIONS =============== */
    $stmt = $pdo->prepare("
        SELECT
          r.reservation_id,
          r.player_1 AS customer,
          COALESCE(r.table_name_snapshot, t.name) AS table_room,
          r.time_in,
          r.time_out,
          r.downpayment,
          r.total_cost,
          r.ktv_enabled,
          COALESCE(rt.cashier_name_snapshot, CONCAT(u.first_name, ' ', u.last_name)) AS cashier,
          rt.created_at AS transaction_date
        FROM reservation_transactions rt
        JOIN reservations r ON r.reservation_id = rt.reservation_id
        LEFT JOIN tables t ON t.table_id = r.table_id
        LEFT JOIN users u ON u.user_id = rt.created_by
        $where
        ORDER BY rt.created_at DESC
    ");
    $stmt->execute($params);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    header('Location: ' . base_url('public/admin/reservation-transactions.php?error=' . urlencode($e->getMessage())));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reservation Transactions</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="<?= base_url('public/assets/js/tailwind.js') ?>"></script>
</head>

<body class="min-h-screen bg-[#0f3d1e] text-white">

<!-- HEADER -->
<header class="px-6 py-4 border-b border-white/10 flex justify-between items-center">
  <h1 class="text-2xl font-bold">Reservation Transactions</h1>
  <a href="<?= base_url('public/admin/dashboard.php') ?>"
     class="text-sm text-green-300 hover:underline">
    ← Back to Dashboard
  </a>
</header>

<main class="p-6 max-w-7xl mx-auto space-y-6">

<!-- FILTER BAR -->
<form method="get" class="flex flex-wrap gap-3 items-end">
  <a href="?from=<?= date('Y-m-d') ?>&to=<?= date('Y-m-d') ?>"
     class="px-4 py-2 bg-green-500/20 text-green-300 rounded-lg">
    Today
  </a>

  <a href="?from=<?= date('Y-m-d', strtotime('-7 days')) ?>&to=<?= date('Y-m-d') ?>"
     class="px-4 py-2 bg-white/10 rounded-lg">
    Last 7 Days
  </a>

  <a href="?from=<?= date('Y-m-d', strtotime('-30 days')) ?>&to=<?= date('Y-m-d') ?>"
     class="px-4 py-2 bg-white/10 rounded-lg">
    Last 30 Days
  </a>

  <div class="flex gap-2 flex-wrap">
    <input type="date" name="from"
      value="<?= htmlspecialchars($from ?? '') ?>"
      class="bg-green-950 border border-green-800 rounded-lg px-3 py-2">

    <input type="date" name="to"
      value="<?= htmlspecialchars($to ?? '') ?>"
      class="bg-green-950 border border-green-800 rounded-lg px-3 py-2">

    <button class="px-4 py-2 bg-green-400 text-green-950 rounded-lg font-semibold">
      OK
    </button>

    <a href="<?= base_url('public/admin/export-reservation.php') . ($from && $to ? '?from='.$from.'&to='.$to : '') ?>"
      class="ml-auto px-4 py-2 bg-yellow-400 text-green-950 rounded-lg font-semibold">
      ⬇ Export Excel
    </a>
  </div>
</form>

<!-- TABLE -->
<div class="bg-white/5 border border-white/10 rounded-2xl overflow-x-auto">
<table class="min-w-full text-sm text-left">
<thead class="bg-black/40 text-green-300">
<tr>
  <th class="px-4 py-3">Reservation ID</th>
  <th class="px-4 py-3">Customer</th>
  <th class="px-4 py-3">Table / Room</th>
  <th class="px-4 py-3">Time Range</th>
  <th class="px-4 py-3">Downpayment</th>
  <th class="px-4 py-3">Total Cost</th>
  <th class="px-4 py-3">KTV</th>
  <th class="px-4 py-3">Cashier</th>
  <th class="px-4 py-3">Transaction Date</th>
</tr>
</thead>

<tbody class="divide-y divide-white/10">
<?php if (empty($transactions)): ?>
<tr>
  <td colspan="9" class="px-6 py-8 text-center text-white/50">
    No reservation transactions found
  </td>
</tr>
<?php else: ?>
<?php foreach ($transactions as $t): 
  // Format time range
  $timeRange = date('g:i A', strtotime($t['time_in'] ?? 'now')) . ' - ' . date('g:i A', strtotime($t['time_out'] ?? 'now'));
?>
<tr class="hover:bg-white/5 transition">
  <td class="px-4 py-3 font-mono">R-<?= $t['reservation_id'] ?></td>
  <td class="px-4 py-3"><?= htmlspecialchars($t['customer'] ?? 'Unknown') ?></td>
  <td class="px-4 py-3"><?= htmlspecialchars($t['table_room'] ?? 'Unknown') ?></td>
  <td class="px-4 py-3"><?= $timeRange ?></td>
  <td class="px-4 py-3">₱<?= number_format((float)($t['downpayment'] ?? 0), 2) ?></td>
  <td class="px-4 py-3 font-semibold">₱<?= number_format((float)($t['total_cost'] ?? 0), 2) ?></td>
  <td class="px-4 py-3"><?= ($t['ktv_enabled'] ?? 0) ? 'Yes' : 'No' ?></td>
  <td class="px-4 py-3"><?= htmlspecialchars($t['cashier'] ?? 'Unknown') ?></td>
  <td class="px-4 py-3"><?= date('m/d/Y h:i A', strtotime($t['transaction_date'])) ?></td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>
</div>

</main>

<!-- ✅ TOAST SYSTEM -->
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
