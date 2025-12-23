<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/middleware/auth.php';

if (!in_array($_SESSION['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    exit('Admins only');
}

$pdo = require __DIR__ . '/../../src/config/database.php';

/* =========================
   DATE FILTER & VALIDATION
========================= */
$from = $_GET['from'] ?? null;
$to   = $_GET['to'] ?? null;

$where  = '';
$params = [];

try {
    if ($from && $to) {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            throw new Exception('Invalid date format.');
        }
        if ($from > $to) {
            throw new Exception('"From" date cannot be later than "To" date.');
        }
        $where = "WHERE rt.created_at BETWEEN :from AND :to";
        $params = [
            'from' => $from . ' 00:00:00',
            'to'   => $to . ' 23:59:59'
        ];
    }

    /* =========================
       FETCH RESERVATION DATA
    ========================= */
    $stmt = $pdo->prepare("
        SELECT
          r.reservation_id,
          r.player_1 AS customer,
          COALESCE(r.table_name_snapshot, t.name) AS table_room,
          r.time_in,
          r.time_out,
          r.duration_minutes,
          r.downpayment,
          r.total_cost,
          r.ktv_enabled,
          CONCAT(u.first_name, ' ', u.last_name) AS cashier,
          rt.created_at
        FROM reservation_transactions rt
        JOIN reservations r ON r.reservation_id = rt.reservation_id
        JOIN tables t ON t.table_id = r.table_id
        JOIN users u ON u.user_id = rt.created_by
        $where
        ORDER BY rt.created_at DESC
    ");
    $stmt->execute($params);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($records)) {
        throw new Exception('No transactions found for the selected date range.');
    }

    /* =========================
       CSV EXPORT HEADERS
    ========================= */
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="reservation_transactions_' . date('Ymd_His') . '.csv"');

    $out = fopen('php://output', 'w');

    // Add BOM for Excel UTF-8 compatibility
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

    /* COLUMN HEADERS */
    fputcsv($out, [
        'Reservation ID',
        'Customer',
        'Table / Room',
        'Time Range',
        'Total Time',
        'Downpayment (₱)',
        'Total Cost (₱)',
        'KTV',
        'Cashier',
        'Transaction Date'
    ]);

    /* ROWS */
foreach ($records as $r) {
    // Use the pre-calculated duration_minutes from database and convert to HH:MM:SS
    $totalMinutes = (int)$r['duration_minutes'];
    $hours = floor($totalMinutes / 60);
    $minutes = $totalMinutes % 60;
    $seconds = 0; // Duration is stored in minutes
    
    $totalTime = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
    
    // Format time range (e.g., "2:00 PM - 4:30 PM")
    $timeRange = date('g:i A', strtotime($r['time_in'])) . ' - ' . date('g:i A', strtotime($r['time_out']));
    
    fputcsv($out, [
        'R-' . $r['reservation_id'],
        $r['customer'],
        $r['table_room'],
        $timeRange,
        $totalTime,
        number_format((float)$r['downpayment'], 2),
        number_format((float)$r['total_cost'], 2),
        $r['ktv_enabled'] ? 'Yes' : 'No',
        $r['cashier'],
        // ✅ Force Excel to keep it as text (12-hour format)
        "'" . date('m/d/Y h:i A', strtotime($r['created_at']))
    ]);
}


    fclose($out);
    exit;

} catch (Exception $e) {
    // Redirect back with a toast-compatible error
    header('Location: ' . base_url('public/admin/reservation-transactions.php?error=' . urlencode($e->getMessage())));
    exit;
}
