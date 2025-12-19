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
    $data = $_POST;

    // ✅ Validation
    $required = ['first_name', 'last_name', 'username', 'password', 'role'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            throw new Exception("Missing required field: " . ucfirst(str_replace('_', ' ', $field)));
        }
    }

    $firstName = clean($data['first_name']);
    $lastName  = clean($data['last_name']);
    $username  = clean($data['username']);
    $password  = $data['password']; // raw password before hashing
    $role      = clean($data['role']);

    if (!in_array($role, ['staff', 'admin'], true)) {
        throw new Exception('Invalid role selection.');
    }

    // ✅ Password strength validation
    if (strlen($password) < 8) {
        throw new Exception('Password must be at least 8 characters long.');
    }

    // ⛔ Only Super Admin can create Admins
    if ($role === 'admin' && $_SESSION['role'] !== 'super_admin') {
        throw new Exception('You do not have permission to create Admin users.');
    }

    // ✅ Check for duplicate username
    $check = $pdo->prepare("SELECT 1 FROM users WHERE username = :username LIMIT 1");
    $check->execute(['username' => $username]);
    if ($check->fetch()) {
        throw new Exception('Username already exists. Please choose another.');
    }

    // ✅ Hash password
    $passwordHash = Password::hash($password);

    // ✅ Insert user securely
    $insert = $pdo->prepare("
        INSERT INTO users (first_name, last_name, username, password_hash, role, is_active, created_at)
        VALUES (:first_name, :last_name, :username, :password_hash, :role, 1, NOW())
    ");

    $insert->execute([
        'first_name'    => $firstName,
        'last_name'     => $lastName,
        'username'      => $username,
        'password_hash' => $passwordHash,
        'role'          => $role
    ]);

    // 📜 AUDIT LOG
    require_once __DIR__ . '/../../../src/utils/AuditLogger.php';
    AuditLogger::log('USER_CREATE', "Created user '$username' ($role)");

    header('Location: ' . base_url('public/admin/users.php?success=' . urlencode('User created successfully!')));
    exit;

} catch (Exception $e) {
    // ✅ Log error in production (optional)
    // error_log($e->getMessage());

    header('Location: ' . base_url('public/admin/users.php?error=' . urlencode($e->getMessage())));
    exit;
}
