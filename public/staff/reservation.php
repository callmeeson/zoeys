<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/middleware/auth.php';

if (!in_array($_SESSION['role'], ['staff', 'admin', 'super_admin'])) {
    http_response_code(403);
    exit('Access denied');
}

$pdo = require __DIR__ . '/../../src/config/database.php';

/* LOAD RESERVATION TABLES */
$tables = $pdo->query(
 "SELECT t.table_id, t.name, t.supports_ktv,
         p.regular_price, p.ktv_price
  FROM tables t
  JOIN table_prices p ON p.table_id = t.table_id
  WHERE t.type = 'reservation'
    AND t.is_active = 1
  ORDER BY t.name"
)->fetchAll();

/* LOAD RESERVATIONS */
$startDate = $_GET['start_date'] ?? date('Y-m-d');
$endDate   = $_GET['end_date'] ?? date('Y-m-d');

$reservations = $pdo->prepare(
 "SELECT r.*, t.name AS table_name
  FROM reservations r
  JOIN tables t ON t.table_id = r.table_id 
  WHERE r.status = 'active'
    AND r.reservation_date BETWEEN ? AND ?
  ORDER BY r.reservation_date DESC, r.time_in ASC"
);
$reservations->execute([$startDate, $endDate]);
$reservations = $reservations->fetchAll();

