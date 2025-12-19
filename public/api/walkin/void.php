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

    /* --- Validate session --- */
    $stmt = $pdo->prepare("
        SELECT status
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
        throw new Exception('Only active sessions can be voided.');
    }

    /* --- Void the session --- */
    $stmt = $pdo->prepare("
        UPDATE walkin_sessions
        SET status = 'void', voided_by = :uid
        WHERE session_id = :id
    ");

    $stmt->execute(['uid' => $_SESSION['user_id'], 'id' => $sessionId]);

    // 📜 AUDIT LOG
    require_once __DIR__ . '/../../../src/utils/AuditLogger.php';
    AuditLogger::log('SESSION_VOID', "Voided walk-in session W-$sessionId");

    header('Location: ' . base_url('public/staff/walkin.php?success=' . urlencode('Session successfully voided.')));
    exit;

} catch (Exception $e) {
    header('Location: ' . base_url('public/staff/walkin.php?error=' . urlencode($e->getMessage())));
    exit;
}
?>
