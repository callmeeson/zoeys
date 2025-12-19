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

date_default_timezone_set('Asia/Manila');

$pdo = require __DIR__ . '/../../../src/config/database.php';

try {
    $sessionId  = (int)($_POST['session_id'] ?? 0);
    $amountPaid = (float)($_POST['amount_paid'] ?? 0);

    if ($sessionId <= 0 || $amountPaid <= 0) {
        throw new Exception('Invalid billing data provided.');
    }

    /* --- Fetch session details --- */
    $stmt = $pdo->prepare("
        SELECT total_cost, status
        FROM walkin_sessions
        WHERE session_id = ?
        LIMIT 1
    ");
    $stmt->execute([$sessionId]);
    $session = $stmt->fetch();

    if (!$session) {
        throw new Exception('Session not found.');
    }

    if ($session['status'] !== 'active') {
        throw new Exception('Only active sessions can be billed.');
    }

    $amountDue = (float)$session['total_cost'];

    if ($amountPaid < $amountDue) {
        throw new Exception('Insufficient payment amount.');
    }

    /* --- Insert transaction record --- */
    $insert = $pdo->prepare("
        INSERT INTO walkin_transactions (
            session_id, amount_due, amount_paid, billed_by, cashier_name_snapshot
        ) VALUES (?, ?, ?, ?, ?)
    ");
    $insert->execute([
        $sessionId,
        $amountDue,
        $amountPaid,
        $_SESSION['user_id'],
        ($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? '')
    ]);

    /* --- Update session status --- */
    $update = $pdo->prepare("
        UPDATE walkin_sessions
        SET status = 'billed'
        WHERE session_id = ?
    ");
    $update->execute([$sessionId]);

    header('Location: ' . base_url('public/staff/walkin.php?success=' . urlencode('Session successfully billed.')));
    exit;

} catch (Exception $e) {
    header('Location: ' . base_url('public/staff/walkin.php?error=' . urlencode($e->getMessage())));
    exit;
}
?>
