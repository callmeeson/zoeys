<?php
declare(strict_types=1);

session_start();

// Clear session data
$_SESSION = [];

// Remove session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Destroy session
session_destroy();

require_once __DIR__ . '/../../src/config/env.php';

// Redirect to login
header('Location: ' . base_url('public/login.php?logged_out=1'));
exit;
