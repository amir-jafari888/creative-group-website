<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Core/Validator.php';
require_once dirname(__DIR__) . '/app/Core/AssetLoader.php';
require_once dirname(__DIR__) . '/app/Core/DatabaseConnection.php';
require_once dirname(__DIR__) . '/app/Core/Csrf.php';

$passed = 0;
$failed = 0;

$test = static function (string $name, callable $callback) use (&$passed, &$failed): void {
    try {
        $callback();
        $passed++;
        fwrite(STDOUT, "PASS  {$name}" . PHP_EOL);
    } catch (Throwable $exception) {
        $failed++;
        fwrite(STDERR, "FAIL  {$name}: {$exception->getMessage()}" . PHP_EOL);
    }
};

$assert = static function (bool $condition, string $message = 'Assertion failed.'): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$assertSame = static function (mixed $expected, mixed $actual, string $message = 'Values are not identical.'): void {
    if ($expected !== $actual) {
        throw new RuntimeException($message . ' Expected: ' . var_export($expected, true) . '; actual: ' . var_export($actual, true));
    }
};

$assertThrows = static function (callable $callback, string $exceptionClass): void {
    try {
        $callback();
    } catch (Throwable $exception) {
        if ($exception instanceof $exceptionClass) {
            return;
        }
        throw new RuntimeException('Expected ' . $exceptionClass . ', got ' . $exception::class . '.');
    }
    throw new RuntimeException('Expected ' . $exceptionClass . ' but no exception was thrown.');
};

$test('Validator trims valid strings', static function () use ($assertSame): void {
    $assertSame('Creative Group', Validator::string('  Creative Group  ', 30));
});

$test('Validator rejects empty and oversized strings', static function () use ($assertSame): void {
    $assertSame(null, Validator::string('   ', 10));
    $assertSame(null, Validator::string('This is too long', 5));
});

$test('Validator counts UTF-8 characters', static function () use ($assertSame): void {
    $assertSame('سلام', Validator::string('سلام', 4));
    $assertSame(null, Validator::string('سلام', 3));
});

$test('Validator rejects malformed UTF-8', static function () use ($assertSame): void {
    $assertSame(null, Validator::string("\xC3\x28", 10));
});

$test('Validator accepts and rejects email addresses', static function () use ($assertSame): void {
    $assertSame('hello@example.com', Validator::email(' hello@example.com '));
    $assertSame(null, Validator::email('not-an-email'));
});

$test('AssetLoader renders development Vite scripts', static function () use ($assert): void {
    $loader = new AssetLoader([
        'base_url' => '/my-project',
        'environment' => 'development',
        'vite_dev_server' => 'http://localhost:5173',
    ]);
    $html = $loader->renderScripts('assets/js/main.js');
    $assert(str_contains($html, 'http://localhost:5173/@vite/client'));
    $assert(str_contains($html, 'http://localhost:5173/assets/js/main.js'));
});

$test('AssetLoader rejects traversal paths', static function () use ($assertThrows): void {
    $loader = new AssetLoader(['environment' => 'development']);
    $assertThrows(static fn () => $loader->renderStylesheet('assets/../secret.php'), InvalidArgumentException::class);
});

$test('AssetLoader rejects invalid environment values', static function () use ($assertThrows): void {
    $assertThrows(
        static fn () => new AssetLoader(['environment' => 'staging']),
        InvalidArgumentException::class
    );
});

$test('DatabaseConnection fails closed when required settings are missing', static function () use ($assertThrows): void {
    $assertThrows(
        static fn () => DatabaseConnection::connect(['database' => []]),
        RuntimeException::class
    );
});

$test('CSRF token is stable within a session and verifies correctly', static function () use ($assert, $assertSame): void {
    if (session_status() !== PHP_SESSION_ACTIVE && !session_start()) {
        throw new RuntimeException('Unable to start test session.');
    }
    $_SESSION = [];
    $token = Csrf::token();
    $assertSame(64, strlen($token));
    $assertSame($token, Csrf::token());
    $assert(Csrf::verify($token), 'Valid CSRF token was rejected.');
    $assert(!Csrf::verify('invalid-token'), 'Invalid CSRF token was accepted.');
    $_SESSION = [];
    session_write_close();
});

fwrite(STDOUT, PHP_EOL . sprintf("Tests: %d passed, %d failed.%s", $passed, $failed, PHP_EOL));
exit($failed === 0 ? 0 : 1);
