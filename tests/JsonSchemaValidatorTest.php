<?php

declare(strict_types=1);

use ContractSniffer\Schema\JsonSchemaValidator;

return [
    'json schema validates nested objects, arrays, and enums' => static function (): void {
        $validator = new JsonSchemaValidator();
        $schema = [
            'type' => 'object',
            'required' => ['id', 'status', 'items'],
            'properties' => [
                'id' => ['type' => 'integer', 'minimum' => 1],
                'status' => ['type' => 'string', 'enum' => ['paid', 'pending']],
                'items' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'required' => ['sku'],
                        'properties' => ['sku' => ['type' => 'string', 'minLength' => 3]],
                    ],
                ],
            ],
        ];

        $valid = ['id' => 10, 'status' => 'paid', 'items' => [['sku' => 'ABC-1']]];
        Assertions::assertEquals(0, count($validator->validate($valid, $schema)));

        $invalid = ['id' => 0, 'status' => 'unknown', 'items' => [['sku' => 'A']]];
        Assertions::assertEquals(3, count($validator->validate($invalid, $schema)));
    },
    'json schema supports openapi 3.1 nullable unions, formats, and additionalProperties' => static function (): void {
        $validator = new JsonSchemaValidator();
        $schema = [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['email', 'requestId', 'createdAt', 'note'],
            'properties' => [
                'email' => ['type' => 'string', 'format' => 'email'],
                'requestId' => ['type' => 'string', 'format' => 'uuid'],
                'createdAt' => ['type' => 'string', 'format' => 'date-time'],
                'note' => ['type' => ['string', 'null']],
            ],
        ];

        $ok = [
            'email' => 'dev@example.com',
            'requestId' => '550e8400-e29b-41d4-a716-446655440000',
            'createdAt' => '2025-05-20T14:30:00+02:00',
            'note' => null,
        ];
        Assertions::assertEquals(0, count($validator->validate($ok, $schema)));

        $bad = [
            'email' => 'not-an-email',
            'requestId' => '1234',
            'createdAt' => 'yesterday',
            'note' => 42,
            'extra' => true,
        ];
        Assertions::assertEquals(5, count($validator->validate($bad, $schema)));
    },
];
