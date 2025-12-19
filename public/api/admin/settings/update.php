<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../../src/middleware/auth.php';
require_once __DIR__ . '/../../../../src/utils/Settings.php';
require_once __DIR__ . '/../../../../src/utils/AuditLogger.php';

if ($_SESSION['role'] !== 'super_admin') {
    http_response_code(403);
    exit('Forbidden');
}

try {
    // Handle Checkbox (Maintenance Mode)
    $maintenance = isset($_POST['maintenance_mode']) ? '1' : '0';
    Settings::set('maintenance_mode', $maintenance);

    AuditLogger::log('SETTINGS_UPDATE', "Maintenance Mode set to " . ($maintenance ? 'ON' : 'OFF'));

    header('Location: ' . base_url('public/admin/settings.php?success=' . urlencode('System status updated.')));

} catch (Exception $e) {
    header('Location: ' . base_url('public/admin/settings.php?error=' . urlencode($e->getMessage())));
}
