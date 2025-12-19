<?php
declare(strict_types=1);

function requireRole(string $role): void
{
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $role) {
        http_response_code(403);
        exit('Forbidden');
    }
}
