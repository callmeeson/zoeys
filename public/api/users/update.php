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

require_once __DIR__ . '/../../../src/utils/Password.php';
$pdo = require __DIR__ . '/../../../src/config/database.php';

/**
 * Helper: sanitize and validate string input
 */
function clean(string $value): string {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

try {
    // ✅ Sanitize and collect input
    $userId    = (int)($_POST['user_id'] ?? 0);
    $firstName = clean($_POST['first_name'] ?? '');
    $lastName  = clean($_POST['last_name'] ?? '');
    $username  = clean($_POST['username'] ?? '');
    $password  = trim($_POST['password'] ?? '');
    $role      = clean($_POST['role'] ?? '');

    // ✅ Validate required fields
    if (!$userId || !$firstName || !$lastName || !$username || !$role) {
        throw new Exception('Missing required fields.');
    }

    if (!in_array($role, ['staff', 'admin'], true)) {
        throw new Exception('Invalid role selected.');
    }

    // ⛔ Start Permission Checks
    if ($_SESSION['role'] !== 'super_admin') {
        // 1. Cannot set role to Admin
        if ($role === 'admin') {
            throw new Exception('You do not have permission to assign Admin role.');
        }

        // 2. Cannot edit an existing Admin
        $current = $pdo->prepare("SELECT role FROM users WHERE user_id = ?");
        $current->execute([$userId]);
        $targetRole = $current->fetchColumn();

        if ($targetRole === 'admin' || $targetRole === 'super_admin') {
            throw new Exception('You cannot edit Admin or Super Admin accounts.');
        }
    }

    // 🚫 Check for duplicate username (excluding current user)
    $check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = :username AND user_id != :id");
    $check->execute(['username' => $username, 'id' => $userId]);

    if ($check->fetchColumn() > 0) {
        throw new Exception('Username already taken. Please choose another.');
    }

    // ✅ Build update query dynamically
    $sql = "UPDATE users
            SET username = :username,
                first_name = :first_name,
                last_name = :last_name,
                role = :role";

    $params = [
        'username'   => $username,
        'first_name' => $firstName,
        'last_name'  => $lastName,
        'role'       => $role,
        'user_id'    => $userId
    ];

    if (!empty($password)) {
        // ✅ Password strength validation
        if (strlen($password) < 8) {
            throw new Exception('Password must be at least 8 characters long.');
        }
        $sql .= ", password_hash = :password_hash";
        $params['password_hash'] = Password::hash($password);
    }

    $sql .= " WHERE user_id = :user_id";

    // ✅ Execute update
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    if ($stmt->rowCount() === 0) {
        // Covers case when no actual changes were made
        header('Location: ' . base_url('public/admin/users.php?success=' . urlencode('No changes detected.')));
        exit;
    }

    // 📜 AUDIT LOG
    require_once __DIR__ . '/../../../src/utils/AuditLogger.php';
    AuditLogger::log('USER_UPDATE', "Updated user ID $userId ($username)");

    header('Location: ' . base_url('public/admin/users.php?success=' . urlencode('User updated successfully.')));
    exit;

} catch (Exception $e) {
    // Optional: log for server review
    // error_log('User update failed: ' . $e->getMessage());

    header('Location: ' . base_url('public/admin/users.php?error=' . urlencode($e->getMessage())));
    exit;
}
