<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class PermissionPolicyTest extends TestCase
{
    public function testAllowsPermissionGrantedThroughAnyRole(): void
    {
        $combined = PermissionPolicy::normalize(['projects.view', 'tasks.view', 'projects.view']);
        self::assertSame(['projects.view', 'tasks.view'], $combined);
        self::assertTrue(PermissionPolicy::allows($combined, 'tasks.view'));
    }

    public function testDeniesPermissionByDefault(): void
    {
        self::assertFalse(PermissionPolicy::allows([], 'users.delete'));
        self::assertFalse(PermissionPolicy::allows(['users.view'], 'users.delete'));
    }

    public function testDoesNotTreatWildcardAsPermission(): void
    {
        self::assertFalse(PermissionPolicy::allows(['*', 'users.*'], 'users.delete'));
        self::assertFalse(PermissionPolicy::isValidName('*'));
        self::assertFalse(PermissionPolicy::isValidName('users.*'));
    }

    public function testAnyAndAllPermissionPolicies(): void
    {
        $granted = ['users.view', 'projects.view'];
        self::assertTrue(PermissionPolicy::allowsAny($granted, ['users.manage', 'projects.view']));
        self::assertFalse(PermissionPolicy::allowsAny($granted, []));
        self::assertTrue(PermissionPolicy::allowsAll($granted, ['users.view', 'projects.view']));
        self::assertFalse(PermissionPolicy::allowsAll($granted, ['users.view', 'users.manage']));
        self::assertFalse(PermissionPolicy::allowsAll($granted, []));
    }

    public function testRejectsInvalidPermissionNamesWhenNormalizing(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PermissionPolicy::normalize(['users.view', 'invalid permission']);
    }
}
