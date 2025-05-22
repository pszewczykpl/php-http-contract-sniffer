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
];
