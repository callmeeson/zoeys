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

        $where = "WHERE wt.billed_at BETWEEN :from AND :to";
        $params = [
            'from' => $from . ' 00:00:00',
            'to'   => $to . ' 23:59:59'
        ];
    }

    /* =========================
       FETCH WALK-IN TRANSACTIONS
    ========================= */
    $stmt = $pdo->prepare("
        SELECT
            ws.session_id,
            COALESCE(ws.table_name_snapshot, t.name) AS table_name,
            ws.start_time,
            ws.end_time,
            ws.duration_minutes,
            ws.total_cost,
            ws.player_1,
            ws.player_2,
            ws.player_3,
            ws.player_4,
            wt.transaction_id,
            wt.amount_paid,
            CONCAT(u.first_name, ' ', u.last_name) AS cashier,
            wt.billed_at AS transaction_date
        FROM walkin_transactions wt
        JOIN walkin_sessions ws ON ws.session_id = wt.session_id
        JOIN tables t ON t.table_id = ws.table_id
        JOIN users u ON u.user_id = wt.billed_by
        $where
        ORDER BY wt.billed_at DESC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($rows)) {
        throw new Exception('No transactions found for the selected date range.');
    }

    /* =========================
       CSV HEADERS
    ========================= */
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="walkin_transactions_' . date('Ymd_His') . '.csv"');

    $out = fopen('php://output', 'w');

    // ✅ Excel-friendly BOM for UTF-8 encoding
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

    // Header row
    fputcsv($out, [
        'Transaction ID',
        'Table',
        'Players',
        'Time Range',
        'Duration',
        'Total Cost (₱)',
        'Cashier',
        'Transaction Date'
    ]);

    /* =========================
       WRITE ROWS
    ========================= */
    foreach ($rows as $r) {
        // Combine players into a comma-separated string
        $players = array_filter([
            $r['player_1'],
            $r['player_2'],
            $r['player_3'],
            $r['player_4']
        ]);
        $playersStr = implode(', ', $players);
        
        // Format time range (e.g., "2:00 PM - 3:00 PM")
        $timeRange = date('g:i A', strtotime($r['start_time'])) . ' - ' . date('g:i A', strtotime($r['end_time']));
        
        // Format duration as HH:MM:SS
        $totalMinutes = (int)$r['duration_minutes'];
        $hours = floor($totalMinutes / 60);
        $minutes = $totalMinutes % 60;
        $seconds = 0; // Sessions are tracked in minutes
        
        // Time format (HH:MM:SS)
        $durationStr = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
        
        fputcsv($out, [
            'TX-' . $r['transaction_id'],
            $r['table_name'],
            $playersStr,
            $timeRange,
            $durationStr,
            number_format((float)$r['total_cost'], 2),
            $r['cashier'],
            // ✅ Force Excel to keep as text, preserve 12-hour AM/PM
            "'" . date('m/d/Y h:i A', strtotime($r['transaction_date']))
        ]);
    }

    fclose($out);
    exit;

} catch (Exception $e) {
    // 🚨 Redirect to transaction page with toast-friendly message
    header('Location: ' . base_url('public/admin/walkin-transactions.php?error=' . urlencode($e->getMessage())));
    exit;
}
