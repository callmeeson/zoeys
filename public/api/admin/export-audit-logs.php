<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../src/middleware/auth.php';

if ($_SESSION['role'] !== 'super_admin') {
    http_response_code(403);
    exit('Super Admins only');
}

$pdo = require __DIR__ . '/../../../src/config/database.php';

// Filters
$filterUser   = $_GET['user_id'] ?? '';
$filterAction = $_GET['action'] ?? '';
$filterDate   = $_GET['date'] ?? '';

// Build Query
$where = [];
$params = [];

if ($filterUser) {
    $where[] = "a.user_id = :uid";
    $params[':uid'] = $filterUser;
}
if ($filterAction) {
    $where[] = "a.action = :action";
    $params[':action'] = $filterAction;
}
if ($filterDate) {
    $where[] = "DATE(a.created_at) = :date";
    $params[':date'] = $filterDate;
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

try {
    // Fetch all logs matching filters (no pagination for export)
    $sql = "
        SELECT a.*, u.username, u.role
        FROM audit_logs a
        LEFT JOIN users u ON u.user_id = a.user_id
        $whereClause
        ORDER BY a.created_at DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($logs)) {
        throw new Exception('No audit logs found for the selected filters.');
    }

    // CSV Headers
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="audit_logs_' . date('Ymd_His') . '.csv"');

    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM for UTF-8

    // Header row
    fputcsv($out, [
        'Log ID',
        'Username',
        'Role',
        'Action',
        'Details',
        'IP Address',
        'Date & Time'
    ]);

    // Data rows
    foreach ($logs as $log) {
        fputcsv($out, [
            $log['log_id'] ?? '',
            $log['username'] ?? 'Unknown',
            $log['role'] ?? '',
            $log['action'] ?? '',
            $log['details'] ?? '',
            $log['ip_address'] ?? '',
            date('Y-m-d H:i:s', strtotime($log['created_at'] ?? 'now'))
        ]);
    }

    fclose($out);
    exit;

} catch (Exception $e) {
    header('Location: ' . base_url('public/admin/audit-logs.php?error=' . urlencode($e->getMessage())));
    exit;
}
