<?php

declare(strict_types=1);

namespace ContractSniffer\Contract;

use ContractSniffer\Enum\Severity;
use ContractSniffer\Schema\JsonSchemaValidator;

final class ContractValidator
{
    public function __construct(
        private readonly JsonSchemaValidator $schemaValidator = new JsonSchemaValidator(),
    ) {}

    /**
     * @param array<string, mixed> $openApiSpec
     * @return list<ValidationIssue>
     */
    public function validateSample(array $openApiSpec, HttpResponseSample $sample): array
    {
        $issues = [];
        $paths = isset($openApiSpec['paths']) && is_array($openApiSpec['paths']) ? $openApiSpec['paths'] : [];
        $pathItem = $paths[$sample->path] ?? null;

        if (!is_array($pathItem)) {
            return [new ValidationIssue(Severity::ERROR, '$.path', "Undocumented path '{$sample->path}'")];
        }

        $methodKey = strtolower($sample->method);
        $operation = $pathItem[$methodKey] ?? null;
        if (!is_array($operation)) {
            return [new ValidationIssue(Severity::ERROR, '$.method', "Method {$sample->method} not documented for '{$sample->path}'")];
        }

        $responses = isset($operation['responses']) && is_array($operation['responses']) ? $operation['responses'] : [];
        $statusKey = (string) $sample->statusCode;
        $responseSpec = $responses[$statusKey] ?? $responses['default'] ?? null;

        if (!is_array($responseSpec)) {
            return [new ValidationIssue(Severity::ERROR, '$.status', "Status code {$statusKey} is not documented for {$sample->method} {$sample->path}")];
        }

        if (isset($responseSpec['headers']) && is_array($responseSpec['headers'])) {
            foreach ($responseSpec['headers'] as $headerName => $headerSpec) {
                $isRequired = is_array($headerSpec) && (($headerSpec['required'] ?? false) === true);
                if (!$isRequired) {
                    continue;
                }
                $found = array_find(
                    array_keys($sample->headers),
                    static fn (string $k): bool => strtolower($k) === strtolower((string) $headerName)
                );
                if ($found === null) {
                    $issues[] = new ValidationIssue(Severity::ERROR, '$.headers.' . $headerName, "Missing required response header '{$headerName}'");
                }
            }
        }

        if (isset($responseSpec['content']) && is_array($responseSpec['content'])) {
            $expectedMediaTypes = array_keys($responseSpec['content']);
            $actualMediaType = strtolower(trim(explode(';', $sample->contentType)[0]));

            if ($actualMediaType === '') {
                $issues[] = new ValidationIssue(Severity::ERROR, '$.headers.Content-Type', 'Missing Content-Type header');
            } elseif (!array_any($expectedMediaTypes, static fn (string $m): bool => strtolower($m) === $actualMediaType)) {
                $issues[] = new ValidationIssue(
                    Severity::ERROR,
                    '$.headers.Content-Type',
                    sprintf("Unexpected Content-Type '%s'; expected one of: %s", $actualMediaType, implode(', ', $expectedMediaTypes))
                );
            } else {
                $matchedKey = array_find($expectedMediaTypes, static fn (string $m): bool => strtolower($m) === $actualMediaType);
                $mediaSpec = $matchedKey !== null ? $responseSpec['content'][$matchedKey] : null;
                if (is_array($mediaSpec) && isset($mediaSpec['schema']) && is_array($mediaSpec['schema'])) {
                    $issues = [...$issues, ...$this->schemaValidator->validate($sample->body, $mediaSpec['schema'], '$.body')];
                }
            }
        }

        return $issues;
    }
}
