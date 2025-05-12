<?php

declare(strict_types=1);

final class Assertions
{
    public static function assertEquals(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException(
                ($message !== '' ? $message . ': ' : '') .
                'Expected ' . json_encode($expected) . ', got ' . json_encode($actual)
            );
        }
    }

    public static function assertTrue(bool $condition, string $message = 'Expected true'): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    public static function assertFalse(bool $condition, string $message = 'Expected false'): void
    {
        if ($condition) {
            throw new RuntimeException($message);
        }
    }

    public static function assertContains(string $needle, string $haystack, string $message = ''): void
    {
        if (!str_contains($haystack, $needle)) {
            throw new RuntimeException(
                ($message !== '' ? $message . ': ' : '') .
                "Expected string to contain '{$needle}'"
            );
        }
    }
}
