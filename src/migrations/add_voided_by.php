<?php
require_once __DIR__ . '/../config/database.php';

try {
    echo "Adding voided_by column to walkin_sessions...\n";
    $pdo->exec("ALTER TABLE walkin_sessions ADD COLUMN voided_by INT(10) UNSIGNED NULL AFTER status");
    echo "Success.\n";
} catch (PDOException $e) {
    echo "Error (or already exists): " . $e->getMessage() . "\n";
}

try {
    echo "Adding voided_by column to reservations...\n";
    $pdo->exec("ALTER TABLE reservations ADD COLUMN voided_by INT(10) UNSIGNED NULL AFTER status");
    echo "Success.\n";
} catch (PDOException $e) {
    echo "Error (or already exists): " . $e->getMessage() . "\n";
}
