<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';
require_once __DIR__ . '/Assertions.php';

$testFiles = glob(__DIR__ . '/*Test.php') ?: [];
sort($testFiles);

$passed = 0;
$failed = 0;

foreach ($testFiles as $file) {
    /** @var array<string, callable> $cases */
    $cases = require $file;
    foreach ($cases as $name => $fn) {
        try {
            $fn();
            $passed++;
            fwrite(STDOUT, "  PASS  {$name}\n");
        } catch (Throwable $e) {
            $failed++;
            fwrite(STDERR, "  FAIL  {$name}: {$e->getMessage()}\n");
        }
    }
}

fwrite(STDOUT, sprintf("\nSummary: %d passed, %d failed\n", $passed, $failed));
exit($failed > 0 ? 1 : 0);
