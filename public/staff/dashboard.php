<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/middleware/auth.php';

$firstName = $_SESSION['first_name'] ?? 'Staff';
$lastName = $_SESSION['last_name'] ?? '';
$fullName = trim($firstName . ' ' . $lastName);
$role = $_SESSION['role'] ?? 'staff';

if (!in_array($_SESSION['role'], ['staff', 'admin', 'super_admin'])) {
    http_response_code(403);
    exit('Access denied');
}

// Role display
switch ($role) {
    case 'super_admin':
        $roleBadgeClass = 'bg-purple-700 text-white';
        $roleLabel = 'Super Admin';
        break;
    case 'admin':
        $roleBadgeClass = 'bg-red-600 text-white';
        $roleLabel = 'Admin';
        break;
    default:
        $roleBadgeClass = 'bg-blue-600 text-white';
        $roleLabel = 'Staff';
        break;
}
$pdo = require __DIR__ . '/../../src/config/database.php';

/* =========================
   DASHBOARD METRICS
========================= */
date_default_timezone_set('Asia/Manila');
$today = date('Y-m-d');

// 1. Total Active Tables (Walk-in + Reservation)
$activeTablesCount = 0;

$stmt = $pdo->query("SELECT COUNT(*) FROM walkin_sessions WHERE status = 'active'");
$activeTablesCount += (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'active'");
$activeTablesCount += (int)$stmt->fetchColumn();

// 2. Total Tables marked as active in system
$stmt = $pdo->query("SELECT COUNT(*) FROM tables WHERE is_active = 1");
$totalTables = (int)$stmt->fetchColumn();

$availableTables = max(0, $totalTables - $activeTablesCount);

// 3. Reservations Today
$stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE reservation_date = ?");
$stmt->execute([$today]);
$reservationsToday = (int)$stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Staff Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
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
    }
  </script>
</head>

<body class="min-h-screen bg-brand-dark text-white">

  <!-- Top Bar -->
  <header class="px-6 py-4 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 border-b border-white/10">
    <div>
      <h1 class="text-2xl font-bold">Staff Dashboard</h1>
      <div class="flex items-center gap-2 text-sm text-green-300">
        <span>Welcome, <?= htmlspecialchars($fullName) ?></span>
        <span class="px-2 py-0.5 rounded-full text-xs font-semibold <?= $roleBadgeClass ?>">
          <?= htmlspecialchars($roleLabel) ?>
        </span>
      </div>
      <?php if (in_array($_SESSION['role'], ['admin', 'super_admin'])): ?>
      <a href="<?= base_url('public/admin/dashboard.php') ?>" 
         class="text-xs text-blue-300 hover:underline mt-1 inline-block">
        → Admin Dashboard
      </a>
      <?php endif; ?>
    </div>

    <div class="text-right text-sm text-green-200">
      <div id="current-date"></div>
      <div id="current-time" class="font-semibold"></div>
      
      <div class="flex gap-2 justify-end mt-2">
        <button onclick="location.reload()" 
                class="px-3 py-1 bg-white/10 hover:bg-white/20 rounded text-xs transition">
          🔄 Refresh
        </button>
        <form action="<?= base_url('public/api/logout.php') ?>" method="post" class="inline">
          <button class="px-3 py-1 bg-red-500/20 hover:bg-red-500/30 rounded text-xs text-red-300 transition">
            Logout
          </button>
        </form>
      </div>
    </div>
  </header>

  <main class="p-6 space-y-8 max-w-6xl mx-auto">

    <!-- Primary Actions -->
    <section>
      <h2 class="text-lg font-semibold mb-4 text-green-300">New Customer</h2>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        <a href="<?= base_url('public/staff/reservation.php') ?>"
           class="group bg-white/5 border border-white/10 rounded-2xl p-12 hover:bg-brand-light hover:text-green-950 transition flex flex-col items-center justify-center space-y-4">
          <div class="w-20 h-20 rounded-full bg-brand-light/20 flex items-center justify-center group-hover:bg-white/80 transition">
            <span class="text-3xl">📅</span>
          </div>
          <h3 class="text-2xl font-bold">Reservation</h3>
          <p class="text-sm text-center opacity-80">Check in customers with existing bookings</p>
        </a>

        <a href="<?= base_url('public/staff/walkin.php') ?>"
           class="group bg-white/5 border border-white/10 rounded-2xl p-12 hover:bg-brand-light hover:text-green-950 transition flex flex-col items-center justify-center space-y-4">
          <div class="w-20 h-20 rounded-full bg-brand-light/20 flex items-center justify-center group-hover:bg-white/80 transition">
            <span class="text-3xl">🚶</span>
          </div>
          <h3 class="text-2xl font-bold">Walk-in</h3>
          <p class="text-sm text-center opacity-80">Register customers without reservation</p>
        </a>
      </div>
    </section>

    <!-- Dashboard Stats -->
    <section class="grid grid-cols-1 sm:grid-cols-3 gap-6">
      <div class="bg-white/5 border border-white/10 rounded-xl p-5">
        <p class="text-sm text-green-300">Available Tables</p>
        <p class="text-3xl font-bold"><?= $availableTables ?></p>
      </div>
      <div class="bg-white/5 border border-white/10 rounded-xl p-5">
        <p class="text-sm text-green-300">Active Tables</p>
        <p class="text-3xl font-bold"><?= $activeTablesCount ?></p>
      </div>
      <div class="bg-white/5 border border-white/10 rounded-xl p-5">
        <p class="text-sm text-green-300">Reservations Today</p>
        <p class="text-3xl font-bold"><?= $reservationsToday ?></p>
      </div>
    </section>
  </main>

  <!-- Toast container -->
  <div id="toast-container" class="fixed top-5 right-5 z-50 space-y-2"></div>

  <!-- JS: Time + Toast Logic -->
  <script>
    const toastContainer = document.getElementById('toast-container');
    const notified = new Set();

    function showToast(message) {
      const toast = document.createElement('div');
      toast.textContent = message;
      toast.className =
        "bg-yellow-400 text-black font-semibold px-5 py-3 rounded-xl shadow-lg transition-opacity duration-500";
      toastContainer.appendChild(toast);
      setTimeout(() => toast.classList.add('opacity-0'), 4000);
      setTimeout(() => toast.remove(), 4500);
    }

    function updateDateTime() {
      const now = new Date();
      document.getElementById('current-date').textContent =
        now.toLocaleDateString(undefined, { year: 'numeric', month: 'long', day: 'numeric' });
      document.getElementById('current-time').textContent =
        now.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit', second: '2-digit', hour12: true });
    }

    async function checkTimeLeft() {
      try {
        const res = await fetch('<?= base_url("public/api/staff/status.php") ?>');
        if (!res.ok) return;
        const data = await res.json();
        const now = new Date();

        data.forEach(item => {
          const end = new Date(item.end_time.replace(' ', 'T'));
          const diff = (end - now) / 1000 / 60; // minutes left
          if (diff > 0 && diff <= 5 && !notified.has(item.name)) {
            notified.add(item.name);
            showToast(`⚠ ${item.name} — only 5 minutes left!`);
          }
        });
      } catch (err) {
        console.error('Status check failed:', err);
      }
    }

    // Run timers
    updateDateTime();
    setInterval(updateDateTime, 1000);
    checkTimeLeft();
    setInterval(checkTimeLeft, 30000);
  </script>

</body>
</html>
