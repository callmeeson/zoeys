<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../src/middleware/auth.php';

if ($_SESSION['role'] !== 'super_admin') {
    http_response_code(403);
    exit('Forbidden');
}

$pdo = require __DIR__ . '/../../..src/config/database.php';

// Get email settings
$stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'backup_email_address'");
$emailTo = $stmt->fetchColumn();

if (empty($emailTo)) {
    header('Location: ' . base_url('public/admin/backup-settings.php?error=' . urlencode('No email address configured')));
    exit;
}

// Send test email
$subject = 'Test Email - Zoeys Backup System';
$message = "This is a test email from your Zoeys Billiard Management System.\n\n";
$message .= "If you received this email, your email configuration is working correctly!\n\n";
$message .= "Sent at: " . date('Y-m-d H:i:s') . "\n";
$message .= "From: " . $_SERVER['SERVER_NAME'] . "\n";

$headers = "From: noreply@" . $_SERVER['SERVER_NAME'] . "\r\n";
$headers .= "Reply-To: noreply@" . $_SERVER['SERVER_NAME'] . "\r\n";
$headers .= "X-Mailer: PHP/" . phpversion();

if (mail($emailTo, $subject, $message, $headers)) {
    header('Location: ' . base_url('public/admin/backup-settings.php?success=' . urlencode('Test email sent to ' . $emailTo)));
} else {
    header('Location: ' . base_url('public/admin/backup-settings.php?error=' . urlencode('Failed to send email. Check PHP mail configuration.')));
}
exit;
