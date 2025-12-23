<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
if (!in_array($_SESSION['role'], ['admin', 'super_admin'])) exit('Admins only');

$pdo = require __DIR__ . '/../../src/config/database.php';

$stmt = $pdo->query(
  'SELECT t.table_id, t.name, t.type, t.supports_ktv, t.is_active,
          p.regular_price, p.ktv_price
   FROM tables t
   LEFT JOIN table_prices p ON p.table_id = t.table_id
   ORDER BY t.created_at ASC'
);
$tables = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Price Management</title>
<script src="<?= base_url('public/assets/js/tailwind.js') ?>"></script>
</head>

<body class="min-h-screen bg-[#0f3d1e] text-white">

<!-- HEADER -->
<header class="px-6 py-4 border-b border-white/10 flex justify-between items-center">
  <h1 class="text-2xl font-bold">Price Management</h1>
  <a href="<?= base_url('public/admin/dashboard.php') ?>"
     class="text-green-300 hover:underline">
    ← Back to Dashboard
  </a>
</header>

<main class="p-6 max-w-7xl mx-auto space-y-6">

<!-- ACTION BAR -->
<div class="flex justify-between items-center">
  <p class="text-green-300 text-sm">
    Manage walk-in tables, VIP tables, and KTV rooms
  </p>

  <button id="addBtn"
    class="px-5 py-2 rounded-xl bg-green-400 text-green-950 font-semibold hover:bg-green-300 transition">
    ➕ Add Table / Room
  </button>
</div>

<!-- TABLE CARD -->
<section class="bg-white/5 border border-white/10 rounded-2xl overflow-x-auto">

<table class="min-w-full text-sm">
<thead class="bg-black/30 text-green-300">
<tr>
  <th class="px-4 py-3 text-left">Name</th>
  <th class="px-4 py-3 text-left">Type</th>
  <th class="px-4 py-3 text-left">Regular ₱</th>
  <th class="px-4 py-3 text-left">KTV ₱</th>
  <th class="px-4 py-3 text-left">Status</th>
  <th class="px-4 py-3 text-left">Actions</th>
</tr>
</thead>

<tbody class="divide-y divide-white/10">
<?php foreach ($tables as $t): ?>
<tr class="hover:bg-white/5 transition">
  <td class="px-4 py-3 font-medium">
    <?= htmlspecialchars($t['name']) ?>
  </td>

  <td class="px-4 py-3 capitalize">
    <?= $t['type'] ?>
  </td>

  <td class="px-4 py-3">
    ₱<?= number_format($t['regular_price'], 2) ?>
  </td>

  <td class="px-4 py-3">
    <?= $t['supports_ktv']
        ? '₱' . number_format($t['ktv_price'], 2)
        : '—' ?>
  </td>

  <td class="px-4 py-3">
    <span class="px-2 py-1 rounded-full text-xs font-semibold
      <?= $t['is_active']
        ? 'bg-green-500/20 text-green-300'
        : 'bg-red-500/20 text-red-300' ?>">
      <?= $t['is_active'] ? 'Active' : 'Inactive' ?>
    </span>
  </td>

  <td class="px-4 py-3 flex gap-2">

    <button
      class="editBtn px-3 py-1 rounded-lg bg-blue-500/20 text-blue-300 hover:bg-blue-500/30"
      data-id="<?= $t['table_id'] ?>"
      data-name="<?= htmlspecialchars($t['name']) ?>"
      data-type="<?= $t['type'] ?>"
      data-ktv="<?= $t['supports_ktv'] ?>"
      data-regular="<?= $t['regular_price'] ?>"
      data-ktvprice="<?= $t['ktv_price'] ?>">
      Edit
    </button>

    <form action="<?= base_url('public/api/prices/toggle.php') ?>" method="post">
      <input type="hidden" name="table_id" value="<?= $t['table_id'] ?>">
      <button
        class="px-3 py-1 rounded-lg bg-yellow-500/20 text-yellow-300 hover:bg-yellow-500/30">
        Toggle
      </button>
    </form>

    <form action="<?= base_url('public/api/prices/remove.php') ?>" method="post"
          onsubmit="return confirm('Remove this table?')">
      <input type="hidden" name="table_id" value="<?= $t['table_id'] ?>">
      <button
        class="px-3 py-1 rounded-lg bg-red-500/20 text-red-300 hover:bg-red-500/30">
        Remove
      </button>
    </form>

  </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</section>

</main>

<!-- MODAL -->
<div id="modal"
  class="fixed inset-0 hidden items-center justify-center bg-black/70 z-50">

<div class="bg-[#0f3d1e] border border-white/10 rounded-2xl w-full max-w-lg p-6 space-y-4">

<h2 id="modalTitle" class="text-xl font-bold">Add Table / Room</h2>

<form id="form"
  action="<?= base_url('public/api/prices/create.php') ?>"
  method="post"
  class="space-y-4">

<input type="hidden" name="table_id" id="tableId">

<input name="name" id="name" required
 placeholder="Table / Room Name"
 class="w-full rounded-lg bg-green-950/70 border border-green-800 px-4 py-2">

<select name="type" id="type" required
 class="w-full rounded-lg bg-green-950/70 border border-green-800 px-4 py-2">
  <option value="">Select Type</option>
  <option value="walkin">Walk-in</option>
  <option value="reservation">Reservation</option>
</select>

<label class="flex items-center gap-2 text-sm">
  <input type="checkbox" id="supportsKtv" name="supports_ktv">
  Supports KTV
</label>

<input name="regular_price" id="regular" type="number" step="0.01" required
 placeholder="Regular Price"
 class="w-full rounded-lg bg-green-950/70 border border-green-800 px-4 py-2">

<input name="ktv_price" id="ktvPrice" type="number" step="0.01"
 placeholder="KTV Price"
 class="w-full rounded-lg bg-green-950/70 border border-green-800 px-4 py-2">

<div class="flex justify-end gap-3 pt-3">
<button type="button" id="closeModal"
 class="px-4 py-2 rounded-lg bg-white/10 hover:bg-white/20">
 Cancel
</button>

<button
 class="px-5 py-2 rounded-lg bg-green-400 text-green-950 font-semibold hover:bg-green-300">
 Save
</button>
</div>

</form>
</div>
</div>

<!-- JS -->
<script>
const modal = document.getElementById('modal')
const form = document.getElementById('form')
const supportsKtv = document.getElementById('supportsKtv')
const ktvPrice = document.getElementById('ktvPrice')

document.getElementById('addBtn').onclick = () => {
  form.action = '<?= base_url("public/api/prices/create.php") ?>'
  form.reset()
  modal.classList.replace('hidden','flex')
}

document.querySelectorAll('.editBtn').forEach(btn => {
  btn.onclick = () => {
    form.action = '<?= base_url("public/api/prices/update.php") ?>'
    tableId.value = btn.dataset.id
    name.value = btn.dataset.name
    type.value = btn.dataset.type
    supportsKtv.checked = btn.dataset.ktv == 1
    regular.value = btn.dataset.regular
    ktvPrice.value = btn.dataset.ktvprice || ''
    ktvPrice.disabled = !supportsKtv.checked
    modal.classList.replace('hidden','flex')
  }
})

document.getElementById('closeModal').onclick = () =>
  modal.classList.replace('flex','hidden')

supportsKtv.onchange = () => {
  ktvPrice.disabled = !supportsKtv.checked
  if (!supportsKtv.checked) ktvPrice.value = ''
}
</script>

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
