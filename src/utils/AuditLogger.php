<?php
declare(strict_types=1);

class AuditLogger
{
    public static function log(string $action, ?string $details = null): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = (int)($_SESSION['user_id'] ?? 0);
        
        if ($userId <= 0) {
            return;
        }

        $pdo = require __DIR__ . '/../config/database.php';

        try {
            $stmt = $pdo->prepare("
                INSERT INTO audit_logs (user_id, action, details, ip_address)
                VALUES (:user_id, :action, :details, :ip)
            ");

            $stmt->execute([
                'user_id' => $userId,
                'action'  => substr($action, 0, 50),
                'details' => $details,
                'ip'      => $_SERVER['REMOTE_ADDR'] ?? null
            ]);
        } catch (Exception $e) {
            // Silently fail to avoid breaking the main app flow
        }
    }
}
