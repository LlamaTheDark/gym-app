<?php

declare(strict_types=1);

namespace App\Auth;

use PDO;

final class AuthRepository {
    public function __construct(private PDO $pdo) {}

    public function approvedEmailExists(string $email): bool {
        $stmt = $this->pdo->prepare('SELECT EXISTS(SELECT 1 FROM approved_emails WHERE lower(email) = lower(:email))');
        $stmt->execute(['email' => $email]);
        return (bool) $stmt->fetchColumn();
    }

    /** @return ?array<string, mixed> */
    public function findUserByEmail(string $email): ?array {
        $stmt = $this->pdo->prepare('SELECT id, email, password_hash, theme FROM users WHERE lower(email) = lower(:email)');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        return $user === false ? null : $user;
    }

    public function userExists(string $email): bool {
        return $this->findUserByEmail($email) !== null;
    }

    public function createUser(string $email, string $passwordHash): int {
        $stmt = $this->pdo->prepare(<<<'SQL'
            INSERT INTO users (email, password_hash)
            VALUES (:email, :password_hash)
            RETURNING id
        SQL);
        $stmt->execute([
            'email' => $email,
            'password_hash' => $passwordHash,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function recordLogin(int $userId): void {
        $stmt = $this->pdo->prepare('UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE id = :id');
        $stmt->execute(['id' => $userId]);
    }

    public function updateTheme(int $userId, string $theme): void {
        $stmt = $this->pdo->prepare('UPDATE users SET theme = :theme WHERE id = :id');
        $stmt->execute([
            'id' => $userId,
            'theme' => $theme,
        ]);
    }
}
