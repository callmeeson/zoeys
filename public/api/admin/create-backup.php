<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../src/middleware/auth.php';
require_once __DIR__ . '/../../../src/utils/AuditLogger.php';

if ($_SESSION['role'] !== 'super_admin') {
    http_response_code(403);
    exit('Forbidden');
}

// Load Environment Variables
require_once __DIR__ . '/../../../src/config/env.php';
$pdo = require __DIR__ . '/../../../src/config/database.php';

$dbname = $_ENV['DB_NAME'];
$filename = 'backup_' . $dbname . '_' . date('Y-m-d_H-i-s') . '.sql';
$backupDir = __DIR__ . '/../../../backups/';
$filepath = $backupDir . $filename;

// Ensure backup directory exists and is writable
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0777, true);
}

try {
    // Open file for writing
    $handle = fopen($filepath, 'w');
    if (!$handle) {
        throw new Exception('Cannot create backup file. Check permissions on backups folder.');
    }

    // Write header
    fwrite($handle, "-- MySQL/MariaDB Database Backup\n");
    fwrite($handle, "-- Database: {$dbname}\n");
    fwrite($handle, "-- Date: " . date('Y-m-d H:i:s') . "\n\n");
    fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

    // Get all tables
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tables as $table) {
        // Get CREATE TABLE statement
        $createTable = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
        fwrite($handle, "\n-- Table: {$table}\n");
        fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");
        fwrite($handle, $createTable['Create Table'] . ";\n\n");

        // Get table data
        $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($rows)) {
            fwrite($handle, "-- Data for table: {$table}\n");
            
            foreach ($rows as $row) {
                $columns = array_keys($row);
                $values = array_map(function($val) use ($pdo) {
                    if ($val === null) return 'NULL';
                    if (is_int($val) || is_float($val)) return $val;
                    return $pdo->quote((string)$val);
                }, array_values($row));
                
                $sql = "INSERT INTO `{$table}` (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $values) . ");\n";
                fwrite($handle, $sql);
            }
            fwrite($handle, "\n");
        }
    }

    fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($handle);

    // Get file size
    $fileSize = filesize($filepath);

    if ($fileSize === 0) {
        throw new Exception('Backup file is empty');
    }

    // Save to backup history
    $stmt = $pdo->prepare("
        INSERT INTO backup_history (filename, file_size, backup_type, status, created_by)
        VALUES (?, ?, 'manual', 'success', ?)
    ");
    $stmt->execute([$filename, $fileSize, $_SESSION['user_id']]);
    
    AuditLogger::log('DB_BACKUP_CREATE', "Created backup: $filename (" . number_format($fileSize / 1024 / 1024, 2) . " MB)");
    
    header('Location: ' . base_url('public/admin/backup-manager.php?success=' . urlencode('Backup created successfully!')));
    exit;

} catch (Exception $e) {
    // Clean up failed backup file
    if (isset($handle) && is_resource($handle)) {
        fclose($handle);
    }
    if (file_exists($filepath)) {
        unlink($filepath);
    }
    
    header('Location: ' . base_url('public/admin/backup-manager.php?error=' . urlencode('Backup failed: ' . $e->getMessage())));
    exit;
}
