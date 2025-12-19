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
    $checkStmt = $pdo->prepare('SELECT is_active FROM tables WHERE table_id = ?');
    $checkStmt->execute([$tableId]);
    $table = $checkStmt->fetch();

    if (!$table) {
        throw new Exception('Table/Room not found.');
    }

    // Toggle status
    $pdo->prepare(
        'UPDATE tables SET is_active = NOT is_active WHERE table_id=?'
    )->execute([$tableId]);

    $newStatus = $table['is_active'] ? 'deactivated' : 'activated';

    header('Location: ' . base_url('public/admin/prices.php?success=' . urlencode("Table/Room {$newStatus} successfully!")));
    exit;

} catch (Exception $e) {
    header('Location: ' . base_url('public/admin/prices.php?error=' . urlencode($e->getMessage())));
    exit;
}
