<?php
/**
 * BACKUP SYSTEM SETUP SCRIPT
 * Run this once to initialize the backup system
 */

declare(strict_types=1);

echo "🚀 Setting up Automated Backup System...\n\n";

// Load database
$pdo = require __DIR__ . '/../src/config/database.php';

try {
    // Create backup_history table
    echo "📋 Creating backup_history table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS backup_history (
            backup_id INT AUTO_INCREMENT PRIMARY KEY,
            filename VARCHAR(255) NOT NULL,
            file_size BIGINT NOT NULL,
            backup_type ENUM('manual', 'scheduled') DEFAULT 'manual',
            status ENUM('success', 'failed') DEFAULT 'success',
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            notes TEXT NULL,
            INDEX idx_created_by (created_by)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "✅ Table created successfully!\n\n";

    // Create backups directory
    $backupDir = __DIR__ . '/../backups/';
    if (!is_dir($backupDir)) {
        mkdir($backupDir, 0755, true);
        echo "📁 Created backups directory\n\n";
    } else {
        echo "📁 Backups directory already exists\n\n";
    }

    // Create scripts directory
    $scriptsDir = __DIR__ . '/../scripts/';
    if (!is_dir($scriptsDir)) {
        mkdir($scriptsDir, 0755, true);
        echo "📁 Created scripts directory\n\n";
    } else {
        echo "📁 Scripts directory already exists\n\n";
    }

    echo "🎉 Setup complete!\n\n";
    echo "📖 Next steps:\n";
    echo "1. Read BACKUP_SETUP_GUIDE.md for full instructions\n";
    echo "2. Setup Windows Task Scheduler for automated backups\n";
    echo "3. Access Backup Manager: http://localhost/zoeys/public/admin/backup-manager.php\n\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
