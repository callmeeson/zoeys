<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../src/middleware/auth.php';

if (!in_array($_SESSION['role'], ['staff', 'admin', 'super_admin'])) {
    http_response_code(403);
    exit('Forbidden');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

/* ✅ Ensure local timezone */
date_default_timezone_set('Asia/Manila');

$pdo = require __DIR__ . '/../../../src/config/database.php';

/* --- Sanitize and validate input --- */
function clean_input($value): string {
    return htmlspecialchars(trim((string)$value));
}

try {
    $tableId  = (int)($_POST['table_id'] ?? 0);
    $hours    = (int)($_POST['hours'] ?? 0);
    $minutes  = (int)($_POST['minutes'] ?? 0);
    $player1  = clean_input($_POST['player_1'] ?? '');
    $player2  = clean_input($_POST['player_2'] ?? '');
    $player3  = clean_input($_POST['player_3'] ?? '');
    $player4  = clean_input($_POST['player_4'] ?? '');

    if (!$tableId || !$player1 || ($hours === 0 && $minutes === 0)) {
        throw new Exception('Invalid input. Please fill all required fields.');
    }

    /* --- Compute session time --- */
    $durationMinutes = ($hours * 60) + $minutes;
    $start = new DateTime('now', new DateTimeZone('Asia/Manila'));
    $end   = (clone $start)->modify("+{$durationMinutes} minutes");

    /* --- Check for overlapping sessions --- */
    $check = $pdo->prepare("
        SELECT session_id
        FROM walkin_sessions
        WHERE table_id = :table_id
          AND status = 'active'
          AND (
              (
                STR_TO_DATE(start_time, '%Y-%m-%d %H:%i:%s') < :new_end
                AND STR_TO_DATE(end_time, '%Y-%m-%d %H:%i:%s') > :new_start
              )
          )
        LIMIT 1
    ");
    $check->execute([
        'table_id'  => $tableId,
        'new_start' => $start->format('Y-m-d H:i:s'),
        'new_end'   => $end->format('Y-m-d H:i:s')
    ]);

    if ($check->fetch()) {
        throw new Exception('This table is already in use for the selected time.');
    }

    /* --- Get table rate --- */
    $stmt = $pdo->prepare("
        SELECT p.regular_price, t.name
        FROM tables t
        JOIN table_prices p ON p.table_id = t.table_id
        WHERE t.table_id = ?
          AND t.is_active = 1
          AND t.type = 'walkin'
        LIMIT 1
    ");
    $stmt->execute([$tableId]);
    $table = $stmt->fetch();

    if (!$table) {
        throw new Exception('Invalid table selected.');
    }

    $rate = (float)$table['regular_price'];
    $tableName = $table['name'];
    $totalCost = round($rate * ($durationMinutes / 60), 2);

    /* --- Insert new session --- */
    $insert = $pdo->prepare("
        INSERT INTO walkin_sessions (
            table_id, table_name_snapshot,
            player_1, player_2, player_3, player_4,
            start_time, end_time, duration_minutes,
            rate_per_hour, total_cost,
            created_by
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $insert->execute([
        $tableId,
        $tableName,
        $player1,
        $player2 ?: null,
        $player3 ?: null,
        $player4 ?: null,
        $start->format('Y-m-d H:i:s'),
        $end->format('Y-m-d H:i:s'),
        $durationMinutes,
        $rate,
        $totalCost,
        $_SESSION['user_id']
    ]);

    header('Location: ' . base_url('public/staff/walkin.php?success=' . urlencode('Walk-in session created successfully.')));
    exit;

} catch (Exception $e) {
    header('Location: ' . base_url('public/staff/walkin.php?error=' . urlencode($e->getMessage())));
    exit;
}
?>
