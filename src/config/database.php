<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Manila');

/**
 * PDO database connection
 * Fails fast on misconfiguration
 */

require_once __DIR__ . '/env.php';

$required = [
    'DB_HOST',
    'DB_PORT',
    'DB_NAME',
    'DB_USER',
    'DB_PASSWORD',
    'DB_CHARSET'
];

foreach ($required as $key) {
    if (!isset($_ENV[$key])) {
        throw new RuntimeException("Missing env variable: {$key}");
    }
}

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
    $_ENV['DB_HOST'],
    $_ENV['DB_PORT'],
    $_ENV['DB_NAME'],
    $_ENV['DB_CHARSET']
);

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO(
        $dsn,
        $_ENV['DB_USER'],
        $_ENV['DB_PASSWORD'],
        $options
    );
} catch (PDOException $e) {
    throw new RuntimeException('Database connection failed');
}

return $pdo;
