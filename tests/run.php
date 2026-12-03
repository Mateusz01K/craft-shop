<?php

declare(strict_types=1);

/**
 * A small test runner with no dependencies (no Composer or PHPUnit needed).
 * Run: docker compose exec app php tests/run.php [filter]
 * Every *Test class in this folder, every public test* method. Before each method: setUp(), if present.
 */

require dirname(__DIR__) . '/src/bootstrap.php';

error_reporting(E_ALL);
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    // Every PHP warning during a test counts as a failure.
    throw new ErrorException($message, 0, $severity, $file, $line);
});

final class AssertionFailed extends RuntimeException
{
}

final class Assert
{
    public static int $count = 0;

    public static function same(mixed $expected, mixed $actual, string $message = ''): void
    {
        self::$count++;
        if ($expected !== $actual) {
            throw new AssertionFailed(trim($message . "\n    expected: " . var_export($expected, true) . "\n    actual:   " . var_export($actual, true)));
        }
    }

    public static function true(bool $condition, string $message = 'condition is not met'): void
    {
        self::$count++;
        if (!$condition) {
            throw new AssertionFailed($message);
        }
    }

    public static function contains(string $needle, string $haystack, string $message = ''): void
    {
        self::$count++;
        if (!str_contains($haystack, $needle)) {
            throw new AssertionFailed(trim($message . "\n    missing text: " . $needle));
        }
    }

    /** @param class-string<Throwable> $class */
    public static function throws(string $class, callable $fn, ?string $messagePart = null): void
    {
        self::$count++;
        try {
            $fn();
        } catch (Throwable $e) {
            if (!$e instanceof $class) {
                throw new AssertionFailed("expected exception $class, got " . $e::class . ': ' . $e->getMessage());
            }
            if ($messagePart !== null && !str_contains($e->getMessage(), $messagePart)) {
                throw new AssertionFailed("exception message does not contain '{$messagePart}': " . $e->getMessage());
            }
            return;
        }
        throw new AssertionFailed("expected exception $class, but the code ran without error");
    }
}

$filter = $argv[1] ?? '';
foreach (glob(__DIR__ . '/*Test.php') as $file) {
    require_once $file;
}

$passed = 0;
$failures = [];
$started = microtime(true);

foreach (get_declared_classes() as $class) {
    if (!str_ends_with($class, 'Test')) {
        continue;
    }
    $reflection = new ReflectionClass($class);
    if ($reflection->getFileName() === false || dirname($reflection->getFileName()) !== __DIR__) {
        continue;
    }
    echo "\n" . $class . "\n";

    foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        $name = $method->getName();
        if (!str_starts_with($name, 'test') || ($filter !== '' && stripos($class . '::' . $name, $filter) === false)) {
            continue;
        }
        $_SESSION = [];
        $_GET = [];
        $test = new $class();
        try {
            if (method_exists($test, 'setUp')) {
                $test->setUp();
            }
            $test->$name();
            $passed++;
            echo "  \u{2713} $name\n";
        } catch (Throwable $e) {
            $failures[] = "$class::$name";
            echo "  \u{2717} $name\n    " . ($e instanceof AssertionFailed ? '' : $e::class . ': ') . $e->getMessage()
                . ($e instanceof AssertionFailed ? '' : "\n    " . $e->getFile() . ':' . $e->getLine()) . "\n";
        }
    }
}

printf(
    "\n%d tests, %d assertions, %d failures (%.0f ms)\n",
    $passed + count($failures),
    Assert::$count,
    count($failures),
    (microtime(true) - $started) * 1000
);
exit($failures ? 1 : 0);
