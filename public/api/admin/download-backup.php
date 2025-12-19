<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../src/middleware/auth.php';

if ($_SESSION['role'] !== 'super_admin') exit('Forbidden');

$pdo = require __DIR__ . '/../../../src/config/database.php';
$backupId = (int)($_GET['id'] ?? 0);

if ($backupId <= 0) {
    header('Location: ' . base_url('public/admin/backup-manager.php?error=Invalid backup ID'));
    exit;
}

$stmt = $pdo->prepare("SELECT filename, file_size FROM backup_history WHERE backup_id = ?");
$stmt->execute([$backupId]);
$backup = $stmt->fetch();

if (!$backup) {
    header('Location: ' . base_url('public/admin/backup-manager.php?error=Backup not found'));
    exit;
}

$filepath = __DIR__ . '/../../../backups/' . $backup['filename'];

if (!file_exists($filepath)) {
    header('Location: ' . base_url('public/admin/backup-manager.php?error=Backup file not found on disk'));
    exit;
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $backup['filename'] . '"');
header('Content-Length: ' . $backup['file_size']);
readfile($filepath);
exit;
