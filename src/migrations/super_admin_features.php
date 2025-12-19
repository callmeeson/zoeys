<?php
require_once __DIR__ . '/../config/database.php';

echo "Starting Super Admin migration...\n";

// 1. UPDATE USERS ROLE ENUM
echo "Updating users table role column...\n";
try {
    // This is DDL, it auto-commits.
    $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'staff', 'super_admin') NOT NULL DEFAULT 'staff'");
    echo "  -> Role column updated.\n";
} catch (PDOException $e) {
    echo "  -> Role update skipped or failed (might already exist): " . $e->getMessage() . "\n";
}

// 2. CREATE AUDIT LOGS TABLE
echo "Creating audit_logs table...\n";
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS audit_logs (
            log_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT(20) UNSIGNED NOT NULL,
            action VARCHAR(50) NOT NULL,
            details TEXT NULL,
            ip_address VARCHAR(45) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    echo "  -> audit_logs table ready.\n";
} catch (PDOException $e) {
    die("  -> Failed to create audit_logs: " . $e->getMessage() . "\n");
}

// 3. CREATE SYSTEM SETTINGS TABLE
echo "Creating system_settings table...\n";
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS system_settings (
            setting_key VARCHAR(50) PRIMARY KEY,
            setting_value TEXT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    echo "  -> system_settings table ready.\n";
} catch (PDOException $e) {
    die("  -> Failed to create system_settings: " . $e->getMessage() . "\n");
}

// 4. SEED DEFAULT SETTINGS
echo "Seeding default settings...\n";
$defaults = [
    'store_name' => 'Zoeys KTV & Billiards',
    'receipt_header' => 'Welcome to Zoeys!',
    'receipt_footer' => 'Thank you for coming!',
    'maintenance_mode' => '0'
];

$stmt = $pdo->prepare("INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES (?, ?)");
foreach ($defaults as $k => $v) {
    $stmt->execute([$k, $v]);
}
echo "  -> Settings seeded.\n";

// 5. PROMOTE USER 1 TO SUPER ADMIN
echo "Promoting User ID 1 to Super Admin...\n";
try {
    $pdo->exec("UPDATE users SET role = 'super_admin' WHERE user_id = 1");
    echo "  -> User 1 promoted.\n";
} catch (PDOException $e) {
    echo "  -> Promotion failed: " . $e->getMessage() . "\n";
}

echo "Migration completed successfully!\n";
