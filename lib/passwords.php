<?php
// lib/passwords.php
// Helper functions for secure password hashing and rehashing.

function get_password_algo_options() {
    // Use reasonable defaults; adjust based on server capacity.
    if (defined('PASSWORD_ARGON2ID')) {
        return [
            'memory_cost' => 1 << 16, // 64 MB
            'time_cost'   => 4,
            'threads'     => 2,
        ];
    }
    // Bcrypt fallback
    return [
        'cost' => 12,
    ];
}

function password_hash_strong(string $plain): string {
    if (defined('PASSWORD_ARGON2ID')) {
        return password_hash($plain, PASSWORD_ARGON2ID, get_password_algo_options());
    }
    return password_hash($plain, PASSWORD_BCRYPT, get_password_algo_options());
}

/**
 * If the stored hash needs rehashing under the current algorithm/options,
 * compute a new hash and persist it using the provided PDO connection.
 *
 * @param PDO $conn
 * @param int $userId
 * @param string $currentHash
 * @param string $plainPassword
 */
function maybe_rehash_password(PDO $conn, int $userId, string $currentHash, string $plainPassword): void {
    $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    $opts = get_password_algo_options();
    if (password_needs_rehash($currentHash, $algo, $opts)) {
        $newHash = password_hash_strong($plainPassword);
        try {
            $stmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([$newHash, $userId]);
        } catch (PDOException $e) {
            // Log but don't break login flow
            error_log('Password rehash failed for user ' . $userId . ': ' . $e->getMessage());
        }
    }
}
