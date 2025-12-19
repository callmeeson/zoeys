<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../src/middleware/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!in_array($_SESSION['role'], ['staff', 'admin'], true)) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit;
}

$pdo = require __DIR__ . '/../../../src/config/database.php';
date_default_timezone_set('Asia/Manila');

try {
    // Combine active walk-ins
    $walkins = $pdo->query("
        SELECT t.name AS table_name, ws.end_time
        FROM walkin_sessions ws
        JOIN tables t ON t.table_id = ws.table_id
        WHERE ws.status = 'active'
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Combine active reservations
    $reservations = $pdo->query("
        SELECT t.name AS table_name, r.reservation_date, r.time_out
        FROM reservations r
        JOIN tables t ON t.table_id = r.table_id
        WHERE r.status = 'active'
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Normalize output
    $results = [];

    foreach ($walkins as $w) {
        $results[] = [
            'name' => $w['table_name'],
            'end_time' => $w['end_time']
        ];
    }

    foreach ($reservations as $r) {
        $results[] = [
            'name' => $r['table_name'],
            'end_time' => $r['reservation_date'] . ' ' . $r['time_out']
        ];
    }

    echo json_encode($results);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to load status', 'details' => $e->getMessage()]);
}
