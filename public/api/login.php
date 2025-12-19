<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../src/utils/csrf.php';
require_once __DIR__ . '/../../src/utils/Password.php';

$pdo = require __DIR__ . '/../../src/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$data = $_POST;

// CSRF
csrf_verify($data['csrf_token'] ?? null);

// Basic validation
if (empty($data['username']) || empty($data['password'])) {
    header('Location: ' . base_url('public/login.php?error=missing'));
    exit;
}

// Fetch user
$stmt = $pdo->prepare(
    'SELECT user_id, password_hash, role, is_active, first_name, last_name
     FROM users
     WHERE username = :username
     LIMIT 1'
);

$stmt->execute(['username' => $data['username']]);
$user = $stmt->fetch();

if (!$user || !$user['is_active']) {
    header('Location: ' . base_url('public/login.php?error=invalid'));
    exit;
}

// Verify password
if (!Password::verify($data['password'], $user['password_hash'])) {
    header('Location: ' . base_url('public/login.php?error=invalid'));
    exit;
}

// Login success
$_SESSION['user_id']    = $user['user_id'];
$_SESSION['role']       = $user['role'];
$_SESSION['first_name'] = $user['first_name'];
$_SESSION['last_name']  = $user['last_name'];

// ⚠️ Check Maintenance Mode
require_once __DIR__ . '/../../src/utils/Settings.php';
if (Settings::get('maintenance_mode') === '1' && $user['role'] !== 'super_admin') {
    session_destroy();
    header('Location: ' . base_url('public/login.php?error=' . urlencode('System is in maintenance mode.')));
    exit;
}

// Redirect based on role
if ($user['role'] === 'super_admin') {
     header('Location: ' . base_url('public/admin/dashboard.php'));
     exit;
}

if ($user['role'] === 'admin') {
    header('Location: ' . base_url('public/admin/dashboard.php'));
} elseif ($user['role'] === 'staff') {
    header('Location: ' . base_url('public/staff/dashboard.php'));
} else {
    session_destroy();
    header('Location: ' . base_url('public/login.php?error=' . urlencode('Unknown role')));
}
exit;
