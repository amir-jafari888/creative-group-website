<?php
declare(strict_types=1);

/**
 * Safe application-level exception for database operations.
 *
 * The original exception is retained for server-side diagnostics, but its
 * message must never be exposed directly to an HTTP response.
 */
final class DatabaseException extends RuntimeException
{
}
