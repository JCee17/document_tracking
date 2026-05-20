<?php
// lib/security_logger.php

class SecurityLogger
{
    public static function log(string $action, ?int $userId = null, ?string $username = null, ?string $ip = null): void
    {
        $conn = $GLOBALS['conn'] ?? null;
        if (!($conn instanceof PDO)) return;

        $ip = $ip ?: ($_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN');

        $sql = "INSERT INTO security_logs (user_id, username, action, ip_address)
                VALUES (:uid, :uname, :action, :ip)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':uid'    => $userId,
            ':uname'  => $username,
            ':action' => $action,
            ':ip'     => $ip,
        ]);
    }

    public static function getLogs(int $limit = 100, ?string $actionFilter = null): array
    {
        $conn = $GLOBALS['conn'] ?? null;
        if (!($conn instanceof PDO)) return [];

        $limit = max(1, (int)$limit);

        $sql = "SELECT username, action, ip_address, timestamp
                FROM security_logs";
        if ($actionFilter !== null) {
            $sql .= " WHERE action = :action";
        }
        $sql .= " ORDER BY timestamp DESC LIMIT :limit";

        $stmt = $conn->prepare($sql);

        if ($actionFilter !== null) {
            $stmt->bindValue(':action', $actionFilter, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
