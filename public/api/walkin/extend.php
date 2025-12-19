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

try {
    $sessionId = (int)($_POST['session_id'] ?? 0);

    if ($sessionId <= 0) {
        throw new Exception('Invalid session ID.');
    }

    /* --- Fetch active session --- */
    $stmt = $pdo->prepare("
        SELECT ws.session_id, ws.table_id, ws.duration_minutes,
               ws.rate_per_hour, ws.end_time, ws.status
        FROM walkin_sessions ws
        WHERE ws.session_id = ?
        LIMIT 1
    ");
    $stmt->execute([$sessionId]);
    $session = $stmt->fetch();

    if (!$session) {
        throw new Exception('Session not found.');
    }

    if ($session['status'] !== 'active') {
        throw new Exception('Only active sessions can be extended.');
    }

    /* --- Calculate new time and cost --- */
    $newDuration = (int)$session['duration_minutes'] + 30;
    $newEnd = new DateTime($session['end_time']);
    $newEnd->modify('+30 minutes');
    $newCost = round($session['rate_per_hour'] * ($newDuration / 60), 2);

    /* --- Check overlap (prevent two active sessions on same table) --- */
    $check = $pdo->prepare("
        SELECT session_id
        FROM walkin_sessions
        WHERE table_id = :table_id
          AND status = 'active'
          AND session_id != :current_id
          AND (
              (
                STR_TO_DATE(start_time, '%Y-%m-%d %H:%i:%s') < :new_end
                AND STR_TO_DATE(end_time, '%Y-%m-%d %H:%i:%s') > :current_end
              )
          )
        LIMIT 1
    ");
    $check->execute([
        'table_id'     => $session['table_id'],
        'current_id'   => $sessionId,
        'new_end'      => $newEnd->format('Y-m-d H:i:s'),
        'current_end'  => $session['end_time']
    ]);

    if ($check->fetch()) {
        throw new Exception('Cannot extend — another session overlaps this time range.');
    }

    /* --- Update session --- */
    $update = $pdo->prepare("
        UPDATE walkin_sessions
        SET duration_minutes = ?, end_time = ?, total_cost = ?
        WHERE session_id = ?
    ");
    $update->execute([
        $newDuration,
        $newEnd->format('Y-m-d H:i:s'),
        $newCost,
        $sessionId
    ]);

    header('Location: ' . base_url('public/staff/walkin.php?success=' . urlencode('Session extended by 30 minutes.')));
    exit;

} catch (Exception $e) {
    header('Location: ' . base_url('public/staff/walkin.php?error=' . urlencode($e->getMessage())));
    exit;
}
?>
