<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/middleware/auth.php';

if (!in_array($_SESSION['role'], ['staff', 'admin', 'super_admin'])) {
    http_response_code(403);
    exit('Access denied');
}

$pdo = require __DIR__ . '/../../src/config/database.php';

$tables = $pdo->query(
  "SELECT t.table_id, t.name, p.regular_price
   FROM tables t
   JOIN table_prices p ON p.table_id = t.table_id
   WHERE t.type='walkin' AND t.is_active=1
   ORDER BY t.name"
)->fetchAll();

$sessions = $pdo->query(
  "SELECT ws.*, t.name AS table_name
   FROM walkin_sessions ws
   JOIN tables t ON t.table_id = ws.table_id
   WHERE ws.status='active'
   ORDER BY ws.start_time ASC"
)->fetchAll();

function duration($m){ return intdiv($m,60).'h '.($m%60).'m'; }
$toast = $_GET['toast'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Walk-in Sessions</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="<?= base_url('public/assets/js/tailwind.js') ?>"></script>
</head>

<body class="min-h-screen bg-[#0f3d1e] text-white">

<!-- HEADER -->
<header class="px-8 py-5 border-b border-white/10 flex justify-between items-center">
  <div>
    <h1 class="text-2xl font-bold">Walk-in Sessions</h1>
    <p class="text-sm text-green-300">Active tables & ongoing games</p>
  </div>
  <a href="<?= base_url('public/staff/dashboard.php') ?>"
     class="text-sm text-green-300 hover:underline">
    ← Back to Dashboard
  </a>
</header>

<main class="p-8 max-w-7xl mx-auto space-y-6">

<!-- ACTION BAR -->
<div class="flex flex-wrap items-center justify-between gap-4">

  <button id="addBtn"
    class="flex items-center gap-2 bg-green-400 text-green-950
           px-6 py-3 rounded-xl font-bold shadow hover:bg-green-300">
    ➕ Add Session
  </button>

  <div class="flex gap-3">
    <button id="extendBtn" disabled
      class="px-5 py-2 rounded-lg bg-blue-500/20 text-blue-300
             opacity-40 cursor-not-allowed">
      ⏱ Extend
    </button>

    <button id="billBtn" disabled
      class="px-5 py-2 rounded-lg bg-yellow-500/20 text-yellow-300
             opacity-40 cursor-not-allowed">
      💰 Bill
    </button>

    <button id="voidBtn" disabled
      class="px-5 py-2 rounded-lg bg-red-500/20 text-red-300
             opacity-40 cursor-not-allowed">
      ❌ Void
    </button>
  </div>
</div>

<form id="actionForm" method="post" class="hidden">
  <input type="hidden" name="session_id" id="sessionId">
  <input type="hidden" name="amount_paid" id="amountPaid">
</form>

<!-- TABLE -->
<div class="bg-white/5 border border-white/10 rounded-2xl overflow-hidden">

<table class="min-w-full text-sm">
<thead class="bg-black/40 text-green-300">
<tr>
  <th class="px-5 py-4">Session</th>
  <th class="px-5 py-4">Table</th>
  <th class="px-5 py-4">Players</th>
  <th class="px-5 py-4">Start</th>
  <th class="px-5 py-4">End</th>
  <th class="px-5 py-4">Time</th>
  <th class="px-5 py-4 text-right">Cost</th>
</tr>
</thead>

<tbody class="divide-y divide-white/10">

<?php if(!$sessions): ?>
<tr>
  <td colspan="7" class="px-6 py-10 text-center text-white/50">
    No active walk-in sessions
  </td>
</tr>
<?php endif; ?>

<?php foreach($sessions as $s): ?>
<tr class="selectable cursor-pointer transition hover:bg-white/10"
 data-id="<?= $s['session_id'] ?>"
 data-player="<?= htmlspecialchars($s['player_1']) ?>"
 data-duration="<?= duration($s['duration_minutes']) ?>"
 data-cost="<?= number_format((float)$s['total_cost'], 2, '.', '') ?>">

<td class="px-5 py-4 font-mono">W-<?= $s['session_id'] ?></td>
<td class="px-5 py-4"><?= htmlspecialchars($s['table_name']) ?></td>
<td class="px-5 py-4 truncate max-w-xs">
<?= htmlspecialchars(implode(', ',array_filter([
 $s['player_1'],$s['player_2'],$s['player_3'],$s['player_4']
]))) ?>
</td>
<td class="px-5 py-4"><?= date('h:i A',strtotime($s['start_time'])) ?></td>
<td class="px-5 py-4"><?= date('h:i A',strtotime($s['end_time'])) ?></td>
<td class="px-5 py-4"><?= duration($s['duration_minutes']) ?></td>
<td class="px-5 py-4 text-right font-bold">
₱<?= number_format((float)$s['total_cost'], 2) ?>
</td>
</tr>
<?php endforeach; ?>

</tbody>
</table>
</div>
</main>

<!-- ADD MODAL -->
<div id="addModal"
 class="fixed inset-0 hidden items-center justify-center bg-black/60 z-50">

<div class="bg-[#0f3d1e] w-full max-w-lg rounded-2xl p-6 border border-white/10">
<h2 class="text-xl font-bold mb-4">New Walk-in Session</h2>

<form action="<?= base_url('public/api/walkin/create.php') ?>" method="post" class="space-y-4">

<select name="table_id" required
 class="w-full p-3 rounded-lg bg-green-950 border border-green-800">
<option value="">Select Table</option>
<?php foreach($tables as $t): ?>
<option value="<?= $t['table_id'] ?>">
<?= htmlspecialchars($t['name']) ?> — ₱<?= number_format((float)$t['regular_price'], 2) ?>/hr
</option>
<?php endforeach; ?>
</select>

<div class="grid grid-cols-2 gap-3">
<select name="hours" class="p-3 rounded-lg bg-green-950 border border-green-800">
<option value="0">0 hours</option>
<option value="1" selected>1 hour</option>
<option value="2">2 hours</option>
<option value="3">3 hours</option>
</select>

<select name="minutes" class="p-3 rounded-lg bg-green-950 border border-green-800">
<option value="0">00 mins</option>
<option value="30">30 mins</option>
</select>
</div>

<input name="player_1" required placeholder="Player 1 (required)"
 class="w-full p-3 rounded-lg bg-green-950 border border-green-800">

<input name="player_2" placeholder="Player 2"
 class="w-full p-3 rounded-lg bg-green-950 border border-green-800">

<input name="player_3" placeholder="Player 3"
 class="w-full p-3 rounded-lg bg-green-950 border border-green-800">

<input name="player_4" placeholder="Player 4"
 class="w-full p-3 rounded-lg bg-green-950 border border-green-800">

<div class="flex justify-end gap-3 pt-4">
<button type="button" id="closeAdd"
 class="px-4 py-2 bg-white/10 rounded-lg">
Cancel
</button>
<button
 class="px-6 py-2 bg-green-400 text-green-950 rounded-lg font-bold">
Save
</button>
</div>
</form>
</div>
</div>

<!-- BILL MODAL -->
<div id="billModal"
 class="fixed inset-0 hidden items-center justify-center bg-black/60 z-50">

<div class="bg-[#0f3d1e] w-full max-w-md rounded-2xl p-6 border border-white/10 space-y-4">

<h2 class="text-xl font-bold">Billing Summary</h2>

<div class="space-y-1 text-sm">
<div>Player: <span id="billPlayer"></span></div>
<div>Total Time: <span id="billTime"></span></div>
<div class="text-lg font-bold">Total: ₱<span id="billCost"></span></div>
</div>

<input id="paymentInput" type="number"
 placeholder="Payment amount"
 class="w-full p-3 rounded-lg bg-green-950 border border-green-800">

<div class="text-lg font-semibold">
Change: <span id="billChange" class="text-green-400">₱0.00</span>
</div>

<div class="flex justify-end gap-3 pt-4">
<button id="cancelBill" class="px-4 py-2 bg-white/10 rounded-lg">Cancel</button>
<button id="confirmBill"
 class="px-6 py-2 bg-green-400 text-green-950 rounded-lg font-bold">
Confirm
</button>
</div>
</div>
</div>

<!-- ✅ Toast container -->
<div id="toast-container" class="fixed top-5 right-5 z-50 space-y-2"></div>

<?php if($toast): ?>
<div id="toast"
 class="fixed bottom-6 right-6 bg-green-400 text-green-950
        px-6 py-3 rounded-xl shadow-xl">
<?= ucfirst($toast) ?> successful
</div>
<?php endif; ?>

<script>
const rows=document.querySelectorAll('.selectable')
const buttons=[extendBtn,billBtn,voidBtn]
let selected=null,cost=0

rows.forEach(r=>{
 r.onclick=()=>{
  rows.forEach(x=>x.classList.remove('bg-white/10'))
  r.classList.add('bg-white/10')
  sessionId.value=r.dataset.id
  cost=parseFloat(r.dataset.cost)
  buttons.forEach(b=>{
    b.disabled=false
    b.classList.remove('opacity-40','cursor-not-allowed')
  })
  selected=r
 }
})

extendBtn.onclick=()=>submit('<?= base_url("public/api/walkin/extend.php") ?>')
voidBtn.onclick=()=>{
  if(confirm('Are you sure you want to VOID this session?')) {
    submit('<?= base_url("public/api/walkin/void.php") ?>')
  }
}

billBtn.onclick=()=>{
 billPlayer.textContent=selected.dataset.player
 billTime.textContent=selected.dataset.duration
 billCost.textContent=cost.toFixed(2)
 paymentInput.value=''
 billChange.textContent='₱0.00'
 billModal.classList.replace('hidden','flex')
}

paymentInput.oninput=()=>{
 const p=parseFloat(paymentInput.value)||0
 billChange.textContent='₱'+Math.max(0,p-cost).toFixed(2)
}

confirmBill.onclick=()=>{
 if((parseFloat(paymentInput.value)||0)<cost)
  return showToast('⚠ Insufficient payment.')
 amountPaid.value=paymentInput.value
 submit('<?= base_url("public/api/walkin/bill.php") ?>')
}

function submit(url){ actionForm.action=url; actionForm.submit(); }

addBtn.onclick=()=>addModal.classList.replace('hidden','flex')
closeAdd.onclick=()=>addModal.classList.replace('flex','hidden')
cancelBill.onclick=()=>billModal.classList.replace('flex','hidden')

const toast=document.getElementById('toast')
if(toast) setTimeout(()=>toast.remove(),3000)

// ✅ Toast + 5-min alert system
const toastContainer = document.getElementById('toast-container');
const notified = new Set();

function showToast(message, type = 'info') {
  const colors = { success: 'bg-green-500 text-white', error: 'bg-red-500 text-white', info: 'bg-blue-500 text-white', warning: 'bg-yellow-400 text-black' };
  const toast = document.createElement('div');
  toast.textContent = message;
  toast.className = `${colors[type] || colors.info} px-6 py-3 rounded-xl shadow-xl font-bold transition-all duration-500 transform translate-y-0 opacity-100`;
  toastContainer.appendChild(toast);
  
  // Animate in
  requestAnimationFrame(() => {
    toast.classList.add('translate-y-2');
  });

  setTimeout(() => {
    toast.classList.add('opacity-0', 'translate-y-full');
    setTimeout(() => toast.remove(), 500);
  }, 4000);
}

// Check URL params for toasts
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.has('success')) showToast(urlParams.get('success'), 'success');
if (urlParams.has('error')) showToast(urlParams.get('error'), 'error');
if (urlParams.has('toast')) showToast(urlParams.get('toast'), 'success');

// Clean URL
if (urlParams.has('success') || urlParams.has('error') || urlParams.has('toast')) {
  window.history.replaceState({}, document.title, window.location.pathname);
}

async function checkTimeLeft() {
  try {
    const res = await fetch('<?= base_url("public/api/staff/status.php") ?>');
    if (!res.ok) return;
    const data = await res.json();
    const now = new Date();
    data.forEach(item => {
      const end = new Date(item.end_time.replace(' ', 'T'));
      const diff = (end - now) / 1000 / 60;
      if (diff > 0 && diff <= 5 && !notified.has(item.name)) {
        notified.add(item.name);
        showToast(`⚠ ${item.name} — only 5 minutes left!`);
      }
    });
  } catch (err) {
    console.error('Status check failed:', err);
  }
}

checkTimeLeft();
setInterval(checkTimeLeft, 30000);
</script>

</body>
</html>
