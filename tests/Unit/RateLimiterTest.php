<?php
declare(strict_types=1);

use PHPUnit\\Framework\\TestCase;

require_once dirname(__DIR__,2).'/app/Core/RateLimiter.php';

final class RateLimiterTest extends TestCase
{
    public function testRateLimitAllowsOnlyConfiguredNumberOfRequests(): void
    {
        $key='qa-rate-limit-'.bin2hex(random_bytes(12));
        self::assertTrue(RateLimiter::allow($key,2,60));
        self::assertTrue(RateLimiter::allow($key,2,60));
        self::assertFalse(RateLimiter::allow($key,2,60));
    }
}
