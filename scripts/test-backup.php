<?php
/**
 * BACKUP TEST SCRIPT
 * Run this to test if mysqldump works with your credentials
 */

require_once __DIR__ . '/../src/config/env.php';

echo "🔍 Testing Database Backup Configuration...\n\n";

$host = $_ENV['DB_HOST'] ?? 'localhost';
$dbname = $_ENV['DB_NAME'];
$user = $_ENV['DB_USER'];
$pass = $_ENV['DB_PASSWORD'];

echo "Database: $dbname\n";
echo "User: $user\n";
echo "Password: " . (empty($pass) ? "(empty)" : "(set)") . "\n";
echo "Host: $host\n\n";

// Test mysqldump path
$mysqldump = 'C:/xampp/mysql/bin/mysqldump.exe';
if (file_exists($mysqldump)) {
    echo "✅ mysqldump found at: $mysqldump\n";
} else {
    echo "❌ mysqldump NOT found at: $mysqldump\n";
    echo "Trying system path...\n";
    exec('where mysqldump', $output);
    if (!empty($output)) {
        echo "✅ Found at: " . implode("\n", $output) . "\n";
        $mysqldump = 'mysqldump';
    } else {
        echo "❌ mysqldump not found in system PATH\n";
        exit(1);
    }
}

echo "\n📝 Building test command...\n";

$testFile = __DIR__ . '/../backups/test_backup.sql';
$cmd = sprintf('"%s" --column-statistics=0 --user=%s', $mysqldump, escapeshellarg($user));

if (!empty($pass)) {
    $cmd .= ' --password=' . escapeshellarg($pass);
}

$cmd .= ' --host=' . escapeshellarg($host);
$cmd .= ' ' . escapeshellarg($dbname) . ' > ' . escapeshellarg($testFile) . ' 2>&1';

echo "Command: $cmd\n\n";

echo "🚀 Executing backup...\n";
exec($cmd, $output, $returnCode);

echo "Return Code: $returnCode\n";
if (!empty($output)) {
    echo "Output:\n" . implode("\n", $output) . "\n";
}

if ($returnCode === 0 && file_exists($testFile)) {
    $size = filesize($testFile);
    echo "\n✅ SUCCESS! Backup created: " . number_format($size / 1024, 2) . " KB\n";
    echo "File: $testFile\n";
    
    // Clean up test file
    unlink($testFile);
    echo "Test file deleted.\n";
} else {
    echo "\n❌ FAILED!\n";
    if (!file_exists($testFile)) {
        echo "File was not created.\n";
    }
    echo "\nCheck the error message above for details.\n";
}
