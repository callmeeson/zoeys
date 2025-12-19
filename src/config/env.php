<?php
declare(strict_types=1);

require_once __DIR__ . '/../utils/helpers.php';


/**
 * Loads environment variables from .env into $_ENV
 * Fails fast if file is missing
 */

$envPath = dirname(__DIR__, 2) . '/.env';

if (!file_exists($envPath)) {
    throw new RuntimeException('.env file not found');
}

$lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

foreach ($lines as $line) {
    if (str_starts_with(trim($line), '#')) {
        continue;
    }

    [$key, $value] = array_map('trim', explode('=', $line, 2));

    $value = trim($value, "\"'");

    $_ENV[$key] = $value;
}
