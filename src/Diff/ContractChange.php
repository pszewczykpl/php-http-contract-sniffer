<?php

declare(strict_types=1);

namespace ContractSniffer\Diff;

use ContractSniffer\Enum\ChangeKind;

final class ContractChange
{
    public bool $isBreaking {
        get => $this->kind === ChangeKind::BREAKING;
    }

    public function __construct(
        public private(set) ChangeKind $kind,
        public private(set) string $location,
        public private(set) string $description,
    ) {}

    public function format(): string
    {
        return sprintf('[%s] %s: %s', strtoupper($this->kind->value), $this->location, $this->description);
    }
}
