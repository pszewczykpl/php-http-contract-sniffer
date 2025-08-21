# php-http-contract-sniffer

Zero-dependency **PHP 8.4** CLI and library for validating HTTP responses against **OpenAPI 3.1 / JSON-Schema** contracts and detecting **breaking API changes**.

Showcases idiomatic PHP 8.4 language features: **property hooks** (`get =>`, `set =>`), **asymmetric visibility** (`public private(set)`), **`array_find()` / `array_any()`**, backed enums, and strict typing.

## Architecture

```text
OpenAPI 3.1 JSON ──┬──▶ ContractValidator ──▶ JsonSchemaValidator ──▶ ValidationIssue[]
HTTP Sample JSON ──┘      (status, headers, media type, schema)

OpenAPI v1 JSON ───┬──▶ ContractDiffer ──▶ ContractChange[] (BREAKING / NON_BREAKING)
OpenAPI v2 JSON ───┘
```

## Quick Start

```bash
# Run lint & tests
find src tests -name '*.php' -exec php -l {} + && php -l bin/contract-sniffer
php tests/run.php

# Validate HTTP response fixtures against an OpenAPI 3.1 contract
php bin/contract-sniffer validate examples/openapi-v1.json examples/sample-ok.json
php bin/contract-sniffer validate examples/openapi-v1.json examples/sample-broken.json

# Diff two OpenAPI 3.1 specs for breaking changes (exits 1 if breaking)
php bin/contract-sniffer diff examples/openapi-v1.json examples/openapi-v2.json
```

## Docker

```bash
docker build -t contract-sniffer .
docker run --rm contract-sniffer validate examples/openapi-v1.json examples/sample-ok.json
```

## License

MIT © 2025 Piotr Szewczyk
