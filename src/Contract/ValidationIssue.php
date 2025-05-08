<?php

declare(strict_types=1);

namespace ContractSniffer\Contract;

use ContractSniffer\Enum\Severity;

final class ValidationIssue
{
    public function __construct(
        public private(set) Severity $severity,
        public private(set) string $pointer,
        public private(set) string $message,
    ) {}

    public function format(): string
    {
        return sprintf('[%s] %s: %s', strtoupper($this->severity->value), $this->pointer, $this->message);
    }
}
