<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/middleware/auth.php';

if ($_SESSION['role'] !== 'super_admin') {
    http_response_code(403);
    exit('Super Admins only');
}

$pdo = require __DIR__ . '/../../src/config/database.php';

// Get backup history
$stmt = $pdo->query("
    SELECT bh.*, u.username as created_by_user
    FROM backup_history bh
    LEFT JOIN users u ON u.user_id = bh.created_by
    ORDER BY bh.created_at DESC
    LIMIT 50
");
$backups = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get backup directory info
$backupDir = __DIR__ . '/../../backups/';
$diskSpace = disk_free_space($backupDir);
$totalSpace = disk_total_space($backupDir);
$usedSpace = $totalSpace - $diskSpace;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Backup Management</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="<?= base_url('public/assets/js/tailwind.js') ?>"></script>
</head>
<body class="min-h-screen bg-[#0f3d1e] text-white">

<header class="px-6 py-4 border-b border-white/10 flex justify-between items-center">
    <h1 class="text-2xl font-bold flex items-center gap-2">💾 Backup Management</h1>
    <a href="<?= base_url('public/admin/dashboard.php') ?>" class="text-sm text-green-300 hover:underline">
        ← Back to Dashboard
    </a>
</header>

<main class="p-6 max-w-7xl mx-auto space-y-6">

    <!-- INFO CARDS -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white/5 border border-white/10 rounded-xl p-5">
            <p class="text-sm text-green-300">Total Backups</p>
            <p class="text-3xl font-bold"><?= count($backups) ?></p>
        </div>
        <div class="bg-white/5 border border-white/10 rounded-xl p-5">
            <p class="text-sm text-green-300">Disk Space Used</p>
            <p class="text-3xl font-bold"><?= number_format($usedSpace / 1024 / 1024 / 1024, 2) ?> GB</p>
        </div>
        <div class="bg-white/5 border border-white/10 rounded-xl p-5">
            <p class="text-sm text-green-300">Disk Space Free</p>
            <p class="text-3xl font-bold"><?= number_format($diskSpace / 1024 / 1024 / 1024, 2) ?> GB</p>
        </div>
    </div>

    <!-- ACTIONS -->
    <div class="bg-blue-900/20 border border-blue-500/30 p-5 rounded-xl flex flex-wrap gap-4 items-center justify-between">
        <div>
            <h3 class="font-bold text-blue-300 text-lg">Quick Actions</h3>
            <p class="text-sm text-blue-200/70">Manage your database backups</p>
        </div>
        <div class="flex gap-3">
            <a href="<?= base_url('public/api/admin/create-backup.php') ?>" 
               class="px-5 py-2 bg-green-600 hover:bg-green-500 text-white rounded-lg font-bold transition">
                🆕 Create Backup Now
            </a>
            <a href="<?= base_url('public/admin/backup-settings.php') ?>" 
               class="px-5 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-lg font-bold transition">
                ⚙️ Schedule Settings
            </a>
        </div>
    </div>

    <!-- BACKUP HISTORY -->
    <section class="bg-white/5 border border-white/10 rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-white/10 flex justify-between items-center">
            <h2 class="text-xl font-bold">Backup History</h2>
        </div>
        
        <table class="min-w-full text-sm text-left">
            <thead class="bg-black/30 text-green-300">
                <tr>
                    <th class="px-4 py-3">Filename</th>
                    <th class="px-4 py-3">Size</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Created By</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/10">
                <?php if (empty($backups)): ?>
                    <tr><td colspan="6" class="px-6 py-8 text-center text-white/50">No backups found. Create your first backup!</td></tr>
                <?php else: ?>
                    <?php foreach ($backups as $backup): ?>
                    <tr class="hover:bg-white/5">
                        <td class="px-4 py-3 font-mono text-xs"><?= htmlspecialchars($backup['filename']) ?></td>
                        <td class="px-4 py-3"><?= number_format($backup['file_size'] / 1024 / 1024, 2) ?> MB</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs <?= $backup['backup_type'] === 'scheduled' ? 'bg-blue-500/20 text-blue-300' : 'bg-green-500/20 text-green-300' ?>">
                                <?= ucfirst($backup['backup_type']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3"><?= htmlspecialchars($backup['created_by_user'] ?? 'System') ?></td>
                        <td class="px-4 py-3 text-white/70"><?= date('M d, Y h:i A', strtotime($backup['created_at'])) ?></td>
                        <td class="px-4 py-3 flex gap-2">
                            <a href="<?= base_url('public/api/admin/download-backup.php?id=' . $backup['backup_id']) ?>" 
                               class="px-3 py-1 bg-blue-500/20 text-blue-300 rounded text-xs hover:bg-blue-500/30">
                                ⬇ Download
                            </a>
                            <button onclick="confirmRestore(<?= $backup['backup_id'] ?>, '<?= htmlspecialchars($backup['filename']) ?>')"
                                    class="px-3 py-1 bg-yellow-500/20 text-yellow-300 rounded text-xs hover:bg-yellow-500/30">
                                🔄 Restore
                            </button>
                            <button onclick="confirmDelete(<?= $backup['backup_id'] ?>)"
                                    class="px-3 py-1 bg-red-500/20 text-red-300 rounded text-xs hover:bg-red-500/30">
                                🗑️ Delete
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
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

function confirmRestore(id, filename) {
    if (confirm(`⚠️ WARNING: This will restore the database to:\n\n${filename}\n\nAll current data will be replaced!\n\nAre you absolutely sure?`)) {
        window.location.href = '<?= base_url("public/api/admin/restore-backup.php?id=") ?>' + id;
    }
}

function confirmDelete(id) {
    if (confirm('Delete this backup file? This cannot be undone.')) {
        window.location.href = '<?= base_url("public/api/admin/delete-backup.php?id=") ?>' + id;
    }
}
</script>

</body>
</html>
