<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/middleware/auth.php';

if (!in_array($_SESSION['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    exit('Admins only');
}

$pdo = require __DIR__ . '/../../src/config/database.php';

$stmt = $pdo->query(
    'SELECT user_id, username, first_name, last_name, role, is_active
     FROM users
     ORDER BY created_at DESC'
);

$users = $stmt->fetchAll();
$toast = $_GET['toast'] ?? null;
$error = $_GET['error'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>User Management</title>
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

<!-- HEADER -->
<header class="px-6 py-4 border-b border-white/10 flex justify-between items-center">
  <h1 class="text-2xl font-bold">User Management</h1>
  <a href="<?= base_url('public/admin/dashboard.php') ?>"
     class="text-sm text-green-300 hover:underline">
    ← Back to Dashboard
  </a>
</header>

<main class="p-6 space-y-6 max-w-7xl mx-auto">

  <!-- ACTION BAR -->
  <section class="flex justify-between items-center">
    <p class="text-green-300 text-sm">Manage staff and admin accounts</p>

    <button id="openAddModal"
      class="px-5 py-2 rounded-lg bg-brand-light text-green-950 font-semibold hover:bg-green-400">
      ➕ Add User
    </button>
  </section>

  <!-- USERS TABLE -->
  <section class="bg-white/5 border border-white/10 rounded-xl overflow-x-auto">
    <table class="min-w-full text-sm text-left">
      <thead class="bg-black/30 text-green-300">
        <tr>
          <th class="px-4 py-3">User ID</th>
          <th class="px-4 py-3">Username</th>
          <th class="px-4 py-3">Name</th>
          <th class="px-4 py-3">Role</th>
          <th class="px-4 py-3">Status</th>
          <th class="px-4 py-3">Actions</th>
        </tr>
      </thead>

      <tbody class="divide-y divide-white/10">
      <?php foreach ($users as $u): ?>
        <tr class="hover:bg-white/5">
          <td class="px-4 py-3"><?= $u['user_id'] ?></td>

          <td class="px-4 py-3"><?= htmlspecialchars($u['username']) ?></td>

          <td class="px-4 py-3">
            <?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) ?>
          </td>

          <td class="px-4 py-3">
            <span class="px-2 py-0.5 rounded-full text-xs
              <?= $u['role'] === 'super_admin' ? 'bg-purple-700 text-white' : 
                  ($u['role'] === 'admin' ? 'bg-red-600 text-white' : 'bg-blue-600 text-white') ?>">
              <?= ucfirst(str_replace('_', ' ', $u['role'])) ?>
            </span>
          </td>

          <td class="px-4 py-3">
            <?= $u['is_active']
              ? '<span class="text-green-400">Active</span>'
              : '<span class="text-red-400">Inactive</span>' ?>
          </td>

          <td class="px-4 py-3 flex gap-2">

            <!-- EDIT -->
            <button
              class="editBtn text-xs px-3 py-1 rounded bg-white/10 hover:bg-white/20"
              data-id="<?= $u['user_id'] ?>"
              data-first="<?= htmlspecialchars($u['first_name']) ?>"
              data-last="<?= htmlspecialchars($u['last_name']) ?>"
              data-username="<?= htmlspecialchars($u['username']) ?>"
              data-role="<?= $u['role'] ?>">
              Edit
            </button>

            <!-- ACTIVATE / DEACTIVATE -->
            <form action="<?= base_url('public/api/users/toggle.php') ?>" method="post">
              <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
              <button
                class="text-xs px-3 py-1 rounded
                <?= $u['is_active']
                  ? 'bg-red-500/20 text-red-300'
                  : 'bg-green-500/20 text-green-300' ?>">
                <?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>
              </button>
            </form>

          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>

  <!-- ADD / EDIT MODAL -->
  <div id="userModal"
       class="fixed inset-0 hidden items-center justify-center bg-black/60 z-50">

    <div class="bg-brand-dark border border-white/10 rounded-2xl w-full max-w-lg p-6 space-y-5">

      <div class="flex justify-between items-center">
        <h2 id="modalTitle" class="text-xl font-bold">Add User</h2>
        <button id="closeModal" class="text-white/60 hover:text-white">✕</button>
      </div>

      <form id="userForm"
            action="<?= base_url('public/api/users/create.php') ?>"
            method="post"
            class="space-y-4">

        <input type="hidden" name="user_id" id="userId">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="text-sm text-green-300">First Name</label>
            <input id="firstName" name="first_name" required
              class="w-full mt-1 rounded-lg bg-green-950/70 border border-green-800 px-3 py-2">
          </div>

          <div>
            <label class="text-sm text-green-300">Last Name</label>
            <input id="lastName" name="last_name" required
              class="w-full mt-1 rounded-lg bg-green-950/70 border border-green-800 px-3 py-2">
          </div>
        </div>

        <div>
          <label class="text-sm text-green-300">Username</label>
          <input id="username" name="username" required
            class="w-full mt-1 rounded-lg bg-green-950/70 border border-green-800 px-3 py-2">
        </div>

        <div>
          <label class="text-sm text-green-300">Password</label>
          <input type="password" name="password"
            placeholder="Leave blank to keep current password"
            class="w-full mt-1 rounded-lg bg-green-950/70 border border-green-800 px-3 py-2">
        </div>

        <div>
          <label class="text-sm text-green-300">Role</label>
          <select id="role" name="role" required
            class="w-full mt-1 rounded-lg bg-green-950/70 border border-green-800 px-3 py-2">
            <option value="">Select role</option>
            <option value="staff">Staff</option>
            <?php if ($_SESSION['role'] === 'super_admin'): ?>
            <option value="admin">Admin</option>
            <?php endif; ?>
          </select>
        </div>

        <div class="flex justify-end gap-3 pt-4">
          <button type="button" id="cancelModal"
            class="px-4 py-2 rounded-lg bg-white/10 hover:bg-white/20">
            Cancel
          </button>

          <button type="submit"
            class="px-5 py-2 rounded-lg bg-brand-light text-green-950 font-semibold hover:bg-green-400">
            Save
          </button>
        </div>

      </form>
    </div>
  </div>
</main>

<!-- ✅ Toast Container + Form Logic -->
<!-- Toast Messages -->
<?php if($toast): ?>
<div id="toast" class="fixed bottom-6 right-6 bg-green-500 text-white px-6 py-3 rounded-xl shadow-xl z-50 transition-opacity">
    ✅ <?= htmlspecialchars(ucfirst($toast)) ?>
</div>
<?php endif; ?>

<?php if($error): ?>
<div id="toast-error" class="fixed bottom-6 right-6 bg-red-500 text-white px-6 py-3 rounded-xl shadow-xl z-50 transition-opacity">
    ⚠ <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<script>
    // Auto-hide toasts
    const toast = document.getElementById('toast');
    const toastError = document.getElementById('toast-error');
    if (toast) setTimeout(() => { toast.classList.add('opacity-0'); setTimeout(() => toast.remove(), 500); }, 3000);
    if (toastError) setTimeout(() => { toastError.classList.add('opacity-0'); setTimeout(() => toastError.remove(), 500); }, 4000);

const modal = document.getElementById('userModal')
const form = document.getElementById('userForm')
const openAddBtn = document.getElementById('openAddModal')
const closeBtn = document.getElementById('closeModal')
const cancelBtn = document.getElementById('cancelModal')
const modalTitle = document.getElementById('modalTitle')

const userId = document.getElementById('userId')
const firstName = document.getElementById('firstName')
const lastName = document.getElementById('lastName')
const username = document.getElementById('username')
const role = document.getElementById('role')

function openAdd() {
  modalTitle.textContent = 'Add User'
  form.action = '<?= base_url("public/api/users/create.php") ?>'
  form.reset()
  userId.value = ''
  modal.classList.replace('hidden', 'flex')
}

function openEdit(btn) {
  modalTitle.textContent = 'Edit User'
  form.action = '<?= base_url("public/api/users/update.php") ?>'
  userId.value = btn.dataset.id
  firstName.value = btn.dataset.first
  lastName.value = btn.dataset.last
  username.value = btn.dataset.username
  role.value = btn.dataset.role
  modal.classList.replace('hidden', 'flex')
}

function closeModal() {
  modal.classList.replace('flex', 'hidden')
}

openAddBtn.onclick = openAdd
closeBtn.onclick = cancelBtn.onclick = closeModal

document.querySelectorAll('.editBtn').forEach(btn => {
  btn.onclick = () => openEdit(btn)
})

modal.onclick = e => { if (e.target === modal) closeModal() }

/* ✅ Toast Notification System */
document.addEventListener("DOMContentLoaded", () => {
  const container = document.createElement("div")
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

  // Frontend validation
  form.addEventListener('submit', e => {
    const required = ["first_name", "last_name", "username", "role"]
    for (const field of required) {
      const input = form.querySelector(`[name="${field}"]`)
      if (!input || !input.value.trim()) {
        e.preventDefault()
        showToast(`Please fill in the ${field.replace('_',' ')} field.`, 'error')
        input?.focus()
        return false
      }
    }
  })
})
</script>

</body>
</html>
