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
}
