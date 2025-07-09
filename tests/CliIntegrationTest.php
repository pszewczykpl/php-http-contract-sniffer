<?php

declare(strict_types=1);

return [
    'cli validate returns exit 0 on valid sample and exit 1 on broken sample' => static function (): void {
        $bin = escapeshellarg(__DIR__ . '/../bin/contract-sniffer');
        $v1 = escapeshellarg(__DIR__ . '/../examples/openapi-v1.json');
        $ok = escapeshellarg(__DIR__ . '/../examples/sample-ok.json');
        $broken = escapeshellarg(__DIR__ . '/../examples/sample-broken.json');

        $outOk = [];
        $codeOk = 0;
        exec("php {$bin} validate {$v1} {$ok}", $outOk, $codeOk);
        Assertions::assertEquals(0, $codeOk);
        Assertions::assertContains('OK:', implode("\n", $outOk));

        $outBad = [];
        $codeBad = 0;
        exec("php {$bin} validate {$v1} {$broken}", $outBad, $codeBad);
        Assertions::assertEquals(1, $codeBad);
        Assertions::assertContains('[ERROR]', implode("\n", $outBad));
    },
