<?php
declare(strict_types=1);

final class UserRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function findByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, full_name, email, password_hash, status, failed_login_attempts, locked_until, session_version, deleted_at
             FROM users WHERE email = :email AND deleted_at IS NULL LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();
        return $user === false ? null : $user;
    }

    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, full_name, email, status, session_version, deleted_at
             FROM users WHERE id = :id AND deleted_at IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();
        return $user === false ? null : $user;
    }

    public function create(string $name, string $email, string $passwordHash): int
    {
        $statement = $this->pdo->prepare(
            "INSERT INTO users (full_name, email, password_hash, status)
             VALUES (:full_name, :email, :password_hash, 'active')"
        );
        $statement->execute([
            'full_name' => $name,
            'email' => $email,
            'password_hash' => $passwordHash,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function recordFailedLogin(int $id, int $limit, int $lockMinutes): void
    {
        $lockedUntil = gmdate('Y-m-d H:i:s', time() + ($lockMinutes * 60));
        $statement = $this->pdo->prepare(
            'UPDATE users
             SET locked_until = CASE
                    WHEN failed_login_attempts + 1 >= :lock_limit
                    THEN :locked_until
                    ELSE locked_until
                 END,
                 failed_login_attempts = LEAST(failed_login_attempts + 1, :limit)
             WHERE id = :id'
        );
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':lock_limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':locked_until', $lockedUntil);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
    }

    public function clearFailedLogins(int $id): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE users SET failed_login_attempts = 0, locked_until = NULL,
             last_login_at = UTC_TIMESTAMP() WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
    }

    public function createResetToken(int $userId, string $tokenHash, int $minutes): void
    {
        $expiresAt = gmdate('Y-m-d H:i:s', time() + ($minutes * 60));
        $statement = $this->pdo->prepare(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, :expires_at)'
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':token_hash', $tokenHash);
        $statement->bindValue(':expires_at', $expiresAt);
        $statement->execute();
    }

    public function invalidateResetTokens(int $userId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP()
             WHERE user_id = :user_id AND used_at IS NULL'
        );
        $statement->execute(['user_id' => $userId]);
    }

    public function findValidResetToken(string $tokenHash): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, user_id FROM password_reset_tokens
             WHERE token_hash = :token_hash AND used_at IS NULL
               AND expires_at > UTC_TIMESTAMP() LIMIT 1'
        );
        $statement->execute(['token_hash' => $tokenHash]);
        $token = $statement->fetch();
        return $token === false ? null : $token;
    }

    public function consumeResetToken(int $tokenId, int $userId, string $passwordHash): bool
    {
        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare(
                'SELECT id FROM password_reset_tokens
                 WHERE id = :id AND user_id = :user_id AND used_at IS NULL
                   AND expires_at > UTC_TIMESTAMP() FOR UPDATE'
            );
            $lock->execute(['id' => $tokenId, 'user_id' => $userId]);
            if ($lock->fetchColumn() === false) {
                $this->pdo->rollBack();
                return false;
            }

            $updateUser = $this->pdo->prepare(
                'UPDATE users SET password_hash = :password_hash,
                 session_version = session_version + 1,
                 failed_login_attempts = 0, locked_until = NULL
                 WHERE id = :user_id AND deleted_at IS NULL'
            );
            $updateUser->execute(['password_hash' => $passwordHash, 'user_id' => $userId]);
            if ($updateUser->rowCount() !== 1) {
                $this->pdo->rollBack();
                return false;
            }

            $consume = $this->pdo->prepare(
                'UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP()
                 WHERE user_id = :user_id AND used_at IS NULL'
            );
            $consume->execute(['user_id' => $userId]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $exception;
        }
    }

    public function updatePassword(int $userId, string $passwordHash): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE users SET password_hash = :password_hash,
             session_version = session_version + 1,
             failed_login_attempts = 0, locked_until = NULL
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['password_hash' => $passwordHash, 'id' => $userId]);
    }
}
