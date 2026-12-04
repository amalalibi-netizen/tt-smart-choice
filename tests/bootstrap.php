<?php
/**
 * Micro-framework de tests (aucune dependance externe).
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

final class TestRunner
{
    /** @var array<int,array{group:string,name:string,ok:bool,message:string}> */
    private static array $results = [];

    private static string $group = 'Général';
    private static int $assertions = 0;

    public static function group(string $name): void
    {
        self::$group = $name;
        echo PHP_EOL . "\033[1m» " . $name . "\033[0m" . PHP_EOL;
    }

    public static function test(string $name, callable $fn): void
    {
        try {
            $fn();
            self::$results[] = ['group' => self::$group, 'name' => $name, 'ok' => true, 'message' => ''];
            echo "  \033[32m✓\033[0m " . $name . PHP_EOL;
        } catch (Throwable $e) {
            self::$results[] = [
                'group'   => self::$group,
                'name'    => $name,
                'ok'      => false,
                'message' => $e->getMessage(),
            ];
            echo "  \033[31m✗\033[0m " . $name . PHP_EOL;
            echo "      \033[31m" . $e->getMessage() . "\033[0m" . PHP_EOL;
        }
    }

    public static function assert(bool $condition, string $message = ''): void
    {
        self::$assertions++;
        if (!$condition) {
            throw new RuntimeException($message !== '' ? $message : 'Assertion échouée.');
        }
    }

    public static function same($expected, $actual, string $message = ''): void
    {
        self::$assertions++;
        if ($expected !== $actual) {
            throw new RuntimeException(sprintf(
                '%s Attendu : %s | Obtenu : %s',
                $message !== '' ? $message . ' —' : '',
                var_export($expected, true),
                var_export($actual, true)
            ));
        }
    }

    public static function contains(string $needle, string $haystack, string $message = ''): void
    {
        self::$assertions++;
        if (strpos($haystack, $needle) === false) {
            throw new RuntimeException(sprintf(
                '%s La chaîne « %s » est absente.',
                $message !== '' ? $message . ' —' : '',
                $needle
            ));
        }
    }

    public static function notEmpty($value, string $message = ''): void
    {
        self::$assertions++;
        if (empty($value)) {
            throw new RuntimeException($message !== '' ? $message : 'Valeur attendue non vide.');
        }
    }

    public static function summary(): int
    {
        $total  = count(self::$results);
        $failed = 0;
        foreach (self::$results as $result) {
            if (!$result['ok']) {
                $failed++;
            }
        }

        $passed = $total - $failed;

        echo PHP_EOL . str_repeat('─', 64) . PHP_EOL;
        if ($failed === 0) {
            echo "\033[32m" . $passed . '/' . $total . " tests réussis\033[0m"
                . " (" . self::$assertions . " assertions)" . PHP_EOL;
        } else {
            echo "\033[31m" . $failed . '/' . $total . " tests en échec\033[0m"
                . " (" . self::$assertions . " assertions)" . PHP_EOL;
            foreach (self::$results as $result) {
                if (!$result['ok']) {
                    echo "  • [" . $result['group'] . "] " . $result['name'] . " : " . $result['message'] . PHP_EOL;
                }
            }
        }

        return $failed === 0 ? 0 : 1;
    }
}

/**
 * Raccourci d'assertion.
 */
function assert_true(bool $condition, string $message = ''): void
{
    TestRunner::assert($condition, $message);
}

function assert_same($expected, $actual, string $message = ''): void
{
    TestRunner::same($expected, $actual, $message);
}

function assert_contains(string $needle, string $haystack, string $message = ''): void
{
    TestRunner::contains($needle, $haystack, $message);
}

function assert_not_empty($value, string $message = ''): void
{
    TestRunner::notEmpty($value, $message);
}
