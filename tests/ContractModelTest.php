<?php

declare(strict_types=1);

use ContractSniffer\Contract\EndpointContract;
use ContractSniffer\Contract\HttpResponseSample;

return [
    'endpoint contract property hooks normalize method and path' => static function (): void {
        $endpoint = new EndpointContract(' post ', 'v1/orders');
        Assertions::assertEquals('POST', $endpoint->method);
        Assertions::assertEquals('/v1/orders', $endpoint->path);
        Assertions::assertEquals('POST /v1/orders', $endpoint->signature);
    },
    'response sample computes isSuccess and contentType hooks' => static function (): void {
        $ok = new HttpResponseSample('get', '/users', 201, ['Content-Type' => 'application/json'], ['id' => 1]);
        $err = new HttpResponseSample('get', '/users', 422, [], ['error' => 'invalid']);

        Assertions::assertTrue($ok->isSuccess);
        Assertions::assertFalse($err->isSuccess);
        Assertions::assertEquals('application/json', $ok->contentType);
        Assertions::assertEquals('', $err->contentType);
    },
    'asymmetric visibility prevents external writes to statusCode' => static function (): void {
        $sample = new HttpResponseSample('GET', '/health', 200);
        $threw = false;
        try {
            $sample->statusCode = 500;
        } catch (Error) {
            $threw = true;
        }
        Assertions::assertTrue($threw, 'Expected Error when writing private(set) property');
    },
];
