<?php
declare(strict_types=1);

final class PasswordPolicy
{
    public const MIN_LENGTH = 12;
    public const MAX_BYTES = 72;

    public static function assertValid(string $password): void
    {
        $length = preg_match_all('/./us', $password);
        if ($length === false || $length < self::MIN_LENGTH || strlen($password) > self::MAX_BYTES) {
            throw new InvalidArgumentException('رمز عبور باید حداقل ۱۲ کاراکتر و حداکثر ۷۲ بایت داشته باشد.');
        }
    }
}
