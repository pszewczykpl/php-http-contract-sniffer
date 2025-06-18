<?php

declare(strict_types=1);

namespace ContractSniffer\Diff;

use ContractSniffer\Enum\ChangeKind;

final class ContractDiffer
{
    /**
     * @param array<string, mixed> $oldSpec
     * @param array<string, mixed> $newSpec
     * @return list<ContractChange>
     */
    public function diff(array $oldSpec, array $newSpec): array
    {
        $changes = [];
        $oldPaths = isset($oldSpec['paths']) && is_array($oldSpec['paths']) ? $oldSpec['paths'] : [];
        $newPaths = isset($newSpec['paths']) && is_array($newSpec['paths']) ? $newSpec['paths'] : [];

        foreach ($oldPaths as $path => $oldMethods) {
            if (!isset($newPaths[$path]) || !is_array($newPaths[$path])) {
                $changes[] = new ContractChange(ChangeKind::BREAKING, (string) $path, "Endpoint path '{$path}' was removed");
                continue;
            }
            if (!is_array($oldMethods)) {
                continue;
            }
            foreach ($oldMethods as $method => $oldOp) {
                $loc = strtoupper((string) $method) . ' ' . $path;
                if (!isset($newPaths[$path][$method]) || !is_array($newPaths[$path][$method])) {
                    $changes[] = new ContractChange(ChangeKind::BREAKING, $loc, "Operation {$loc} was removed");
                    continue;
                }
                if (is_array($oldOp)) {
                    $changes = [...$changes, ...$this->diffOperation($loc, $oldOp, $newPaths[$path][$method])];
                }
            }
        }

        foreach ($newPaths as $path => $newMethods) {
            if (!isset($oldPaths[$path])) {
                $changes[] = new ContractChange(ChangeKind::NON_BREAKING, (string) $path, "Endpoint path '{$path}' was added");
                continue;
            }
            if (is_array($newMethods) && is_array($oldPaths[$path])) {
                foreach (array_keys($newMethods) as $method) {
                    if (!isset($oldPaths[$path][$method])) {
                        $loc = strtoupper((string) $method) . ' ' . $path;
                        $changes[] = new ContractChange(ChangeKind::NON_BREAKING, $loc, "Operation {$loc} was added");
                    }
                }
            }
        }

        return $changes;
    }

    /**
     * @param array<string, mixed> $oldOp
     * @param array<string, mixed> $newOp
     * @return list<ContractChange>
     */
    private function diffOperation(string $loc, array $oldOp, array $newOp): array
    {
        $changes = [];

        $oldReqSchema = $oldOp['requestBody']['content']['application/json']['schema'] ?? null;
        $newReqSchema = $newOp['requestBody']['content']['application/json']['schema'] ?? null;
        if (is_array($oldReqSchema) && is_array($newReqSchema)) {
            $oldRequired = is_array($oldReqSchema['required'] ?? null) ? $oldReqSchema['required'] : [];
            $newRequired = is_array($newReqSchema['required'] ?? null) ? $newReqSchema['required'] : [];
            foreach ($newRequired as $field) {
                if (is_string($field) && !in_array($field, $oldRequired, true)) {
                    $changes[] = new ContractChange(ChangeKind::BREAKING, $loc . ' requestBody.' . $field, "Request property '{$field}' became required");
                }
            }
        }

        $oldResponses = isset($oldOp['responses']) && is_array($oldOp['responses']) ? $oldOp['responses'] : [];
        $newResponses = isset($newOp['responses']) && is_array($newOp['responses']) ? $newOp['responses'] : [];

        foreach ($oldResponses as $status => $oldResp) {
            if (!isset($newResponses[$status]) || !is_array($newResponses[$status])) {
                $changes[] = new ContractChange(ChangeKind::BREAKING, $loc . ' [' . $status . ']', "Response status {$status} was removed");
                continue;
            }
            $oldSchema = is_array($oldResp) ? ($oldResp['content']['application/json']['schema'] ?? null) : null;
            $newSchema = $newResponses[$status]['content']['application/json']['schema'] ?? null;
            if (is_array($oldSchema) && is_array($newSchema)) {
                $changes = [...$changes, ...$this->diffResponseSchema($loc . ' [' . $status . ']', $oldSchema, $newSchema)];
            }
        }

        foreach (array_keys($newResponses) as $status) {
            if (!isset($oldResponses[$status])) {
                $changes[] = new ContractChange(ChangeKind::NON_BREAKING, $loc . ' [' . $status . ']', "Response status {$status} was added");
            }
        }

        return $changes;
    }

    /**
     * @param array<string, mixed> $oldSchema
     * @param array<string, mixed> $newSchema
     * @return list<ContractChange>
     */
    private function diffResponseSchema(string $prefix, array $oldSchema, array $newSchema): array
    {
        $changes = [];
        $oldProps = is_array($oldSchema['properties'] ?? null) ? $oldSchema['properties'] : [];
        $newProps = is_array($newSchema['properties'] ?? null) ? $newSchema['properties'] : [];

        foreach ($oldProps as $prop => $oldPropSchema) {
            if (!isset($newProps[$prop])) {
                $changes[] = new ContractChange(ChangeKind::BREAKING, $prefix . '.' . $prop, "Response field '{$prop}' was removed");
                continue;
            }
            if (is_array($oldPropSchema) && is_array($newProps[$prop])) {
                $oldTypes = $this->normalizeTypes($oldPropSchema['type'] ?? null);
                $newTypes = $this->normalizeTypes($newProps[$prop]['type'] ?? null);
                if ($oldTypes !== [] && $newTypes !== [] && $oldTypes !== $newTypes) {
                    $changes[] = new ContractChange(
                        ChangeKind::BREAKING,
                        $prefix . '.' . $prop,
                        sprintf("Response field '%s' type changed from %s to %s", $prop, implode('|', $oldTypes), implode('|', $newTypes))
                    );
                }
            }
        }

        foreach (array_keys($newProps) as $prop) {
            if (!isset($oldProps[$prop])) {
                $changes[] = new ContractChange(ChangeKind::NON_BREAKING, $prefix . '.' . $prop, "Response field '{$prop}' was added");
            }
        }

        return $changes;
    }

    /**
     * @return list<string>
     */
    private function normalizeTypes(mixed $type): array
    {
        if (is_string($type)) {
            return [$type];
        }
        if (is_array($type)) {
            $list = array_values(array_filter($type, 'is_string'));
            sort($list);
            return $list;
        }
        return [];
    }
}
