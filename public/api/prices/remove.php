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
    $tableId = (int)($_POST['table_id'] ?? 0);

    if ($tableId <= 0) {
        throw new Exception('Invalid table ID.');
    }

    // Check if table exists
    $checkStmt = $pdo->prepare('SELECT name FROM tables WHERE table_id = ?');
    $checkStmt->execute([$tableId]);
    $table = $checkStmt->fetch();

    if (!$table) {
        throw new Exception('Table/Room not found.');
    }

    // Check if table has active sessions or reservations
    $activeWalkin = $pdo->prepare(
        "SELECT COUNT(*) FROM walkin_sessions WHERE table_id = ? AND status = 'active'"
    );
    $activeWalkin->execute([$tableId]);
    
    if ($activeWalkin->fetchColumn() > 0) {
        throw new Exception('Cannot remove table with active walk-in sessions. Please complete or void them first.');
    }

    $activeReservation = $pdo->prepare(
        "SELECT COUNT(*) FROM reservations WHERE table_id = ? AND status = 'active'"
    );
    $activeReservation->execute([$tableId]);
    
    if ($activeReservation->fetchColumn() > 0) {
        throw new Exception('Cannot remove table with active reservations. Please complete or void them first.');
    }

    // Soft delete (set inactive instead of hard delete to preserve historical data)
    $pdo->prepare(
        'UPDATE tables SET is_active = 0 WHERE table_id=?'
    )->execute([$tableId]);

    // Audit log
    require_once __DIR__ . '/../../../src/utils/AuditLogger.php';
    AuditLogger::log('TABLE_REMOVED', "Deactivated table: {$table['name']} (ID: $tableId)");

    header('Location: ' . base_url('public/admin/prices.php?success=' . urlencode('Table/Room removed successfully!')));
    exit;

} catch (Exception $e) {
    header('Location: ' . base_url('public/admin/prices.php?error=' . urlencode($e->getMessage())));
    exit;
}
