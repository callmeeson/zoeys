<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../src/middleware/auth.php';
require_once __DIR__ . '/../../../src/utils/AuditLogger.php';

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

    // Delete file
    unlink($filepath);

    // Delete from database
    $pdo->prepare("DELETE FROM backup_history WHERE backup_id = ?")->execute([$backupId]);

    AuditLogger::log('DB_BACKUP_DELETE', "Deleted backup: {$backup['filename']}");

    header('Location: ' . base_url('public/admin/backup-manager.php?success=Backup deleted successfully'));
} catch (Exception $e) {
    header('Location: ' . base_url('public/admin/backup-manager.php?error=' . urlencode($e->getMessage())));
}
exit;
