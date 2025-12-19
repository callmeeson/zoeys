<?php
declare(strict_types=1);

if (!function_exists('base_url')) {
    function base_url(string $path = ''): string
    {
        $root = $_ENV['BASE_URL'] ?? '/zoeys';
        return rtrim($root, '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset_url')) {
    function asset_url(string $path = ''): string
    {
        // Assets might be in public or root? 
        // Based on current usage: /zoeys/logo.jpg is in root.
        // /zoeys/public/ is where scripts are.
        // Let's just use base_url for now as the user controls the path.
        return base_url($path);
    }
}
