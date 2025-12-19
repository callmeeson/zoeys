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

$host = $_ENV['DB_HOST'] ?? '127.0.0.1';
$dbname = $_ENV['DB_NAME'];
$user = $_ENV['DB_USER'];
$pass = $_ENV['DB_PASSWORD']; // Use correct key from database.php

$filename = 'backup_' . $dbname . '_' . date('Y-m-d_H-i-s') . '.sql';

// XAMPP default path for mysqldump
$mysqldump = 'C:/xampp/mysql/bin/mysqldump.exe';

if (!file_exists($mysqldump)) {
    // Try global path
    $mysqldump = 'mysqldump';
}

// Build Command
// Note: --column-statistics=0 is often needed for MariaDB/MySQL 8 mismatches in XAMPP
$cmd = sprintf('"%s" --column-statistics=0 --user=%s', $mysqldump, escapeshellarg($user));

if (!empty($pass)) {
    $cmd .= ' --password=' . escapeshellarg($pass);
}

$cmd .= ' ' . escapeshellarg($dbname);

// Headers for download
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Transfer-Encoding: binary');

// Execute and passthru
AuditLogger::log('DB_BACKUP', 'dratabase backup downloaded');
passthru($cmd);
exit;
