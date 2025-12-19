<?php
/**
 * Database Export Script
 * Exports the current database schema and data to database.sql
 * Run this before deploying to a client to ensure they have the complete schema
 */

require_once __DIR__ . '/../src/config.php';

echo "=== Database Export Script ===\n";
echo "Database: " . DB_NAME . "\n";
echo "Host: " . DB_HOST . "\n\n";

// Build mysqldump command
$mysqldumpPath = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';

// Check if mysqldump exists
if (!file_exists($mysqldumpPath)) {
    echo "ERROR: mysqldump not found at: $mysqldumpPath\n";
    echo "Please update the path in this script or ensure XAMPP is installed correctly.\n";
    exit(1);
}

$outputFile = __DIR__ . '/../database.sql';
$password = DB_PASSWORD !== '' ? '-p' . DB_PASSWORD : '';

// Build command
$command = sprintf(
    '"%s" -h %s -u %s %s --single-transaction --routines --triggers %s > "%s"',
    $mysqldumpPath,
    DB_HOST,
    DB_USER,
    $password,
    DB_NAME,
    $outputFile
);

echo "Exporting database...\n";

// Execute command
exec($command, $output, $returnCode);

if ($returnCode === 0) {
    echo "✓ Database exported successfully to: database.sql\n";
    echo "File size: " . number_format(filesize($outputFile)) . " bytes\n";
    echo "\nYou can now deploy this to your client.\n";
} else {
    echo "✗ Export failed with code: $returnCode\n";
    echo "Command: $command\n";
    if (!empty($output)) {
        echo "Output: " . implode("\n", $output) . "\n";
    }
    exit(1);
}

echo "\n=== Export Complete ===\n";
