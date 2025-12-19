<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../src/middleware/auth.php';

// Check permissions
if (!in_array($_SESSION['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    exit('Access denied');
}

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$pdo = require __DIR__ . '/../../../src/config/database.php';

try {
    // Validate and sanitize inputs
    $name = trim($_POST['name'] ?? '');
    $type = trim($_POST['type'] ?? '');
    $supportsKtv = isset($_POST['supports_ktv']) ? 1 : 0;
    $regular = $_POST['regular_price'] ?? 0;
    $ktv = $_POST['ktv_price'] ?? null;

    // Validation
    if (empty($name)) {
        throw new Exception('Table/Room name is required.');
    }

    if (strlen($name) > 100) {
        throw new Exception('Table/Room name is too long (max 100 characters).');
    }

    if (!in_array($type, ['walkin', 'reservation'])) {
        throw new Exception('Invalid table type selected.');
    }

    if (!is_numeric($regular) || (float)$regular <= 0) {
        throw new Exception('Regular price must be a positive number.');
    }

    if ($supportsKtv && (!is_numeric($ktv) || (float)$ktv <= 0)) {
        throw new Exception('KTV price must be a positive number when KTV is enabled.');
    }

    // Check for duplicate name
    $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM tables WHERE name = ?');
    $checkStmt->execute([$name]);
    if ($checkStmt->fetchColumn() > 0) {
        throw new Exception('A table/room with this name already exists.');
    }

    // Begin transaction
    $pdo->beginTransaction();

    // Insert table
    $stmt = $pdo->prepare(
        'INSERT INTO tables (name, type, supports_ktv)
         VALUES (?, ?, ?)'
    );
    $stmt->execute([$name, $type, $supportsKtv]);

    $tableId = $pdo->lastInsertId();

    // Insert pricing
    $stmt = $pdo->prepare(
        'INSERT INTO table_prices (table_id, regular_price, ktv_price)
         VALUES (?, ?, ?)'
    );
    $stmt->execute([$tableId, (float)$regular, $ktv ? (float)$ktv : null]);

    $pdo->commit();

    // Success redirect
    header('Location: ' . base_url('public/admin/prices.php?success=' . urlencode('Table/Room added successfully!')));
    exit;

} catch (Exception $e) {
    // Rollback on error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    // Error redirect
    header('Location: ' . base_url('public/admin/prices.php?error=' . urlencode($e->getMessage())));
    exit;
}
