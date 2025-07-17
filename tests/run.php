<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';
require_once __DIR__ . '/Assertions.php';

$testFiles = glob(__DIR__ . '/*Test.php') ?: [];
sort($testFiles);

