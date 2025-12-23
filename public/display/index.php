<?php
// PUBLIC DISPLAY — NO LOGIN REQUIRED
declare(strict_types=1);
date_default_timezone_set('Asia/Manila');

$pdo = require __DIR__ . '/../../src/config/database.php';

/* =========================
   ACTIVE WALK-IN SESSIONS (TODAY)
========================= */
$walkins = $pdo->query("
  SELECT
    t.name AS table_name,
    ws.player_1,
    ws.start_time,
    ws.end_time
  FROM walkin_sessions ws
  JOIN tables t ON t.table_id = ws.table_id
  WHERE ws.status = 'active'
    AND DATE(ws.start_time) = CURDATE()
  ORDER BY t.name
")->fetchAll(PDO::FETCH_ASSOC);

/* =========================
   ONGOING RESERVATIONS (TODAY)
========================= */
$stmt = $pdo->prepare("
  SELECT
    t.name AS table_name,
    r.player_1,
    r.time_in,
    r.time_out
  FROM reservations r
  JOIN tables t ON t.table_id = r.table_id
  WHERE r.reservation_date = CURDATE()
    AND r.status = 'active'
    AND NOW() BETWEEN STR_TO_DATE(CONCAT(r.reservation_date, ' ', r.time_in), '%Y-%m-%d %H:%i:%s')
                  AND STR_TO_DATE(CONCAT(r.reservation_date, ' ', r.time_out), '%Y-%m-%d %H:%i:%s')
  ORDER BY r.time_in
");
$stmt->execute();
$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Zoey’s Billiard House — Live Status</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="<?= base_url('public/assets/js/tailwind.js') ?>"></script>

<script>
tailwind.config = {
  theme: {
    extend: {
      colors: {
        brand: {
          dark: '#0f3d1e',
          base: '#166534',
          light: '#22c55e'
        }
      }
    }
  }
};
</script>

<!-- AUTO REFRESH + LIVE CLOCK -->
<script>
document.addEventListener("DOMContentLoaded", () => {
  const clock = document.getElementById("liveClock");
  const updated = document.getElementById("lastUpdated");
  const refreshInterval = 30; // seconds

  function updateClock() {
    const now = new Date();
    clock.textContent = now.toLocaleTimeString("en-PH", {
      hour12: true,
      hour: "2-digit",
      minute: "2-digit",
      second: "2-digit"
    });
  }

  function updateLastUpdated() {
    const now = new Date();
    updated.textContent = now.toLocaleTimeString("en-PH", {
      hour12: true,
      hour: "2-digit",
      minute: "2-digit",
      second: "2-digit"
    });
  }

  // Update every second
  setInterval(updateClock, 1000);
  updateClock();
  updateLastUpdated();

  // Auto-refresh after X seconds
  setInterval(() => {
    location.reload();
  }, refreshInterval * 1000);
});
</script>
</head>

<body class="bg-brand-dark text-white min-h-screen">

<!-- HEADER -->
<header class="px-8 py-6 border-b border-white/10 flex justify-between items-center">
  <div>
    <h1 class="text-3xl font-bold">Zoey’s Billiard House</h1>
    <p class="text-green-300 text-sm">Live Table & Reservation Status</p>
  </div>
  <div class="text-right">
    <p class="text-sm text-green-300">Current Time</p>
    <p id="liveClock" class="text-xl font-mono"><?= date('h:i:s A') ?></p>
    <p id="lastUpdated" class="text-xs text-white/50 mt-1">Last updated: <?= date('h:i:s A') ?></p>
  </div>
</header>

<main class="p-8 grid grid-cols-1 lg:grid-cols-2 gap-8">

<!-- ================= WALK-IN TABLES ================= -->
<section class="space-y-4">
  <h2 class="text-2xl font-semibold text-green-300">🚶 Walk-in Tables</h2>

  <div class="space-y-3">
  <?php if (!$walkins): ?>
    <div class="bg-white/5 border border-white/10 rounded-xl p-6 text-center text-green-300">
      No active walk-in sessions
    </div>
  <?php else: ?>
    <?php foreach ($walkins as $w): ?>
    <div class="bg-red-500/20 border border-red-400/30 rounded-xl p-5 flex justify-between items-center">
      <div>
        <p class="text-xl font-bold"><?= htmlspecialchars($w['table_name']) ?></p>
        <p class="text-sm text-white/70"><?= htmlspecialchars($w['player_1']) ?></p>
      </div>
      <div class="text-right">
        <p class="text-sm text-red-300">Ends</p>
        <p class="text-lg font-semibold">
          <?= date('h:i A', strtotime($w['end_time'])) ?>
        </p>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
  </div>
</section>

<!-- ================= RESERVATIONS ================= -->
<section class="space-y-4">
  <h2 class="text-2xl font-semibold text-green-300">📅 Ongoing Reservations</h2>

  <div class="space-y-3">
  <?php if (!$reservations): ?>
    <div class="bg-white/5 border border-white/10 rounded-xl p-6 text-center text-green-300">
      No ongoing reservations
    </div>
  <?php else: ?>
    <?php foreach ($reservations as $r): ?>
    <div class="bg-blue-500/20 border border-blue-400/30 rounded-xl p-5 flex justify-between items-center">
      <div>
        <p class="text-xl font-bold"><?= htmlspecialchars($r['table_name']) ?></p>
        <p class="text-sm text-white/70"><?= htmlspecialchars($r['player_1']) ?></p>
      </div>
      <div class="text-right">
        <p class="text-sm text-blue-300">Ongoing</p>
        <p class="text-lg font-semibold">
          <?= date('h:i A', strtotime($r['time_in'])) ?> –
          <?= date('h:i A', strtotime($r['time_out'])) ?>
        </p>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
  </div>
</section>

</main>

<!-- FOOTER -->
<footer class="text-center py-4 text-white/50 text-sm">
  Display auto-updates every 30 seconds
</footer>

</body>
</html>
