<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../src/middleware/auth.php';

if (!in_array($_SESSION['role'], ['staff', 'admin', 'super_admin'], true)) {
    http_response_code(403);
    exit('Access denied');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$pdo = require __DIR__ . '/../../../src/config/database.php';

/* --- Validation + Error Handling --- */
function validate_input($data, string $type = 'int') {
    $data = trim((string)$data);
    if ($type === 'int' && (!is_numeric($data) || (int)$data <= 0)) {
        throw new Exception('Invalid reservation ID.');
    }
    return (int)$data;
}

try {
    if (empty($_POST['reservation_id'])) {
        throw new Exception('Missing reservation ID.');
    }

    $id = validate_input($_POST['reservation_id'], 'int');

    /* Check reservation existence and status */
    $stmt = $pdo->prepare("
        SELECT status FROM reservations
        WHERE reservation_id = :id
        LIMIT 1
    ");
    $stmt->execute(['id' => $id]);
    $res = $stmt->fetch();

    if (!$res) {
        throw new Exception('Reservation not found.');
    }

    if ($res['status'] !== 'active') {
        throw new Exception('Only active reservations can be voided.');
    }

    /* VOID reservation */
    $stmt = $pdo->prepare("
        UPDATE reservations
        SET status = 'void', voided_by = :uid
        WHERE reservation_id = :id
    ");
    
    $stmt->execute(['uid' => $_SESSION['user_id'], 'id' => $id]);

    // 📜 AUDIT LOG
    require_once __DIR__ . '/../../../src/utils/AuditLogger.php';
    AuditLogger::log('RESERVATION_VOID', "Voided reservation R-$id");

    header('Location: ' . base_url('public/staff/reservation.php?success=' . urlencode('Reservation voided successfully.')));
    exit;

} catch (Exception $e) {
    header('Location: ' . base_url('public/staff/reservation.php?error=' . urlencode($e->getMessage())));
    exit;
}
?>
