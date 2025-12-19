<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/middleware/auth.php';

if (!in_array($_SESSION['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    exit('Admins only');
}

$pdo = require __DIR__ . '/../../src/config/database.php';

/* =========================
   DATE FILTER
========================= */
$range = $_GET['range'] ?? 'today';
$from  = $_GET['from'] ?? date('Y-m-d');
$to    = $_GET['to'] ?? date('Y-m-d');

// Recalculate if range is preset (safety check, though passed params should be used)
if ($range === '7') {
    $from = date('Y-m-d', strtotime('-6 days'));
    $to   = date('Y-m-d');
} elseif ($range === '30') {
    $from = date('Y-m-d', strtotime('-29 days'));
    $to   = date('Y-m-d');
} elseif ($range === 'today') {
    $from = date('Y-m-d');
    $to   = date('Y-m-d');
}

$queryData = [
    'from' => "$from 00:00:00",
    'to'   => "$to 23:59:59"
];

try {
    /* =========================
       FETCH DATA
    ========================= */
    
    // 1. REVENUE BY TABLE
    $tableQuery = $pdo->prepare("
        SELECT table_name, SUM(total) as revenue FROM (
            SELECT COALESCE(ws.table_name_snapshot, t.name) as table_name, SUM(wt.amount_due) as total
            FROM walkin_transactions wt
            JOIN walkin_sessions ws ON ws.session_id = wt.session_id
            LEFT JOIN tables t ON t.table_id = ws.table_id
            WHERE wt.billed_at BETWEEN :from1 AND :to1
            GROUP BY table_name

            UNION ALL

            SELECT COALESCE(r.table_name_snapshot, t.name) as table_name, SUM(r.total_cost) as total
            FROM reservation_transactions rt
            JOIN reservations r ON r.reservation_id = rt.reservation_id
            LEFT JOIN tables t ON t.table_id = r.table_id
            WHERE rt.created_at BETWEEN :from2 AND :to2
            GROUP BY table_name
        ) as combined
        GROUP BY table_name
        ORDER BY revenue DESC
    ");
    $tableQuery->execute([
        'from1' => "$from 00:00:00", 'to1' => "$to 23:59:59",
        'from2' => "$from 00:00:00", 'to2' => "$to 23:59:59"
    ]);
    $revenueByTable = $tableQuery->fetchAll(PDO::FETCH_ASSOC);

    // 2. REVENUE BY STAFF
    $staffQuery = $pdo->prepare("
        SELECT staff_name, SUM(total) as revenue FROM (
            SELECT CONCAT(u.first_name, ' ', u.last_name) as staff_name, SUM(wt.amount_due) as total
            FROM walkin_transactions wt
            LEFT JOIN users u ON u.user_id = wt.billed_by
            WHERE wt.billed_at BETWEEN :from1 AND :to1
            GROUP BY staff_name

            UNION ALL

            SELECT CONCAT(u.first_name, ' ', u.last_name) as staff_name, SUM(r.total_cost) as total
            FROM reservation_transactions rt
            JOIN reservations r ON r.reservation_id = rt.reservation_id
            LEFT JOIN users u ON u.user_id = rt.created_by
            WHERE rt.created_at BETWEEN :from2 AND :to2
            GROUP BY staff_name
        ) as combined
        WHERE staff_name IS NOT NULL
        GROUP BY staff_name
        ORDER BY revenue DESC
    ");
    $staffQuery->execute([
        'from1' => "$from 00:00:00", 'to1' => "$to 23:59:59",
        'from2' => "$from 00:00:00", 'to2' => "$to 23:59:59"
    ]);
    $revenueByStaff = $staffQuery->fetchAll(PDO::FETCH_ASSOC);

    // 3. PEAK HOURS
    $peakQuery = $pdo->prepare("
        SELECT hour_of_day, SUM(total) as revenue FROM (
            SELECT HOUR(billed_at) as hour_of_day, SUM(amount_due) as total
            FROM walkin_transactions
            WHERE billed_at BETWEEN :from1 AND :to1
            GROUP BY hour_of_day

            UNION ALL

            SELECT HOUR(rt.created_at) as hour_of_day, SUM(r.total_cost) as total
            FROM reservation_transactions rt
            JOIN reservations r ON r.reservation_id = rt.reservation_id
            WHERE rt.created_at BETWEEN :from2 AND :to2
            GROUP BY hour_of_day
        ) as combined
        GROUP BY hour_of_day
        ORDER BY hour_of_day ASC
    ");
    $peakQuery->execute([
        'from1' => "$from 00:00:00", 'to1' => "$to 23:59:59",
        'from2' => "$from 00:00:00", 'to2' => "$to 23:59:59"
    ]);
    $peakHours = $peakQuery->fetchAll(PDO::FETCH_KEY_PAIR);

    /* =========================
       GENERATE CSV
    ========================= */
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="analytics_report_' . $from . '_to_' . $to . '.csv"');

    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM

    // HEADER INFO
    fputcsv($out, ['ZOEYS REPORT', "Generated: " . date('Y-m-d H:i:s')]);
    fputcsv($out, ['Period:', "$from to $to"]);
    fputcsv($out, []); // Blank line

    // SECTION 1: REVENUE BY TABLE
    fputcsv($out, ['REVENUE BY TABLE']);
    fputcsv($out, ['Table Name', 'Revenue (PHP)']);
    foreach ($revenueByTable as $row) {
        fputcsv($out, [$row['table_name'], number_format((float)$row['revenue'], 2, '.', '')]);
    }
    fputcsv($out, []); // Blank line

    // SECTION 2: REVENUE BY STAFF
    fputcsv($out, ['REVENUE BY STAFF']);
    fputcsv($out, ['Staff Name', 'Revenue (PHP)']);
    foreach ($revenueByStaff as $row) {
        fputcsv($out, [$row['staff_name'], number_format((float)$row['revenue'], 2, '.', '')]);
    }
    fputcsv($out, []); // Blank line

    // SECTION 3: PEAK HOURS
    fputcsv($out, ['PEAK HOURS ANALYSIS']);
    fputcsv($out, ['Hour (24h)', 'Revenue (PHP)']);
    for ($i = 0; $i < 24; $i++) {
        $val = $peakHours[$i] ?? 0;
        fputcsv($out, [sprintf('%02d:00', $i), number_format((float)$val, 2, '.', '')]);
    }

    fclose($out);
    exit;

} catch (Exception $e) {
    die("Error generating report: " . $e->getMessage());
}
