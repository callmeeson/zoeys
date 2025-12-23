<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/utils/Settings.php';

if ($_SESSION['role'] !== 'super_admin') {
    http_response_code(403);
    exit('Super Admins only');
}

$toast = $_GET['success'] ?? null; // API uses 'success' param here
$error   = $_GET['error'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Global Settings</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="<?= base_url('public/assets/js/tailwind.js') ?>"></script>
</head>
<body class="min-h-screen bg-[#0f3d1e] text-white">

<header class="px-6 py-4 border-b border-white/10 flex justify-between items-center">
    <h1 class="text-2xl font-bold">⚠️ Maintenance Mode</h1>
    <a href="<?= base_url('public/admin/dashboard.php') ?>" class="text-sm text-green-300 hover:underline">
        ← Back to Dashboard
    </a>
</header>

<main class="p-6 max-w-2xl mx-auto space-y-6">

    <?php if ($success): ?>
        <div class="bg-green-500/20 text-green-300 p-4 rounded-xl border border-green-500/30">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="bg-red-500/20 text-red-300 p-4 rounded-xl border border-red-500/30">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form action="<?= base_url('public/api/admin/settings/update.php') ?>" method="POST" class="space-y-6">
        
        <!-- SYSTEM CONTROL -->
        <section class="bg-white/5 border border-white/10 rounded-xl p-6 space-y-4">
            <h2 class="text-lg font-semibold text-red-300 border-b border-white/10 pb-2">System Status</h2>
            
            <div class="flex items-center justify-between">
                <div>
                    <span class="block font-medium">Maintenance Mode</span>
                    <p class="text-xs text-white/50">Prevent staff from logging in and accessing the system.</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="maintenance_mode" value="1" class="sr-only peer"
                        <?= Settings::get('maintenance_mode') === '1' ? 'checked' : '' ?>>
                    <div class="w-11 h-6 bg-white/10 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-red-600"></div>
                </label>
            </div>
        </section>

        <div class="flex justify-end pt-4">
            <button type="submit" class="px-6 py-3 bg-red-600 hover:bg-red-500 text-white font-bold rounded-xl transition shadow-lg shadow-red-900/50">
                Update Status
            </button>
        </div>

    </form>

    <!-- Toast Messages -->
    <?php if($toast): ?>
    <div id="toast" class="fixed bottom-6 right-6 bg-green-500 text-white px-6 py-3 rounded-xl shadow-xl z-50 transition-opacity">
        ✅ <?= htmlspecialchars($toast) ?>
    </div>
    <?php endif; ?>

    <?php if($error): ?>
    <div id="toast-error" class="fixed bottom-6 right-6 bg-red-500 text-white px-6 py-3 rounded-xl shadow-xl z-50 transition-opacity">
        ⚠ <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <script>
        const toast = document.getElementById('toast');
        const toastError = document.getElementById('toast-error');
        if (toast) setTimeout(() => { toast.classList.add('opacity-0'); setTimeout(() => toast.remove(), 500); }, 3000);
        if (toastError) setTimeout(() => { toastError.classList.add('opacity-0'); setTimeout(() => toastError.remove(), 500); }, 4000);
    </script>

</main>
</body>
</html>
