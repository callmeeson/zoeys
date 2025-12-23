<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/middleware/auth.php';

if ($_SESSION['role'] !== 'super_admin') {
    http_response_code(403);
    exit('Super Admins only');
}

$pdo = require __DIR__ . '/../../src/config/database.php';

// Get current settings
$stmt = $pdo->query("SELECT * FROM system_settings WHERE setting_key LIKE 'backup_%'");
$settings = [];
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Default values
$backupEnabled = $settings['backup_enabled'] ?? '1';
$backupSchedule = $settings['backup_schedule'] ?? 'daily';
$backupRetentionDays = $settings['backup_retention_days'] ?? '30';
$backupEmailNotify = $settings['backup_email_notify'] ?? '0';
$backupEmailAddress = $settings['backup_email_address'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Backup Settings</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="<?= base_url('public/assets/js/tailwind.js') ?>"></script>
</head>
<body class="min-h-screen bg-[#0f3d1e] text-white">

<header class="px-6 py-4 border-b border-white/10 flex justify-between items-center">
    <h1 class="text-2xl font-bold flex items-center gap-2">⚙️ Backup Settings</h1>
    <a href="<?= base_url('public/admin/backup-manager.php') ?>" class="text-sm text-green-300 hover:underline">
        ← Back to Backup Manager
    </a>
</header>

<main class="p-6 max-w-4xl mx-auto space-y-6">

    <!-- INFO BANNER -->
    <div class="bg-blue-900/30 border border-blue-500/30 p-4 rounded-xl">
        <h3 class="font-bold text-blue-300 mb-2">📋 Windows Task Scheduler Setup Required</h3>
        <p class="text-sm text-blue-200/70 mb-3">
            For automated backups to work, you must configure Windows Task Scheduler.
        </p>
        <a href="<?= base_url('BACKUP_SETUP_GUIDE.md') ?>" target="_blank" 
           class="text-sm text-blue-300 hover:underline">
            📖 View Setup Guide
        </a>
    </div>

    <!-- SETTINGS FORM -->
    <form action="<?= base_url('public/api/admin/update-backup-settings.php') ?>" method="POST" 
          class="bg-white/5 border border-white/10 rounded-xl p-6 space-y-6">

        <!-- Backup Enabled -->
        <div>
            <label class="flex items-center gap-3 cursor-pointer">
                <input type="checkbox" name="backup_enabled" value="1" 
                       <?= $backupEnabled === '1' ? 'checked' : '' ?>
                       class="w-5 h-5 rounded bg-green-950/70 border-green-800">
                <div>
                    <span class="font-semibold text-lg">Enable Automated Backups</span>
                    <p class="text-sm text-white/60">Automatically create database backups on schedule</p>
                </div>
            </label>
        </div>

        <hr class="border-white/10">

        <!-- Backup Schedule -->
        <div>
            <label class="block text-sm text-green-300 mb-2">Backup Schedule</label>
            <select name="backup_schedule" 
                    class="w-full rounded-lg bg-green-950/70 border border-green-800 px-3 py-2">
                <option value="daily" <?= $backupSchedule === 'daily' ? 'selected' : '' ?>>Daily (2:00 AM)</option>
                <option value="weekly" <?= $backupSchedule === 'weekly' ? 'selected' : '' ?>>Weekly (Sunday 2:00 AM)</option>
                <option value="monthly" <?= $backupSchedule === 'monthly' ? 'selected' : '' ?>>Monthly (1st day, 2:00 AM)</option>
            </select>
            <p class="text-xs text-white/50 mt-1">⚠️ You must update Windows Task Scheduler manually to match this schedule</p>
        </div>

        <!-- Retention Period -->
        <div>
            <label class="block text-sm text-green-300 mb-2">Backup Retention Period</label>
            <div class="flex items-center gap-3">
                <input type="number" name="backup_retention_days" 
                       value="<?= htmlspecialchars($backupRetentionDays) ?>"
                       min="1" max="365" required
                       class="w-32 rounded-lg bg-green-950/70 border border-green-800 px-3 py-2">
                <span class="text-sm text-white/70">days</span>
            </div>
            <p class="text-xs text-white/50 mt-1">Backups older than this will be automatically deleted</p>
        </div>

        <hr class="border-white/10">

        <!-- Email Notifications -->
        <div>
            <label class="flex items-center gap-3 cursor-pointer mb-3">
                <input type="checkbox" name="backup_email_notify" value="1"
                       <?= $backupEmailNotify === '1' ? 'checked' : '' ?>
                       class="w-5 h-5 rounded bg-green-950/70 border-green-800"
                       onchange="document.getElementById('emailField').style.display = this.checked ? 'block' : 'none'">
                <div>
                    <span class="font-semibold">Email Notifications</span>
                    <p class="text-sm text-white/60">Receive email when backup completes or fails</p>
                </div>
            </label>

            <div id="emailField" style="display: <?= $backupEmailNotify === '1' ? 'block' : 'none' ?>">
                <label class="block text-sm text-green-300 mb-2">Email Address</label>
                <input type="email" name="backup_email_address" 
                       value="<?= htmlspecialchars($backupEmailAddress) ?>"
                       placeholder="admin@example.com"
                       class="w-full rounded-lg bg-green-950/70 border border-green-800 px-3 py-2">
                <p class="text-xs text-white/50 mt-1">⚠️ Requires PHP mail() configuration in php.ini</p>
            </div>
        </div>

        <!-- Save Button -->
        <div class="flex justify-end gap-3 pt-4">
            <a href="<?= base_url('public/admin/backup-manager.php') ?>" 
               class="px-5 py-2 rounded-lg bg-white/10 hover:bg-white/20 transition">
                Cancel
            </a>
            <button type="submit" 
                    class="px-5 py-2 rounded-lg bg-green-600 hover:bg-green-500 text-white font-bold transition">
                💾 Save Settings
            </button>
        </div>

    </form>

    <!-- QUICK ACTIONS -->
    <div class="bg-white/5 border border-white/10 rounded-xl p-6">
        <h3 class="font-bold text-lg mb-4">Quick Actions</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            
            <a href="<?= base_url('public/api/admin/test-backup-email.php') ?>" 
               class="p-4 bg-blue-500/10 border border-blue-500/30 rounded-lg hover:bg-blue-500/20 transition">
                <h4 class="font-semibold text-blue-300">📧 Test Email Notification</h4>
                <p class="text-xs text-white/60 mt-1">Send a test email to verify configuration</p>
            </a>

            <a href="<?= base_url('BACKUP_SETUP_GUIDE.md') ?>" target="_blank"
               class="p-4 bg-yellow-500/10 border border-yellow-500/30 rounded-lg hover:bg-yellow-500/20 transition">
                <h4 class="font-semibold text-yellow-300">📖 Setup Guide</h4>
                <p class="text-xs text-white/60 mt-1">View Windows Task Scheduler setup instructions</p>
            </a>

        </div>
    </div>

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
