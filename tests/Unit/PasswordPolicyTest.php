<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class PasswordPolicyTest extends TestCase
{
    public function testRejectsPasswordShorterThanTwelveCharacters(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PasswordPolicy::assertValid('short-pass');
    }

    public function testAcceptsPasswordWithTwelveCharacters(): void
    {
        PasswordPolicy::assertValid('valid-pass-12');
        $this->assertTrue(true);
    }

    public function testAcceptsTwelveUnicodeCharactersWithinByteLimit(): void
    {
        PasswordPolicy::assertValid(str_repeat('پ', 12));
        $this->assertTrue(true);
    }

    public function testRejectsExtremelyLongPassword(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PasswordPolicy::assertValid(str_repeat('a', PasswordPolicy::MAX_BYTES + 1));
    }
}
