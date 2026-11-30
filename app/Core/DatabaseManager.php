<?php
declare(strict_types=1);

/**
 * Lazy, process-local PDO connection provider and transaction boundary.
 *
 * Configure once during bootstrap. No connection is opened until
 * connection() is requested by a database-backed feature.
 */
final class DatabaseManager
{
    private static ?array $config = null;
    private static ?PDO $connection = null;
    private static int $transactionLevel = 0;

    public static function configure(array $config): void
    {
        if (self::$connection !== null) {
            throw new LogicException('DatabaseManager cannot be reconfigured after connecting.');
        }

        self::$config = $config;
    }

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        if (self::$config === null) {
            throw new LogicException('DatabaseManager has not been configured.');
        }

        try {
            self::$connection = DatabaseConnection::connect(self::$config);
            return self::$connection;
        } catch (Throwable $exception) {
            error_log('[CTG][database] Connection failed: ' . $exception::class);
            throw new DatabaseException('The database service is currently unavailable.', 0, $exception);
        }
    }

    /**
     * Execute an operation atomically. Nested calls use savepoints.
     *
     * @template T
     * @param callable(PDO): T $callback
     * @return T
     */
    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $level = self::$transactionLevel;
        $savepoint = 'ctg_sp_' . $level;

        try {
            if ($level === 0) {
                $pdo->beginTransaction();
            } else {
                $pdo->exec('SAVEPOINT ' . $savepoint);
            }

            self::$transactionLevel++;

            $result = $callback($pdo);

            self::$transactionLevel--;
            if ($level === 0) {
                $pdo->commit();
            } else {
                $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
            }

            return $result;
        } catch (Throwable $exception) {
            self::$transactionLevel = $level;

            try {
                if ($level === 0 && $pdo->inTransaction()) {
                    $pdo->rollBack();
                } elseif ($level > 0 && $pdo->inTransaction()) {
                    $pdo->exec('ROLLBACK TO SAVEPOINT ' . $savepoint);
                    $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
                }
            } catch (Throwable $rollbackException) {
                error_log('[CTG][database] Rollback failed: ' . $rollbackException::class);
            }

            if ($exception instanceof DatabaseException) {
                throw $exception;
            }

            if ($exception instanceof PDOException) {
                error_log('[CTG][database] Transaction failed: ' . $exception::class);
                throw new DatabaseException('The database operation could not be completed.', 0, $exception);
            }

            throw $exception;
        }
    }

    /**
     * Close the connection. Intended for long-running workers and tests.
     */
    public static function disconnect(): void
    {
        if (self::$connection !== null && self::$connection->inTransaction()) {
            self::$connection->rollBack();
        }

        self::$connection = null;
        self::$transactionLevel = 0;
    }
}
