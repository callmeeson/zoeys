<?php
declare(strict_types=1);

class Settings
{
    private static array $cache = [];
    private static $pdo = null;

    private static function getPdo()
    {
        if (self::$pdo === null) {
            self::$pdo = require __DIR__ . '/../config/database.php';
        }
        return self::$pdo;
    }

    public static function get(string $key, string $default = ''): string
    {
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }

        try {
            $pdo = self::getPdo();
            $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1");
            $stmt->execute([$key]);
            $value = $stmt->fetchColumn();

            if ($value !== false) {
                self::$cache[$key] = $value;
                return $value;
            }
        } catch (Exception $e) {
            // Fallback to default if DB fails
        }

        return $default;
    }

    public static function set(string $key, string $value): void
    {
        $pdo = self::getPdo();
        $stmt = $pdo->prepare("
            INSERT INTO system_settings (setting_key, setting_value) 
            VALUES (:key, :val) 
            ON DUPLICATE KEY UPDATE setting_value = :val2
        ");
        $stmt->execute(['key' => $key, 'val' => $value, 'val2' => $value]);
        self::$cache[$key] = $value;
    }
}
