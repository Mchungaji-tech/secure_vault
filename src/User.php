<?php

namespace App;

use PDO;

class User
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function register(string $username, string $password): bool
    {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)");
        return $stmt->execute([$username, $passwordHash]);
    }

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, username, password_hash, two_factor_secret, two_factor_enabled,
                   two_factor_recovery_codes, two_factor_confirmed_at, created_at, last_login_at
            FROM users
            WHERE username = ?
        ");
        $stmt->execute([$username]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getAuthById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, username, password_hash, two_factor_secret, two_factor_enabled,
                   two_factor_recovery_codes, two_factor_confirmed_at, created_at, last_login_at
            FROM users
            WHERE id = ?
        ");
        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, username, two_factor_enabled, two_factor_confirmed_at, created_at, last_login_at
            FROM users
            WHERE id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public function enableTwoFactor(int $userId, string $secret, array $recoveryCodes): bool
    {
        $hashedRecoveryCodes = json_encode(TwoFactor::hashRecoveryCodes($recoveryCodes), JSON_THROW_ON_ERROR);
        $stmt = $this->pdo->prepare("
            UPDATE users
            SET two_factor_secret = ?, two_factor_enabled = 1, two_factor_recovery_codes = ?,
                two_factor_confirmed_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");

        return $stmt->execute([$secret, $hashedRecoveryCodes, $userId]);
    }

    public function disableTwoFactor(int $userId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE users
            SET two_factor_secret = NULL, two_factor_enabled = 0, two_factor_recovery_codes = NULL,
                two_factor_confirmed_at = NULL
            WHERE id = ?
        ");

        return $stmt->execute([$userId]);
    }

    public function consumeRecoveryCode(int $userId, string $candidate): bool
    {
        $user = $this->getAuthById($userId);
        if (!$user || empty($user['two_factor_recovery_codes'])) {
            return false;
        }

        $hashes = json_decode($user['two_factor_recovery_codes'], true);
        if (!is_array($hashes)) {
            return false;
        }

        $matchedIndex = TwoFactor::verifyRecoveryCode($candidate, $hashes);
        if ($matchedIndex === null) {
            return false;
        }

        unset($hashes[$matchedIndex]);
        $stmt = $this->pdo->prepare("UPDATE users SET two_factor_recovery_codes = ? WHERE id = ?");

        return $stmt->execute([json_encode(array_values($hashes), JSON_THROW_ON_ERROR), $userId]);
    }

    public function countRecoveryCodes(int $userId): int
    {
        $user = $this->getAuthById($userId);
        if (!$user || empty($user['two_factor_recovery_codes'])) {
            return 0;
        }

        $hashes = json_decode($user['two_factor_recovery_codes'], true);

        return is_array($hashes) ? count($hashes) : 0;
    }

    public function touchLastLogin(int $userId): void
    {
        $stmt = $this->pdo->prepare("UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$userId]);
    }
}

