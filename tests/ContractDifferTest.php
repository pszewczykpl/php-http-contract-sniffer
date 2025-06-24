<?php

declare(strict_types=1);

use ContractSniffer\Diff\ContractChange;
use ContractSniffer\Diff\ContractDiffer;

return [
    'contract differ flags breaking removals and type changes while keeping additions non-breaking' => static function (): void {
        $old = [
            'openapi' => '3.1.0',
            'paths' => [
                '/v1/orders' => [
                    'post' => [
                        'requestBody' => [
                            'content' => ['application/json' => ['schema' => ['type' => 'object', 'required' => ['amount'], 'properties' => ['amount' => ['type' => 'integer']]]]],
                        ],
                        'responses' => [
                            '201' => [
                                'content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => ['id' => ['type' => 'string'], 'amount' => ['type' => 'integer']]]]],
                            ],
                        ],
                    ],
                ],
                '/v1/legacy' => ['get' => ['responses' => ['200' => []]]],
            ],
        ];

        $new = [
            'openapi' => '3.1.0',
            'paths' => [
                '/v1/orders' => [
                    'post' => [
                        'requestBody' => [
                            'content' => ['application/json' => ['schema' => ['type' => 'object', 'required' => ['amount', 'currency'], 'properties' => ['amount' => ['type' => 'integer'], 'currency' => ['type' => 'string']]]]],
                        ],
                        'responses' => [
                            '201' => [
                                'content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => ['id' => ['type' => 'integer'], 'currency' => ['type' => 'string']]]]],
                            ],
                        ],
                    ],
                ],
                '/v1/health' => ['get' => ['responses' => ['200' => []]]],
            ],
        ];

        $differ = new ContractDiffer();
        $changes = $differ->diff($old, $new);

        $breaking = array_values(array_filter($changes, static fn (ContractChange $c): bool => $c->isBreaking));
        $nonBreaking = array_values(array_filter($changes, static fn (ContractChange $c): bool => !$c->isBreaking));

        Assertions::assertEquals(4, count($breaking), 'Expected 4 breaking changes');
        Assertions::assertEquals(2, count($nonBreaking), 'Expected 2 non-breaking additions');
    },
];
