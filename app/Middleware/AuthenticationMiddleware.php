<?php
declare(strict_types=1);

final class AuthenticationMiddleware
{
    public static function user(array $config): ?array
    {
        $userId = $_SESSION['auth_user_id'] ?? null;
        $version = $_SESSION['auth_session_version'] ?? null;
        if (!is_int($userId) || !is_int($version) || $userId < 1 || $version < 0) return null;

        $now = time();
        $authenticatedAt = $_SESSION['auth_authenticated_at'] ?? null;
        $lastActivity = $_SESSION['auth_last_activity'] ?? null;
        if (!is_int($authenticatedAt) || !is_int($lastActivity)
            || ($now - $lastActivity) > 1800 || ($now - $authenticatedAt) > 43200) {
            self::clear();
            return null;
        }

        try {
            $auth = new AuthService(DatabaseManager::connection(), $config);
            $user = $auth->currentUser($userId, $version);
            if ($user === null) self::clear();
            else $_SESSION['auth_last_activity'] = $now;
            return $user;
        } catch (Throwable $exception) {
            error_log('[CTG][auth] Session validation failed: ' . $exception::class);
            return null;
        }
    }

    public static function requireGuest(?array $user, string $loginUrl): void
    {
        if ($user !== null) {
            header('Location: ' . $loginUrl, true, 303);
            exit;
        }
    }

    public static function clear(): void
    {
        unset($_SESSION['auth_user_id'], $_SESSION['auth_session_version'], $_SESSION['auth_authenticated_at'], $_SESSION['auth_last_activity']);
    }
}
