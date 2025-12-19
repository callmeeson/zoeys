<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../src/middleware/auth.php';

if ($_SESSION['role'] !== 'super_admin') {
    http_response_code(403);
    exit('Super Admins only');
}

$pdo = require __DIR__ . '/../../../src/config/database.php';

// Filters
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate   = $_GET['end_date'] ?? date('Y-m-d');

try {
    // Fetch Voided Walk-ins
    $walkinQuery = "
        SELECT ws.*, 
               COALESCE(ws.table_name_snapshot, t.name) as table_name, 
               u.username as voided_by_user
        FROM walkin_sessions ws
        LEFT JOIN tables t ON t.table_id = ws.table_id
        LEFT JOIN users u ON u.user_id = ws.voided_by
        WHERE ws.status = 'void' 
        AND date(ws.created_at) BETWEEN :start AND :end
        ORDER BY ws.created_at DESC
    ";
    $stmt = $pdo->prepare($walkinQuery);
    $stmt->execute(['start' => $startDate, 'end' => $endDate]);
    $walkins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch Voided Reservations
    $resQuery = "
        SELECT r.*, 
               COALESCE(r.table_name_snapshot, t.name) as table_name, 
               u.username as voided_by_user
        FROM reservations r
        LEFT JOIN tables t ON t.table_id = r.table_id
        LEFT JOIN users u ON u.user_id = r.voided_by
        WHERE r.status = 'void'
        AND date(r.created_at) BETWEEN :start AND :end
        ORDER BY r.created_at DESC
    ";
    $stmt = $pdo->prepare($resQuery);
    $stmt->execute(['start' => $startDate, 'end' => $endDate]);
    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($walkins) && empty($reservations)) {
        throw new Exception('No voided transactions found for the selected date range.');
    }

    // CSV Headers
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="void_reports_' . date('Ymd_His') . '.csv"');

    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM for UTF-8

    // WALK-INS SECTION
    if (!empty($walkins)) {
        fputcsv($out, ['VOIDED WALK-IN SESSIONS']);
        fputcsv($out, ['Session ID', 'Table', 'Players', 'Duration (mins)', 'Total Cost', 'Voided By', 'Voided Date']);
        
        foreach ($walkins as $w) {
            $players = implode(', ', array_filter([
                $w['player_1'] ?? '',
                $w['player_2'] ?? '',
                $w['player_3'] ?? '',
                $w['player_4'] ?? ''
            ]));
            
            fputcsv($out, [
                'W-' . $w['session_id'],
                $w['table_name'] ?? 'Unknown',
                $players,
                $w['duration_minutes'] ?? '',
                $w['total_cost'] ?? '',
                $w['voided_by_user'] ?? 'Unknown/System',
                date('Y-m-d H:i:s', strtotime($w['created_at'] ?? 'now'))
            ]);
        }
        fputcsv($out, []); // Empty row separator
    }

    // RESERVATIONS SECTION
    if (!empty($reservations)) {
        fputcsv($out, ['VOIDED RESERVATIONS']);
        fputcsv($out, ['Reservation ID', 'Customer', 'Table', 'Date', 'Time In', 'Time Out', 'Total Cost', 'Voided By', 'Voided Date']);
        
        foreach ($reservations as $r) {
            fputcsv($out, [
                'R-' . $r['reservation_id'],
                $r['player_1'] ?? '',
                $r['table_name'] ?? 'Unknown',
                $r['reservation_date'] ?? '',
                $r['time_in'] ?? '',
                $r['time_out'] ?? '',
                $r['total_cost'] ?? '',
                $r['voided_by_user'] ?? 'Unknown/System',
                date('Y-m-d H:i:s', strtotime($r['created_at'] ?? 'now'))
            ]);
        }
    }

    fclose($out);
    exit;

} catch (Exception $e) {
    header('Location: ' . base_url('public/admin/void-reports.php?error=' . urlencode($e->getMessage())));
    exit;
}
