<?php
/**
 * AUTOMATED BACKUP SCRIPT - Pure PHP Version
 * 
 * This script should be run via Windows Task Scheduler
 * Schedule: Daily at 2:00 AM
 * 
 * Command: C:\xampp\php\php.exe C:\xampp\htdocs\zoeys\scripts\automated-backup.php
 */

declare(strict_types=1);

// Load environment
require_once __DIR__ . '/../src/config/env.php';
$pdo = require __DIR__ . '/../src/config/database.php';

$dbname = $_ENV['DB_NAME'];
$filename = 'backup_' . $dbname . '_' . date('Y-m-d_H-i-s') . '.sql';
$backupDir = __DIR__ . '/../backups/';
$filepath = $backupDir . $filename;

// Ensure backup directory exists
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0777, true);
}

try {
    echo "🚀 Starting automated backup...\n";
    
    // Open file for writing
    $handle = fopen($filepath, 'w');
    if (!$handle) {
        throw new Exception('Cannot create backup file');
    }

    // Write header
    fwrite($handle, "-- MySQL/MariaDB Database Backup\n");
    fwrite($handle, "-- Database: {$dbname}\n");
    fwrite($handle, "-- Date: " . date('Y-m-d H:i:s') . "\n\n");
    fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

    // Get all tables
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "📋 Found " . count($tables) . " tables\n";

    foreach ($tables as $table) {
        echo "  - Backing up: $table\n";
        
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

    $fileSize = filesize($filepath);
    echo "✅ Backup created: $filename (" . number_format($fileSize / 1024 / 1024, 2) . " MB)\n";
    
    // Save to database
    $stmt = $pdo->prepare("
        INSERT INTO backup_history (filename, file_size, backup_type, status, created_by)
        VALUES (?, ?, 'scheduled', 'success', NULL)
    ");
    $stmt->execute([$filename, $fileSize]);
    
    // Delete backups older than 30 days
    $oldBackups = $pdo->query("
        SELECT backup_id, filename 
        FROM backup_history 
        WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
    ")->fetchAll();
    
    foreach ($oldBackups as $old) {
        $oldPath = $backupDir . $old['filename'];
        if (file_exists($oldPath)) unlink($oldPath);
        $pdo->prepare("DELETE FROM backup_history WHERE backup_id = ?")->execute([$old['backup_id']]);
    }
    
    if (count($oldBackups) > 0) {
        echo "🗑️ Deleted " . count($oldBackups) . " old backup(s)\n";
    }
    
    echo "🎉 Backup completed successfully!\n";
    
} catch (Exception $e) {
    echo "❌ Backup failed: " . $e->getMessage() . "\n";
    
    // Clean up failed backup
    if (isset($handle) && is_resource($handle)) {
        fclose($handle);
    }
    if (file_exists($filepath)) {
        unlink($filepath);
    }
    
    exit(1);
}
