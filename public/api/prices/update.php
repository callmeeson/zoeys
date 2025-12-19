<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../src/middleware/auth.php';

if (!in_array($_SESSION['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    exit('Access denied');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$pdo = require __DIR__ . '/../../../src/config/database.php';

try {
    // Validate and sanitize inputs
    $id = (int)($_POST['table_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $type = trim($_POST['type'] ?? '');
    $supports = isset($_POST['supports_ktv']) ? 1 : 0;
    $regular = $_POST['regular_price'] ?? 0;
    $ktv = $_POST['ktv_price'] ?? null;

    // Validation
    if ($id <= 0) {
        throw new Exception('Invalid table ID.');
    }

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

    if ($supports && (!is_numeric($ktv) || (float)$ktv <= 0)) {
        throw new Exception('KTV price must be a positive number when KTV is enabled.');
    }

    // Check if table exists
    $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM tables WHERE table_id = ?');
    $checkStmt->execute([$id]);
    if ($checkStmt->fetchColumn() == 0) {
        throw new Exception('Table/Room not found.');
    }

    // Check for duplicate name (excluding current table)
    $dupStmt = $pdo->prepare('SELECT COUNT(*) FROM tables WHERE name = ? AND table_id != ?');
    $dupStmt->execute([$name, $id]);
    if ($dupStmt->fetchColumn() > 0) {
        throw new Exception('A table/room with this name already exists.');
    }

    // Begin transaction
    $pdo->beginTransaction();

    // Update table
    $pdo->prepare(
        'UPDATE tables SET name=?, type=?, supports_ktv=? WHERE table_id=?'
    )->execute([$name, $type, $supports, $id]);

    // Update pricing
    $pdo->prepare(
        'UPDATE table_prices SET regular_price=?, ktv_price=? WHERE table_id=?'
    )->execute([(float)$regular, $ktv ? (float)$ktv : null, $id]);

    $pdo->commit();

    // Audit log
    require_once __DIR__ . '/../../../src/utils/AuditLogger.php';
    AuditLogger::log('PRICE_UPDATE', "Updated table ID $id (Reg: $regular, KTV: $ktv)");

    // Success redirect
    header('Location: ' . base_url('public/admin/prices.php?success=' . urlencode('Table/Room updated successfully!')));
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
