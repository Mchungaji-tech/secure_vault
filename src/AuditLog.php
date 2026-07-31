<?php

namespace App;

use PDO;

class AuditLog
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    /**
     * Log a security-relevant event.
     */
    public function log(
        int $userId,
        string $action,
        string $description,
        string $ipAddress = '',
        string $userAgent = '',
        array $metadata = []
    ): bool {
        $ipAddress = $ipAddress ?: ($this->getIpAddress());
        $userAgent = $userAgent ?: ($this->getUserAgent());
        $metadataJson = !empty($metadata) ? json_encode($metadata, JSON_THROW_ON_ERROR) : null;

        $stmt = $this->pdo->prepare(
            "INSERT INTO audit_logs (user_id, action, description, ip_address, user_agent, metadata, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())"
        );

        return $stmt->execute([$userId, $action, $description, $ipAddress, $userAgent, $metadataJson]);
    }

    /**
     * Get the client IP address.
     */
    public static function getIpAddress(): string
    {
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            return $_SERVER['HTTP_CF_CONNECTING_IP'];
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            return trim($ips[0]);
        }
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }

    /**
     * Get the user agent string.
     */
    public static function getUserAgent(): string
    {
        return $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    }

    /**
     * Get recent audit logs for a user.
     */
    public function getRecentLogs(int $userId, int $limit = 50): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT action, description, ip_address, user_agent, metadata, created_at
             FROM audit_logs
             WHERE user_id = ?
             ORDER BY created_at DESC
             LIMIT ?"
        );
        $stmt->execute([$userId, $limit]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get all audit logs (for admin/security review).
     */
    public function getAllLogs(int $limit = 100): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT al.id, al.user_id, u.username, al.action, al.description, al.ip_address, al.user_agent, al.metadata, al.created_at
             FROM audit_logs al
             LEFT JOIN users u ON al.user_id = u.id
             ORDER BY al.created_at DESC
             LIMIT ?"
        );
        $stmt->execute([$limit]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

