<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../src/middleware/auth.php';
require_once __DIR__ . '/../../../src/utils/AuditLogger.php';
require_once __DIR__ . '/../../../src/config/env.php';

if ($_SESSION['role'] !== 'super_admin') exit('Forbidden');

$pdo = require __DIR__ . '/../../../src/config/database.php';
$backupId = (int)($_GET['id'] ?? 0);

try {
    $stmt = $pdo->prepare("SELECT filename FROM backup_history WHERE backup_id = ?");
    $stmt->execute([$backupId]);
    $backup = $stmt->fetch();

    if (!$backup) throw new Exception('Backup not found');

    $filepath = __DIR__ . '/../../../backups/' . $backup['filename'];
    if (!file_exists($filepath)) throw new Exception('Backup file not found');

    // Database credentials
    $host = $_ENV['DB_HOST'] ?? '127.0.0.1';
    $dbname = $_ENV['DB_NAME'];
    $user = $_ENV['DB_USER'];
    $pass = $_ENV['DB_PASSWORD'];

    // MySQL path
    $mysql = 'C:/xampp/mysql/bin/mysql.exe';
    if (!file_exists($mysql)) $mysql = 'mysql';

    // Build restore command
    $cmd = sprintf('"%s" --user=%s', $mysql, escapeshellarg($user));
    if (!empty($pass)) $cmd .= ' --password=' . escapeshellarg($pass);
    $cmd .= ' ' . escapeshellarg($dbname) . ' < ' . escapeshellarg($filepath);

    // Execute restore
    exec($cmd, $output, $returnCode);

    if ($returnCode !== 0) throw new Exception('Restore failed. Check database permissions.');

    AuditLogger::log('DB_BACKUP_RESTORE', "Restored database from: {$backup['filename']}");

    header('Location: ' . base_url('public/admin/backup-manager.php?success=Database restored successfully! Please re-login.'));
} catch (Exception $e) {
    header('Location: ' . base_url('public/admin/backup-manager.php?error=' . urlencode($e->getMessage())));
}
exit;
