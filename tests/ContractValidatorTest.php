<?php

declare(strict_types=1);

use ContractSniffer\Contract\ContractValidator;
use ContractSniffer\Contract\HttpResponseSample;

return [
    'contract validator passes valid response and flags status, header, and body violations' => static function (): void {
        $spec = [
            'openapi' => '3.1.0',
            'paths' => [
                '/v1/invoices' => [
                    'get' => [
                        'responses' => [
                            '200' => [
                                'headers' => ['X-Request-Id' => ['required' => true]],
                                'content' => [
                                    'application/json' => [
                                        'schema' => [
                                            'type' => 'object',
                                            'required' => ['total'],
                                            'properties' => ['total' => ['type' => 'integer', 'minimum' => 0]],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $validator = new ContractValidator();

        $ok = new HttpResponseSample('GET', '/v1/invoices', 200, ['Content-Type' => 'application/json; charset=utf-8', 'x-request-id' => 'req-1'], ['total' => 5]);
        Assertions::assertEquals(0, count($validator->validateSample($spec, $ok)));

        $broken = new HttpResponseSample('GET', '/v1/invoices', 200, ['Content-Type' => 'application/json'], ['total' => -1]);
        Assertions::assertEquals(2, count($validator->validateSample($spec, $broken)));

        $wrongStatus = new HttpResponseSample('GET', '/v1/invoices', 503);
        Assertions::assertEquals(1, count($validator->validateSample($spec, $wrongStatus)));
    },
];