function duration(int $m): string {
    return intdiv($m,60).'h '.($m%60).'m';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reservations</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="<?= base_url('public/assets/js/tailwind.js') ?>"></script>
</head>

<body class="min-h-screen bg-[#0f3d1e] text-white">

<!-- HEADER -->
<header class="px-8 py-5 border-b border-white/10 flex justify-between items-center">
  <div>
    <h1 class="text-2xl font-bold">Reservations</h1>
    <p class="text-sm text-green-300">Upcoming and scheduled bookings</p>
  </div>
  <a href="<?= base_url('public/staff/dashboard.php') ?>"
     class="text-sm text-green-300 hover:underline">
    ← Back to Dashboard
  </a>
</header>

<main class="p-8 max-w-7xl mx-auto space-y-6">

<!-- FILTER + ACTION BAR -->
<div class="flex flex-wrap items-center justify-between gap-4">
  <div class="flex items-center gap-3">
    <button id="todayBtn" class="px-4 py-2 rounded-lg bg-green-500/20 text-green-300 hover:bg-green-500/30">Today</button>
    <input type="date" id="startFilter" value="<?= $startDate ?>" class="bg-green-950 border border-green-800 rounded-lg px-3 py-2 text-white">
    <span class="text-white/50">-</span>
    <input type="date" id="endFilter" value="<?= $endDate ?>" class="bg-green-950 border border-green-800 rounded-lg px-3 py-2 text-white">
    <button id="filterBtn" class="px-4 py-2 bg-brand-light text-green-950 font-bold rounded-lg hover:bg-green-300">
      🔍 Filter
    </button>
  </div>

  <div class="flex gap-3">
    <button id="addBtn"
      class="px-5 py-2 rounded-xl bg-green-400 text-green-950 font-bold">
      ➕ Add Reservation
    </button>

    <button id="extendBtn" disabled
      class="px-5 py-2 rounded-xl bg-blue-500/20 text-blue-300 opacity-40 cursor-not-allowed">
      ⏱ Extend +30 mins
    </button>

    <button id="billBtn" disabled
      class="px-5 py-2 rounded-xl bg-yellow-500/20 text-yellow-300 opacity-40 cursor-not-allowed">
      💰 Bill
    </button>

    <button id="voidBtn" disabled
      class="px-5 py-2 rounded-xl bg-red-500/20 text-red-300 opacity-40 cursor-not-allowed">
      ❌ Void
    </button>
  </div>
</div>

<form id="actionForm" method="post" class="hidden">
  <input type="hidden" name="reservation_id" id="reservationId">
</form>

<!-- TABLE -->
<div class="bg-white/5 border border-white/10 rounded-2xl overflow-hidden">
<table class="min-w-full text-sm">
<thead class="bg-black/40 text-green-300">
<tr>
  <th class="px-5 py-4">Reservation</th>
  <th class="px-5 py-4">Room / Table</th>
  <th class="px-5 py-4">Players</th>
  <th class="px-5 py-4">Time In</th>
  <th class="px-5 py-4">Time Out</th>
  <th class="px-5 py-4">Duration</th>
  <th class="px-5 py-4">KTV</th>
  <th class="px-5 py-4">Total</th>
  <th class="px-5 py-4">Down</th>
  <th class="px-5 py-4">Balance</th>
  <th class="px-5 py-4">Date</th>
</tr>
</thead>

<tbody class="divide-y divide-white/10">
<?php if (!$reservations): ?>
<tr>
  <td colspan="11" class="px-6 py-10 text-center text-white/50">
    No reservations found
  </td>
</tr>
<?php endif; ?>

<?php foreach ($reservations as $r):
  $players = array_values(array_filter([
    $r['player_1'],
    $r['player_2'],
    $r['player_3'],
    $r['player_4']
  ]));
  $balance = max(0, $r['total_cost'] - $r['downpayment']);
?>
<tr class="selectable hover:bg-white/10 cursor-pointer"
    data-id="<?= $r['reservation_id'] ?>">
<td class="px-5 py-4 font-mono">R-<?= $r['reservation_id'] ?></td>
<td class="px-5 py-4"><?= htmlspecialchars($r['table_name']) ?></td>
<td class="px-5 py-4">
  <span class="font-semibold"><?= htmlspecialchars($players[0]) ?></span>
  <?php if (count($players) > 1): ?>
    <span class="text-white/60">
      , <?= htmlspecialchars(implode(', ', array_slice($players, 1))) ?>
    </span>
  <?php endif; ?>
</td>
<td class="px-5 py-4"><?= date('h:i A', strtotime($r['time_in'])) ?></td>
<td class="px-5 py-4"><?= date('h:i A', strtotime($r['time_out'])) ?></td>
<td class="px-5 py-4"><?= duration($r['duration_minutes']) ?></td>
<td class="px-5 py-4"><?= $r['ktv_enabled'] ? 'Yes' : 'No' ?></td>
<td class="px-5 py-4 font-semibold">₱<?= number_format((float)$r['total_cost'],2) ?></td>
<td class="px-5 py-4">₱<?= number_format((float)$r['downpayment'],2) ?></td>
<td class="px-5 py-4 text-yellow-300">₱<?= number_format((float)$balance,2) ?></td>
<td class="px-5 py-4"><?= $r['reservation_date'] ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</main>

<!-- ADD RESERVATION MODAL -->
<div id="addModal" class="fixed inset-0 hidden items-center justify-center bg-black/60 z-50 p-4">
  <div class="bg-[#0f3d1e] w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-2xl p-6 border border-white/10 space-y-4">
    <h2 class="text-xl font-bold">Add Reservation</h2>
    <form action="<?= base_url('public/api/reservation/create.php') ?>" method="post" class="space-y-4">

      <input type="date" name="reservation_date" required class="w-full p-3 bg-green-950 border border-green-800 rounded-lg">

      <select name="table_id" id="tableSelect" required class="w-full p-3 bg-green-950 border border-green-800 rounded-lg">
        <option value="">Select Table / Room</option>
        <?php foreach ($tables as $t): ?>
        <option value="<?= $t['table_id'] ?>" data-ktv="<?= $t['supports_ktv'] ?>">
          <?= htmlspecialchars($t['name']) ?>
        </option>
        <?php endforeach; ?>
      </select>

      <input type="time" name="time_in" required class="w-full p-3 bg-green-950 border border-green-800 rounded-lg">

      <select name="duration_minutes" required class="w-full p-3 bg-green-950 border border-green-800 rounded-lg">
        <option value="">Select Duration</option>
        <option value="60">1 hour</option>
        <option value="90">1 hour 30 mins</option>
        <option value="120">2 hours</option>
        <option value="150">2 hours 30 mins</option>
        <option value="180">3 hours</option>
      </select>

      <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="ktv_enabled" id="ktvCheckbox" disabled>
        Enable KTV
      </label>

      <input type="number" name="downpayment" step="0.01" placeholder="Downpayment" class="w-full p-3 bg-green-950 border border-green-800 rounded-lg">

      <hr class="border-white/10">

      <input name="player_1" required placeholder="Player 1 (Main Contact)" class="w-full p-3 bg-green-950 border border-green-800 rounded-lg">
      <input name="player_2" placeholder="Player 2" class="w-full p-3 bg-green-950 border border-green-800 rounded-lg">
      <input name="player_3" placeholder="Player 3" class="w-full p-3 bg-green-950 border border-green-800 rounded-lg">
      <input name="player_4" placeholder="Player 4" class="w-full p-3 bg-green-950 border border-green-800 rounded-lg">

      <div class="flex justify-end gap-3 pt-4">
        <button type="button" id="closeAdd" class="px-4 py-2 bg-white/10 rounded-lg">Cancel</button>
        <button class="px-6 py-2 bg-green-400 text-green-950 rounded-lg font-bold">Save Reservation</button>
      </div>
    </form>
  </div>
</div>

<!-- BILL MODAL -->
<div id="billModal" class="fixed inset-0 hidden items-center justify-center bg-black/60 z-50 p-4">
  <div class="bg-[#0f3d1e] w-full max-w-md rounded-2xl p-6 border border-white/10 space-y-4">
    <h2 class="text-xl font-bold">Bill Reservation</h2>
    <div class="text-sm space-y-2">
      <div><span class="text-green-300">Customer:</span> <span id="billPlayer"></span></div>
      <div><span class="text-green-300">Duration:</span> <span id="billDuration"></span></div>
      <div><span class="text-green-300">Total:</span> ₱<span id="billTotal"></span></div>
      <div><span class="text-green-300">Downpayment:</span> ₱<span id="billDown"></span></div>
      <div class="font-semibold text-yellow-300">Balance: ₱<span id="billBalance"></span></div>
    </div>

    <hr class="border-white/10">

    <form action="<?= base_url('public/api/reservation/bill.php') ?>" method="post" class="space-y-4">
      <input type="hidden" name="reservation_id" id="billReservationId">

      <div class="space-y-2">
        <label class="text-sm text-green-300">Payment Amount</label>
        <input type="number" step="0.01" placeholder="Enter payment" id="paymentInput" class="w-full p-3 bg-green-950 border border-green-800 rounded-lg"/>
      </div>

      <div class="text-sm font-semibold text-green-300">
        Change: ₱<span id="billChange" class="text-white">0.00</span>
      </div>

      <div class="flex justify-end gap-3">
        <button type="button" id="closeBill" class="px-4 py-2 bg-white/10 rounded-lg">Cancel</button>
        <button class="px-6 py-2 bg-green-400 text-green-950 rounded-lg font-bold">Confirm Payment</button>
      </div>
    </form>
  </div>
</div>

<!-- JS (existing + new toasts) -->
<script>
/* Original reservation table & modal logic */
const rows = document.querySelectorAll('.selectable')
const reservationInput = document.getElementById('reservationId')
const extendBtn = document.getElementById('extendBtn')
const billBtn   = document.getElementById('billBtn')
const voidBtn   = document.getElementById('voidBtn')

rows.forEach(row => {
  row.onclick = () => {
    rows.forEach(r => r.classList.remove('bg-white/10'))
    row.classList.add('bg-white/10')
    reservationInput.value = row.dataset.id
    ;[extendBtn,billBtn,voidBtn].forEach(b => {
      b.disabled = false
      b.classList.remove('opacity-40','cursor-not-allowed')
    })
  }
})

extendBtn.onclick = () => {
  document.getElementById('actionForm').action =
    '<?= base_url("public/api/reservation/extend.php") ?>'
  document.getElementById('actionForm').submit()
}

voidBtn.onclick = () => {
  if (!confirm('Are you sure you want to VOID this reservation?')) return
  const form = document.getElementById('actionForm');
  form.action = '<?= base_url("public/api/reservation/void.php") ?>';
  form.submit();
}

/* FILTERS */
const startFilter = document.getElementById('startFilter');
const endFilter = document.getElementById('endFilter');

document.getElementById('todayBtn').onclick = () => {
  const today = new Date().toISOString().split('T')[0];
  startFilter.value = today;
  endFilter.value = today;
  window.location.href = `?start_date=${today}&end_date=${today}`;
}

document.getElementById('filterBtn').onclick = () => {
  window.location.href = `?start_date=${startFilter.value}&end_date=${endFilter.value}`;
}

/* ADD MODAL */
addBtn.onclick = () => addModal.classList.replace('hidden','flex')
closeAdd.onclick = () => addModal.classList.replace('flex','hidden')
addModal.onclick = e => { if (e.target === addModal) closeAdd.click() }

/* KTV toggle */
tableSelect.onchange = () => {
  ktvCheckbox.checked = false
  ktvCheckbox.disabled = tableSelect.selectedOptions[0].dataset.ktv !== '1'
}

/* BILL MODAL */
const billModal = document.getElementById('billModal')
billBtn.onclick = () => {
  const row = document.querySelector('.selectable.bg-white\\/10')
  if (!row) return
  const cells = row.children

  billPlayer.textContent   = cells[2].innerText
  billDuration.textContent = cells[5].innerText
  billTotal.textContent    = cells[7].innerText.replace('₱','')
  billDown.textContent     = cells[8].innerText.replace('₱','')
  billBalance.textContent  = cells[9].innerText.replace('₱','')
  billReservationId.value = reservationInput.value
  billModal.classList.replace('hidden','flex')

  const paymentInput = document.getElementById('paymentInput')
  const billChange   = document.getElementById('billChange')
  paymentInput?.addEventListener('input', () => {
    const payment = parseFloat(paymentInput.value || 0)
    const balance = parseFloat(billBalance.textContent.replace(/,/g,'')) || 0
    const change  = Math.max(0, payment - balance)
    billChange.textContent = change.toFixed(2)
  })
}
closeBill.onclick = () => billModal.classList.replace('flex','hidden')
billModal.onclick = e => { if (e.target === billModal) closeBill.click() }

/* ✅ Global Toast System + Validation */
document.addEventListener("DOMContentLoaded", () => {
  const container = document.createElement("div")
  container.id = "toast-container"
  Object.assign(container.style, {
    position: "fixed",
    top: "20px",
    right: "20px",
    zIndex: "9999"
  })
  document.body.appendChild(container)

  function showToast(message, type = "info") {
    const colors = { success: "#4CAF50", error: "#f44336", info: "#2196F3", warning: "#ff9800" }
    const toast = document.createElement("div")
    toast.textContent = message
    Object.assign(toast.style, {
      background: colors[type] || colors.info,
      color: "#fff",
      padding: "10px 20px",
      marginTop: "10px",
      borderRadius: "4px",
      boxShadow: "0 2px 6px rgba(0,0,0,0.2)",
      opacity: "1",
      transition: "opacity 0.5s ease-out"
    })
    container.appendChild(toast)
    setTimeout(() => { toast.style.opacity = "0"; setTimeout(() => toast.remove(), 500) }, 3000)
  }

  const params = new URLSearchParams(window.location.search)
  if (params.has("success")) showToast(params.get("success"), "success")
  if (params.has("error")) showToast(params.get("error"), "error")

  // ✅ Clean URL (remove error/success params but preserve filters)
  if (params.has('success') || params.has('error')) {
    const newParams = new URLSearchParams(window.location.search);
    newParams.delete('success');
    newParams.delete('error');
    const newUrl = newParams.toString() ? `${window.location.pathname}?${newParams}` : window.location.pathname;
    window.history.replaceState({}, document.title, newUrl);
  }

  // Frontend validation: Add Reservation form
  const addForm = document.querySelector('#addModal form')
  if (addForm) {
    addForm.addEventListener('submit', e => {
      const required = ["reservation_date", "table_id", "time_in", "duration_minutes", "player_1"]
      for (const field of required) {
        const input = addForm.querySelector(`[name="${field}"]`)
        if (!input || !input.value.trim()) {
          e.preventDefault()
          showToast(`Please fill in the ${field.replace('_', ' ')} field.`, "error")
          input?.focus()
          return false
        }
      }
    })
  }

  /* ✅ 5-Minute Remaining Time Toast (shared logic) */
const notified = new Set()
const toastContainer = document.getElementById('toast-container')

function showAlertToast(message) {
  const toast = document.createElement('div')
  toast.textContent = message
  Object.assign(toast.style, {
    background: '#ffeb3b',
    color: '#000',
    padding: '10px 20px',
    marginTop: '10px',
    borderRadius: '8px',
    fontWeight: '600',
    boxShadow: '0 2px 6px rgba(0,0,0,0.3)',
    transition: 'opacity 0.5s ease',
    opacity: '1'
  })
  toastContainer.appendChild(toast)
  setTimeout(() => toast.style.opacity = '0', 4000)
  setTimeout(() => toast.remove(), 4500)
}

async function checkEndingSoon() {
  try {
    const res = await fetch('<?= base_url("public/api/staff/status.php") ?>')
    if (!res.ok) return
    const data = await res.json()
    const now = new Date()

    data.forEach(item => {
      const end = new Date(item.end_time.replace(' ', 'T'))
      const diff = (end - now) / 60000 // minutes difference
      if (diff > 0 && diff <= 5 && !notified.has(item.name)) {
        notified.add(item.name)
        showAlertToast(`⚠ ${item.name} — only 5 minutes left!`)
      }
    })
  } catch (err) {
    console.error('Reservation time check failed:', err)
  }
}

checkEndingSoon()
setInterval(checkEndingSoon, 30000)


  // Billing form validation
  const billForm = document.querySelector('#billModal form')
  if (billForm) {
    billForm.addEventListener('submit', e => {
      const payment = billForm.querySelector('#paymentInput')
      const balance = parseFloat(document.getElementById('billBalance').textContent.replace(/,/g,'')) || 0
      const paymentValue = parseFloat(payment.value || 0)
      
      // Allow 0 payment only if balance is also 0 (fully paid via downpayment)
      if (paymentValue < 0 || (paymentValue === 0 && balance > 0)) {
        e.preventDefault()
        showToast('Please enter a valid payment amount.', 'error')
        payment?.focus()
      }
    })
  }
})
</script>
</body>
</html>
