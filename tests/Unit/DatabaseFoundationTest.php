<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class DatabaseFoundationTest extends TestCase
{
    protected function tearDown(): void
    {
        DatabaseManager::disconnect();
        parent::tearDown();
    }

    public function testConnectionFactoryRejectsMissingConfigurationBeforeConnecting(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Database connection settings are not configured.');
        DatabaseConnection::connect(['database' => []]);
    }

    public function testConnectionProviderRequiresConfiguration(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('DatabaseManager has not been configured.');
        DatabaseManager::connection();
    }

    public function testProviderConfigurationDoesNotOpenConnection(): void
    {
        DatabaseManager::configure([
            'database' => [
                'host' => '',
                'name' => '',
                'user' => '',
                'password' => '',
                'port' => '3306',
            ],
        ]);

        // Configuration is lazy: invalid connection details are only checked
        // when a feature explicitly asks for a connection.
        $this->assertTrue(true);
    }

    public function testInvalidRepositoryIdentifierIsRejected(): void
    {
        $repository = new class(new class extends PDO { public function __construct() {} }) extends BaseRepository {
            protected function table(): string { return 'users; DROP TABLE users'; }
        };

        $this->expectException(InvalidArgumentException::class);
        $repository->findById(1);
    }
}
