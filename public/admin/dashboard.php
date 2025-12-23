<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/middleware/auth.php';

if (!in_array($_SESSION['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    exit('Admins only');
}

// Role display
switch ($_SESSION['role'] ?? 'staff') {
    case 'super_admin':
        $roleBadgeClass = 'bg-purple-700 text-white';
        $roleLabel = 'Super Admin';
        break;

    case 'admin':
        $roleBadgeClass = 'bg-red-600 text-white';
        $roleLabel = 'Admin';
        break;

    case 'staff':
    default:
        $roleBadgeClass = 'bg-blue-600 text-white';
        $roleLabel = 'Staff';
        break;
}

$pdo = require __DIR__ . '/../../src/config/database.php';
$firstName = $_SESSION['first_name'] ?? 'User';

/* =========================
   ANALYTICS DATE FILTER
========================= */
$range = $_GET['range'] ?? 'today';
$from  = $_GET['from'] ?? null;
$to    = $_GET['to'] ?? null;

try {
    switch ($range) {
        case '7':
            $from = date('Y-m-d', strtotime('-6 days'));
            $to   = date('Y-m-d');
            break;
        case '30':
            $from = date('Y-m-d', strtotime('-29 days'));
            $to   = date('Y-m-d');
            break;
        case 'custom':
            if (!$from || !$to) {
                throw new Exception('Please select both start and end dates for a custom range.');
            }
            break;
        default:
            $from = date('Y-m-d');
            $to   = date('Y-m-d');
    }

    $queryData = [
        'from' => "$from 00:00:00",
        'to'   => "$to 23:59:59"
    ];

    /* =========================
   KPI SUMMARIES
========================= */

// WALK-IN COUNT
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM walkin_transactions 
    WHERE billed_at BETWEEN :from AND :to
");
$stmt->execute($queryData);
$totalWalkins = (int)$stmt->fetchColumn();

// WALK-IN PROFIT (Use amount_due for total value)
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount_due),0)
    FROM walkin_transactions
    WHERE billed_at BETWEEN :from AND :to
");
$stmt->execute($queryData);
$walkinProfit = (float)$stmt->fetchColumn();

// RESERVATION COUNT
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM reservation_transactions 
    WHERE created_at BETWEEN :from AND :to
");
$stmt->execute($queryData);
$totalReservations = (int)$stmt->fetchColumn();

// RESERVATION PROFIT (Join to get full total_cost)
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(r.total_cost),0)
    FROM reservation_transactions rt
    JOIN reservations r ON r.reservation_id = rt.reservation_id
    WHERE rt.created_at BETWEEN :from AND :to
