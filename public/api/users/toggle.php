<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../src/middleware/auth.php';

if (!in_array($_SESSION['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    exit('Forbidden');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$pdo = require __DIR__ . '/../../../src/config/database.php';

try {
    // ✅ Sanitize and validate input
    $userId = (int)($_POST['user_id'] ?? 0);
    if ($userId <= 0) {
        throw new Exception('Invalid user ID.');
    }

    // ⛔ Self-check
    if ($userId === $_SESSION['user_id']) {
        throw new Exception('You cannot deactivate your own account.');
    }

    // ✅ Check if user exists
    $check = $pdo->prepare("SELECT username, is_active, role FROM users WHERE user_id = :id LIMIT 1");
    $check->execute(['id' => $userId]);
    $user = $check->fetch();

    if (!$user) {
        throw new Exception('User not found.');
    }

    // ⛔ Super Admin Policy
    if ($_SESSION['role'] !== 'super_admin') {
        if ($user['role'] === 'admin' || $user['role'] === 'super_admin') {
            throw new Exception('You cannot modify Admin or Super Admin accounts.');
        }
    }

    // ✅ Toggle activation state
    $newStatus = $user['is_active'] ? 0 : 1;
    $stmt = $pdo->prepare("UPDATE users SET is_active = :status WHERE user_id = :id");
    $stmt->execute(['status' => $newStatus, 'id' => $userId]);

    // ✅ Feedback message
    $statusText = $newStatus ? 'activated' : 'deactivated';
    $message = sprintf('User "%s" successfully %s.', htmlspecialchars($user['username']), $statusText);

    // 📜 AUDIT LOG
    require_once __DIR__ . '/../../../src/utils/AuditLogger.php';
    AuditLogger::log('USER_TOGGLE', "User '$user[username]' was $statusText");

    header('Location: ' . base_url('public/admin/users.php?success=' . urlencode($message)));
    exit;

} catch (Exception $e) {
    // Optional: log server-side for diagnostics
    // error_log('Toggle user failed: ' . $e->getMessage());

    header('Location: ' . base_url('public/admin/users.php?error=' . urlencode($e->getMessage())));
    exit;
}
