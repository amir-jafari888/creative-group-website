<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ClientPortalTemplateTest extends TestCase
{
    public function testPortalHasSingleMessagingRootAndUsesProjectProgressContract(): void
    {
        $template = file_get_contents(dirname(__DIR__, 2) . '/pages/client-portal.php');
        self::assertIsString($template);
        self::assertSame(1, substr_count($template, 'data-client-messaging'));
        self::assertStringContainsString("$"."project['progress_percent']", $template);
        self::assertStringNotContainsString("$"."project['progress']", $template);
    }
}
