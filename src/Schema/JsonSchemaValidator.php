<?php

declare(strict_types=1);

namespace ContractSniffer\Schema;

use ContractSniffer\Contract\ValidationIssue;
use ContractSniffer\Enum\Severity;
use DateTimeImmutable;

final class JsonSchemaValidator
{
    /**
     * @param array<string, mixed> $schema
     * @return list<ValidationIssue>
     */
    public function validate(mixed $value, array $schema, string $pointer = '$'): array
    {
        $issues = [];

        if (isset($schema['type'])) {
            $allowedTypes = is_array($schema['type']) ? $schema['type'] : [$schema['type']];
            $matches = array_any(
                $allowedTypes,
                fn (mixed $type): bool => is_string($type) && $this->matchesType($value, $type)
            );
            if (!$matches) {
                $issues[] = new ValidationIssue(
                    Severity::ERROR,
                    $pointer,
                    sprintf('Expected type %s, got %s', implode('|', $allowedTypes), $this->describeType($value))
                );
                return $issues;
            }
        }

        if ($value === null) {
            return $issues;
        }

        if (isset($schema['enum']) && is_array($schema['enum'])) {
            $inEnum = array_any($schema['enum'], static fn (mixed $item): bool => $item === $value);
            if (!$inEnum) {
                $issues[] = new ValidationIssue(Severity::ERROR, $pointer, 'Value is not one of allowed enum values');
            }
        }

        if (is_string($value)) {
            if (isset($schema['minLength']) && is_int($schema['minLength']) && strlen($value) < $schema['minLength']) {
                $issues[] = new ValidationIssue(
                    Severity::ERROR,
                    $pointer,
                    sprintf('String length %d is less than minLength %d', strlen($value), $schema['minLength'])
                );
            }
            if (isset($schema['format']) && is_string($schema['format']) && !$this->matchesFormat($value, $schema['format'])) {
                $issues[] = new ValidationIssue(
                    Severity::ERROR,
                    $pointer,
                    sprintf("String does not match format '%s'", $schema['format'])
                );
            }
        }

        if (is_int($value) || is_float($value)) {
            if (isset($schema['minimum']) && is_numeric($schema['minimum']) && $value < $schema['minimum']) {
                $issues[] = new ValidationIssue(Severity::ERROR, $pointer, sprintf('Value %s is less than minimum %s', (string) $value, (string) $schema['minimum']));
            }
            if (isset($schema['maximum']) && is_numeric($schema['maximum']) && $value > $schema['maximum']) {
                $issues[] = new ValidationIssue(Severity::ERROR, $pointer, sprintf('Value %s exceeds maximum %s', (string) $value, (string) $schema['maximum']));
            }
        }

        if (is_array($value) && $this->isAssociativeObject($value)) {
            if (isset($schema['required']) && is_array($schema['required'])) {
                foreach ($schema['required'] as $reqKey) {
                    if (is_string($reqKey) && !array_key_exists($reqKey, $value)) {
                        $issues[] = new ValidationIssue(Severity::ERROR, $pointer . '.' . $reqKey, "Missing required property '{$reqKey}'");
                    }
                }
            }

            $properties = isset($schema['properties']) && is_array($schema['properties']) ? $schema['properties'] : [];
            foreach ($properties as $propName => $propSchema) {
                if (array_key_exists($propName, $value) && is_array($propSchema)) {
                    $issues = [...$issues, ...$this->validate($value[$propName], $propSchema, $pointer . '.' . $propName)];
                }
            }

            if (($schema['additionalProperties'] ?? true) === false) {
                foreach (array_keys($value) as $key) {
                    if (!array_key_exists($key, $properties)) {
                        $issues[] = new ValidationIssue(Severity::ERROR, $pointer . '.' . $key, "Additional property '{$key}' is not allowed");
                    }
                }
            }
        }

        if (is_array($value) && array_is_list($value) && isset($schema['items']) && is_array($schema['items'])) {
            foreach ($value as $idx => $item) {
                $issues = [...$issues, ...$this->validate($item, $schema['items'], $pointer . '[' . $idx . ']')];
            }
        }

        return $issues;
    }

    private function matchesFormat(string $value, string $format): bool
    {
        return match ($format) {
            'email' => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'uuid' => (bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $value),
            'date-time' => DateTimeImmutable::createFromFormat(DateTimeImmutable::ATOM, $value) !== false
                || DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s.uP', $value) !== false,
            default => true,
        };
    }

    private function matchesType(mixed $value, string $type): bool
    {
        return match ($type) {
            'string' => is_string($value),
            'integer' => is_int($value),
            'number' => is_int($value) || is_float($value),
            'boolean' => is_bool($value),
            'null' => $value === null,
            'array' => is_array($value) && array_is_list($value),
            'object' => is_array($value) && ($value === [] || !array_is_list($value)),
            default => false,
        };
    }

    private function isAssociativeObject(array $value): bool
    {
        return $value === [] || !array_is_list($value);
    }

    private function describeType(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }
        if (is_array($value)) {
            return array_is_list($value) ? 'array' : 'object';
        }
        return get_debug_type($value);
    }
}