");
$stmt->execute($queryData);
$reservationProfit = (float)$stmt->fetchColumn();


    /* =========================
       DAILY REVENUE TREND DATA
    ========================= */
    $walkinQuery = $pdo->prepare("
        SELECT DATE(billed_at) AS day, COALESCE(SUM(amount_due),0) AS total
        FROM walkin_transactions
        WHERE billed_at BETWEEN :from AND :to
        GROUP BY DATE(billed_at)
        ORDER BY day ASC
    ");
    $walkinQuery->execute($queryData);
    $walkinData = $walkinQuery->fetchAll(PDO::FETCH_KEY_PAIR);

    $resQuery = $pdo->prepare("
        SELECT DATE(rt.created_at) AS day, COALESCE(SUM(r.total_cost),0) AS total
        FROM reservation_transactions rt
        JOIN reservations r ON r.reservation_id = rt.reservation_id
        WHERE rt.created_at BETWEEN :from AND :to
        GROUP BY DATE(rt.created_at)
        ORDER BY day ASC
    ");
    $resQuery->execute($queryData);
    $reservationData = $resQuery->fetchAll(PDO::FETCH_KEY_PAIR);

    /* =========================
       NEW ANALYTICS (Table, Staff, Peak Hours)
    ========================= */

    // 1. REVENUE BY TABLE
    $tableQuery = $pdo->prepare("
        SELECT table_name, SUM(total) as revenue FROM (
            SELECT COALESCE(ws.table_name_snapshot, t.name) as table_name, SUM(wt.amount_due) as total
            FROM walkin_transactions wt
            JOIN walkin_sessions ws ON ws.session_id = wt.session_id
            LEFT JOIN tables t ON t.table_id = ws.table_id
            WHERE wt.billed_at BETWEEN :from1 AND :to1
            GROUP BY table_name

            UNION ALL

            SELECT COALESCE(r.table_name_snapshot, t.name) as table_name, SUM(r.total_cost) as total
            FROM reservation_transactions rt
            JOIN reservations r ON r.reservation_id = rt.reservation_id
            LEFT JOIN tables t ON t.table_id = r.table_id
            WHERE rt.created_at BETWEEN :from2 AND :to2
            GROUP BY table_name
        ) as combined
        GROUP BY table_name
        ORDER BY revenue DESC
        LIMIT 10
    ");
    $tableQuery->execute([
        'from1' => "$from 00:00:00", 'to1' => "$to 23:59:59",
        'from2' => "$from 00:00:00", 'to2' => "$to 23:59:59"
    ]);
    $revenueByTable = $tableQuery->fetchAll(PDO::FETCH_ASSOC);

    // 2. REVENUE BY STAFF
    $staffQuery = $pdo->prepare("
        SELECT staff_name, SUM(total) as revenue FROM (
            SELECT CONCAT(u.first_name, ' ', u.last_name) as staff_name, SUM(wt.amount_due) as total
            FROM walkin_transactions wt
            LEFT JOIN users u ON u.user_id = wt.billed_by
            WHERE wt.billed_at BETWEEN :from1 AND :to1
            GROUP BY staff_name

            UNION ALL

            SELECT CONCAT(u.first_name, ' ', u.last_name) as staff_name, SUM(r.total_cost) as total
            FROM reservation_transactions rt
            JOIN reservations r ON r.reservation_id = rt.reservation_id
            LEFT JOIN users u ON u.user_id = rt.created_by
            WHERE rt.created_at BETWEEN :from2 AND :to2
            GROUP BY staff_name
        ) as combined
        WHERE staff_name IS NOT NULL
        GROUP BY staff_name
        ORDER BY revenue DESC
        LIMIT 10
    ");
    $staffQuery->execute([
        'from1' => "$from 00:00:00", 'to1' => "$to 23:59:59",
        'from2' => "$from 00:00:00", 'to2' => "$to 23:59:59"
    ]);
    $revenueByStaff = $staffQuery->fetchAll(PDO::FETCH_ASSOC);

    // 3. PEAK HOURS
    $peakQuery = $pdo->prepare("
        SELECT hour_of_day, SUM(total) as revenue FROM (
            SELECT HOUR(billed_at) as hour_of_day, SUM(amount_due) as total
            FROM walkin_transactions
            WHERE billed_at BETWEEN :from1 AND :to1
            GROUP BY hour_of_day

            UNION ALL

            SELECT HOUR(rt.created_at) as hour_of_day, SUM(r.total_cost) as total
            FROM reservation_transactions rt
            JOIN reservations r ON r.reservation_id = rt.reservation_id
            WHERE rt.created_at BETWEEN :from2 AND :to2
            GROUP BY hour_of_day
        ) as combined
        GROUP BY hour_of_day
        ORDER BY hour_of_day ASC
    ");
    $peakQuery->execute([
        'from1' => "$from 00:00:00", 'to1' => "$to 23:59:59",
        'from2' => "$from 00:00:00", 'to2' => "$to 23:59:59"
    ]);
    $peakHoursRaw = $peakQuery->fetchAll(PDO::FETCH_KEY_PAIR);

    // Fill missing hours 0-23
    $peakHoursData = [];
    for ($i = 0; $i < 24; $i++) {
        $peakHoursData[$i] = $peakHoursRaw[$i] ?? 0;
    }

    // Combine all unique dates
    $allDates = array_unique(array_merge(array_keys($walkinData), array_keys($reservationData)));
    sort($allDates);

    // Build datasets aligned by date
    $walkinTrend = [];
    $reservationTrend = [];
    foreach ($allDates as $date) {
        $walkinTrend[] = $walkinData[$date] ?? 0;
        $reservationTrend[] = $reservationData[$date] ?? 0;
    }

} catch (Exception $e) {
    header('Location: ' . base_url('public/admin/dashboard.php?error=' . urlencode($e->getMessage())));
    exit;
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Admin Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <script src="<?= base_url('public/assets/js/tailwind.js') ?>"></script>
  <script src="<?= base_url('public/assets/js/chart.js') ?>"></script>
</head>

<body class="min-h-screen bg-[#0f3d1e] text-white">
<header class="px-6 py-4 border-b border-white/10 flex justify-between items-center">
  <div>
    <h1 class="text-2xl font-bold">Admin Dashboard</h1>
    <p class="text-sm text-green-300">Welcome, <?= htmlspecialchars($firstName) ?>  <span class="px-2 py-0.5 rounded-full text-xs font-semibold <?= $roleBadgeClass ?>">
          <?= htmlspecialchars($roleLabel) ?>
        </span></p>
    
  </div>
  <form action="<?= base_url('public/api/logout.php') ?>" method="post">
    <button class="text-sm text-red-300 hover:underline">Logout</button>
  </form>
</header>

<main class="p-6 space-y-10 max-w-7xl mx-auto">
  <!-- FILTERS -->
  <section class="bg-white/5 border border-white/10 rounded-xl p-4 space-y-4">
    <h2 class="text-lg font-semibold text-green-300">Analytics</h2>
    <div class="flex flex-wrap gap-3 items-end">
      <a href="?range=today" class="px-4 py-2 rounded-lg bg-green-400 text-green-950 font-semibold">Today</a>
      <a href="?range=7" class="px-4 py-2 rounded-lg bg-white/10 hover:bg-white/20">Last 7 Days</a>
      <a href="?range=30" class="px-4 py-2 rounded-lg bg-white/10 hover:bg-white/20">Last 30 Days</a>
      <form method="get" class="flex gap-2 items-end">
        <input type="hidden" name="range" value="custom">
        <input type="date" name="from" required class="rounded-lg bg-green-950/70 border border-green-800 px-3 py-2">
        <input type="date" name="to" required class="rounded-lg bg-green-950/70 border border-green-800 px-3 py-2">
        <button class="px-4 py-2 rounded-lg bg-green-400 text-green-950 font-semibold">OK</button>
      </form>
      
      <!-- EXPORT BUTTONS -->
       <div class="ml-auto flex gap-2">
        <div class="relative group">
            <button class="px-4 py-2 bg-yellow-500/80 text-white rounded-lg hover:bg-yellow-400 font-semibold flex items-center gap-2">
                📄 Export Reports
            </button>
            <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-xl overflow-hidden z-20 hidden group-hover:block border border-gray-200">
                <a href="<?= base_url('public/admin/export-reports.php?type=csv&range='.$range.'&from='.$from.'&to='.$to) ?>" target="_blank" class="block px-4 py-3 text-gray-800 hover:bg-gray-100 flex items-center gap-2">
                   📊 CSV (Excel)
                </a>
                <a href="javascript:window.print()" class="block px-4 py-3 text-gray-800 hover:bg-gray-100 flex items-center gap-2">
                   🖨️ PDF / Print
                </a>
            </div>
        </div>
      </div>
    </div>

    <!-- CHART CONTAINER -->
    <div class="relative h-72 w-full mt-6">
      <canvas id="trendChart"></canvas>
    </div>
  </section>

  <!-- KPI -->
  <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
    <div class="bg-white/5 border border-white/10 rounded-xl p-5">
      <p class="text-sm text-green-300">Total Walk-ins</p>
      <p class="text-3xl font-bold"><?= number_format($totalWalkins) ?></p>
    </div>
    <div class="bg-white/5 border border-white/10 rounded-xl p-5">
      <p class="text-sm text-green-300">Total Reservations</p>
      <p class="text-3xl font-bold"><?= number_format($totalReservations) ?></p>
    </div>
    <div class="bg-white/5 border border-white/10 rounded-xl p-5">
      <p class="text-sm text-green-300">Walk-in Profit</p>
      <p class="text-3xl font-bold">₱<?= number_format($walkinProfit,2) ?></p>
    </div>
    <div class="bg-white/5 border border-white/10 rounded-xl p-5">
      <p class="text-sm text-green-300">Reservation Profit</p>
      <p class="text-3xl font-bold">₱<?= number_format($reservationProfit,2) ?></p>
    </div>
  </section>

  <!-- NEW ANALYTICS SECTION -->
  <section class="grid grid-cols-1 lg:grid-cols-2 gap-6 print:grid-cols-2 print:gap-4">
    
    <!-- Revenue by Table -->
    <div class="bg-white/5 border border-white/10 rounded-xl p-5 print:border-gray-300 print:bg-white print:text-black">
      <h3 class="text-lg font-semibold text-green-300 mb-4 print:text-black">Revenue by Table (Top 10)</h3>
      <div class="relative h-64 w-full">
        <canvas id="tableChart"></canvas>
      </div>
    </div>

    <!-- Revenue by Staff -->
    <div class="bg-white/5 border border-white/10 rounded-xl p-5 print:border-gray-300 print:bg-white print:text-black">
      <h3 class="text-lg font-semibold text-green-300 mb-4 print:text-black">Revenue by Staff (Top 10)</h3>
      <div class="relative h-64 w-full">
        <canvas id="staffChart"></canvas>
      </div>
    </div>

    <!-- Peak Hours -->
    <div class="bg-white/5 border border-white/10 rounded-xl p-5 lg:col-span-2 print:border-gray-300 print:bg-white print:text-black">
      <h3 class="text-lg font-semibold text-green-300 mb-4 print:text-black">Peak Hours Analysis (Revenue)</h3>
      <div class="relative h-64 w-full">
        <canvas id="peakChart"></canvas>
      </div>
    </div>

  </section>

  <!-- SUPER ADMIN CONTROLS -->
  <?php if ($_SESSION['role'] === 'super_admin'): ?>
  <section class="space-y-6 mb-8">
    <h2 class="text-lg font-semibold text-blue-300 flex items-center gap-2">
      🛡️ Super Admin Controls
    </h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      
      <!-- Audit Logs -->
      <a href="<?= base_url('public/admin/audit-logs.php') ?>" 
         class="bg-blue-900/20 border border-blue-500/30 rounded-2xl p-6 hover:bg-blue-800/20 hover:border-blue-400/50 transition group">
        <h3 class="text-xl font-bold text-white group-hover:text-blue-300">📜 Audit Logs</h3>
        <p class="text-sm text-blue-200/60 mt-2">View system security logs.</p>
      </a>

      <!-- Maintenance Mode -->
      <a href="<?= base_url('public/admin/settings.php') ?>" 
         class="bg-blue-900/20 border border-blue-500/30 rounded-2xl p-6 hover:bg-blue-800/20 hover:border-blue-400/50 transition group">
        <h3 class="text-xl font-bold text-white group-hover:text-blue-300">⚠️ Maintenance Mode</h3>
        <p class="text-sm text-blue-200/60 mt-2">Enable/Disable system access.</p>
      </a>

      <!-- Voided Reports -->
      <a href="<?= base_url('public/admin/void-reports.php') ?>" 
         class="bg-blue-900/20 border border-blue-500/30 rounded-2xl p-6 hover:bg-blue-800/20 hover:border-blue-400/50 transition group">
        <h3 class="text-xl font-bold text-white group-hover:text-blue-300">🚫 Voided Reports</h3>
        <p class="text-sm text-blue-200/60 mt-2">View cancelled/voided transactions.</p>
      </a>

      <!-- Database Backup -->
      <a href="<?= base_url('public/admin/backup-manager.php') ?>" 
         class="bg-blue-900/20 border border-blue-500/30 rounded-2xl p-6 hover:bg-blue-800/20 hover:border-blue-400/50 transition group">
        <h3 class="text-xl font-bold text-white group-hover:text-blue-300">💾 Database Backup</h3>
        <p class="text-sm text-blue-200/60 mt-2">Manage automated backups & restore.</p>
      </a>

    </div>
  </section>
  <?php endif; ?>

  <!-- MANAGEMENT -->
  <section class="space-y-6">
    <h2 class="text-lg font-semibold text-green-300">Management</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
      <a href="<?= base_url('public/admin/prices.php') ?>" class="bg-white/5 border border-white/10 rounded-2xl p-6 hover:bg-green-400 hover:text-green-950 transition">
        <h3 class="text-xl font-bold">💰 Price Management</h3>
        <p class="text-sm opacity-80 mt-2">Manage rates</p>
      </a>
      <a href="<?= base_url('public/admin/walkin-transactions.php') ?>" class="bg-white/5 border border-white/10 rounded-2xl p-6 hover:bg-green-400 hover:text-green-950 transition">
        <h3 class="text-xl font-bold">🚶 Walk-in Transactions</h3>
        <p class="text-sm opacity-80 mt-2">View walk-ins</p>
      </a>
      <a href="<?= base_url('public/admin/reservation-transactions.php') ?>" class="bg-white/5 border border-white/10 rounded-2xl p-6 hover:bg-green-400 hover:text-green-950 transition">
        <h3 class="text-xl font-bold">📅 Reservation Transactions</h3>
        <p class="text-sm opacity-80 mt-2">View reservations</p>
      </a>
      <a href="<?= base_url('public/admin/users.php') ?>" class="bg-white/5 border border-white/10 rounded-2xl p-6 hover:bg-green-400 hover:text-green-950 transition">
        <h3 class="text-xl font-bold">👤 User Management</h3>
        <p class="text-sm opacity-80 mt-2">Manage users</p>
      </a>
    </div>
  </section>
</main>

<!-- ✅ CHART -->
<script>
const labels = <?= json_encode($allDates) ?>;
const walkinData = <?= json_encode($walkinTrend) ?>;
const reservationData = <?= json_encode($reservationTrend) ?>;

const hasData = walkinData.some(v => v > 0) || reservationData.some(v => v > 0);

const ctx = document.getElementById('trendChart').getContext('2d');

// Create gradients
const gradientWalkin = ctx.createLinearGradient(0, 0, 0, 400);
gradientWalkin.addColorStop(0, 'rgba(34, 197, 94, 0.5)'); // Green-500
gradientWalkin.addColorStop(1, 'rgba(34, 197, 94, 0)');

const gradientRes = ctx.createLinearGradient(0, 0, 0, 400);
gradientRes.addColorStop(0, 'rgba(59, 130, 246, 0.5)'); // Blue-500
gradientRes.addColorStop(1, 'rgba(59, 130, 246, 0)');

if (!hasData) {
  const container = document.getElementById('trendChart').parentElement;
  container.innerHTML = '<div class="absolute inset-0 flex items-center justify-center text-white/50 font-medium">No data for selected range</div>';
}

if (hasData) {
  new Chart(ctx, {
    type: 'line',
    data: {
      labels: labels,
      datasets: [
        {
          label: 'Walk-ins',
          data: walkinData,
          borderColor: '#22c55e',
          backgroundColor: gradientWalkin,
          tension: 0.4, // Smooth curves
          pointRadius: 0,
          pointHoverRadius: 6,
          borderWidth: 2,
          fill: true
        },
        {
          label: 'Reservations',
          data: reservationData,
          borderColor: '#3b82f6',
          backgroundColor: gradientRes,
          tension: 0.4, // Smooth curves
          pointRadius: 0,
          pointHoverRadius: 6,
          borderWidth: 2,
          fill: true
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false, // Respect CSS height
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: {
          display: true,
          position: 'top',
          align: 'end',
          labels: { color: '#9ca3af', boxWidth: 10, usePointStyle: true }
        },
        tooltip: {
          backgroundColor: 'rgba(17, 24, 39, 0.9)',
          titleColor: '#fff',
          bodyColor: '#fff',
          borderColor: 'rgba(255,255,255,0.1)',
          borderWidth: 1,
          padding: 10,
          callbacks: { label: ctx => ' ₱' + Number(ctx.raw).toLocaleString() }
        }
      },
      scales: {
        x: {
          grid: { display: false },
          ticks: { color: '#6b7280', maxTicksLimit: 7 }
        },
        y: {
          border: { display: false }, // No axis line
          grid: { color: 'rgba(255,255,255,0.05)', borderDash: [5, 5] },
          ticks: { color: '#6b7280', callback: value => '₱' + value / 1000 + 'k' },
          beginAtZero: true
        }
      }
    }
  });
}

// --- NEW CHARTS ---

// 1. REVENUE BY TABLE
const tableLabels = <?= json_encode(array_column($revenueByTable, 'table_name')) ?>;
const tableValues = <?= json_encode(array_column($revenueByTable, 'revenue')) ?>;

if (tableLabels.length > 0) {
    new Chart(document.getElementById('tableChart'), {
        type: 'bar',
        data: {
            labels: tableLabels,
            datasets: [{
                label: 'Revenue',
                data: tableValues,
                backgroundColor: 'rgba(34, 197, 94, 0.6)',
                borderColor: '#22c55e',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } }, // Hide legend for single dataset
            scales: {
                y: { beginAtZero: true, ticks: { color: '#9ca3af' }, grid: { color: 'rgba(255,255,255,0.05)' } },
                x: { ticks: { color: '#9ca3af' }, grid: { display: false } }
            }
        }
    });
} else {
    document.getElementById('tableChart').parentElement.innerHTML = '<div class="h-full flex items-center justify-center text-white/50">No data</div>';
}

// 2. REVENUE BY STAFF
const staffLabels = <?= json_encode(array_column($revenueByStaff, 'staff_name')) ?>;
const staffValues = <?= json_encode(array_column($revenueByStaff, 'revenue')) ?>;

if (staffLabels.length > 0) {
    new Chart(document.getElementById('staffChart'), {
        type: 'doughnut',
        data: {
            labels: staffLabels,
            datasets: [{
                data: staffValues,
                backgroundColor: [
                    'rgba(239, 68, 68, 0.6)',
                    'rgba(59, 130, 246, 0.6)',
                    'rgba(245, 158, 11, 0.6)',
                    'rgba(16, 185, 129, 0.6)',
                    'rgba(139, 92, 246, 0.6)',
                    'rgba(236, 72, 153, 0.6)'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { 
                legend: { position: 'right', labels: { color: '#9ca3af' } }
            }
        }
    });
} else {
    document.getElementById('staffChart').parentElement.innerHTML = '<div class="h-full flex items-center justify-center text-white/50">No data</div>';
}

// 3. PEAK HOURS
const peakData = <?= json_encode(array_values($peakHoursData)) ?>;
const peakLabels = Array.from({length: 24}, (_, i) => {
    const ampm = i >= 12 ? 'PM' : 'AM';
    const hour = i % 12 || 12;
    return `${hour}:00 ${ampm}`;
});

new Chart(document.getElementById('peakChart'), {
    type: 'bar', // or line
    data: {
        labels: peakLabels,
        datasets: [{
            label: 'Revenue by Hour',
            data: peakData,
            backgroundColor: 'rgba(59, 130, 246, 0.5)',
            borderColor: '#3b82f6',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { color: '#9ca3af' }, grid: { color: 'rgba(255,255,255,0.05)' } },
            x: { ticks: { color: '#9ca3af' }, grid: { display: false } }
        }
    }
});

</script>


<!-- ✅ GLOBAL TOASTS -->
<script>
document.addEventListener("DOMContentLoaded", () => {
  const params = new URLSearchParams(window.location.search);
  if (!params.has("success") && !params.has("error")) return;

  const c = document.createElement("div");
  Object.assign(c.style, {position:"fixed",top:"20px",right:"20px",zIndex:"9999"});
  document.body.appendChild(c);

  const show = (m,t) => {
    const colors={success:"#4CAF50",error:"#f44336"};
    const d=document.createElement("div");
    Object.assign(d.style,{background:colors[t],color:"#fff",padding:"10px 20px",marginTop:"10px",
      borderRadius:"4px",boxShadow:"0 2px 6px rgba(0,0,0,0.2)",opacity:"1",transition:"opacity .5s"});
    d.textContent=m;c.appendChild(d);
    setTimeout(()=>{d.style.opacity="0";setTimeout(()=>d.remove(),500)},3000);
  };
  if(params.has("success")) show(params.get("success"),"success");
  if(params.has("error")) show(params.get("error"),"error");
});
</script>
<!-- PRINT STYLES -->
<style>
@media print {
  body { background: white; color: black; }
  header, form, a[href*="logout"], .group { display: none !important; } /* Hide interactive elements */
  main { padding: 0; }
  h1, h2, h3, p, span { color: black !important; text-shadow: none !important; }
  canvas { max-width: 100% !important; }
  .bg-white\/5 { background: none !important; border: 1px solid #ccc !important; }
  .text-green-300 { color: #000 !important; }
  .text-white { color: #000 !important; }
}
</style>
</body>
</html>
