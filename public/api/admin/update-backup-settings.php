<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../src/middleware/auth.php';
require_once __DIR__ . '/../../../src/utils/AuditLogger.php';

if ($_SESSION['role'] !== 'super_admin') {
    http_response_code(403);
    exit('Forbidden');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$pdo = require __DIR__ . '/../../../src/config/database.php';

try {
    $settings = [
        'backup_enabled' => isset($_POST['backup_enabled']) ? '1' : '0',
        'backup_schedule' => $_POST['backup_schedule'] ?? 'daily',
        'backup_retention_days' => max(1, min(365, (int)($_POST['backup_retention_days'] ?? 30))),
        'backup_email_notify' => isset($_POST['backup_email_notify']) ? '1' : '0',
        'backup_email_address' => trim($_POST['backup_email_address'] ?? '')
    ];

    // Validate email if notifications enabled
    if ($settings['backup_email_notify'] === '1' && empty($settings['backup_email_address'])) {
        throw new Exception('Email address is required when notifications are enabled');
    }

    if ($settings['backup_email_notify'] === '1' && !filter_var($settings['backup_email_address'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email address');
    }

    // Update or insert settings
    foreach ($settings as $key => $value) {
        $stmt = $pdo->prepare("
            INSERT INTO system_settings (setting_key, setting_value, updated_at)
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE setting_value = ?, updated_at = NOW()
        ");
        $stmt->execute([$key, $value, $value]);
    }

    AuditLogger::log('BACKUP_SETTINGS_UPDATE', 'Updated backup settings');

    header('Location: ' . base_url('public/admin/backup-settings.php?success=' . urlencode('Settings saved successfully!')));
    exit;

} catch (Exception $e) {
    header('Location: ' . base_url('public/admin/backup-settings.php?error=' . urlencode($e->getMessage())));
    exit;
}
