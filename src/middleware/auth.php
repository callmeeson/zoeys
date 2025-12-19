<?php
declare(strict_types=1);

/**
 * Session authentication middleware
 */

session_start([
    'cookie_httponly' => true,
    'use_strict_mode' => true
]);

require_once __DIR__ . '/../config/env.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    header('Location: ' . base_url('public/login.php'));
    exit;
}

require_once __DIR__ . '/../utils/Settings.php';

// ⚠️ MAINTENANCE MODE CHECK
$maintenance = Settings::get('maintenance_mode');

if ($maintenance === '1' && ($_SESSION['role'] ?? '') !== 'super_admin') {
    // If not super admin, kick them out
    session_destroy();
    header('Location: ' . base_url('public/maintenance.php'));
    exit;
}
