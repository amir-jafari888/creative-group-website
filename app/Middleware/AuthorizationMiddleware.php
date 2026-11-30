<?php
declare(strict_types=1);

final class AuthorizationMiddleware
{
    public static function can(?array $user, string $permission): bool
    {
        if ($user === null || !isset($user['id'])) return false;
        return (new AuthorizationService(DatabaseManager::connection()))
            ->hasPermission((int) $user['id'], $permission);
    }

    public static function requirePermission(?array $user, string $permission, string $loginUrl = '?page=login'): void
    {
        if ($user === null || !isset($user['id'])) {
            header('Location: ' . $loginUrl, true, 303);
            exit;
        }

        if (!self::can($user, $permission)) {
            self::deny();
        }
    }

    public static function requireAnyPermission(?array $user, array $permissions, string $loginUrl = '?page=login'): void
    {
        if ($user === null || !isset($user['id'])) {
            header('Location: ' . $loginUrl, true, 303);
            exit;
        }

        $authorization = new AuthorizationService(DatabaseManager::connection());
        if (!$authorization->hasAnyPermission((int) $user['id'], $permissions)) {
            self::deny();
        }
    }

    public static function requireAllPermissions(?array $user, array $permissions, string $loginUrl = '?page=login'): void
    {
        if ($user === null || !isset($user['id'])) {
            header('Location: ' . $loginUrl, true, 303);
            exit;
        }

        $authorization = new AuthorizationService(DatabaseManager::connection());
        if (!$authorization->hasAllPermissions((int) $user['id'], $permissions)) {
            self::deny();
        }
    }

    private static function deny(): never
    {
        http_response_code(403);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><title>دسترسی غیرمجاز</title><body><main><h1>دسترسی غیرمجاز</h1><p>مجوز لازم برای انجام این عملیات را ندارید.</p></main></body></html>';
        exit;
    }
}
