<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/config/database.php';

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Migrating database...\n";

    // 1. Add column to walkin_sessions if not exists
    $columns = $pdo->query("SHOW COLUMNS FROM walkin_sessions LIKE 'table_name_snapshot'")->fetchAll();
    if (empty($columns)) {
        echo "Adding table_name_snapshot to walkin_sessions...\n";
        $pdo->exec("ALTER TABLE walkin_sessions ADD COLUMN table_name_snapshot VARCHAR(100) NULL AFTER table_id");
        
        // Backfill
        echo "Backfilling walkin_sessions...\n";
        $pdo->exec("
            UPDATE walkin_sessions ws
            JOIN tables t ON t.table_id = ws.table_id
            SET ws.table_name_snapshot = t.name
            WHERE ws.table_name_snapshot IS NULL
        ");
    } else {
        echo "Column table_name_snapshot already exists in walkin_sessions.\n";
    }

    // 2. Add column to reservations if not exists
    $columns = $pdo->query("SHOW COLUMNS FROM reservations LIKE 'table_name_snapshot'")->fetchAll();
    if (empty($columns)) {
        echo "Adding table_name_snapshot to reservations...\n";
        $pdo->exec("ALTER TABLE reservations ADD COLUMN table_name_snapshot VARCHAR(100) NULL AFTER table_id");

         // Backfill
         echo "Backfilling reservations...\n";
         $pdo->exec("
             UPDATE reservations r
             JOIN tables t ON t.table_id = r.table_id
             SET r.table_name_snapshot = t.name
             WHERE r.table_name_snapshot IS NULL
         ");
    } else {
        echo "Column table_name_snapshot already exists in reservations.\n";
    }

    echo "Migration complete.\n";

} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
