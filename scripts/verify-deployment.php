<?php
/**
 * Deployment Verification Script
 * Checks if the system is properly configured and ready to use
 * Run this after deployment to verify everything is working
 */

echo "=== Zoeys Billiard Management System - Deployment Verification ===\n\n";

$errors = [];
$warnings = [];
$success = [];

// 1. Check if .env file exists
echo "[1/10] Checking .env file...\n";
if (file_exists(__DIR__ . '/../.env')) {
    $success[] = ".env file exists";
} else {
    $errors[] = ".env file not found. Copy .env.example to .env";
}

// 2. Load configuration
echo "[2/10] Loading configuration...\n";
if (file_exists(__DIR__ . '/../src/config/env.php')) {
    require_once __DIR__ . '/../src/config/env.php';
    $success[] = "Configuration loaded";
} else {
    $errors[] = "env.php not found";
    die("Cannot continue without env.php\n");
}

// 3. Check database connection
echo "[3/10] Testing database connection...\n";
try {
    require_once __DIR__ . '/../src/config/database.php';
    $success[] = "Database connection successful";
} catch (Exception $e) {
    $errors[] = "Database connection failed: " . $e->getMessage();
}

// 4. Check required tables
echo "[4/10] Checking database tables...\n";
$requiredTables = [
    'users',
    'tables',
    'reservations',
    'walkin_sessions',
    'void_transactions',
    'backup_settings',
    'backup_history'
];

if (isset($pdo)) {
    $stmt = $pdo->query("SHOW TABLES");
    $existingTables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($requiredTables as $table) {
        if (in_array($table, $existingTables)) {
            $success[] = "Table '$table' exists";
        } else {
            $errors[] = "Table '$table' is missing. Run migrations.";
        }
    }
} else {
    $errors[] = "Cannot check tables - no database connection";
}

// 5. Check folders
echo "[5/10] Checking required folders...\n";
$requiredFolders = [
    __DIR__ . '/../backups' => 'backups',
    __DIR__ . '/../logs' => 'logs',
    __DIR__ . '/../public' => 'public',
    __DIR__ . '/../src' => 'src'
];

foreach ($requiredFolders as $path => $name) {
    if (is_dir($path)) {
        if (is_writable($path)) {
            $success[] = "Folder '$name' exists and is writable";
        } else {
            $warnings[] = "Folder '$name' exists but may not be writable";
        }
    } else {
        $errors[] = "Folder '$name' does not exist at: $path";
    }
}

// 6. Check PHP version
echo "[6/10] Checking PHP version...\n";
$phpVersion = phpversion();
if (version_compare($phpVersion, '8.0.0', '>=')) {
    $success[] = "PHP version $phpVersion is compatible";
} else {
    $errors[] = "PHP version $phpVersion is too old. Requires 8.0 or higher.";
}

// 7. Check required PHP extensions
echo "[7/10] Checking PHP extensions...\n";
$requiredExtensions = ['pdo', 'pdo_mysql', 'mbstring', 'json'];
foreach ($requiredExtensions as $ext) {
    if (extension_loaded($ext)) {
        $success[] = "PHP extension '$ext' is loaded";
    } else {
        $errors[] = "PHP extension '$ext' is not loaded";
    }
}

// 8. Check critical files
echo "[8/10] Checking critical files...\n";
$criticalFiles = [
    __DIR__ . '/../src/config/env.php' => 'env.php',
    __DIR__ . '/../src/config/database.php' => 'database.php',
    __DIR__ . '/../public/login.php' => 'login.php',
    __DIR__ . '/../database.sql' => 'database.sql'
];

foreach ($criticalFiles as $path => $name) {
    if (file_exists($path)) {
        $success[] = "File '$name' exists";
    } else {
        $errors[] = "File '$name' is missing at: $path";
    }
}

// 9. Check if admin user exists
echo "[9/10] Checking for admin users...\n";
if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('admin', 'super_admin')");
        $adminCount = $stmt->fetchColumn();
        
        if ($adminCount > 0) {
            $success[] = "Found $adminCount admin user(s)";
        } else {
            $warnings[] = "No admin users found. You may need to create one.";
        }
    } catch (Exception $e) {
        $warnings[] = "Could not check for admin users: " . $e->getMessage();
    }
}

// 10. Check backup system
echo "[10/10] Checking backup system...\n";
if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM backup_settings");
        $settingsCount = $stmt->fetchColumn();
        
        if ($settingsCount > 0) {
            $success[] = "Backup system is configured";
        } else {
            $warnings[] = "Backup system not configured. Run scripts/setup-backup-system.php";
        }
    } catch (Exception $e) {
        $warnings[] = "Could not check backup system: " . $e->getMessage();
    }
}

// Display results
echo "\n" . str_repeat("=", 70) . "\n";
echo "VERIFICATION RESULTS\n";
echo str_repeat("=", 70) . "\n\n";

if (!empty($success)) {
    echo "✓ SUCCESS (" . count($success) . "):\n";
    foreach ($success as $msg) {
        echo "  ✓ $msg\n";
    }
    echo "\n";
}

if (!empty($warnings)) {
    echo "⚠ WARNINGS (" . count($warnings) . "):\n";
    foreach ($warnings as $msg) {
        echo "  ⚠ $msg\n";
    }
    echo "\n";
}

if (!empty($errors)) {
    echo "✗ ERRORS (" . count($errors) . "):\n";
    foreach ($errors as $msg) {
        echo "  ✗ $msg\n";
    }
    echo "\n";
}

// Final verdict
echo str_repeat("=", 70) . "\n";
if (empty($errors)) {
    if (empty($warnings)) {
        echo "STATUS: ✓ READY FOR USE\n";
        echo "The system is fully configured and ready to use!\n";
    } else {
        echo "STATUS: ⚠ READY WITH WARNINGS\n";
        echo "The system should work, but please review the warnings above.\n";
    }
} else {
    echo "STATUS: ✗ NOT READY\n";
    echo "Please fix the errors above before using the system.\n";
}
echo str_repeat("=", 70) . "\n\n";

// Next steps
if (!empty($errors)) {
    echo "NEXT STEPS:\n";
    echo "1. Review and fix all errors listed above\n";
    echo "2. Run this script again to verify\n";
    echo "3. Check XAMPP_DEPLOYMENT_GUIDE.md for detailed instructions\n\n";
} else {
    echo "NEXT STEPS:\n";
    echo "1. Open browser and go to: http://localhost/zoeys/public/login.php\n";
    echo "2. Log in with your admin credentials\n";
    echo "3. Test all major features\n";
    echo "4. Configure backup settings in Admin Dashboard\n\n";
}

echo "For detailed deployment instructions, see: XAMPP_DEPLOYMENT_GUIDE.md\n";
echo "For deployment checklist, see: CLIENT_DEPLOYMENT_CHECKLIST.md\n\n";
