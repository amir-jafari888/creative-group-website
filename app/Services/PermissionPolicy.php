<?php
declare(strict_types=1);

final class PermissionPolicy
{
    public static function isValidName(string $permission): bool
    {
        return preg_match('/^[a-z][a-z0-9_-]*(?:\.[a-z][a-z0-9_-]*)+$/D', $permission) === 1
            && strlen($permission) <= 150;
    }

    public static function normalize(array $permissions): array
    {
        $normalized = [];
        foreach ($permissions as $permission) {
            if (!is_string($permission) || !self::isValidName($permission)) {
                throw new InvalidArgumentException('Permission name is invalid.');
            }
            $normalized[$permission] = true;
        }
        return array_keys($normalized);
    }

    public static function allows(array $granted, string $required): bool
    {
        if (!self::isValidName($required)) return false;
        return in_array($required, $granted, true);
    }

    public static function allowsAny(array $granted, array $required): bool
    {
        if ($required === []) return false;
        foreach (self::normalize($required) as $permission) {
            if (self::allows($granted, $permission)) return true;
        }
        return false;
    }

    public static function allowsAll(array $granted, array $required): bool
    {
        if ($required === []) return false;
        foreach (self::normalize($required) as $permission) {
            if (!self::allows($granted, $permission)) return false;
        }
        return true;
    }
}
